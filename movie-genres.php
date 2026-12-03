<?php
/**
 * v4.15: više žanrova po filmu (do 3) + glavni žanr.
 *
 * Ranije je uvoz upisivao samo prvi TMDB žanr. TMDB ne rangira žanrove (redosled je redosled unosa), pa su npr.
 * „Drakula“ (Ljubavni, Horor) i „Klisura“ (Ljubavni, Naučna fantastika, Triler) bili samo u „Ljubavni“.
 *
 * Sada, kao na IMDb-u/TMDB-u/Rotten Tomatoes-u: film je u svim svojim žanrovima (najviše 3), a lista
 * kategorije ostaje sortirana kao i do sada. Glavni žanr (breadcrumb, oznaka na kartici, igre, schema prvi):
 *   1. format: Crtani, Dokumentarni (uvek);
 *   2. ako je prvi TMDB žanr „opšti“ (Ljubavni, Drama, Porodični), prvi „jak“ žanr sa liste:
 *      Horor, Naučna fantastika, Akcioni, Vestern, Triler, Krimi (Drakula: Horor, Kum: Krimi). Ratni namerno
 *      nije tu (Openhajmer je drama, ne ratni film; pravi ratni filmovi na TMDB-u ionako imaju Ratni prvi);
 *   3. inače prvi žanr sa TMDB-a (Get Hard ostaje Komedija, iako ima i Krimi).
 * Unutar iste grupe važi TMDB redosled. „TV film“ nije žanr i preskače se.
 *
 * Glavni žanr se čuva u `_yoast_wpseo_primary_category` (Yoast ga koristi za breadcrumb, a može se menjati
 * ručno u editoru); meta `genres` = naziv glavnog žanra (kartice, profil, AI prompt), `genres_all` = svi nazivi.
 * Pre prve izmene stare kategorije se čuvaju u `_pz_cats_before` / `_pz_genres_before` (vraćanje paketa).
 */

const PZFILM_GENRES_VERSION = '1';

/** TMDB ID žanra => [slug naše kategorije, naziv]. */
function pzfilm_tmdb_genre_map() {
    return array(
        28    => array( 'akcioni', 'Akcioni' ),
        12    => array( 'avanturisticki', 'Avanturistički' ),
        16    => array( 'crtani', 'Crtani' ),
        35    => array( 'komedija', 'Komedija' ),
        80    => array( 'krimi', 'Krimi' ),
        99    => array( 'dokumentarni', 'Dokumentarni' ),
        18    => array( 'drama', 'Drama' ),
        10751 => array( 'porodicni', 'Porodični' ),
        14    => array( 'fantastika', 'Fantastika' ),
        36    => array( 'istorijski', 'Istorijski' ),
        27    => array( 'horor', 'Horor' ),
        10402 => array( 'muzicki', 'Muzički' ),
        9648  => array( 'misterija', 'Misterija' ),
        10749 => array( 'ljubavni', 'Ljubavni' ),
        878   => array( 'naucna-fantastika', 'Naučna fantastika' ),
        53    => array( 'triler', 'Triler' ),
        10752 => array( 'ratni', 'Ratni' ),
        37    => array( 'vestern', 'Vestern' ),
        // 10770 „TV film“ namerno nije ovde.
    );
}

/** Slugovi kategorija koje su žanrovi filmova (za razlikovanje od Blog/Vesti...). */
function pzfilm_genre_slugs() {
    $slugs = array_column( pzfilm_tmdb_genre_map(), 0 );
    $slugs[] = 'nepoznato';
    return $slugs;
}

/**
 * Iz TMDB ID-jeva žanrova (u TMDB redosledu) vraća naše slugove: glavni prvi, ukupno najviše $max.
 *
 * @param int[] $tmdb_ids
 * @return string[]
 */
function pzfilm_pick_movie_genres( $tmdb_ids, $max = 3 ) {
    $map = pzfilm_tmdb_genre_map();
    $slugs = array();
    foreach ( (array) $tmdb_ids as $id ) {
        $id = (int) $id;
        if ( isset( $map[ $id ] ) && ! in_array( $map[ $id ][0], $slugs, true ) ) {
            $slugs[] = $map[ $id ][0];
        }
    }
    if ( ! $slugs ) {
        return array();
    }

    $format = array( 'crtani', 'dokumentarni' );
    $general = array( 'ljubavni', 'drama', 'porodicni' );
    $strong = array( 'horor', 'naucna-fantastika', 'akcioni', 'vestern', 'triler', 'krimi' );

    $primary = $slugs[0];
    $hit = array_values( array_intersect( $slugs, $format ) );
    if ( $hit ) {
        $primary = $hit[0];
    } elseif ( in_array( $slugs[0], $general, true ) ) {
        $hit = array_values( array_intersect( $slugs, $strong ) );
        if ( $hit ) {
            $primary = $hit[0];
        }
    }

    $out = array_merge( array( $primary ), array_values( array_diff( $slugs, array( $primary ) ) ) );
    return array_slice( $out, 0, max( 1, (int) $max ) );
}

/** Term kategorije za slug žanra; ako ne postoji, pravi je sa našim nazivom. */
function pzfilm_genre_term( $slug ) {
    $term = get_term_by( 'slug', $slug, 'category' );
    if ( $term ) {
        return $term;
    }
    $name = 'Nepoznato';
    foreach ( pzfilm_tmdb_genre_map() as $g ) {
        if ( $g[0] === $slug ) {
            $name = $g[1];
        }
    }
    $made = wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
    return is_wp_error( $made ) ? null : get_term( $made['term_id'], 'category' );
}

/** Naziv žanra za prikaz (popravlja „LJubavni“ iz starog preslovljavanja). */
function pzfilm_genre_term_name( $term ) {
    $name = html_entity_decode( (string) $term->name, ENT_QUOTES, 'UTF-8' );
    return function_exists( 'pzfilm_fix_digraphs' ) ? pzfilm_fix_digraphs( $name ) : $name;
}

/**
 * Upisuje žanrove filmu. Kategorije koje nisu žanrovi (ako ih film ima) ostaju.
 *
 * @param string[] $slugs  glavni prvi (iz pzfilm_pick_movie_genres)
 * @return WP_Term[]       upisani termi, glavni prvi
 */
function pzfilm_movie_set_genres( $post_id, $slugs ) {
    $post_id = (int) $post_id;
    if ( ! $slugs ) {
        $slugs = array( 'nepoznato' );
    }
    $terms = array_values( array_filter( array_map( 'pzfilm_genre_term', $slugs ) ) );
    if ( ! $terms ) {
        return array();
    }

    $genre_slugs = pzfilm_genre_slugs();
    $keep = array();
    foreach ( (array) get_the_category( $post_id ) as $c ) {
        if ( ! in_array( $c->slug, $genre_slugs, true ) && 'uncategorized' !== $c->slug ) {
            $keep[] = (int) $c->term_id;
        }
    }

    wp_set_post_categories( $post_id, array_merge( wp_list_pluck( $terms, 'term_id' ), $keep ) );
    update_post_meta( $post_id, '_yoast_wpseo_primary_category', (int) $terms[0]->term_id );
    update_post_meta( $post_id, 'genres', pzfilm_genre_term_name( $terms[0] ) );
    update_post_meta( $post_id, 'genres_all', array_map( 'pzfilm_genre_term_name', $terms ) );
    update_post_meta( $post_id, '_pz_genres_v', PZFILM_GENRES_VERSION );
    return $terms;
}

/**
 * Žanrovi filma za prikaz: glavni prvi, pa ostali (samo kategorije-žanrovi, bez Nepoznato ako ima drugih).
 *
 * @return WP_Term[]
 */
function pzfilm_movie_genre_terms( $post_id ) {
    $post_id = (int) $post_id;
    $genre_slugs = pzfilm_genre_slugs();
    $list = array();
    foreach ( (array) get_the_category( $post_id ) as $c ) {
        if ( 0 === (int) $c->parent && in_array( $c->slug, $genre_slugs, true ) ) {
            $list[ (int) $c->term_id ] = $c;
        }
    }
    if ( count( $list ) > 1 ) {
        $list = array_filter( $list, static fn( $c ) => 'nepoznato' !== $c->slug );
    }
    if ( ! $list ) {
        return array();
    }

    $primary = (int) get_post_meta( $post_id, '_yoast_wpseo_primary_category', true );
    if ( ! $primary || ! isset( $list[ $primary ] ) ) {
        // Film još nije prošao novi uvoz: glavni je onaj iz meta `genres` (stari prvi TMDB žanr).
        $g = sanitize_title( remove_accents( (string) get_post_meta( $post_id, 'genres', true ) ) );
        foreach ( $list as $id => $c ) {
            if ( $c->slug === $g ) {
                $primary = $id;
                break;
            }
        }
    }
    // Sporedni žanrovi redom kao pri upisu (TMDB redosled), ne po abecedi kao get_the_category().
    $order = array_map( 'sanitize_title', array_map( 'remove_accents', (array) get_post_meta( $post_id, 'genres_all', true ) ) );
    if ( $order ) {
        uasort(
            $list,
            static function ( $a, $b ) use ( $order ) {
                $ia = array_search( $a->slug, $order, true );
                $ib = array_search( $b->slug, $order, true );
                return ( false === $ia ? 99 : $ia ) <=> ( false === $ib ? 99 : $ib );
            }
        );
    }
    if ( $primary && isset( $list[ $primary ] ) ) {
        $first = $list[ $primary ];
        unset( $list[ $primary ] );
        return array_merge( array( $first ), array_values( $list ) );
    }
    return array_values( $list );
}

/** Glavni žanr filma (WP_Term) ili null. */
function pzfilm_movie_primary_genre( $post_id ) {
    $terms = pzfilm_movie_genre_terms( $post_id );
    return $terms ? $terms[0] : null;
}

/** TMDB ID-jevi žanrova filma (isti keširani poziv kao pzfilm_tmdb_movie_full) ili WP_Error. */
function pzfilm_tmdb_movie_genre_ids( $tmdb_id ) {
    $full = pzfilm_tmdb_get(
        '/movie/' . absint( $tmdb_id ),
        array(
            'language'               => 'sr-SR',
            'append_to_response'     => 'videos,watch/providers',
            'include_video_language' => 'en,sr,null',
        )
    );
    if ( is_wp_error( $full ) ) {
        return $full;
    }
    return array_map( static fn( $g ) => (int) ( $g['id'] ?? 0 ), (array) ( $full['genres'] ?? array() ) );
}

/* -------------------------------------------------------------------------
 * Paketni prelaz postojećih filmova (PZ SEO alati → 6, WP-CLI `wp pz genres`)
 * ---------------------------------------------------------------------- */

/** ID-jevi filmova koji još nisu prošli novi uvoz žanrova (po ID-ju, rastuće). */
function pzfilm_genres_pending_ids( $limit ) {
    global $wpdb;
    return array_map(
        'intval',
        $wpdb->get_col(
            $wpdb->prepare(
                "SELECT p.ID FROM {$wpdb->posts} p
                 LEFT JOIN {$wpdb->postmeta} v ON v.post_id = p.ID AND v.meta_key = '_pz_genres_v'
                 WHERE p.post_type = 'movie' AND p.post_status = 'publish' AND v.meta_id IS NULL
                 ORDER BY p.ID ASC LIMIT %d",
                (int) $limit
            )
        )
    );
}

function pzfilm_genres_counts() {
    global $wpdb;
    $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'movie' AND post_status = 'publish'" );
    $done = (int) $wpdb->get_var(
        "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} v ON v.post_id = p.ID AND v.meta_key = '_pz_genres_v'
         WHERE p.post_type = 'movie' AND p.post_status = 'publish'"
    );
    return array( 'total' => $total, 'done' => $done, 'pending' => $total - $done );
}

/**
 * Obrađuje sledećih $limit filmova. $write = false: samo predlog (ništa se ne upisuje).
 *
 * @return array{rows: array, stopped: string, ids: int[]}
 */
function pzfilm_genres_run( $limit, $write, $remember = true ) {
    $limit = max( 1, min( 500, (int) $limit ) );
    $rows = array();
    $ids_written = array();
    $stopped = '';
    $map = pzfilm_tmdb_genre_map();

    foreach ( pzfilm_genres_pending_ids( $limit ) as $post_id ) {
        $before = array_map( 'pzfilm_genre_term_name', pzfilm_movie_genre_terms( $post_id ) );
        $row = array(
            'post_id' => $post_id,
            'title'   => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
            'before'  => implode( ', ', $before ),
            'tmdb'    => '',
            'after'   => '',
            'status'  => '',
        );

        $tmdb_id = absint( get_post_meta( $post_id, 'movie_id', true ) );
        if ( ! $tmdb_id ) {
            $row['status'] = 'nema TMDB ID – preskočen';
            if ( $write ) {
                update_post_meta( $post_id, '_pz_genres_v', 'skip' );
            }
            $rows[] = $row;
            continue;
        }

        $gids = pzfilm_tmdb_movie_genre_ids( $tmdb_id );
        if ( is_wp_error( $gids ) ) {
            if ( 'tmdb_rate_limited' === $gids->get_error_code() ) {
                $stopped = 'TMDB limit – pokušaj ponovo za minut.';
                break;
            }
            $row['status'] = 'TMDB greška: ' . $gids->get_error_message();
            if ( $write && 'tmdb_not_found' === $gids->get_error_code() ) {
                update_post_meta( $post_id, '_pz_genres_v', 'skip' );
            }
            $rows[] = $row;
            continue;
        }

        $row['tmdb'] = implode( ', ', array_map( static fn( $id ) => isset( $map[ $id ] ) ? $map[ $id ][1] : ( 10770 === $id ? 'TV film' : '#' . $id ), $gids ) );
        $slugs = pzfilm_pick_movie_genres( $gids );
        $names = array();
        foreach ( $slugs as $s ) {
            $t = get_term_by( 'slug', $s, 'category' );
            $names[] = $t ? pzfilm_genre_term_name( $t ) : $s;
        }
        $row['after'] = $slugs ? implode( ', ', $names ) : 'Nepoznato';
        $old_primary = $before ? $before[0] : '';
        $new_primary = $names ? $names[0] : 'Nepoznato';
        if ( $row['before'] === $row['after'] ) {
            $row['status'] = 'isto';
        } elseif ( $old_primary !== $new_primary ) {
            $row['status'] = 'GLAVNI: ' . ( $old_primary ?: '–' ) . ' → ' . $new_primary;
        } else {
            $row['status'] = 'dodati žanrovi';
        }

        if ( $write ) {
            if ( '' === (string) get_post_meta( $post_id, '_pz_genres_v', true ) && ! metadata_exists( 'post', $post_id, '_pz_cats_before' ) ) {
                update_post_meta( $post_id, '_pz_cats_before', wp_get_post_categories( $post_id ) );
                update_post_meta( $post_id, '_pz_genres_before', (string) get_post_meta( $post_id, 'genres', true ) );
                update_post_meta( $post_id, '_pz_primary_before', (string) get_post_meta( $post_id, '_yoast_wpseo_primary_category', true ) );
            }
            pzfilm_movie_set_genres( $post_id, $slugs );
            $ids_written[] = $post_id;
            $row['status'] .= ' – upisano';
        }
        $rows[] = $row;
        usleep( 100000 );
    }

    if ( $write && $ids_written && $remember ) {
        update_option( 'pzfilm_genres_last_batch', $ids_written, false );
    }
    return array( 'rows' => $rows, 'stopped' => $stopped, 'ids' => $ids_written );
}

/** Vraća filmove na stanje pre novog uvoza (poslednji paket ili zadati ID-jevi). Vraća broj vraćenih. */
function pzfilm_genres_rollback( $ids = null ) {
    if ( null === $ids ) {
        $ids = (array) get_option( 'pzfilm_genres_last_batch', array() );
    }
    $n = 0;
    foreach ( array_map( 'intval', (array) $ids ) as $post_id ) {
        if ( ! metadata_exists( 'post', $post_id, '_pz_cats_before' ) ) {
            delete_post_meta( $post_id, '_pz_genres_v' ); // npr. „skip“ bez izmena
            continue;
        }
        wp_set_post_categories( $post_id, array_map( 'intval', (array) get_post_meta( $post_id, '_pz_cats_before', true ) ) );
        update_post_meta( $post_id, 'genres', (string) get_post_meta( $post_id, '_pz_genres_before', true ) );
        $prim = (string) get_post_meta( $post_id, '_pz_primary_before', true );
        if ( '' === $prim ) {
            delete_post_meta( $post_id, '_yoast_wpseo_primary_category' );
        } else {
            update_post_meta( $post_id, '_yoast_wpseo_primary_category', $prim );
        }
        foreach ( array( 'genres_all', '_pz_genres_v', '_pz_cats_before', '_pz_genres_before', '_pz_primary_before' ) as $k ) {
            delete_post_meta( $post_id, $k );
        }
        $n++;
    }
    delete_option( 'pzfilm_genres_last_batch' );
    return $n;
}

/** Vraća SVE filmove koje je ovaj alat menjao. */
function pzfilm_genres_rollback_all() {
    global $wpdb;
    pzfilm_genres_auto_stop( 'idle' );
    delete_option( 'pzfilm_genres_log' );
    return pzfilm_genres_rollback( $wpdb->get_col( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_pz_genres_v'" ) );
}

/* -------------------------------------------------------------------------
 * Automatski prelaz u pozadini (Action Scheduler, kao „Dopuna filmova sa TMDB-a“):
 * paket od PZFILM_GENRES_AUTO_BATCH filmova, pa sledeći za par sekundi, dok „čeka“ ne bude 0.
 * Posle TMDB limita čeka minut i nastavlja. Promene glavnog žanra se beleže u `pzfilm_genres_log`.
 * ---------------------------------------------------------------------- */

const PZFILM_GENRES_AUTO_HOOK = 'pzfilm_genres_auto_batch';
const PZFILM_GENRES_AUTO_BATCH = 100;

function pzfilm_genres_auto_state() {
    $s = get_option( 'pzfilm_genres_auto', array() );
    return array_merge(
        array( 'status' => 'idle', 'processed' => 0, 'errors' => 0, 'started' => 0, 'last_batch' => 0, 'finished' => 0, 'last_error' => '' ),
        is_array( $s ) ? $s : array()
    );
}

function pzfilm_genres_auto_save( $s ) {
    update_option( 'pzfilm_genres_auto', $s, false );
}

function pzfilm_genres_auto_schedule( $delay ) {
    if ( ! function_exists( 'as_schedule_single_action' ) ) {
        return false;
    }
    $pending = as_get_scheduled_actions(
        array( 'hook' => PZFILM_GENRES_AUTO_HOOK, 'group' => 'pzfilm', 'status' => ActionScheduler_Store::STATUS_PENDING, 'per_page' => 1 ),
        'ids'
    );
    if ( empty( $pending ) ) {
        as_schedule_single_action( time() + max( 1, (int) $delay ), PZFILM_GENRES_AUTO_HOOK, array(), 'pzfilm' );
    }
    return true;
}

function pzfilm_genres_auto_start() {
    $s = pzfilm_genres_auto_state();
    if ( 'running' !== $s['status'] ) {
        $s = array_merge( $s, array( 'status' => 'running', 'started' => time(), 'finished' => 0, 'last_error' => '' ) );
        pzfilm_genres_auto_save( $s );
    }
    return pzfilm_genres_auto_schedule( 1 );
}

function pzfilm_genres_auto_stop( $status = 'paused' ) {
    $s = pzfilm_genres_auto_state();
    $s['status'] = $status;
    pzfilm_genres_auto_save( $s );
    if ( function_exists( 'as_unschedule_all_actions' ) ) {
        as_unschedule_all_actions( PZFILM_GENRES_AUTO_HOOK, array(), 'pzfilm' );
    }
}

/** Jedan automatski paket. Vraća broj obrađenih filmova. */
function pzfilm_genres_auto_batch( $schedule_next = true, $size = PZFILM_GENRES_AUTO_BATCH ) {
    $s = pzfilm_genres_auto_state();
    if ( 'running' !== $s['status'] ) {
        return 0;
    }
    if ( ! pzfilm_genres_pending_ids( 1 ) ) {
        $s['status'] = 'done';
        $s['finished'] = time();
        pzfilm_genres_auto_save( $s );
        return 0;
    }

    if ( function_exists( 'set_time_limit' ) ) {
        @set_time_limit( 300 ); // 100 TMDB poziva može da potraje duže od podrazumevanih 30 s
    }
    // Jedan paket u isto vreme (pregledač i Action Scheduler ne smeju da obrađuju iste filmove paralelno).
    if ( get_transient( 'pzfilm_genres_lock' ) ) {
        if ( $schedule_next ) {
            pzfilm_genres_auto_schedule( 30 );
        }
        return 0;
    }
    set_transient( 'pzfilm_genres_lock', 1, 5 * MINUTE_IN_SECONDS );
    $res = pzfilm_genres_run( $size, true, false );
    delete_transient( 'pzfilm_genres_lock' );
    $log = (array) get_option( 'pzfilm_genres_log', array() );
    foreach ( $res['rows'] as $r ) {
        if ( 0 === strpos( $r['status'], 'GLAVNI' ) || 0 === strpos( $r['status'], 'TMDB' ) || 0 === strpos( $r['status'], 'nema' ) ) {
            $log[] = $r;
        }
        if ( 0 === strpos( $r['status'], 'TMDB' ) ) {
            $s['errors']++;
            $s['last_error'] = '#' . $r['post_id'] . ': ' . $r['status'];
        }
    }
    update_option( 'pzfilm_genres_log', array_slice( $log, -3000 ), false );

    $s['processed'] += count( $res['rows'] );
    $s['last_batch'] = time();
    if ( $res['stopped'] ) {
        $s['last_error'] = $res['stopped'];
    }
    pzfilm_genres_auto_save( $s );
    if ( $schedule_next ) {
        pzfilm_genres_auto_schedule( $res['stopped'] ? 65 : 3 );
    }
    return count( $res['rows'] );
}
add_action( PZFILM_GENRES_AUTO_HOOK, static function () {
    pzfilm_genres_auto_batch();
} );

/**
 * Pokretanje iz pregledača: dok je stranica PZ SEO alati otvorena i status „radi“, JS šalje jedan zahtev za drugim
 * (po PZFILM_GENRES_AJAX_BATCH filmova). Na live-u WP-Cron ne pokreće Action Scheduler pouzdano (3.12.2026: 0 paketa).
 */
const PZFILM_GENRES_AJAX_BATCH = 50;

add_action(
    'wp_ajax_pzfilm_genres_step',
    static function () {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Nemate dozvolu.' ), 403 );
        }
        check_ajax_referer( 'pzfilm_genres_step' );
        $s = pzfilm_genres_auto_state();
        $n = 0;
        if ( 'running' === $s['status'] ) {
            // Bez zakazivanja sledećeg AS paketa: pregledač je pokretač, da se isti filmovi ne obrađuju dvaput u isto vreme.
            $n = pzfilm_genres_auto_batch( false, PZFILM_GENRES_AJAX_BATCH );
            if ( ! pzfilm_genres_pending_ids( 1 ) ) {
                pzfilm_genres_auto_batch( false ); // upisuje status „završen“
            }
        }
        $s = pzfilm_genres_auto_state();
        $c = pzfilm_genres_counts();
        $log = (array) get_option( 'pzfilm_genres_log', array() );
        wp_send_json_success(
            array(
                'status'   => $s['status'],
                'n'        => $n,
                'done'     => $c['done'],
                'total'    => $c['total'],
                'pending'  => $c['pending'],
                'errors'   => (int) $s['errors'],
                'error'    => (string) $s['last_error'],
                'changed'  => count( array_filter( $log, static fn( $r ) => 0 === strpos( $r['status'], 'GLAVNI' ) ) ),
                'wait'     => false !== strpos( (string) $s['last_error'], 'TMDB limit' ) && $n < 1 ? 65 : 0,
            )
        );
    }
);

/**
 * Upit „samo filmovi kojima je ovo glavni žanr“. v4.15.1 ga je koristio za listu kategorije i Pogodi film; v4.15.2 (Pavle)
 * vraća princip TMDB-a/IMDb-a (film u svim svojim žanrovima), pa se trenutno nigde ne koristi – ostaje za eventualno
 * „srednje rešenje“ (glavni žanr na vrhu liste kategorije).
 */
function pzfilm_primary_genre_meta_query( $term_id ) {
    return array(
        'relation' => 'OR',
        array( 'key' => '_yoast_wpseo_primary_category', 'value' => (string) (int) $term_id ),
        array( 'key' => '_yoast_wpseo_primary_category', 'compare' => 'NOT EXISTS' ),
    );
}

/**
 * v4.15.4: ručna izmena u editoru filma (Yoast „Primarna kategorija“ / čekiranje kategorija) → meta `genres` i `genres_all`
 * prate izbor (kartice, profil, anketa ih čitaju). Npr. Forest Gamp: TMDB „Komedija, Drama, Ljubavni“, Pavle bira Drama.
 * `save_post` 100: posle Yoast-a, koji primarnu kategoriju upisuje na `save_post` (10); `save_post_movie` je prerano.
 */
add_action(
    'save_post',
    static function ( $post_id, $post ) {
        if ( 'movie' !== $post->post_type || wp_is_post_revision( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
            return;
        }
        $terms = pzfilm_movie_genre_terms( $post_id );
        if ( ! $terms ) {
            return;
        }
        $names = array_map( 'pzfilm_genre_term_name', $terms );
        if ( (string) get_post_meta( $post_id, 'genres', true ) !== $names[0] ) {
            update_post_meta( $post_id, 'genres', $names[0] );
        }
        if ( (array) get_post_meta( $post_id, 'genres_all', true ) !== $names ) {
            update_post_meta( $post_id, 'genres_all', $names );
        }
    },
    100,
    2
);

