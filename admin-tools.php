<?php
/**
 * Admin alati (Alati -> PZ SEO alati) + WP-CLI komande `wp pz ...`.
 *
 *  1. Dopuna filmova sa TMDB-a (originalni naslov, watch/providers, zvanični trejler) - paketno kroz
 *     Action Scheduler: pokreće se dugmetom, radi u pozadini, poštuje TMDB limit (pauza između
 *     zahteva + čekanje posle 429) i nastavlja tamo gde je stala.
 *  2. Indeks "Ovaj film je na našim listama" (post <-> film).
 *  3. Uvoz srpskih tekstova za glumce (JSON) sa dry-run pregledom pre upisa.
 *
 * Na live-u nema SSH-a, zato sve ide i kroz admin; WP-CLI komande su za lokalni rad.
 */

// Action Scheduler (biblioteka, ne plugin). Ako ga već nosi neki plugin (npr. WP Rocket), koristi se
// najnovija učitana verzija - biblioteka to sama razrešava.
$pzfilm_as = get_template_directory() . '/vendor/woocommerce/action-scheduler/action-scheduler.php';
if ( file_exists( $pzfilm_as ) ) {
    require_once $pzfilm_as;
}

const PZFILM_BACKFILL_HOOK = 'pzfilm_backfill_batch';
const PZFILM_BACKFILL_GROUP = 'pzfilm';
const PZFILM_BACKFILL_BATCH = 25;
const PZFILM_BACKFILL_PAUSE_US = 300000; // 0,3 s između TMDB zahteva (~3 zahteva/s, TMDB dozvoljava ~40/s)

function pzfilm_backfill_state() {
    $state = get_option( 'pzfilm_backfill_state' );
    return wp_parse_args(
        is_array( $state ) ? $state : array(),
        array(
            'status'       => 'idle',   // idle | running | paused | done
            'mode'         => 'missing', // missing | all
            'run_started'  => 0,
            'last_batch'   => 0,
            'processed'    => 0,
            'errors'       => 0,
            'last_error'   => '',
            'finished_at'  => 0,
            'waiting_until'=> 0,
        )
    );
}

function pzfilm_backfill_save_state( $state ) {
    update_option( 'pzfilm_backfill_state', $state, false );
}

/** ID-jevi filmova koji još čekaju u ovom prolazu. */
function pzfilm_backfill_pending_ids( $limit, $state = null ) {
    global $wpdb;
    $state = $state ?: pzfilm_backfill_state();
    $since = 'all' === $state['mode'] ? (int) $state['run_started'] : 0;
    return array_map(
        'intval',
        $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = 'pz_backfill_done'
                 WHERE p.post_type = 'movie' AND p.post_status = 'publish'
                   AND ( d.meta_value IS NULL OR CAST(d.meta_value AS UNSIGNED) < %d )
                 ORDER BY p.ID ASC LIMIT %d",
                $since ? $since : 1,
                $limit
            )
        )
    );
}

function pzfilm_backfill_counts() {
    global $wpdb;
    $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='movie' AND post_status='publish'" );
    $state = pzfilm_backfill_state();
    $since = 'all' === $state['mode'] && $state['run_started'] ? (int) $state['run_started'] : 1;
    $done = (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} d ON d.post_id=p.ID AND d.meta_key='pz_backfill_done'
             WHERE p.post_type='movie' AND p.post_status='publish' AND CAST(d.meta_value AS UNSIGNED) >= %d",
            $since
        )
    );
    $errors = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key='pz_backfill_error'" );
    $with_rs = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key='pz_watch_providers' AND meta_value LIKE '%s:2:\"RS\"%'" );
    $trailers = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key='video_is_trailer' AND meta_value='1'" );
    return compact( 'total', 'done', 'errors', 'with_rs', 'trailers' );
}

function pzfilm_backfill_schedule_next( $delay = 5 ) {
    if ( ! function_exists( 'as_schedule_single_action' ) ) {
        return false;
    }
    // Samo akcije koje čekaju (pending). Ne as_has_scheduled_action(): ona broji i akciju koja se
    // upravo izvršava, pa se sledeći paket nikad ne bi zakazao.
    $pending = as_get_scheduled_actions(
        array(
            'hook'     => PZFILM_BACKFILL_HOOK,
            'group'    => PZFILM_BACKFILL_GROUP,
            'status'   => ActionScheduler_Store::STATUS_PENDING,
            'per_page' => 1,
        ),
        'ids'
    );
    if ( ! empty( $pending ) ) {
        return true;
    }
    as_schedule_single_action( time() + max( 1, (int) $delay ), PZFILM_BACKFILL_HOOK, array(), PZFILM_BACKFILL_GROUP );
    return true;
}

/** Jedan paket: do PZFILM_BACKFILL_BATCH filmova, pa zakazuje sledeći dok ima posla. */
function pzfilm_backfill_run_batch( $batch_size = PZFILM_BACKFILL_BATCH, $schedule_next = true ) {
    $state = pzfilm_backfill_state();
    if ( 'running' !== $state['status'] ) {
        return 0;
    }

    $ids = pzfilm_backfill_pending_ids( $batch_size, $state );
    if ( empty( $ids ) ) {
        $state['status'] = 'done';
        $state['finished_at'] = time();
        pzfilm_backfill_save_state( $state );
        delete_transient( 'pzfilm_movie_title_map' );
        return 0;
    }

    $done = 0;
    foreach ( $ids as $post_id ) {
        $res = pzfilm_movie_backfill_one( $post_id );
        if ( is_wp_error( $res ) && 'tmdb_rate_limited' === $res->get_error_code() ) {
            $wait = (int) ( $res->get_error_data()['retry_after'] ?? 30 ) + 5;
            $state['waiting_until'] = time() + $wait;
            $state['last_error'] = 'TMDB limit (429) - nastavak za ' . $wait . ' s';
            $state['last_batch'] = time();
            pzfilm_backfill_save_state( $state );
            if ( $schedule_next ) {
                pzfilm_backfill_schedule_next( $wait );
            }
            return $done;
        }
        if ( is_wp_error( $res ) ) {
            $state['errors']++;
            $state['last_error'] = '#' . $post_id . ': ' . $res->get_error_message();
        }
        $state['processed']++;
        $done++;
        usleep( PZFILM_BACKFILL_PAUSE_US );
    }

    $state['last_batch'] = time();
    $state['waiting_until'] = 0;
    pzfilm_backfill_save_state( $state );

    if ( $schedule_next ) {
        pzfilm_backfill_schedule_next( 3 );
    }
    return $done;
}
add_action( PZFILM_BACKFILL_HOOK, static function () {
    pzfilm_backfill_run_batch();
} );

function pzfilm_backfill_start( $mode = 'missing' ) {
    $state = pzfilm_backfill_state();
    $prev = $state['status'];
    $state['status'] = 'running';
    if ( 'all' === $mode || 'done' === $prev || 'idle' === $prev ) {
        $state['processed'] = 0;
        $state['errors'] = 0;
    }
    $state['mode'] = 'all' === $mode ? 'all' : 'missing';
    if ( 'all' === $mode ) {
        $state['run_started'] = time();
    }
    $state['last_error'] = '';
    $state['finished_at'] = 0;
    pzfilm_backfill_save_state( $state );
    pzfilm_backfill_schedule_next( 1 );
}

/* -------------------------------------------------------------------------
 * Admin stranica
 * ---------------------------------------------------------------------- */

add_action(
    'admin_menu',
    static function () {
        add_management_page( 'PZ SEO alati', 'PZ SEO alati', 'manage_options', 'pz-seo-tools', 'pzfilm_render_tools_page' );
    }
);

function pzfilm_tools_url( $args = array() ) {
    return add_query_arg( array_merge( array( 'page' => 'pz-seo-tools' ), $args ), admin_url( 'tools.php' ) );
}

add_action(
    'admin_post_pzfilm_tools',
    static function () {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Nemate dozvolu.' );
        }
        check_admin_referer( 'pzfilm_tools' );
        $do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
        $msg = '';

        switch ( $do ) {
            case 'backfill_start':
                pzfilm_backfill_start( 'missing' );
                $msg = 'Dopuna je pokrenuta (filmovi koji još nisu obrađeni).';
                break;
            case 'backfill_all':
                pzfilm_backfill_start( 'all' );
                $msg = 'Pokrenuto osvežavanje svih filmova.';
                break;
            case 'backfill_pause':
                $state = pzfilm_backfill_state();
                $state['status'] = 'paused';
                pzfilm_backfill_save_state( $state );
                if ( function_exists( 'as_unschedule_all_actions' ) ) {
                    as_unschedule_all_actions( PZFILM_BACKFILL_HOOK, array(), PZFILM_BACKFILL_GROUP );
                }
                $msg = 'Dopuna je pauzirana. "Pokreni / nastavi" nastavlja gde je stala.';
                break;
            case 'backfill_step':
                // Ručni korak (ako WP-Cron ne radi): jedan paket odmah, u ovom zahtevu.
                $state = pzfilm_backfill_state();
                if ( 'running' !== $state['status'] ) {
                    pzfilm_backfill_start( 'missing' );
                }
                $n = pzfilm_backfill_run_batch( 10, true );
                $msg = 'Ručni korak: obrađeno ' . $n . ' filmova.';
                break;
            case 'mentions':
                $ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
                delete_transient( 'pzfilm_movie_title_map' );
                $links = 0;
                foreach ( $ids as $pid ) {
                    $links += count( pzfilm_index_post_mentions( $pid ) );
                }
                $msg = sprintf( 'Indeks pominjanja: %d postova, %d veza post–film.', count( $ids ), $links );
                break;
            case 'sr_preview':
            case 'sr_import':
                $msg = pzfilm_tools_handle_sr_import( 'sr_import' === $do );
                break;
        }

        wp_safe_redirect( pzfilm_tools_url( array( 'pzmsg' => rawurlencode( $msg ) ) ) );
        exit;
    }
);

function pzfilm_render_tools_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $state = pzfilm_backfill_state();
    $c = pzfilm_backfill_counts();
    $as_ok = function_exists( 'as_schedule_single_action' );
    $msg = isset( $_GET['pzmsg'] ) ? sanitize_text_field( wp_unslash( $_GET['pzmsg'] ) ) : '';
    $fmt = static fn( $t ) => $t ? wp_date( 'd.m.Y. H:i:s', (int) $t ) : '–';
    $status_label = array( 'idle' => 'nije pokrenuta', 'running' => 'radi', 'paused' => 'pauzirana', 'done' => 'završena' );
    ?>
    <div class="wrap">
        <h1>PZ SEO alati</h1>
        <?php if ( $msg ) : ?><div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>

        <h2>1. Dopuna filmova sa TMDB-a</h2>
        <p>Preuzima originalni naslov, podatke o legalnoj dostupnosti (RS, HR, BA, ME, MK) i zvanični trejler. Radi u pozadini u paketima od <?php echo (int) PZFILM_BACKFILL_BATCH; ?> filmova, sa pauzom između zahteva; posle TMDB limita sam čeka i nastavlja. Ništa se ne briše.</p>
        <table class="widefat striped" style="max-width:720px">
            <tbody>
                <tr><th>Status</th><td><strong><?php echo esc_html( $status_label[ $state['status'] ] ?? $state['status'] ); ?></strong><?php echo 'all' === $state['mode'] ? ' (osvežavanje svih)' : ''; ?></td></tr>
                <tr><th>Obrađeno u ovom prolazu</th><td><?php echo esc_html( $c['done'] . ' / ' . $c['total'] ); ?></td></tr>
                <tr><th>Filmova sa podacima za Srbiju</th><td><?php echo (int) $c['with_rs']; ?></td></tr>
                <tr><th>Filmova sa pravim trejlerom</th><td><?php echo (int) $c['trailers']; ?></td></tr>
                <tr><th>Greške (bez TMDB ID-ja / nije nađen)</th><td><?php echo (int) $c['errors']; ?></td></tr>
                <tr><th>Poslednji paket</th><td><?php echo esc_html( $fmt( $state['last_batch'] ) ); ?></td></tr>
                <tr><th>Poslednja poruka</th><td><?php echo esc_html( $state['last_error'] ?: '–' ); ?></td></tr>
                <tr><th>Action Scheduler</th><td><?php echo $as_ok ? 'dostupan' : '<strong style="color:#b32d2e">nije dostupan</strong> – koristi „Ručni korak“'; ?></td></tr>
            </tbody>
        </table>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
            <?php wp_nonce_field( 'pzfilm_tools' ); ?>
            <input type="hidden" name="action" value="pzfilm_tools">
            <button class="button button-primary" name="do" value="backfill_start">Pokreni / nastavi</button>
            <button class="button" name="do" value="backfill_pause">Pauziraj</button>
            <button class="button" name="do" value="backfill_step">Ručni korak (10 filmova odmah)</button>
            <button class="button" name="do" value="backfill_all" onclick="return confirm('Ponovo osvežiti podatke za SVE filmove?')">Osveži sve ponovo</button>
        </form>
        <p class="description">Napredak u pozadini: Alati → Scheduled Actions, grupa <code>pzfilm</code>. Stranicu možeš osvežiti da vidiš brojeve.</p>

        <h2 style="margin-top:32px">2. „Ovaj film je na našim listama“</h2>
        <p>Pronalazi filmove pomenute u blog postovima (linkovi ka stranicama filmova i tačni naslovi). Novi i izmenjeni postovi se indeksiraju automatski pri čuvanju; ovo dugme ponovo indeksira sve postove.</p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'pzfilm_tools' ); ?>
            <input type="hidden" name="action" value="pzfilm_tools">
            <button class="button" name="do" value="mentions">Indeksiraj sve postove</button>
        </form>

        <h2 style="margin-top:32px">3. Uvoz srpskih tekstova za glumce (JSON)</h2>
        <p>Prvo „Pregled (dry-run)“: proverava fajl i prikazuje šta bi se upisalo, bez upisa. Zatim „Upiši“ za isti fajl. Glumci koji ne postoje na sajtu se preskaču (ne prave se novi postovi).</p>
        <form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'pzfilm_tools' ); ?>
            <input type="hidden" name="action" value="pzfilm_tools">
            <input type="file" name="sr_file" accept=".json,application/json">
            <button class="button" name="do" value="sr_preview">Pregled (dry-run)</button>
            <?php if ( get_transient( 'pzfilm_sr_upload_' . get_current_user_id() ) ) : ?>
                <button class="button button-primary" name="do" value="sr_import" onclick="return confirm('Upisati tekstove iz poslednjeg pregledanog fajla?')">Upiši poslednji pregledani fajl</button>
            <?php endif; ?>
        </form>
        <?php
        $report = get_transient( 'pzfilm_sr_report_' . get_current_user_id() );
        if ( is_array( $report ) ) {
            pzfilm_render_sr_report( $report );
        }
        ?>
    </div>
    <?php
}

/** Upload + validacija + (opciono) upis. Fajl se čuva u transient-u da "Upiši" koristi isti sadržaj. */
function pzfilm_tools_handle_sr_import( $write ) {
    if ( ! function_exists( 'pzfilm_sr_import' ) ) {
        return 'Uvoz nije dostupan.';
    }
    $uid = get_current_user_id();
    $json = '';
    if ( ! empty( $_FILES['sr_file']['tmp_name'] ) && is_uploaded_file( $_FILES['sr_file']['tmp_name'] ) ) {
        if ( (int) $_FILES['sr_file']['size'] > 3 * MB_IN_BYTES ) {
            return 'Fajl je veći od 3 MB.';
        }
        $json = (string) file_get_contents( $_FILES['sr_file']['tmp_name'] );
        set_transient( 'pzfilm_sr_upload_' . $uid, $json, HOUR_IN_SECONDS );
    } elseif ( $write ) {
        $json = (string) get_transient( 'pzfilm_sr_upload_' . $uid );
    }
    if ( '' === $json ) {
        return 'Nije izabran fajl.';
    }
    $data = json_decode( $json, true );
    if ( ! is_array( $data ) ) {
        return 'Fajl nije ispravan JSON.';
    }
    $report = pzfilm_sr_import( $data, ! $write );
    set_transient( 'pzfilm_sr_report_' . $uid, $report, HOUR_IN_SECONDS );
    if ( $write ) {
        delete_transient( 'pzfilm_sr_upload_' . $uid );
    }
    return sprintf(
        '%s: ukupno %d, ispravnih %d, sa greškom %d, nema na sajtu %d%s.',
        $write ? 'Upis završen' : 'Pregled (ništa nije upisano)',
        $report['total'],
        $report['valid'],
        $report['invalid'],
        $report['missing'],
        $write ? ', upisano ' . $report['written'] : ''
    );
}

function pzfilm_render_sr_report( $report ) {
    echo '<h3>Poslednji izveštaj (' . ( $report['dry_run'] ? 'dry-run' : 'upis' ) . ')</h3>';
    echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>#</th><th>TMDB ID</th><th>Ime (sr)</th><th>Na sajtu</th><th>Status</th><th>Napomena</th></tr></thead><tbody>';
    foreach ( $report['rows'] as $i => $r ) {
        printf(
            '<tr><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
            (int) $i + 1,
            esc_html( (string) $r['tmdb_id'] ),
            esc_html( (string) $r['name_sr'] ),
            $r['post_id'] ? '<a href="' . esc_url( get_permalink( $r['post_id'] ) ) . '" target="_blank">' . (int) $r['post_id'] . '</a>' : '–',
            esc_html( $r['status'] ),
            esc_html( implode( '; ', $r['messages'] ) )
        );
    }
    echo '</tbody></table>';
}

/* -------------------------------------------------------------------------
 * WP-CLI
 * ---------------------------------------------------------------------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
    /**
     * Alati za preporukazafilm.com.
     */
    class PZFILM_CLI {
        /**
         * Dopuna filmova sa TMDB-a (sinhrono, za lokalni rad).
         *
         * [--limit=<n>]
         * : Najviše filmova (podrazumevano svi koji čekaju).
         *
         * [--all]
         * : Ponovo obradi i već obrađene.
         *
         * @subcommand backfill-movies
         */
        public function backfill_movies( $args, $assoc ) {
            $limit = isset( $assoc['limit'] ) ? max( 1, (int) $assoc['limit'] ) : PHP_INT_MAX;
            pzfilm_backfill_start( isset( $assoc['all'] ) ? 'all' : 'missing' );
            if ( function_exists( 'as_unschedule_all_actions' ) ) {
                as_unschedule_all_actions( PZFILM_BACKFILL_HOOK, array(), PZFILM_BACKFILL_GROUP );
            }
            $total = 0;
            while ( $total < $limit ) {
                $n = pzfilm_backfill_run_batch( (int) min( PZFILM_BACKFILL_BATCH, $limit - $total ), false );
                $state = pzfilm_backfill_state();
                if ( $state['waiting_until'] > time() ) {
                    WP_CLI::log( 'TMDB limit, čekam ' . ( $state['waiting_until'] - time() ) . ' s...' );
                    sleep( max( 1, $state['waiting_until'] - time() ) );
                    continue;
                }
                if ( ! $n ) {
                    break;
                }
                $total += $n;
                WP_CLI::log( "Obrađeno: $total" );
            }
            $state = pzfilm_backfill_state();
            if ( 'running' === $state['status'] && $total >= $limit ) {
                $state['status'] = 'paused';
                pzfilm_backfill_save_state( $state );
            }
            $c = pzfilm_backfill_counts();
            WP_CLI::success( sprintf( 'Gotovo. Obrađeno %d / %d, sa podacima za RS: %d, pravih trejlera: %d, grešaka: %d.', $c['done'], $c['total'], $c['with_rs'], $c['trailers'], $c['errors'] ) );
        }

        /**
         * Ponovo indeksira pominjanja filmova u blog postovima.
         *
         * @subcommand index-mentions
         */
        public function index_mentions() {
            delete_transient( 'pzfilm_movie_title_map' );
            $ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids' ) );
            $rows = array();
            foreach ( $ids as $pid ) {
                $found = pzfilm_index_post_mentions( $pid );
                $rows[] = array(
                    'post'   => $pid,
                    'naslov' => mb_substr( get_the_title( $pid ), 0, 50 ),
                    'filmovi'=> implode( ', ', array_map( static fn( $m ) => get_the_title( $m ), $found ) ),
                );
            }
            WP_CLI\Utils\format_items( 'table', $rows, array( 'post', 'naslov', 'filmovi' ) );
        }

        /**
         * Uvoz srpskih tekstova za glumce iz JSON fajla. Podrazumevano dry-run.
         *
         * <file>
         * : Putanja do JSON fajla.
         *
         * [--yes]
         * : Stvarno upiši (bez ovoga samo provera).
         *
         * @subcommand import-sr
         */
        public function import_sr( $args, $assoc ) {
            $file = $args[0] ?? '';
            if ( ! is_readable( $file ) ) {
                WP_CLI::error( 'Ne mogu da pročitam fajl: ' . $file );
            }
            $data = json_decode( (string) file_get_contents( $file ), true );
            if ( ! is_array( $data ) ) {
                WP_CLI::error( 'Fajl nije ispravan JSON.' );
            }
            $dry = ! isset( $assoc['yes'] );
            $report = pzfilm_sr_import( $data, $dry );
            $rows = array();
            foreach ( $report['rows'] as $r ) {
                $rows[] = array(
                    'tmdb_id' => $r['tmdb_id'],
                    'ime'     => $r['name_sr'],
                    'post'    => $r['post_id'] ?: '-',
                    'status'  => $r['status'],
                    'napomena'=> implode( '; ', $r['messages'] ),
                );
            }
            WP_CLI\Utils\format_items( 'table', $rows, array( 'tmdb_id', 'ime', 'post', 'status', 'napomena' ) );
            WP_CLI::log( sprintf( 'Ukupno %d, ispravnih %d, sa greškom %d, nema na sajtu %d.', $report['total'], $report['valid'], $report['invalid'], $report['missing'] ) );
            if ( $dry ) {
                WP_CLI::warning( 'Dry-run: ništa nije upisano. Za upis dodaj --yes.' );
            } else {
                WP_CLI::success( 'Upisano: ' . $report['written'] );
            }
        }
    }
    WP_CLI::add_command( 'pz', 'PZFILM_CLI' );
}
