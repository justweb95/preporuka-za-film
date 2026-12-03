<?php
/**
 * Admin alati (Alati -> PZ SEO alati) + WP-CLI komande `wp pz ...`.
 *
 *  1. Dopuna filmova sa TMDB-a (originalni naslov, watch/providers, zvanični trejler) - paketno kroz
 *     Action Scheduler: pokreće se dugmetom, radi u pozadini, poštuje TMDB limit (pauza između
 *     zahteva + čekanje posle 429) i nastavlja tamo gde je stala.
 *  2. Indeks "Ovaj film je na našim listama" (post <-> film).
 *  3. Uvoz srpskih tekstova za glumce (JSON) sa dry-run pregledom pre upisa.
 *  4. „Gde gledati“: automatsko nedeljno osvežavanje (ponavljajuća Action Scheduler akcija).
 *  5. Keš glumaca v3: unapred popunjavanje za glumce iz data/glumci-top100-gsc.csv.
 *  6. v4.15: žanrovi filmova (do 3 + glavni) – paketno, sa pregledom i vraćanjem (movie-genres.php).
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
 * "Gde gledati" - automatsko nedeljno osvežavanje (Action Scheduler)
 *
 * Jednom nedeljno ponavljajuća akcija pokreće prolaz: filmovi čiji su podaci o dostupnosti stariji od
 * nedelju dana obrađuju se u paketima (isti poziv kao dopuna: pzfilm_movie_backfill_one), sa pauzom
 * između TMDB zahteva; posle 429 (ili zajedničkog cooldown-a u pzfilm_tmdb_get) prolaz čeka i nastavlja.
 * Ne radi dok traje ručna dopuna (da se TMDB ne opterećuje duplo).
 * pz_watch_checked_at se upisuje i kad film nema TMDB ID / nije nađen, da se takvi ne vrte u krug.
 * ---------------------------------------------------------------------- */

const PZFILM_WATCH_WEEKLY_HOOK = 'pzfilm_watch_weekly';
const PZFILM_WATCH_BATCH_HOOK = 'pzfilm_watch_refresh_batch';
const PZFILM_WATCH_BATCH = 25;
const PZFILM_WATCH_MAX_AGE = 6 * DAY_IN_SECONDS + 12 * HOUR_IN_SECONDS; // malo manje od nedelju dana

function pzfilm_watch_auto_enabled() {
    return '0' !== (string) get_option( 'pzfilm_watch_auto', '1' ); // podrazumevano uključeno
}

function pzfilm_watch_state() {
    $s = get_option( 'pzfilm_watch_state' );
    return wp_parse_args(
        is_array( $s ) ? $s : array(),
        array( 'pass_started' => 0, 'pass_finished' => 0, 'processed' => 0, 'errors' => 0, 'last_batch' => 0, 'last_msg' => '' )
    );
}

function pzfilm_watch_save_state( $s ) {
    update_option( 'pzfilm_watch_state', $s, false );
}

/** Filmovi kojima je provera dostupnosti starija od PZFILM_WATCH_MAX_AGE (ili nikad nije rađena). */
function pzfilm_watch_stale_ids( $limit ) {
    global $wpdb;
    return array_map(
        'intval',
        $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} c ON c.post_id = p.ID AND c.meta_key = 'pz_watch_checked_at'
                 WHERE p.post_type = 'movie' AND p.post_status = 'publish'
                   AND ( c.meta_value IS NULL OR CAST(c.meta_value AS UNSIGNED) < %d )
                 ORDER BY CAST(COALESCE(c.meta_value, '0') AS UNSIGNED) ASC, p.ID ASC LIMIT %d",
                time() - PZFILM_WATCH_MAX_AGE,
                $limit
            )
        )
    );
}

function pzfilm_watch_stale_count() {
    global $wpdb;
    return (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} c ON c.post_id = p.ID AND c.meta_key = 'pz_watch_checked_at'
             WHERE p.post_type = 'movie' AND p.post_status = 'publish'
               AND ( c.meta_value IS NULL OR CAST(c.meta_value AS UNSIGNED) < %d )",
            time() - PZFILM_WATCH_MAX_AGE
        )
    );
}

/** Zakazuje sledeći paket ako već nijedan ne čeka (isti obrazac kao pzfilm_backfill_schedule_next). */
function pzfilm_watch_schedule_batch( $delay ) {
    if ( ! function_exists( 'as_schedule_single_action' ) ) {
        return;
    }
    $pending = as_get_scheduled_actions(
        array( 'hook' => PZFILM_WATCH_BATCH_HOOK, 'group' => PZFILM_BACKFILL_GROUP, 'status' => ActionScheduler_Store::STATUS_PENDING, 'per_page' => 1 ),
        'ids'
    );
    if ( empty( $pending ) ) {
        as_schedule_single_action( time() + max( 1, (int) $delay ), PZFILM_WATCH_BATCH_HOOK, array(), PZFILM_BACKFILL_GROUP );
    }
}

/** Jedan paket. Vraća broj obrađenih filmova. */
function pzfilm_watch_run_batch( $batch_size = PZFILM_WATCH_BATCH, $schedule_next = true ) {
    $s = pzfilm_watch_state();

    // Ručna dopuna radi isti posao - ne dupliraj TMDB zahteve, probaj ponovo za 10 min.
    if ( 'running' === pzfilm_backfill_state()['status'] ) {
        $s['last_msg'] = 'Čeka da se završi ručna dopuna.';
        pzfilm_watch_save_state( $s );
        if ( $schedule_next ) {
            pzfilm_watch_schedule_batch( 10 * MINUTE_IN_SECONDS );
        }
        return 0;
    }

    $ids = pzfilm_watch_stale_ids( $batch_size );
    if ( empty( $ids ) ) {
        if ( $s['pass_started'] && $s['pass_finished'] < $s['pass_started'] ) {
            $s['pass_finished'] = time();
            $s['last_msg'] = 'Prolaz završen.';
            pzfilm_watch_save_state( $s );
        }
        return 0;
    }

    $done = 0;
    foreach ( $ids as $post_id ) {
        $res = pzfilm_movie_backfill_one( $post_id );
        if ( is_wp_error( $res ) && 'tmdb_rate_limited' === $res->get_error_code() ) {
            $wait = (int) ( $res->get_error_data()['retry_after'] ?? 30 ) + 5;
            $s['last_msg'] = 'TMDB limit (429) - nastavak za ' . $wait . ' s';
            $s['last_batch'] = time();
            pzfilm_watch_save_state( $s );
            if ( $schedule_next ) {
                pzfilm_watch_schedule_batch( $wait );
            }
            return $done;
        }
        if ( is_wp_error( $res ) ) {
            $s['errors']++;
        }
        update_post_meta( $post_id, 'pz_watch_checked_at', time() );
        $s['processed']++;
        $done++;
        usleep( PZFILM_BACKFILL_PAUSE_US );
    }

    $s['last_batch'] = time();
    $s['last_msg'] = '';
    pzfilm_watch_save_state( $s );
    if ( $schedule_next ) {
        pzfilm_watch_schedule_batch( 3 );
    }
    return $done;
}
add_action( PZFILM_WATCH_BATCH_HOOK, static function () {
    pzfilm_watch_run_batch();
} );

/** Početak nedeljnog prolaza (okida ga ponavljajuća akcija ili dugme "Pokreni sada"). */
function pzfilm_watch_start_pass() {
    $s = pzfilm_watch_state();
    $s['pass_started'] = time();
    $s['processed'] = 0;
    $s['errors'] = 0;
    $s['last_msg'] = '';
    pzfilm_watch_save_state( $s );
    pzfilm_watch_schedule_batch( 1 );
}
add_action( PZFILM_WATCH_WEEKLY_HOOK, 'pzfilm_watch_start_pass' );

/** Drži ponavljajuću akciju u skladu sa podešavanjem (jednom po zahtevu, jeftina provera). */
add_action(
    'action_scheduler_init',
    static function () {
        if ( ! function_exists( 'as_schedule_recurring_action' ) || get_transient( 'pzfilm_watch_sched_checked' ) ) {
            return;
        }
        set_transient( 'pzfilm_watch_sched_checked', 1, 12 * HOUR_IN_SECONDS );
        $scheduled = as_next_scheduled_action( PZFILM_WATCH_WEEKLY_HOOK, array(), PZFILM_BACKFILL_GROUP );
        if ( pzfilm_watch_auto_enabled() && ! $scheduled ) {
            // Prvi prolaz noću (03:30 po vremenu sajta), zatim na 7 dana.
            $first = ( new DateTimeImmutable( 'tomorrow 03:30', wp_timezone() ) )->getTimestamp();
            as_schedule_recurring_action( $first, WEEK_IN_SECONDS, PZFILM_WATCH_WEEKLY_HOOK, array(), PZFILM_BACKFILL_GROUP );
        } elseif ( ! pzfilm_watch_auto_enabled() && $scheduled ) {
            as_unschedule_all_actions( PZFILM_WATCH_WEEKLY_HOOK, array(), PZFILM_BACKFILL_GROUP );
            as_unschedule_all_actions( PZFILM_WATCH_BATCH_HOOK, array(), PZFILM_BACKFILL_GROUP );
        }
    }
);

/* -------------------------------------------------------------------------
 * Keš glumaca (v3) - unapred popunjavanje za glumce iz data/glumci-top100-gsc.csv
 *
 * Dugme pravi red čekanja (tmdb_id iz CSV-a, redom po rangu) i Action Scheduler ga obrađuje u
 * paketima od PZFILM_PREWARM_BATCH glumaca (2 TMDB zahteva po glumcu, pauza između). Glumci koji već
 * imaju svež v3 keš se preskaču; glumci koji ne postoje na sajtu se preskaču (ne prave se novi postovi).
 * ---------------------------------------------------------------------- */

const PZFILM_PREWARM_HOOK = 'pzfilm_person_prewarm_batch';
const PZFILM_PREWARM_BATCH = 10;
const PZFILM_PREWARM_CSV = 'data/glumci-top100-gsc.csv';

/** tmdb_id-jevi iz CSV-a (kolona tmdb_id, ili broj na kraju /glumac/ime-123/ URL-a), redom. */
function pzfilm_prewarm_csv_ids( $file = null ) {
    $file = $file ?: get_template_directory() . '/' . PZFILM_PREWARM_CSV;
    if ( ! is_readable( $file ) ) {
        return new WP_Error( 'no_csv', 'Nema fajla ' . PZFILM_PREWARM_CSV . ' u temi.' );
    }
    $fh = fopen( $file, 'r' );
    $head = array_map( static fn( $h ) => strtolower( trim( (string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF" ) ), (array) fgetcsv( $fh ) );
    $col_id = array_search( 'tmdb_id', $head, true );
    $col_url = array_search( 'url', $head, true );
    $ids = array();
    while ( ( $row = fgetcsv( $fh ) ) !== false ) {
        $id = false !== $col_id ? absint( $row[ $col_id ] ?? 0 ) : 0;
        if ( ! $id && false !== $col_url && preg_match( '~-(\d+)/?$~', (string) ( $row[ $col_url ] ?? '' ), $m ) ) {
            $id = absint( $m[1] );
        }
        if ( $id && ! in_array( $id, $ids, true ) ) {
            $ids[] = $id;
        }
    }
    fclose( $fh );
    return $ids;
}

function pzfilm_prewarm_state() {
    $s = get_option( 'pzfilm_prewarm_state' );
    return wp_parse_args(
        is_array( $s ) ? $s : array(),
        array( 'status' => 'idle', 'queue' => array(), 'total' => 0, 'warmed' => 0, 'fresh' => 0, 'missing' => 0, 'errors' => 0, 'last_msg' => '', 'started' => 0, 'finished' => 0, 'force' => false )
    );
}

function pzfilm_prewarm_save_state( $s ) {
    update_option( 'pzfilm_prewarm_state', $s, false );
}

function pzfilm_prewarm_schedule( $delay ) {
    if ( ! function_exists( 'as_schedule_single_action' ) ) {
        return;
    }
    $pending = as_get_scheduled_actions(
        array( 'hook' => PZFILM_PREWARM_HOOK, 'group' => PZFILM_BACKFILL_GROUP, 'status' => ActionScheduler_Store::STATUS_PENDING, 'per_page' => 1 ),
        'ids'
    );
    if ( empty( $pending ) ) {
        as_schedule_single_action( time() + max( 1, (int) $delay ), PZFILM_PREWARM_HOOK, array(), PZFILM_BACKFILL_GROUP );
    }
}

/** Pokreće popunjavanje. $force = true osvežava i glumce koji već imaju svež keš. */
function pzfilm_prewarm_start( $force = false ) {
    $ids = pzfilm_prewarm_csv_ids();
    if ( is_wp_error( $ids ) ) {
        return $ids->get_error_message();
    }
    pzfilm_prewarm_save_state(
        array_merge(
            pzfilm_prewarm_state(),
            array( 'status' => 'running', 'queue' => $ids, 'total' => count( $ids ), 'warmed' => 0, 'fresh' => 0, 'missing' => 0, 'errors' => 0, 'last_msg' => '', 'started' => time(), 'finished' => 0, 'force' => (bool) $force )
        )
    );
    pzfilm_prewarm_schedule( 1 );
    return sprintf( 'Popunjavanje keša pokrenuto za %d glumaca iz CSV-a%s.', count( $ids ), $force ? ' (i oni sa svežim kešom)' : '' );
}

function pzfilm_prewarm_post_id( $tmdb_id ) {
    global $wpdb;
    return (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID=pm.post_id AND p.post_type='pz_person' AND p.post_status='publish'
             WHERE pm.meta_key='tmdb_person_id' AND pm.meta_value=%s ORDER BY pm.post_id ASC LIMIT 1",
            (string) $tmdb_id
        )
    );
}

function pzfilm_prewarm_run_batch( $batch_size = PZFILM_PREWARM_BATCH, $schedule_next = true ) {
    $s = pzfilm_prewarm_state();
    if ( 'running' !== $s['status'] ) {
        return 0;
    }
    $done = 0;
    while ( $done < $batch_size && ! empty( $s['queue'] ) ) {
        $tmdb_id = (int) $s['queue'][0];
        $post_id = pzfilm_prewarm_post_id( $tmdb_id );
        if ( ! $post_id ) {
            $s['missing']++;
            array_shift( $s['queue'] );
            continue;
        }
        $cache = get_post_meta( $post_id, 'tmdb_person_cache', true );
        $fresh = is_array( $cache ) && (int) ( $cache['v'] ?? 0 ) >= PZFILM_PERSON_CACHE_VERSION
            && ( time() - absint( $cache['updated_at'] ?? 0 ) ) < PZFILM_PERSON_TTL;
        if ( $fresh && empty( $s['force'] ) ) {
            $s['fresh']++;
            array_shift( $s['queue'] );
            continue;
        }
        $res = pzfilm_person_refresh_cache( $post_id );
        if ( is_wp_error( $res ) && 'tmdb_rate_limited' === $res->get_error_code() ) {
            $wait = (int) ( $res->get_error_data()['retry_after'] ?? 30 ) + 5;
            $s['last_msg'] = 'TMDB limit (429) - nastavak za ' . $wait . ' s';
            pzfilm_prewarm_save_state( $s ); // glumac ostaje prvi u redu
            if ( $schedule_next ) {
                pzfilm_prewarm_schedule( $wait );
            }
            return $done;
        }
        if ( is_wp_error( $res ) ) {
            $s['errors']++;
            $s['last_msg'] = 'TMDB ' . $tmdb_id . ': ' . $res->get_error_message();
        } else {
            $s['warmed']++;
            delete_post_meta( $post_id, 'tmdb_person_rate_limited_until' );
        }
        array_shift( $s['queue'] );
        $done++;
        usleep( 2 * PZFILM_BACKFILL_PAUSE_US ); // 2 zahteva po glumcu
    }
    if ( empty( $s['queue'] ) ) {
        $s['status'] = 'done';
        $s['finished'] = time();
    }
    pzfilm_prewarm_save_state( $s );
    if ( $schedule_next && 'running' === $s['status'] ) {
        pzfilm_prewarm_schedule( 3 );
    }
    return $done;
}
add_action( PZFILM_PREWARM_HOOK, static function () {
    pzfilm_prewarm_run_batch();
} );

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
            case 'watch_auto_on':
            case 'watch_auto_off':
                update_option( 'pzfilm_watch_auto', 'watch_auto_on' === $do ? '1' : '0', false );
                delete_transient( 'pzfilm_watch_sched_checked' ); // primeni odmah pri sledećem zahtevu
                $msg = 'watch_auto_on' === $do ? 'Nedeljno osvežavanje „Gde gledati“ je uključeno.' : 'Nedeljno osvežavanje „Gde gledati“ je isključeno.';
                break;
            case 'watch_now':
                pzfilm_watch_start_pass();
                $msg = 'Pokrenut prolaz osvežavanja „Gde gledati“ (filmovi stariji od 7 dana).';
                break;
            case 'prewarm_start':
            case 'prewarm_force':
                $msg = pzfilm_prewarm_start( 'prewarm_force' === $do );
                break;
            case 'prewarm_stop':
                $ps = pzfilm_prewarm_state();
                $ps['status'] = 'paused';
                pzfilm_prewarm_save_state( $ps );
                if ( function_exists( 'as_unschedule_all_actions' ) ) {
                    as_unschedule_all_actions( PZFILM_PREWARM_HOOK, array(), PZFILM_BACKFILL_GROUP );
                }
                $msg = 'Popunjavanje keša je zaustavljeno.';
                break;
            case 'prewarm_step':
                $ps = pzfilm_prewarm_state();
                if ( 'running' !== $ps['status'] ) {
                    $ps['status'] = 'running';
                    pzfilm_prewarm_save_state( $ps );
                }
                $n = pzfilm_prewarm_run_batch( 5, true );
                $msg = 'Ručni korak: osveženo ' . $n . ' glumaca.';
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
            case 'genres_preview': // v4.15: žanrovi filmova
            case 'genres_write':
                $n = isset( $_POST['genres_n'] ) ? (int) $_POST['genres_n'] : 10;
                $n = in_array( $n, array( 10, 50, 100 ), true ) ? $n : 10;
                if ( function_exists( 'set_time_limit' ) ) {
                    @set_time_limit( 300 );
                }
                $res = pzfilm_genres_run( $n, 'genres_write' === $do );
                set_transient( 'pzfilm_genres_report_' . get_current_user_id(), $res + array( 'write' => 'genres_write' === $do ), HOUR_IN_SECONDS );
                $msg = ( 'genres_write' === $do ? 'Upisano: ' . count( $res['ids'] ) . ' filmova.' : 'Pregled ' . count( $res['rows'] ) . ' filmova (ništa nije upisano).' ) . ( $res['stopped'] ? ' ' . $res['stopped'] : '' );
                break;
            case 'genres_auto_start':
                pzfilm_genres_auto_start();
                $msg = 'Automatski prelaz žanrova je pokrenut – ostavi ovu stranicu otvorenu dok ne piše „Završeno“.';
                break;
            case 'genres_auto_stop':
                pzfilm_genres_auto_stop();
                $msg = 'Automatski prelaz žanrova je pauziran. „Pokreni automatski“ nastavlja gde je stao.';
                break;
            case 'genres_auto_step':
                $gs = pzfilm_genres_auto_state();
                if ( 'running' !== $gs['status'] ) {
                    pzfilm_genres_auto_start();
                }
                $msg = 'Ručni korak: obrađeno ' . pzfilm_genres_auto_batch( true ) . ' filmova.';
                break;
            case 'genres_undo_all':
                $msg = 'Vraćeno na staro stanje: ' . pzfilm_genres_rollback_all() . ' filmova (svi koje je alat menjao).';
                delete_transient( 'pzfilm_genres_report_' . get_current_user_id() );
                break;
            case 'genres_undo':
                $msg = 'Vraćeno na staro stanje: ' . pzfilm_genres_rollback() . ' filmova (poslednji paket).';
                delete_transient( 'pzfilm_genres_report_' . get_current_user_id() );
                break;
            case 'tv_preview': // v4.14 (kampanja): uvoz TV termina
            case 'tv_import':
                $msg = pzfilm_tools_handle_tv_import( 'tv_import' === $do );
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

        <?php
        $ws = pzfilm_watch_state();
        $wnext = function_exists( 'as_next_scheduled_action' ) ? as_next_scheduled_action( PZFILM_WATCH_WEEKLY_HOOK, array(), PZFILM_BACKFILL_GROUP ) : false;
        ?>
        <h3 style="margin-top:24px">„Gde gledati“ – automatsko nedeljno osvežavanje</h3>
        <p>Jednom nedeljno (noću) ponovo proverava dostupnost za filmove čiji su podaci stariji od 7 dana. Isti TMDB poziv i ista pauza kao dopuna; posle TMDB limita čeka i nastavlja. Ne radi dok traje ručna dopuna.</p>
        <table class="widefat striped" style="max-width:720px">
            <tbody>
                <tr><th>Status</th><td><strong><?php echo pzfilm_watch_auto_enabled() ? 'uključeno' : 'isključeno'; ?></strong></td></tr>
                <tr><th>Sledeći prolaz</th><td><?php echo esc_html( is_int( $wnext ) ? $fmt( $wnext ) : ( true === $wnext ? 'u toku' : '–' ) ); ?></td></tr>
                <tr><th>Filmova sa podacima starijim od 7 dana</th><td><?php echo (int) pzfilm_watch_stale_count(); ?></td></tr>
                <tr><th>Poslednji prolaz</th><td><?php echo esc_html( $fmt( $ws['pass_started'] ) . ( $ws['pass_finished'] >= $ws['pass_started'] && $ws['pass_started'] ? ' → završen ' . $fmt( $ws['pass_finished'] ) : '' ) ); ?>; obrađeno <?php echo (int) $ws['processed']; ?>, grešaka <?php echo (int) $ws['errors']; ?></td></tr>
                <tr><th>Poslednja poruka</th><td><?php echo esc_html( $ws['last_msg'] ?: '–' ); ?></td></tr>
            </tbody>
        </table>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
            <?php wp_nonce_field( 'pzfilm_tools' ); ?>
            <input type="hidden" name="action" value="pzfilm_tools">
            <?php if ( pzfilm_watch_auto_enabled() ) : ?>
                <button class="button" name="do" value="watch_auto_off">Isključi</button>
            <?php else : ?>
                <button class="button button-primary" name="do" value="watch_auto_on">Uključi</button>
            <?php endif; ?>
            <button class="button" name="do" value="watch_now">Pokreni prolaz sada</button>
        </form>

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
        <?php
        $ps = pzfilm_prewarm_state();
        $csv_ids = pzfilm_prewarm_csv_ids();
        $ps_label = array( 'idle' => 'nije pokrenuto', 'running' => 'radi', 'paused' => 'zaustavljeno', 'done' => 'završeno' );
        ?>
        <h2 style="margin-top:32px">4. Keš glumaca (v3) – unapred za top glumce</h2>
        <p>Unapred povlači TMDB podatke (detalji + filmografija) za glumce iz <code><?php echo esc_html( PZFILM_PREWARM_CSV ); ?></code> (<?php echo is_wp_error( $csv_ids ) ? '<strong style="color:#b32d2e">' . esc_html( $csv_ids->get_error_message() ) . '</strong>' : (int) count( $csv_ids ) . ' glumaca'; ?>), da prva poseta ne čeka TMDB. Glumci sa svežim kešom (do 30 dana) i oni kojih nema na sajtu se preskaču. Radi u pozadini, <?php echo (int) PZFILM_PREWARM_BATCH; ?> glumaca po paketu.</p>
        <table class="widefat striped" style="max-width:720px">
            <tbody>
                <tr><th>Status</th><td><strong><?php echo esc_html( $ps_label[ $ps['status'] ] ?? $ps['status'] ); ?></strong></td></tr>
                <tr><th>Napredak</th><td><?php echo esc_html( sprintf( '%d / %d (osveženo %d, već sveže %d, nema na sajtu %d, grešaka %d)', $ps['total'] - count( $ps['queue'] ), $ps['total'], $ps['warmed'], $ps['fresh'], $ps['missing'], $ps['errors'] ) ); ?></td></tr>
                <tr><th>Pokrenuto / završeno</th><td><?php echo esc_html( $fmt( $ps['started'] ) . ' / ' . $fmt( $ps['finished'] ) ); ?></td></tr>
                <tr><th>Poslednja poruka</th><td><?php echo esc_html( $ps['last_msg'] ?: '–' ); ?></td></tr>
            </tbody>
        </table>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
            <?php wp_nonce_field( 'pzfilm_tools' ); ?>
            <input type="hidden" name="action" value="pzfilm_tools">
            <button class="button button-primary" name="do" value="prewarm_start">Popuni keš za glumce iz CSV-a</button>
            <button class="button" name="do" value="prewarm_step">Ručni korak (5 glumaca odmah)</button>
            <button class="button" name="do" value="prewarm_stop">Zaustavi</button>
            <button class="button" name="do" value="prewarm_force" onclick="return confirm('Ponovo povući podatke i za glumce koji već imaju svež keš?')">Osveži sve iz CSV-a</button>
        </form>

        <?php // v4.14 (kampanja): uvoz TV termina ?>
        <h2 style="margin-top:32px">5. Uvoz TV termina (JSON ili CSV)</h2>
        <p>Upisuje polja „TV premijera“ na filmovima (kanal, termini, link, opis, plaćeno), po TMDb ID-ju. Termini filma se zamenjuju celom listom iz fajla. Filmovi kojih nema na sajtu se preskaču – dodaj ih kroz Filmovi → Dodaj sa TMDb-a, pa ponovi uvoz. Prvo „Pregled (dry-run)“, pa „Upiši“.</p>
        <p class="description">JSON: <code>{"filmovi": [{"tmdb_id": 7131, "kanal": "Viasat Kino", "termini": [{"datum": "2026-12-25 21:00", "premijera": true}], "link": "", "opis": "", "placeno": true}]}</code>.
            CSV: zaglavlje <code>tmdb_id,kanal,termini,link,opis,placeno</code>, termini u jednoj ćeliji <code>2026-12-25 21:00 premijera; 2026-12-28 23:40</code>, placeno <code>da</code>/<code>ne</code>. Vreme je beogradsko.</p>
        <form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'pzfilm_tools' ); ?>
            <input type="hidden" name="action" value="pzfilm_tools">
            <input type="file" name="tv_file" accept=".json,.csv,application/json,text/csv">
            <button class="button" name="do" value="tv_preview">Pregled (dry-run)</button>
            <?php if ( get_transient( 'pzfilm_tv_upload_' . get_current_user_id() ) ) : ?>
                <button class="button button-primary" name="do" value="tv_import" onclick="return confirm('Upisati TV termine iz poslednjeg pregledanog fajla?')">Upiši poslednji pregledani fajl</button>
            <?php endif; ?>
        </form>
        <?php
        $tv_report = get_transient( 'pzfilm_tv_report_' . get_current_user_id() );
        if ( is_array( $tv_report ) ) {
            pzfilm_render_tv_report( $tv_report );
        }
        $gc = pzfilm_genres_counts();
        $last = (array) get_option( 'pzfilm_genres_last_batch', array() );
        ?>

        <?php // v4.15: žanrovi filmova ?>
        <h2 style="margin-top:32px">6. Žanrovi filmova (do 3 + glavni)</h2>
        <p>Za svaki film povlači sve žanrove sa TMDB-a i upisuje do 3 kategorije. Glavni žanr (breadcrumb, oznaka, igre): Crtani/Dokumentarni uvek; ako je prvi TMDB žanr Ljubavni, Drama ili Porodični, a film ima i Horor, Naučnu fantastiku, Akcioni, Vestern, Triler ili Krimi – taj; inače prvi TMDB žanr. Žuti redovi = menja se glavni žanr. Ide redom po ID-ju, samo filmovi koji još nisu obrađeni. Stare kategorije se čuvaju – „Vrati poslednji paket“ ih vraća.</p>
        <p>Obrađeno <strong><?php echo (int) $gc['done']; ?></strong> od <?php echo (int) $gc['total']; ?>, čeka <strong><?php echo (int) $gc['pending']; ?></strong>.<?php echo $last ? ' Poslednji upisani paket: ' . count( $last ) . ' filmova.' : ''; ?></p>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'pzfilm_tools' ); ?>
            <input type="hidden" name="action" value="pzfilm_tools">
            <select name="genres_n"><option value="10">10 filmova</option><option value="50">50 filmova</option><option value="100">100 filmova</option></select>
            <button class="button" name="do" value="genres_preview">Pregled (dry-run)</button>
            <button class="button button-primary" name="do" value="genres_write" onclick="return confirm('Upisati žanrove za sledeći paket filmova?')">Upiši paket</button>
            <?php if ( $last ) : ?>
                <button class="button" name="do" value="genres_undo" onclick="return confirm('Vratiti stare kategorije za poslednji paket?')">Vrati poslednji paket</button>
            <?php endif; ?>
        </form>
        <?php
        $ga = pzfilm_genres_auto_state();
        $ga_label = array( 'idle' => 'nije pokrenut', 'running' => 'radi', 'paused' => 'pauziran', 'done' => 'završen' );
        $g_log = (array) get_option( 'pzfilm_genres_log', array() );
        ?>
        <h3 style="margin-top:20px">Automatski (u pozadini)</h3>
        <p>Obrađuje sve preostale filmove sam, po <?php echo (int) PZFILM_GENRES_AJAX_BATCH; ?> u jednom zahtevu, jedan za drugim, <strong>dok je ova stranica otvorena</strong> (posle TMDB limita čeka minut). Ako se stranica zatvori, posao staje i nastavlja se kad se ponovo otvori (status ostaje „radi“).</p>
        <p id="pz-genres-live" style="font-size:14px;font-weight:600"></p>
        <table class="widefat striped" style="max-width:720px">
            <tbody>
                <tr><th>Status</th><td><strong><?php echo esc_html( $ga_label[ $ga['status'] ] ?? $ga['status'] ); ?></strong><?php echo 'running' === $ga['status'] && ! $as_ok ? ' – Action Scheduler nije dostupan, koristi „Ručni korak“' : ''; ?></td></tr>
                <tr><th>Obrađeno u ovom prolazu</th><td><?php echo (int) $ga['processed']; ?> (čeka još <?php echo (int) $gc['pending']; ?>)</td></tr>
                <tr><th>Promena glavnog žanra</th><td><?php echo count( array_filter( $g_log, static fn( $r ) => 0 === strpos( $r['status'], 'GLAVNI' ) ) ); ?> (lista ispod)</td></tr>
                <tr><th>Greške</th><td><?php echo (int) $ga['errors']; ?><?php echo $ga['last_error'] ? ' – ' . esc_html( $ga['last_error'] ) : ''; ?></td></tr>
                <tr><th>Poslednji paket</th><td><?php echo esc_html( $fmt( $ga['last_batch'] ) ); ?><?php echo $ga['finished'] ? ' · završeno ' . esc_html( $fmt( $ga['finished'] ) ) : ''; ?></td></tr>
            </tbody>
        </table>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:8px">
            <?php wp_nonce_field( 'pzfilm_tools' ); ?>
            <input type="hidden" name="action" value="pzfilm_tools">
            <?php if ( 'running' === $ga['status'] ) : ?>
                <button class="button" name="do" value="genres_auto_stop">Pauziraj</button>
            <?php else : ?>
                <button class="button button-primary" name="do" value="genres_auto_start" onclick="return confirm('Pokrenuti automatski prelaz žanrova za sve preostale filmove?')">Pokreni automatski</button>
            <?php endif; ?>
            <button class="button" name="do" value="genres_auto_step">Ručni korak (<?php echo (int) PZFILM_GENRES_AUTO_BATCH; ?> filmova odmah)</button>
            <button class="button" name="do" value="genres_undo_all" onclick="return confirm('Vratiti stare kategorije za SVE filmove koje je alat menjao?')">Vrati sve</button>
        </form>
        <script>
        (function () {
            var running = <?php echo 'running' === $ga['status'] ? 'true' : 'false'; ?>;
            var out = document.getElementById('pz-genres-live');
            if (!running || !out) { return; }
            var body = new URLSearchParams({ action: 'pzfilm_genres_step', _ajax_nonce: '<?php echo esc_js( wp_create_nonce( 'pzfilm_genres_step' ) ); ?>' });
            var fails = 0;
            function step() {
                fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body: body })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        if (!j || !j.success) { throw new Error('odgovor'); }
                        var d = j.data; fails = 0;
                        out.textContent = 'Radi: obrađeno ' + d.done + ' od ' + d.total + ', čeka ' + d.pending + ' · promena glavnog žanra ' + d.changed + ' · grešaka ' + d.errors + (d.error ? ' (' + d.error + ')' : '');
                        if (d.status !== 'running') {
                            out.textContent = (d.status === 'done' ? 'Završeno: ' : 'Zaustavljeno: ') + d.done + ' od ' + d.total + '. Osveži stranicu za listu promena.';
                            return;
                        }
                        setTimeout(step, d.wait ? d.wait * 1000 : 500);
                    })
                    .catch(function () {
                        fails++;
                        out.textContent = 'Zahtev nije uspeo (' + fails + '), pokušavam ponovo za 20 s...';
                        setTimeout(step, 20000);
                    });
            }
            out.textContent = 'Pokrećem...';
            step();
        })();
        </script>
        <?php if ( $g_log ) : ?>
            <details style="margin-top:12px;max-width:1100px"<?php echo count( $g_log ) <= 50 ? ' open' : ''; ?>>
                <summary>Promene glavnog žanra i greške iz automatskog prelaza (<?php echo count( $g_log ); ?>)</summary>
                <table class="widefat striped" style="margin-top:8px">
                    <thead><tr><th>ID</th><th>Film</th><th>Sada</th><th>TMDB</th><th>Novo</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ( array_reverse( $g_log ) as $r ) : ?>
                        <tr><td><a href="<?php echo esc_url( get_permalink( $r['post_id'] ) ); ?>" target="_blank"><?php echo (int) $r['post_id']; ?></a></td><td><?php echo esc_html( $r['title'] ); ?></td><td><?php echo esc_html( $r['before'] ); ?></td><td><?php echo esc_html( $r['tmdb'] ); ?></td><td><strong><?php echo esc_html( $r['after'] ); ?></strong></td><td><?php echo esc_html( $r['status'] ); ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </details>
        <?php endif; ?>
        <?php
        $g_report = get_transient( 'pzfilm_genres_report_' . get_current_user_id() );
        if ( is_array( $g_report ) && ! empty( $g_report['rows'] ) ) :
            ?>
            <table class="widefat striped" style="margin-top:12px;max-width:1100px">
                <thead><tr><th>ID</th><th>Film</th><th>Sada</th><th>TMDB</th><th>Novo (glavni prvi)</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ( $g_report['rows'] as $r ) : ?>
                    <tr<?php echo 0 === strpos( $r['status'], 'GLAVNI' ) ? ' style="background:#fff8e5"' : ''; ?>>
                        <td><a href="<?php echo esc_url( get_permalink( $r['post_id'] ) ); ?>" target="_blank"><?php echo (int) $r['post_id']; ?></a></td>
                        <td><?php echo esc_html( $r['title'] ); ?></td>
                        <td><?php echo esc_html( $r['before'] ); ?></td>
                        <td><?php echo esc_html( $r['tmdb'] ); ?></td>
                        <td><strong><?php echo esc_html( $r['after'] ); ?></strong></td>
                        <td><?php echo esc_html( $r['status'] ); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}

/** v4.14 (kampanja): JSON ili CSV → pzfilm_tv_import(). Sadržaj fajla se čuva u transient-u da "Upiši" koristi isti fajl. */
function pzfilm_tools_tv_decode( $text ) {
    $text = (string) $text;
    $data = json_decode( $text, true );
    if ( is_array( $data ) ) {
        return $data;
    }
    $rows = pzfilm_tv_parse_csv( $text );
    return ( $rows && isset( $rows[0]['tmdb_id'] ) ) ? $rows : null;
}

function pzfilm_tools_handle_tv_import( $write ) {
    if ( ! function_exists( 'pzfilm_tv_import' ) ) {
        return 'Uvoz nije dostupan.';
    }
    $uid  = get_current_user_id();
    $text = '';
    if ( ! empty( $_FILES['tv_file']['tmp_name'] ) && is_uploaded_file( $_FILES['tv_file']['tmp_name'] ) ) {
        if ( (int) $_FILES['tv_file']['size'] > MB_IN_BYTES ) {
            return 'Fajl je veći od 1 MB.';
        }
        $text = (string) file_get_contents( $_FILES['tv_file']['tmp_name'] );
        set_transient( 'pzfilm_tv_upload_' . $uid, $text, HOUR_IN_SECONDS );
    } elseif ( $write ) {
        $text = (string) get_transient( 'pzfilm_tv_upload_' . $uid );
    }
    if ( '' === $text ) {
        return 'Nije izabran fajl.';
    }
    $data = pzfilm_tools_tv_decode( $text );
    if ( ! is_array( $data ) ) {
        return 'Fajl nije ispravan JSON ni CSV (zaglavlje tmdb_id,kanal,termini,link,opis,placeno).';
    }
    $report = pzfilm_tv_import( $data, ! $write );
    set_transient( 'pzfilm_tv_report_' . $uid, $report, HOUR_IN_SECONDS );
    if ( $write ) {
        delete_transient( 'pzfilm_tv_upload_' . $uid );
    }
    return sprintf(
        'TV termini – %s: ukupno %d, ispravnih %d, sa greškom %d, nema na sajtu %d%s.',
        $write ? 'upis završen' : 'pregled (ništa nije upisano)',
        $report['total'],
        $report['valid'],
        $report['invalid'],
        $report['missing'],
        $write ? ', upisano ' . $report['written'] : ''
    );
}

function pzfilm_render_tv_report( $report ) {
    echo '<h3>Poslednji izveštaj uvoza TV termina (' . ( $report['dry_run'] ? 'dry-run' : 'upis' ) . ')</h3>';
    echo '<table class="widefat striped" style="max-width:1100px"><thead><tr><th>#</th><th>TMDb ID</th><th>Film</th><th>Na sajtu</th><th>Status</th><th>Termini / napomena</th></tr></thead><tbody>';
    foreach ( $report['rows'] as $i => $r ) {
        printf(
            '<tr><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
            (int) $i + 1,
            esc_html( (string) $r['tmdb_id'] ),
            esc_html( (string) $r['title'] ),
            $r['post_id'] ? '<a href="' . esc_url( get_edit_post_link( $r['post_id'] ) ) . '" target="_blank">' . (int) $r['post_id'] . '</a>' : '–',
            esc_html( $r['status'] ),
            esc_html( implode( '; ', $r['messages'] ) )
        );
    }
    echo '</tbody></table>';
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

    /**
     * v4.15: žanrovi filmova (do 3 + glavni). Podrazumevano dry-run.
     *
     * [--limit=<n>]
     * : Koliko sledećih neobrađenih filmova (podrazumevano 10, najviše 500).
     *
     * [--yes]
     * : Stvarno upiši.
     *
     * [--undo]
     * : Vrati poslednji upisani paket.
     *
     * [--undo-all]
     * : Vrati sve filmove koje je ovaj alat menjao.
     */
    WP_CLI::add_command(
        'pz genres',
        static function ( $args, $assoc ) {
            if ( isset( $assoc['undo-all'] ) ) {
                WP_CLI::success( 'Vraćeno: ' . pzfilm_genres_rollback_all() );
                return;
            }
            if ( isset( $assoc['undo'] ) ) {
                WP_CLI::success( 'Vraćeno: ' . pzfilm_genres_rollback() );
                return;
            }
            $write = isset( $assoc['yes'] );
            $res = pzfilm_genres_run( (int) ( $assoc['limit'] ?? 10 ), $write );
            WP_CLI\Utils\format_items( 'table', $res['rows'], array( 'post_id', 'title', 'before', 'tmdb', 'after', 'status' ) );
            if ( $res['stopped'] ) {
                WP_CLI::warning( $res['stopped'] );
            }
            $c = pzfilm_genres_counts();
            WP_CLI::log( sprintf( 'Obrađeno %d / %d, čeka %d.', $c['done'], $c['total'], $c['pending'] ) );
            $write ? WP_CLI::success( 'Upisano: ' . count( $res['ids'] ) ) : WP_CLI::warning( 'Dry-run: ništa nije upisano. Za upis dodaj --yes.' );
        }
    );

    /**
     * v4.14 (kampanja): uvoz TV termina iz JSON ili CSV fajla (isti format kao PZ SEO alati → 5).
     *
     * <file>
     * : Putanja do .json ili .csv fajla.
     *
     * [--yes]
     * : Stvarno upiši (bez ovoga samo provera).
     */
    WP_CLI::add_command(
        'pz import-tv',
        static function ( $args, $assoc ) {
            $file = $args[0] ?? '';
            if ( ! is_readable( $file ) ) {
                WP_CLI::error( 'Ne mogu da pročitam fajl: ' . $file );
            }
            $data = pzfilm_tools_tv_decode( (string) file_get_contents( $file ) );
            if ( ! is_array( $data ) ) {
                WP_CLI::error( 'Fajl nije ispravan JSON ni CSV.' );
            }
            $dry    = ! isset( $assoc['yes'] );
            $report = pzfilm_tv_import( $data, $dry );
            $rows   = array();
            foreach ( $report['rows'] as $r ) {
                $rows[] = array( 'tmdb_id' => $r['tmdb_id'], 'film' => $r['title'], 'post' => $r['post_id'] ?: '-', 'status' => $r['status'], 'napomena' => implode( '; ', $r['messages'] ) );
            }
            WP_CLI\Utils\format_items( 'table', $rows, array( 'tmdb_id', 'film', 'post', 'status', 'napomena' ) );
            WP_CLI::log( sprintf( 'Ukupno %d, ispravnih %d, sa greškom %d, nema na sajtu %d.', $report['total'], $report['valid'], $report['invalid'], $report['missing'] ) );
            if ( $dry ) {
                WP_CLI::warning( 'Dry-run: ništa nije upisano. Za upis dodaj --yes.' );
            } else {
                WP_CLI::success( 'Upisano: ' . $report['written'] );
            }
        }
    );
}
