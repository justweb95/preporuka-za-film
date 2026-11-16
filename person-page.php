<?php
/**
 * B3 - stranica glumca (pz_person): podaci, srpski tekstovi, SEO.
 *
 *  - Google prevod biografija pri poseti je UGAŠEN (bio je glavni uzrok sporog TTFB-a).
 *  - TMDB podaci (detalji + filmografija) se čuvaju u tmdb_person_cache (v3, sa izračunatim brojkama).
 *    Sinhrono se povlače samo pri PRVOJ poseti glumca koji nikad nije učitan; zastareo keš (30 dana)
 *    osvežava se u pozadini (Action Scheduler), nikad ne usporava stranicu.
 *  - Srpska polja (ručni unos / uvoz): pz_name_sr, pz_name_alt_sr [niz], pz_bio_sr,
 *    pz_trivia_sr [{text,url}], pz_meta_desc_sr, pz_sr_updated.
 *    pz_name_sr = oblik koji ljudi kucaju u pretragu (GSC); pz_name_alt_sr = drugi oblici
 *    (npr. naslov srpske Wikipedije kad se razlikuje) - idu samo u schema alternateName.
 *  - Uvoz JSON-a: pzfilm_sr_import() (admin: Alati -> PZ SEO alati; WP-CLI: wp pz import-sr).
 */

const PZFILM_PERSON_CACHE_VERSION = 3;
const PZFILM_PERSON_TTL = 30 * DAY_IN_SECONDS;

const PZFILM_TMDB_GENRES = array(
    28 => 'Akcioni', 12 => 'Avanturistički', 16 => 'Animirani', 35 => 'Komedija', 80 => 'Krimi',
    99 => 'Dokumentarni', 18 => 'Drama', 10751 => 'Porodični', 14 => 'Fantastika', 36 => 'Istorijski',
    27 => 'Horor', 10402 => 'Muzički', 9648 => 'Misterija', 10749 => 'Ljubavni', 878 => 'Naučna fantastika',
    10770 => 'TV film', 53 => 'Triler', 10752 => 'Ratni', 37 => 'Vestern',
);

const PZFILM_DEPARTMENTS = array(
    'Acting' => 'Gluma', 'Directing' => 'Režija', 'Writing' => 'Scenario', 'Production' => 'Produkcija',
    'Sound' => 'Muzika', 'Camera' => 'Kamera', 'Editing' => 'Montaža', 'Art' => 'Scenografija',
    'Costume & Make-Up' => 'Kostim i šminka', 'Visual Effects' => 'Vizuelni efekti', 'Crew' => 'Filmska ekipa',
    'Lighting' => 'Rasveta', 'Creator' => 'Autor',
);

/* -------------------------------------------------------------------------
 * Gašenje starog punjenja keša (prevod + sinhroni TMDB pri svakoj zastareloj poseti)
 * ---------------------------------------------------------------------- */
add_action(
    'after_setup_theme',
    static function () {
        remove_action( 'template_redirect', 'pzfilm_maybe_populate_person_cache', 9 );
    },
    20
);

/* -------------------------------------------------------------------------
 * Pomoćne funkcije
 * ---------------------------------------------------------------------- */

function pzfilm_sr_month( $m, $genitive = true ) {
    $gen = array( 1 => 'januara', 'februara', 'marta', 'aprila', 'maja', 'juna', 'jula', 'avgusta', 'septembra', 'oktobra', 'novembra', 'decembra' );
    $nom = array( 1 => 'januar', 'februar', 'mart', 'april', 'maj', 'jun', 'jul', 'avgust', 'septembar', 'oktobar', 'novembar', 'decembar' );
    return ( $genitive ? $gen : $nom )[ (int) $m ] ?? '';
}

/** "1967-07-26" => "26. jula 1967." */
function pzfilm_sr_date( $ymd ) {
    if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $ymd, $m ) ) {
        return '';
    }
    return (int) $m[3] . '. ' . pzfilm_sr_month( (int) $m[2] ) . ' ' . $m[1] . '.';
}

/** Drugi srpski oblici imena (pz_name_alt_sr): niz stringova, prazni i duplikati izbačeni. */
function pzfilm_person_alt_names( $post_id ) {
    $raw = get_post_meta( $post_id, 'pz_name_alt_sr', true );
    return pzfilm_clean_alt_names( $raw );
}

/** Niz ili string razdvojen zarezom/novim redom -> čist niz imena. */
function pzfilm_clean_alt_names( $raw ) {
    if ( is_string( $raw ) ) {
        $raw = preg_split( '/[,\r\n]+/u', $raw );
    }
    $out = array();
    foreach ( (array) $raw as $n ) {
        $n = trim( sanitize_text_field( (string) $n ) );
        if ( '' !== $n && ! in_array( $n, $out, true ) ) {
            $out[] = $n;
        }
    }
    return $out;
}

/**
 * v4 (C5): sakrivanje spornih podataka po glumcu.
 *  pz_birth_hide: '' (prikaži), 'year' (samo godina rođenja), 'all' (bez datuma rođenja)
 *  pz_birthplace_hide: '1' = bez mesta rođenja
 */
function pzfilm_person_apply_disputed( $post_id, $d ) {
    $hide = (string) get_post_meta( $post_id, 'pz_birth_hide', true );
    if ( 'year' === $hide && ! empty( $d['birthday'] ) ) {
        $d['birth_year'] = substr( (string) $d['birthday'], 0, 4 );
        $d['birthday'] = '';
    } elseif ( 'all' === $hide ) {
        $d['birthday'] = '';
        $d['birth_year'] = '';
    }
    if ( '1' === (string) get_post_meta( $post_id, 'pz_birthplace_hide', true ) ) {
        $d['place_of_birth'] = '';
    }
    return $d;
}

/** Srpska latinica -> ćirilica (za alternateName). */
function pzfilm_latin_to_cyrillic( $text ) {
    $map = array(
        'Dž' => 'Џ', 'DŽ' => 'Џ', 'dž' => 'џ', 'Lj' => 'Љ', 'LJ' => 'Љ', 'lj' => 'љ', 'Nj' => 'Њ', 'NJ' => 'Њ', 'nj' => 'њ',
        'A' => 'А', 'B' => 'Б', 'V' => 'В', 'G' => 'Г', 'D' => 'Д', 'Đ' => 'Ђ', 'E' => 'Е', 'Ž' => 'Ж', 'Z' => 'З', 'I' => 'И',
        'J' => 'Ј', 'K' => 'К', 'L' => 'Л', 'M' => 'М', 'N' => 'Н', 'O' => 'О', 'P' => 'П', 'R' => 'Р', 'S' => 'С', 'T' => 'Т',
        'Ć' => 'Ћ', 'U' => 'У', 'F' => 'Ф', 'H' => 'Х', 'C' => 'Ц', 'Č' => 'Ч', 'Š' => 'Ш',
        'a' => 'а', 'b' => 'б', 'v' => 'в', 'g' => 'г', 'd' => 'д', 'đ' => 'ђ', 'e' => 'е', 'ž' => 'ж', 'z' => 'з', 'i' => 'и',
        'j' => 'ј', 'k' => 'к', 'l' => 'л', 'm' => 'м', 'n' => 'н', 'o' => 'о', 'p' => 'п', 'r' => 'р', 's' => 'с', 't' => 'т',
        'ć' => 'ћ', 'u' => 'у', 'f' => 'ф', 'h' => 'х', 'c' => 'ц', 'č' => 'ч', 'š' => 'ш',
    );
    return strtr( (string) $text, $map );
}

/** tmdb_id => movie post ID za naše filmove (jedan upit). */
function pzfilm_movie_posts_by_tmdb_ids( $tmdb_ids ) {
    global $wpdb;
    $tmdb_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $tmdb_ids ) ) ) );
    if ( empty( $tmdb_ids ) ) {
        return array();
    }
    $placeholders = implode( ',', array_fill( 0, count( $tmdb_ids ), '%s' ) );
    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT pm.meta_value AS tmdb_id, MIN(p.ID) AS post_id FROM {$wpdb->postmeta} pm
             JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_type = 'movie' AND p.post_status = 'publish'
             WHERE pm.meta_key = 'movie_id' AND pm.meta_value IN ($placeholders) GROUP BY pm.meta_value",
            array_map( 'strval', $tmdb_ids )
        )
    );
    $map = array();
    foreach ( $rows as $r ) {
        $map[ (int) $r->tmdb_id ] = (int) $r->post_id;
    }
    return $map;
}

/* -------------------------------------------------------------------------
 * TMDB keš glumca (v3)
 * ---------------------------------------------------------------------- */

function pzfilm_person_credit_row( $c ) {
    $date = sanitize_text_field( $c['release_date'] ?? '' );
    $poster = sanitize_text_field( $c['poster_path'] ?? '' );
    return array(
        'tmdb_id'      => absint( $c['id'] ?? 0 ),
        'title'        => sanitize_text_field( $c['title'] ?? '' ),
        'original'     => sanitize_text_field( $c['original_title'] ?? '' ),
        'release_date' => $date,
        'year'         => $date ? substr( $date, 0, 4 ) : '',
        'character'    => sanitize_text_field( $c['character'] ?? '' ),
        'job'          => sanitize_text_field( $c['job'] ?? '' ),
        'poster_path'  => $poster,
        'poster_url'   => $poster ? pzfilm_tmdb_movie_poster_url( $poster ) : '',
        'permalink'    => '',
        'vote_average' => isset( $c['vote_average'] ) ? round( (float) $c['vote_average'], 1 ) : 0,
        'vote_count'   => absint( $c['vote_count'] ?? 0 ),
        'popularity'   => isset( $c['popularity'] ) ? (float) $c['popularity'] : 0,
        'genre_ids'    => array_map( 'absint', (array) ( $c['genre_ids'] ?? array() ) ),
    );
}

/** Pravi v3 keš iz TMDB detalja + combined_credits (samo filmovi). Brojke se računaju iz PUNE liste. */
function pzfilm_build_person_cache_v3( $details, $credits ) {
    $acting = array();
    $seen = array();
    foreach ( (array) ( $credits['cast'] ?? array() ) as $c ) {
        if ( 'movie' !== ( $c['media_type'] ?? '' ) || empty( $c['id'] ) || isset( $seen[ $c['id'] ] ) || empty( $c['title'] ) ) {
            continue;
        }
        $seen[ $c['id'] ] = true;
        $acting[] = pzfilm_person_credit_row( $c );
    }
    // v4.10 (8): broj filmova po odeljenju ekipe (scenario, produkcija) za "Zanimanje" u Ukratko.
    $crew_depts = array();
    foreach ( (array) ( $credits['crew'] ?? array() ) as $c ) {
        if ( 'movie' === ( $c['media_type'] ?? '' ) && ! empty( $c['id'] ) && in_array( $c['department'] ?? '', array( 'Writing', 'Production' ), true ) ) {
            $crew_depts[ $c['department'] ][ (int) $c['id'] ] = true;
        }
    }
    $crew_depts = array_map( 'count', $crew_depts );
    $directed = array();
    $seen = array();
    foreach ( (array) ( $credits['crew'] ?? array() ) as $c ) {
        if ( 'movie' !== ( $c['media_type'] ?? '' ) || 'Director' !== ( $c['job'] ?? '' ) || empty( $c['id'] ) || isset( $seen[ $c['id'] ] ) ) {
            continue;
        }
        $seen[ $c['id'] ] = true;
        $directed[] = pzfilm_person_credit_row( $c );
    }

    $by_date_desc = static function ( $a, $b ) {
        $ad = $a['release_date'] ?: '0000';
        $bd = $b['release_date'] ?: '0000';
        return $ad === $bd ? ( $b['popularity'] <=> $a['popularity'] ) : strcmp( $bd, $ad );
    };
    usort( $acting, $by_date_desc );
    usort( $directed, $by_date_desc );

    $dept = sanitize_text_field( $details['known_for_department'] ?? '' );
    $main = ( 'Directing' === $dept && $directed ) ? $directed : $acting;
    $released = array_values( array_filter( $main, static fn( $m ) => '' !== $m['year'] && $m['release_date'] <= gmdate( 'Y-m-d' ) ) );

    $stats = array( 'count' => 0, 'first' => null, 'last' => null, 'best' => null, 'top_genre' => '' );
    $stats['count'] = count( $released ); // samo objavljeni filmovi (bez najavljenih)
    if ( $released ) {
        $stats['first'] = end( $released );
        $stats['last'] = $released[0];
        foreach ( array( 500, 100, 30 ) as $min_votes ) {
            $pool = array_filter( $released, static fn( $m ) => $m['vote_count'] >= $min_votes );
            if ( $pool ) {
                usort( $pool, static fn( $a, $b ) => $b['vote_average'] <=> $a['vote_average'] );
                $stats['best'] = reset( $pool );
                break;
            }
        }
        $genres = array();
        foreach ( $released as $m ) {
            foreach ( $m['genre_ids'] as $g ) {
                $genres[ $g ] = ( $genres[ $g ] ?? 0 ) + 1;
            }
        }
        arsort( $genres );
        $top = array_key_first( $genres );
        if ( $top && isset( PZFILM_TMDB_GENRES[ $top ] ) && count( $released ) >= 3 ) {
            $stats['top_genre'] = PZFILM_TMDB_GENRES[ $top ];
        }
    }

    $profile_path = sanitize_text_field( $details['profile_path'] ?? '' );
    return array(
        'v'                  => PZFILM_PERSON_CACHE_VERSION,
        'updated_at'         => time(),
        'details_updated_at' => time(),
        'movies_updated_at'  => time(),
        'details'            => array(
            'tmdb_id'              => absint( $details['id'] ?? 0 ),
            'name'                 => sanitize_text_field( $details['name'] ?? '' ),
            'known_for_department' => $dept,
            'biography_language'   => '',
            'biography'            => '', // engleska TMDB biografija se ne prikazuje i ne čuva
            'birthday'             => sanitize_text_field( $details['birthday'] ?? '' ),
            'deathday'             => sanitize_text_field( $details['deathday'] ?? '' ),
            'place_of_birth'       => sanitize_text_field( $details['place_of_birth'] ?? '' ),
            'gender'               => absint( $details['gender'] ?? 0 ),
            'imdb_id'              => sanitize_text_field( $details['imdb_id'] ?? '' ),
            'homepage'             => esc_url_raw( $details['homepage'] ?? '' ),
            'popularity'           => isset( $details['popularity'] ) ? (float) $details['popularity'] : 0,
            'profile_path'         => $profile_path,
            'profile_url'          => $profile_path ? pzfilm_tmdb_profile_image_url( $profile_path ) : '',
        ),
        'movies'             => array_slice( $acting, 0, 200 ), // i stari AJAX endpoint čita 'movies'
        'directed'           => array_slice( $directed, 0, 100 ),
        'stats'              => $stats,
        'crew_depts'         => $crew_depts, // v4.10
    );
}

/** Povlači sa TMDB-a i upisuje v3 keš. Vraća keš ili WP_Error. */
function pzfilm_person_refresh_cache( $post_id ) {
    $post_id = absint( $post_id );
    $tmdb_person_id = absint( get_post_meta( $post_id, 'tmdb_person_id', true ) );
    if ( ! $tmdb_person_id ) {
        return new WP_Error( 'no_tmdb_id', 'Glumac nema TMDB ID.' );
    }
    $details = pzfilm_tmdb_get( '/person/' . $tmdb_person_id, array( 'language' => 'en-US' ), 0 );
    if ( is_wp_error( $details ) ) {
        return $details;
    }
    $credits = pzfilm_tmdb_get( '/person/' . $tmdb_person_id . '/combined_credits', array( 'language' => 'en-US' ), 0 );
    if ( is_wp_error( $credits ) ) {
        return $credits;
    }
    $cache = pzfilm_build_person_cache_v3( $details, $credits );
    update_post_meta( $post_id, 'tmdb_person_cache', $cache );
    if ( ! empty( $cache['details']['profile_path'] ) ) {
        update_post_meta( $post_id, 'profile_path', $cache['details']['profile_path'] );
    }
    delete_transient( 'pzfilm_partners_' . $post_id );
    return $cache;
}

add_action(
    'pzfilm_person_refresh',
    static function ( $post_id ) {
        $res = pzfilm_person_refresh_cache( $post_id );
        if ( is_wp_error( $res ) && 'tmdb_rate_limited' === $res->get_error_code() && function_exists( 'as_schedule_single_action' ) ) {
            as_schedule_single_action( time() + 120, 'pzfilm_person_refresh', array( (int) $post_id ), 'pzfilm' );
        }
    }
);

function pzfilm_person_schedule_refresh( $post_id ) {
    if ( ! function_exists( 'as_schedule_single_action' ) ) {
        return;
    }
    $args = array( (int) $post_id );
    if ( ! as_has_scheduled_action( 'pzfilm_person_refresh', $args, 'pzfilm' ) ) {
        as_schedule_single_action( time() + 5, 'pzfilm_person_refresh', $args, 'pzfilm' );
    }
}

/**
 * Keš za prikaz. Sinhroni TMDB poziv (2 zahteva) samo ako glumac nema v3 keš - to se desi jednom po
 * glumcu; zastareo v3 keš se prikazuje odmah, a osvežavanje ide u pozadinu (Action Scheduler).
 */
function pzfilm_person_cache_for_render( $post_id ) {
    $cache = get_post_meta( $post_id, 'tmdb_person_cache', true );
    $cache = is_array( $cache ) ? $cache : array();
    $is_v3 = ( (int) ( $cache['v'] ?? 0 ) ) >= PZFILM_PERSON_CACHE_VERSION;
    $fresh = $is_v3 && ( time() - absint( $cache['updated_at'] ?? 0 ) ) < PZFILM_PERSON_TTL;

    if ( $fresh ) {
        return $cache;
    }

    $rate_limited_until = absint( get_post_meta( $post_id, 'tmdb_person_rate_limited_until', true ) );
    // Bez v3 keša (nikad učitan ili stari format bez brojki/režije) => jednom sinhrono, posle samo u pozadini.
    $never_loaded = ! $is_v3;

    if ( $never_loaded && ( ! $rate_limited_until || time() > $rate_limited_until ) ) {
        $res = pzfilm_person_refresh_cache( $post_id );
        if ( ! is_wp_error( $res ) ) {
            return $res;
        }
        if ( 'tmdb_rate_limited' === $res->get_error_code() ) {
            update_post_meta( $post_id, 'tmdb_person_rate_limited_until', time() + 600 );
        }
    }

    pzfilm_person_schedule_refresh( $post_id );
    return $cache;
}

/* -------------------------------------------------------------------------
 * Partneri na ekranu (iz naših filmova)
 * ---------------------------------------------------------------------- */

/**
 * Do $limit glumaca sa najviše zajedničkih filmova NA NAŠEM SAJTU (najmanje 2). Keš 1 dan.
 * Vraća [ [post_id, name, url, image, count], ... ].
 */
function pzfilm_person_partners( $post_id, $our_movie_ids, $limit = 6 ) {
    $key = 'pzfilm_partners_' . (int) $post_id;
    $cached = get_transient( $key );
    if ( is_array( $cached ) ) {
        return $cached;
    }

    $self_tmdb = absint( get_post_meta( $post_id, 'tmdb_person_id', true ) );
    $self_name = get_the_title( $post_id );
    $counts = array();
    $names_only = array();

    foreach ( array_unique( array_map( 'intval', (array) $our_movie_ids ) ) as $movie_id ) {
        $pc = get_post_meta( $movie_id, 'tmdb_people_cache', true );
        if ( is_array( $pc ) && ! empty( $pc['cast'] ) ) {
            foreach ( array_slice( $pc['cast'], 0, 15 ) as $p ) {
                $tid = absint( $p['tmdb_id'] ?? 0 );
                if ( ! $tid || $tid === $self_tmdb ) {
                    continue;
                }
                $counts[ 't' . $tid ]['count'] = ( $counts[ 't' . $tid ]['count'] ?? 0 ) + 1;
                $counts[ 't' . $tid ]['name'] = $p['name'] ?? '';
                $counts[ 't' . $tid ]['tmdb_id'] = $tid;
                $counts[ 't' . $tid ]['image'] = $p['profile_url'] ?? '';
            }
        } else {
            foreach ( array_slice( array_filter( (array) get_post_meta( $movie_id, 'cast', true ) ), 0, 15 ) as $n ) {
                if ( $n === $self_name ) {
                    continue;
                }
                $counts[ 'n' . $n ]['count'] = ( $counts[ 'n' . $n ]['count'] ?? 0 ) + 1;
                $counts[ 'n' . $n ]['name'] = $n;
                $counts[ 'n' . $n ]['tmdb_id'] = 0;
                $counts[ 'n' . $n ]['image'] = '';
                $names_only[] = $n;
            }
        }
    }

    // Spoji "samo ime" sa unosima po TMDB ID-ju istog imena.
    foreach ( $counts as $k => $row ) {
        if ( 0 === strpos( $k, 'n' ) ) {
            foreach ( $counts as $k2 => $row2 ) {
                if ( 0 === strpos( $k2, 't' ) && $row2['name'] === $row['name'] ) {
                    $counts[ $k2 ]['count'] += $row['count'];
                    unset( $counts[ $k ] );
                    break;
                }
            }
        }
    }

    $counts = array_filter( $counts, static fn( $r ) => $r['count'] >= 2 );
    uasort( $counts, static fn( $a, $b ) => $b['count'] <=> $a['count'] );

    // Samo glumci koji imaju našu stranicu (link je poenta sekcije).
    global $wpdb;
    $out = array();
    foreach ( $counts as $row ) {
        $pid = 0;
        if ( $row['tmdb_id'] ) {
            $pid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID=pm.post_id AND p.post_status='publish' AND p.post_type='pz_person' WHERE pm.meta_key='tmdb_person_id' AND pm.meta_value=%s LIMIT 1", (string) $row['tmdb_id'] ) );
        }
        if ( ! $pid ) {
            $pid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type='pz_person' AND post_status='publish' AND post_title=%s LIMIT 1", $row['name'] ) );
        }
        if ( ! $pid ) {
            continue;
        }
        $image = $row['image'];
        if ( ! $image ) {
            $pp = get_post_meta( $pid, 'profile_path', true );
            $image = $pp ? pzfilm_tmdb_profile_image_url( $pp ) : '';
        }
        $out[] = array(
            'post_id' => $pid,
            'name'    => get_the_title( $pid ),
            'name_sr' => (string) get_post_meta( $pid, 'pz_name_sr', true ),
            'url'     => get_permalink( $pid ),
            'image'   => $image,
            'count'   => (int) $row['count'],
        );
        if ( count( $out ) >= $limit ) {
            break;
        }
    }

    set_transient( $key, $out, DAY_IN_SECONDS );
    return $out;
}

/* -------------------------------------------------------------------------
 * "Koji glumac ti je draži?" - ista tabela i logika kao glasanje za filmove
 * ---------------------------------------------------------------------- */
function pzfilm_person_versus_vote_ajax() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );
    pzfilm_rate_limit_or_die( 'person_versus_vote', 120 );

    $a = isset( $_POST['a'] ) ? absint( $_POST['a'] ) : 0;
    $b = isset( $_POST['b'] ) ? absint( $_POST['b'] ) : 0;
    $winner = isset( $_POST['winner'] ) ? absint( $_POST['winner'] ) : 0;

    if ( ! $a || ! $b || $a === $b || ! in_array( $winner, array( $a, $b ), true )
        || 'pz_person' !== get_post_type( $a ) || 'pz_person' !== get_post_type( $b ) ) {
        wp_send_json_error( array( 'message' => 'Neispravan glas.' ), 400 );
    }

    list( $pair_a, $pair_b ) = pzfilm_normalize_versus_pair( $a, $b );
    $voter = pzfilm_get_voter_token();

    global $wpdb;
    $table = $wpdb->prefix . 'pzfilm_movie_versus_votes';
    $existing = $wpdb->get_var( $wpdb->prepare( "SELECT winner_id FROM {$table} WHERE movie_a_id=%d AND movie_b_id=%d AND voter_token=%s LIMIT 1", $pair_a, $pair_b, $voter ) );
    if ( ! $existing ) {
        $wpdb->insert(
            $table,
            array( 'movie_a_id' => $pair_a, 'movie_b_id' => $pair_b, 'winner_id' => $winner, 'voter_token' => $voter, 'created_at' => current_time( 'mysql' ) ),
            array( '%d', '%d', '%d', '%s', '%s' )
        );
    }
    $stats = pzfilm_get_versus_stats( $pair_a, $pair_b );
    $stats['winner_id'] = $existing ? (int) $existing : $winner;
    wp_send_json_success( $stats );
}
add_action( 'wp_ajax_pzfilm_person_versus_vote', 'pzfilm_person_versus_vote_ajax' );
add_action( 'wp_ajax_nopriv_pzfilm_person_versus_vote', 'pzfilm_person_versus_vote_ajax' );

/* -------------------------------------------------------------------------
 * Sve za prikaz + SEO
 * ---------------------------------------------------------------------- */

function pzfilm_person_trivia( $post_id ) {
    $items = get_post_meta( $post_id, 'pz_trivia_sr', true );
    $out = array();
    foreach ( (array) $items as $t ) {
        $text = trim( (string) ( $t['text'] ?? '' ) );
        $url = esc_url_raw( (string) ( $t['url'] ?? '' ) );
        if ( '' !== $text && '' !== $url ) {
            $out[] = array( 'text' => $text, 'url' => $url );
        }
    }
    return $out;
}

function pzfilm_person_view( $post_id ) {
    static $memo = array();
    $post_id = absint( $post_id );
    if ( isset( $memo[ $post_id ] ) ) {
        return $memo[ $post_id ];
    }

    $name = trim( html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ) );
    $cache = pzfilm_person_cache_for_render( $post_id );
    $d = is_array( $cache['details'] ?? null ) ? $cache['details'] : array();
    $tmdb_id = absint( get_post_meta( $post_id, 'tmdb_person_id', true ) ) ?: absint( $d['tmdb_id'] ?? 0 );

    // v4 (C5): sporni podaci (izvori se ne slažu) ne prikazuju se nigde - ni u okviru ni u JSON-LD.
    $d = pzfilm_person_apply_disputed( $post_id, $d );

    $name_sr = trim( (string) get_post_meta( $post_id, 'pz_name_sr', true ) );
    if ( mb_strtolower( $name_sr ) === mb_strtolower( $name ) ) {
        $name_sr = '';
    }
    $bio_sr = trim( (string) get_post_meta( $post_id, 'pz_bio_sr', true ) );
    $trivia = pzfilm_person_trivia( $post_id );
    $meta_desc_sr = trim( (string) get_post_meta( $post_id, 'pz_meta_desc_sr', true ) );
    $sr_updated = (string) get_post_meta( $post_id, 'pz_sr_updated', true );

    $dept = (string) ( $d['known_for_department'] ?? '' );
    $gender = (int) ( $d['gender'] ?? 0 );
    $is_director = 'Directing' === $dept;
    if ( $is_director ) {
        $role_word = 1 === $gender ? 'rediteljka' : ( 2 === $gender ? 'reditelj' : 'reditelj/rediteljka' );
    } elseif ( 'Acting' === $dept || '' === $dept ) {
        $role_word = 1 === $gender ? 'glumica' : ( 2 === $gender ? 'glumac' : '' );
    } else {
        $role_word = '';
    }
    $born_word = 1 === $gender ? 'rođena' : ( 2 === $gender ? 'rođen' : '' );
    $known_word = 1 === $gender ? 'poznata' : ( 2 === $gender ? 'poznat' : '' );
    $died_word = 1 === $gender ? 'preminula' : ( 2 === $gender ? 'preminuo' : '' );

    // Filmografija (gluma; za reditelje i režija) sa linkovima na naše filmove.
    $acting = (array) ( $cache['movies'] ?? array() );
    $directed = (array) ( $cache['directed'] ?? array() );
    $all_tmdb = array_merge( array_column( $acting, 'tmdb_id' ), array_column( $directed, 'tmdb_id' ) );
    $ours = pzfilm_movie_posts_by_tmdb_ids( $all_tmdb );
    $link = static function ( $rows ) use ( $ours ) {
        foreach ( $rows as $i => $m ) {
            $pid = $ours[ (int) ( $m['tmdb_id'] ?? 0 ) ] ?? 0;
            $rows[ $i ]['post_id'] = $pid;
            $rows[ $i ]['permalink'] = $pid ? get_permalink( $pid ) : '';
            $rows[ $i ]['title_sr'] = $pid ? html_entity_decode( get_the_title( $pid ), ENT_QUOTES, 'UTF-8' ) : '';
            $rows[ $i ]['year'] = $m['year'] ?? ( ! empty( $m['release_date'] ) ? substr( $m['release_date'], 0, 4 ) : '' );
        }
        return $rows;
    };
    $acting = $link( $acting );
    $directed = $link( $directed );
    $main = ( $is_director && $directed ) ? $directed : $acting;

    // Poznat po: najgledaniji (vote_count), bez "Himself/Herself" uloga.
    $pool = array_values(
        array_filter(
            $main,
            static fn( $m ) => ! preg_match( '/\b(himself|herself|themselves|self|narrator \(voice\))\b/i', (string) ( $m['character'] ?? '' ) ) && ! empty( $m['year'] )
        )
    );
    usort( $pool, static fn( $a, $b ) => ( $b['vote_count'] ?? 0 ) <=> ( $a['vote_count'] ?? 0 ) ?: ( $b['popularity'] ?? 0 ) <=> ( $a['popularity'] ?? 0 ) );
    $known_for = array_slice( $pool, 0, 6 );

    $stats = is_array( $cache['stats'] ?? null ) ? $cache['stats'] : array();
    // v4.10 (8): "Karijera u brojkama" i dugme "Prikaži celu filmografiju (N)" broje ISTU listu - objavljeni filmovi sa
    // datumom, bez pojavljivanja kao sebe (Self/Herself/Himself). Najčešći žanr iz istih filmova; nerešeno -> zbir popularnosti.
    $filmography = pzfilm_person_film_list( $main );
    $stats = array_merge( $stats, pzfilm_person_film_stats( $filmography ) );
    $crew_depts = (array) ( $cache['crew_depts'] ?? array() );
    $on_site = count( array_filter( $filmography, static fn( $m ) => ! empty( $m['post_id'] ) ) );
    $stats['on_site'] = $on_site;
    if ( ! empty( $stats['best']['tmdb_id'] ) ) {
        $bpid = $ours[ (int) $stats['best']['tmdb_id'] ] ?? 0;
        $stats['best']['permalink'] = $bpid ? get_permalink( $bpid ) : '';
        $stats['best']['title_sr'] = $bpid ? html_entity_decode( get_the_title( $bpid ), ENT_QUOTES, 'UTF-8' ) : '';
    }
    if ( ! empty( $stats['first']['tmdb_id'] ) ) {
        $fpid = $ours[ (int) $stats['first']['tmdb_id'] ] ?? 0;
        $stats['first']['permalink'] = $fpid ? get_permalink( $fpid ) : '';
        $stats['first']['title_sr'] = $fpid ? html_entity_decode( get_the_title( $fpid ), ENT_QUOTES, 'UTF-8' ) : '';
    }

    $our_movie_ids = array_values( array_filter( array_column( $main, 'post_id' ) ) );
    $partners = pzfilm_person_partners( $post_id, $our_movie_ids, 6 );
    $list_posts = function_exists( 'pzfilm_posts_mentioning_movies' ) ? pzfilm_posts_mentioning_movies( $our_movie_ids, 6 ) : array();

    $career = '';
    if ( ! empty( $stats['first']['year'] ) ) {
        $last_year = (int) ( $stats['last']['year'] ?? 0 );
        $career = $stats['first']['year'] . '–' . ( $last_year && $last_year < (int) gmdate( 'Y' ) - 1 ? $last_year : 'danas' );
        if ( ! empty( $d['deathday'] ) && $last_year ) {
            $career = $stats['first']['year'] . '–' . $last_year;
        }
    }

    // Uvodna rečenica iz podataka.
    $title_for = static function ( $m ) {
        $t = $m['title'] ?? '';
        if ( ! empty( $m['title_sr'] ) && mb_strtolower( $m['title_sr'] ) !== mb_strtolower( $t ) ) {
            $t .= ' (' . $m['title_sr'] . ')';
        }
        return $t;
    };
    $display = $name . ( $name_sr ? ' (' . $name_sr . ')' : '' );
    if ( $role_word ) {
        $was = ! empty( $d['deathday'] ) ? ( 1 === $gender ? 'bila ' : ( 2 === $gender ? 'bio ' : '' ) ) : '';
        $intro = $display . ' je ' . $was . $role_word;
    } else {
        $intro = $display;
    }
    $bd = pzfilm_sr_date( $d['birthday'] ?? '' );
    if ( $bd ) {
        if ( $born_word ) {
            $intro .= ( $role_word ? ', ' : ' je ' ) . $born_word . ' ' . $bd;
        } else {
            $intro .= ( $role_word ? ', ' : ' – ' ) . 'datum rođenja: ' . $bd;
        }
        if ( ! empty( $d['place_of_birth'] ) ) {
            $intro .= ' (' . $d['place_of_birth'] . ')';
        }
    }
    $intro = rtrim( $intro, '.' ) . '.';
    if ( '' === trim( $role_word . $bd ) ) {
        $intro = $display . ' – ' . ( $is_director ? 'režija' : 'gluma' ) . ', filmografija i uloge.';
    }
    $kf_titles = array_map( $title_for, array_slice( $known_for, 0, 3 ) );
    if ( $kf_titles ) {
        $list = count( $kf_titles ) > 1 ? implode( ', ', array_slice( $kf_titles, 0, -1 ) ) . ' i ' . end( $kf_titles ) : $kf_titles[0];
        $intro .= ' ' . ( $known_word ? ucfirst( $known_word ) . ' je po filmovima ' : 'Najpoznatiji filmovi: ' ) . $list . '.';
    }

    // Head
    $suffixes = array( '– biografija, filmovi i uloge', '– biografija i filmovi', '– biografija' );
    $meta_title = '';
    foreach ( array( $name_sr ? "$name ($name_sr)" : $name, $name ) as $base ) {
        foreach ( $suffixes as $suf ) {
            if ( mb_strlen( $base . ' ' . $suf ) <= 65 ) {
                $meta_title = $base . ' ' . $suf;
                break 2;
            }
        }
    }
    if ( '' === $meta_title ) {
        $meta_title = pzfilm_mb_trim_to( $name, 65 );
    }
    $meta_description = $meta_desc_sr ?: pzfilm_mb_trim_to( $intro, 160 );

    $profile_path = (string) ( $d['profile_path'] ?? '' ) ?: (string) get_post_meta( $post_id, 'profile_path', true );
    $image = $profile_path ? 'https://image.tmdb.org/t/p/w300_and_h450_bestv2' . $profile_path : '';
    $image_large = $profile_path ? 'https://image.tmdb.org/t/p/w780' . $profile_path : '';

    $schema = array(
        '@context'    => 'https://schema.org',
        '@type'       => 'Person',
        'name'        => $name,
        'url'         => get_permalink( $post_id ),
        'description' => $meta_description,
    );
    $alt = array();
    if ( $name_sr ) {
        $alt[] = $name_sr;
        $alt[] = pzfilm_latin_to_cyrillic( $name_sr );
    }
    foreach ( pzfilm_person_alt_names( $post_id ) as $alt_name ) {
        if ( mb_strtolower( $alt_name ) !== mb_strtolower( $name ) ) {
            $alt[] = $alt_name;
            $alt[] = pzfilm_latin_to_cyrillic( $alt_name );
        }
    }
    if ( $alt ) {
        $schema['alternateName'] = array_values( array_unique( $alt ) );
    }
    if ( $image_large ) {
        // v4.12 (1): najveća dostupna veličina; sa Yoast-om se zamenjuje vezom na #primaryimage (wpseo_schema_graph).
        // $schema['image'] = $image_large;
        $schema['image'] = 'https://image.tmdb.org/t/p/original/' . ltrim( $profile_path, '/' );
    }
    if ( ! empty( $d['birthday'] ) ) {
        $schema['birthDate'] = $d['birthday'];
    } elseif ( ! empty( $d['birth_year'] ) ) {
        $schema['birthDate'] = $d['birth_year']; // samo godina (ISO 8601 dozvoljava YYYY)
    }
    if ( ! empty( $d['place_of_birth'] ) ) {
        $schema['birthPlace'] = array( '@type' => 'Place', 'name' => $d['place_of_birth'] );
    }
    if ( ! empty( $d['deathday'] ) ) {
        $schema['deathDate'] = $d['deathday'];
    }
    if ( $role_word ) {
        $schema['jobTitle'] = ucfirst( str_replace( 'reditelj/rediteljka', 'Režija', $role_word ) );
    }
    $same_as = array();
    if ( $tmdb_id ) {
        $same_as[] = 'https://www.themoviedb.org/person/' . $tmdb_id;
    }
    if ( ! empty( $d['imdb_id'] ) ) {
        $same_as[] = 'https://www.imdb.com/name/' . $d['imdb_id'] . '/';
    }
    if ( $same_as ) {
        $schema['sameAs'] = $same_as;
    }

    return $memo[ $post_id ] = compact(
        'name', 'name_sr', 'bio_sr', 'trivia', 'meta_desc_sr', 'sr_updated', 'd', 'tmdb_id', 'dept', 'gender', 'is_director',
        'role_word', 'acting', 'directed', 'main', 'filmography', 'crew_depts', 'known_for', 'stats', 'partners', 'list_posts', 'career', 'intro',
        'meta_title', 'meta_description', 'image', 'image_large', 'schema'
    );
}

/* -------------------------------------------------------------------------
 * Admin meta box za srpska polja
 * ---------------------------------------------------------------------- */

add_action(
    'add_meta_boxes',
    static function () {
        add_meta_box( 'pzfilm_person_sr', 'Srpski tekstovi (SEO)', 'pzfilm_person_sr_metabox', 'pz_person', 'normal', 'high' );
    }
);

function pzfilm_person_sr_metabox( $post ) {
    wp_nonce_field( 'pzfilm_person_sr', 'pzfilm_person_sr_nonce' );
    $trivia_lines = array();
    foreach ( pzfilm_person_trivia( $post->ID ) as $t ) {
        $trivia_lines[] = $t['text'] . ' | ' . $t['url'];
    }
    $updated = get_post_meta( $post->ID, 'pz_sr_updated', true );
    ?>
    <p><label><strong>Ime na srpskom (latinica)</strong> – npr. Džejson Stejtam; ćirilica se dobija automatski<br>
        <input type="text" name="pz_name_sr" class="widefat" value="<?php echo esc_attr( get_post_meta( $post->ID, 'pz_name_sr', true ) ); ?>"></label></p>
    <p><label><strong>Drugi oblici imena</strong> – razdvojeni zarezom (npr. oblik sa srpske Wikipedije kad se razlikuje od onog iz pretrage); idu samo u schema alternateName<br>
        <input type="text" name="pz_name_alt_sr" class="widefat" value="<?php echo esc_attr( implode( ', ', pzfilm_person_alt_names( $post->ID ) ) ); ?>"></label></p>
    <p><label><strong>Biografija (150–250 reči)</strong><br>
        <textarea name="pz_bio_sr" class="widefat" rows="10"><?php echo esc_textarea( get_post_meta( $post->ID, 'pz_bio_sr', true ) ); ?></textarea></label></p>
    <p><label><strong>Zanimljivosti</strong> – jedna po redu, format: <code>tekst | https://izvor</code><br>
        <textarea name="pz_trivia_sr" class="widefat" rows="6"><?php echo esc_textarea( implode( "\n", $trivia_lines ) ); ?></textarea></label></p>
    <p><label><strong>Meta opis (140–160 znakova)</strong><br>
        <input type="text" name="pz_meta_desc_sr" class="widefat" maxlength="200" value="<?php echo esc_attr( get_post_meta( $post->ID, 'pz_meta_desc_sr', true ) ); ?>"></label></p>
    <p><strong>Sporni podaci</strong> (izvori se ne slažu – ne prikazuju se ni u okviru ni u schema-i)<br>
        <label>Datum rođenja:
            <select name="pz_birth_hide">
                <?php $bh = (string) get_post_meta( $post->ID, 'pz_birth_hide', true ); ?>
                <option value="" <?php selected( $bh, '' ); ?>>prikaži</option>
                <option value="year" <?php selected( $bh, 'year' ); ?>>samo godina</option>
                <option value="all" <?php selected( $bh, 'all' ); ?>>sakrij</option>
            </select></label>
        &nbsp; <label><input type="checkbox" name="pz_birthplace_hide" value="1" <?php checked( get_post_meta( $post->ID, 'pz_birthplace_hide', true ), '1' ); ?>> sakrij mesto rođenja</label></p>
    <p class="description">Poslednja izmena srpskih tekstova: <?php echo $updated ? esc_html( $updated ) : '–'; ?></p>
    <?php
}

add_action(
    'save_post_pz_person',
    static function ( $post_id ) {
        if ( ! isset( $_POST['pzfilm_person_sr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pzfilm_person_sr_nonce'] ) ), 'pzfilm_person_sr' ) ) {
            return;
        }
        if ( wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $before = array(
            get_post_meta( $post_id, 'pz_name_sr', true ),
            get_post_meta( $post_id, 'pz_bio_sr', true ),
            get_post_meta( $post_id, 'pz_trivia_sr', true ),
            get_post_meta( $post_id, 'pz_meta_desc_sr', true ),
            pzfilm_person_alt_names( $post_id ),
        );
        $trivia = array();
        foreach ( preg_split( '/\r\n|\r|\n/', (string) wp_unslash( $_POST['pz_trivia_sr'] ?? '' ) ) as $line ) {
            $parts = array_map( 'trim', explode( '|', $line ) );
            if ( count( $parts ) >= 2 && '' !== $parts[0] ) {
                $url = esc_url_raw( array_pop( $parts ) );
                if ( $url ) {
                    $trivia[] = array( 'text' => sanitize_text_field( implode( ' | ', $parts ) ), 'url' => $url );
                }
            }
        }
        $after = array(
            sanitize_text_field( wp_unslash( $_POST['pz_name_sr'] ?? '' ) ),
            sanitize_textarea_field( wp_unslash( $_POST['pz_bio_sr'] ?? '' ) ),
            $trivia,
            sanitize_text_field( wp_unslash( $_POST['pz_meta_desc_sr'] ?? '' ) ),
            pzfilm_clean_alt_names( (string) wp_unslash( $_POST['pz_name_alt_sr'] ?? '' ) ),
        );
        $keys = array( 'pz_name_sr', 'pz_bio_sr', 'pz_trivia_sr', 'pz_meta_desc_sr', 'pz_name_alt_sr' );
        foreach ( $keys as $i => $k ) {
            if ( '' === $after[ $i ] || array() === $after[ $i ] ) {
                delete_post_meta( $post_id, $k );
            } else {
                update_post_meta( $post_id, $k, $after[ $i ] );
            }
        }
        $bh = sanitize_key( wp_unslash( $_POST['pz_birth_hide'] ?? '' ) );
        if ( in_array( $bh, array( 'year', 'all' ), true ) ) {
            update_post_meta( $post_id, 'pz_birth_hide', $bh );
        } else {
            delete_post_meta( $post_id, 'pz_birth_hide' );
        }
        if ( ! empty( $_POST['pz_birthplace_hide'] ) ) {
            update_post_meta( $post_id, 'pz_birthplace_hide', '1' );
        } else {
            delete_post_meta( $post_id, 'pz_birthplace_hide' );
        }
        if ( $before != $after ) { // phpcs:ignore Universal.Operators.StrictComparisons
            update_post_meta( $post_id, 'pz_sr_updated', current_time( 'Y-m-d' ) );
        }
    }
);

/* -------------------------------------------------------------------------
 * Uvoz JSON-a sa validacijom
 * ---------------------------------------------------------------------- */

/**
 * $data: [ {tmdb_id, name, pz_name_sr, pz_name_alt_sr?: [..], pz_birth_hide?: year|all, pz_birthplace_hide?: bool, pz_bio_sr, pz_trivia_sr: [{text,url}], pz_meta_desc_sr}, ... ]
 * ili { "people": [ ... ] }. $dry_run = true => samo provera.
 */
function pzfilm_sr_import( $data, $dry_run = true ) {
    $people = isset( $data['people'] ) && is_array( $data['people'] ) ? $data['people'] : $data;
    $report = array( 'dry_run' => $dry_run, 'total' => 0, 'valid' => 0, 'invalid' => 0, 'missing' => 0, 'written' => 0, 'rows' => array() );
    global $wpdb;

    foreach ( (array) $people as $p ) {
        if ( ! is_array( $p ) ) {
            continue;
        }
        $report['total']++;
        $msgs = array();
        $tmdb_id = absint( $p['tmdb_id'] ?? 0 );
        $name_sr = trim( (string) ( $p['pz_name_sr'] ?? '' ) );
        $bio = trim( (string) ( $p['pz_bio_sr'] ?? '' ) );
        $meta = trim( (string) ( $p['pz_meta_desc_sr'] ?? '' ) );
        $trivia = is_array( $p['pz_trivia_sr'] ?? null ) ? $p['pz_trivia_sr'] : array();
        $alt_names = pzfilm_clean_alt_names( $p['pz_name_alt_sr'] ?? array() );
        $birth_hide = in_array( (string) ( $p['pz_birth_hide'] ?? '' ), array( 'year', 'all' ), true ) ? (string) $p['pz_birth_hide'] : '';
        $birthplace_hide = ! empty( $p['pz_birthplace_hide'] );

        if ( ! $tmdb_id ) {
            $msgs[] = 'nema tmdb_id';
        }
        if ( '' === $name_sr ) {
            $msgs[] = 'prazno pz_name_sr';
        }
        if ( '' === $bio ) {
            $msgs[] = 'prazno pz_bio_sr';
        } else {
            $words = count( preg_split( '/\s+/u', $bio ) );
            if ( $words < 150 || $words > 250 ) {
                $msgs[] = "biografija ima $words reči (150–250)";
            }
            if ( ! preg_match( '/[čćžšđČĆŽŠĐ]/u', $bio ) ) {
                $msgs[] = 'biografija bez dijakritike';
            }
            if ( preg_match( '/\p{Cyrillic}/u', $bio ) ) {
                $msgs[] = 'biografija sadrži ćirilicu';
            }
        }
        if ( '' === $meta ) {
            $msgs[] = 'prazno pz_meta_desc_sr';
        } else {
            $len = mb_strlen( $meta );
            if ( $len < 140 || $len > 160 ) {
                $msgs[] = "meta opis ima $len znakova (140–160)";
            }
            if ( ! preg_match( '/[čćžšđČĆŽŠĐ]/u', $meta ) ) {
                $msgs[] = 'meta opis bez dijakritike';
            }
        }
        if ( count( $trivia ) < 3 || count( $trivia ) > 5 ) {
            $msgs[] = 'zanimljivosti: ' . count( $trivia ) . ' (treba 3–5)';
        }
        $clean_trivia = array();
        foreach ( $trivia as $i => $t ) {
            $text = trim( (string) ( $t['text'] ?? '' ) );
            $url = trim( (string) ( $t['url'] ?? '' ) );
            if ( '' === $text ) {
                $msgs[] = 'zanimljivost ' . ( $i + 1 ) . ' bez teksta';
            }
            if ( ! preg_match( '~^https?://[^\s]+\.[^\s]+~i', $url ) ) {
                $msgs[] = 'zanimljivost ' . ( $i + 1 ) . ' bez ispravnog URL-a';
            } elseif ( preg_match( '~imdb\.com/.*/trivia~i', $url ) ) {
                $msgs[] = 'zanimljivost ' . ( $i + 1 ) . ': IMDb trivia nije dozvoljen izvor';
            }
            $clean_trivia[] = array( 'text' => sanitize_text_field( $text ), 'url' => esc_url_raw( $url ) );
        }

        $post_id = $tmdb_id ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID=pm.post_id AND p.post_type='pz_person' AND p.post_status='publish' WHERE pm.meta_key='tmdb_person_id' AND pm.meta_value=%s ORDER BY pm.post_id ASC LIMIT 1", (string) $tmdb_id ) ) : 0;

        $row = array( 'tmdb_id' => $tmdb_id, 'name_sr' => $name_sr, 'post_id' => $post_id, 'status' => '', 'messages' => $msgs );

        if ( $msgs ) {
            $report['invalid']++;
            $row['status'] = 'greška';
        } else {
            $report['valid']++;
            $row['status'] = $post_id ? ( $dry_run ? 'spremno' : 'upisano' ) : 'nema na sajtu';
        }
        if ( ! $post_id ) {
            $report['missing']++;
            if ( ! $msgs ) {
                $row['messages'][] = 'glumac ne postoji na sajtu - preskočen (ne pravi se novi post)';
            }
        }

        if ( ! $dry_run && ! $msgs && $post_id ) {
            update_post_meta( $post_id, 'pz_name_sr', sanitize_text_field( $name_sr ) );
            update_post_meta( $post_id, 'pz_bio_sr', sanitize_textarea_field( $bio ) );
            update_post_meta( $post_id, 'pz_trivia_sr', $clean_trivia );
            update_post_meta( $post_id, 'pz_meta_desc_sr', sanitize_text_field( $meta ) );
            if ( $birth_hide ) {
                update_post_meta( $post_id, 'pz_birth_hide', $birth_hide );
            } else {
                delete_post_meta( $post_id, 'pz_birth_hide' );
            }
            if ( $birthplace_hide ) {
                update_post_meta( $post_id, 'pz_birthplace_hide', '1' );
            } else {
                delete_post_meta( $post_id, 'pz_birthplace_hide' );
            }
            if ( $alt_names ) {
                update_post_meta( $post_id, 'pz_name_alt_sr', $alt_names );
            } else {
                delete_post_meta( $post_id, 'pz_name_alt_sr' );
            }
            update_post_meta( $post_id, 'pz_sr_updated', current_time( 'Y-m-d' ) );
            delete_transient( 'pzfilm_partners_' . $post_id );
            $report['written']++;
        }
        $report['rows'][] = $row;
    }
    return $report;
}

/**
 * Pravilo za srpske tekstove: naziv filma ostaje u originalu, uz srpski naslov u zagradi ako film
 * imamo u bazi. Radi se pri prikazu (ne menja upisani tekst), samo za filmove iz filmografije osobe,
 * samo prvo pojavljivanje i samo kada se srpski naslov razlikuje i već nije naveden.
 */
function pzfilm_annotate_sr_titles( $text, $credits ) {
    $text = (string) $text;
    $pairs = array();
    foreach ( (array) $credits as $m ) {
        $orig = trim( (string) ( $m['title'] ?? '' ) );
        $sr = trim( (string) ( $m['title_sr'] ?? '' ) );
        if ( '' === $orig || '' === $sr || mb_strtolower( $orig ) === mb_strtolower( $sr ) || mb_strlen( $orig ) < 3 ) {
            continue;
        }
        $pairs[ $orig ] = $sr;
    }
    uksort( $pairs, static fn( $a, $b ) => mb_strlen( $b ) <=> mb_strlen( $a ) );
    foreach ( $pairs as $orig => $sr ) {
        if ( false !== mb_strpos( $text, '(' . $sr . ')' ) ) {
            continue;
        }
        $re = '~(?<![\p{L}\p{N}])' . preg_quote( $orig, '~' ) . '(?![\p{L}\p{N}:])~u';
        $text = preg_replace( $re, $orig . ' (' . $sr . ')', $text, 1 );
    }
    return $text;
}

/* -------------------------------------------------------------------------
 * Slika za deljenje (og:image) 1200x630: zamućena pozadina, portret, ime i srpsko ime.
 * TMDB portret je 2:3 i mreže (Facebook, WhatsApp, Viber) ga loše seku. Slika se pravi jednom
 * (pri prvom zahtevu crawler-a) i čuva u uploads/pz-og/; v= se menja kad se promeni slika ili ime.
 * ---------------------------------------------------------------------- */

const PZFILM_OG_VERSION = 3;

function pzfilm_person_og_image_url( $post_id ) {
    $profile = (string) get_post_meta( $post_id, 'profile_path', true );
    if ( '' === $profile || ! function_exists( 'imagecreatetruecolor' ) ) {
        return '';
    }
    $sig = substr( md5( PZFILM_OG_VERSION . '|' . $profile . '|' . get_the_title( $post_id ) . '|' . get_post_meta( $post_id, 'pz_name_sr', true ) ), 0, 10 );
    return add_query_arg( array( 'pz_og' => (int) $post_id, 'v' => $sig ), home_url( '/' ) );
}

add_action(
    'init',
    static function () {
        if ( empty( $_GET['pz_og'] ) ) {
            return;
        }
        $post_id = absint( $_GET['pz_og'] );
        $v = isset( $_GET['v'] ) ? preg_replace( '/[^a-f0-9]/', '', (string) $_GET['v'] ) : '';
        $post = $post_id ? get_post( $post_id ) : null;
        if ( ! $post || 'pz_person' !== $post->post_type || 'publish' !== $post->post_status || '' === $v ) {
            status_header( 404 );
            exit;
        }
        $up = wp_upload_dir();
        $dir = trailingslashit( $up['basedir'] ) . 'pz-og';
        $file = $dir . '/person-' . $post_id . '-' . $v . '.jpg';
        if ( ! file_exists( $file ) ) {
            // Pravljenje slike je skupo (preuzimanje + GD) - limit po IP-u; gotova slika se ne broji.
            if ( function_exists( 'pzfilm_rate_limit' ) && ! pzfilm_rate_limit( 'og_image', 60 ) ) {
                status_header( 429 );
                exit;
            }
            wp_mkdir_p( $dir );
            foreach ( (array) glob( $dir . '/person-' . $post_id . '-*.jpg' ) as $old ) {
                @unlink( $old ); // stare verzije (promenjena slika ili ime)
            }
            if ( ! pzfilm_person_og_render( $post_id, $file ) ) {
                $fallback = 'https://image.tmdb.org/t/p/w780' . get_post_meta( $post_id, 'profile_path', true );
                wp_redirect( $fallback, 302 );
                exit;
            }
        }
        header( 'Content-Type: image/jpeg' );
        header( 'Content-Length: ' . filesize( $file ) );
        header( 'Cache-Control: public, max-age=2592000' );
        readfile( $file );
        exit;
    },
    1
);

function pzfilm_person_og_render( $post_id, $file ) {
    $profile = (string) get_post_meta( $post_id, 'profile_path', true );
    $res = wp_remote_get( 'https://image.tmdb.org/t/p/w780' . $profile, array( 'timeout' => 12 ) );
    if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
        return false;
    }
    $src = @imagecreatefromstring( wp_remote_retrieve_body( $res ) );
    if ( ! $src ) {
        return false;
    }
    $W = 1200;
    $H = 630;
    $sw = imagesx( $src );
    $sh = imagesy( $src );
    $im = imagecreatetruecolor( $W, $H );

    // Pozadina: portret razvučen preko cele slike, jako zamućen (blur na umanjenoj kopiji = brže i mekše).
    $small = imagecreatetruecolor( 120, 63 );
    $crop_h = (int) round( $sw * $H / $W );
    imagecopyresampled( $small, $src, 0, 0, 0, (int) max( 0, ( $sh - $crop_h ) * 0.25 ), 120, 63, $sw, min( $sh, $crop_h ) );
    for ( $i = 0; $i < 6; $i++ ) {
        imagefilter( $small, IMG_FILTER_GAUSSIAN_BLUR );
    }
    // Uvećanje u dva koraka + blur posle svakog, da pozadina ne bude "kockasta".
    $mid = imagecreatetruecolor( 400, 210 );
    imagecopyresampled( $mid, $small, 0, 0, 0, 0, 400, 210, 120, 63 );
    imagedestroy( $small );
    for ( $i = 0; $i < 4; $i++ ) {
        imagefilter( $mid, IMG_FILTER_GAUSSIAN_BLUR );
    }
    imagecopyresampled( $im, $mid, 0, 0, 0, 0, $W, $H, 400, 210 );
    imagedestroy( $mid );
    for ( $i = 0; $i < 3; $i++ ) {
        imagefilter( $im, IMG_FILTER_GAUSSIAN_BLUR );
    }

    // Tamni sloj (brand #06131E), jači sa desne strane gde je tekst.
    for ( $x = 0; $x < $W; $x += 4 ) {
        $alpha = (int) max( 8, 50 - ( $x / $W ) * 46 ); // 127 = providno, 0 = puno
        imagefilledrectangle( $im, $x, 0, $x + 3, $H, imagecolorallocatealpha( $im, 6, 19, 30, $alpha ) );
    }

    // Portret sa zelenim okvirom.
    $ph = 510;
    $pw = 340;
    $px = 70;
    $py = (int) ( ( $H - $ph ) / 2 );
    $green = imagecolorallocate( $im, 24, 191, 124 );
    imagefilledrectangle( $im, $px - 4, $py - 4, $px + $pw + 3, $py + $ph + 3, $green );
    imagecopyresampled( $im, $src, $px, $py, 0, 0, $pw, $ph, $sw, (int) min( $sh, round( $sw * 1.5 ) ) );
    imagedestroy( $src );

    $fonts = get_template_directory() . '/resources/fonts/';
    $f_head = $fonts . 'Unbounded/Unbounded-VariableFont_wght.ttf';
    $f_body = $fonts . 'Red_Hat_Display/RedHatDisplay-VariableFont_wght.ttf';
    $white = imagecolorallocate( $im, 255, 255, 255 );
    $light = imagecolorallocate( $im, 179, 194, 205 );
    $tx = $px + $pw + 60;
    $max_w = $W - $tx - 60;

    $v = pzfilm_person_view( $post_id );
    $name = html_entity_decode( (string) $v['name'], ENT_QUOTES, 'UTF-8' );
    $name_sr = (string) $v['name_sr'];

    // Ime: smanjuje se dok ne stane u najviše dva reda.
    $lines = array();
    $size = 54;
    for ( ; $size >= 34; $size -= 4 ) {
        $lines = pzfilm_og_wrap( $name, $f_head, $size, $max_w );
        if ( count( $lines ) <= 2 ) {
            break;
        }
    }
    $lines = array_slice( $lines, 0, 2 );

    $role = trim( ucfirst( (string) $v['role_word'] ) . ( ! empty( $v['stats']['count'] ) ? ', ' . $v['stats']['count'] . ' filmova' : '' ), ' ,' );
    $block_h = 40 + count( $lines ) * ( $size + 18 ) + ( $name_sr ? 56 : 0 );
    $y = (int) ( ( $H - $block_h ) / 2 ) + 10;

    if ( $role ) {
        imagettftext( $im, 22, 0, $tx, $y, $green, $f_body, mb_strtoupper( $role ) );
    }
    $y += 26;
    foreach ( $lines as $line ) {
        $y += $size + 18;
        imagettftext( $im, $size, 0, $tx, $y, $white, $f_head, $line );
    }
    if ( $name_sr ) {
        $y += 56;
        imagettftext( $im, 30, 0, $tx, $y, $green, $f_head, $name_sr );
    }

    // Potpis sajta dole desno.
    imagefilledellipse( $im, $tx + 8, $H - 58, 14, 14, $green );
    imagettftext( $im, 22, 0, $tx + 26, $H - 50, $light, $f_body, 'preporukazafilm.com' );

    $ok = imagejpeg( $im, $file, 86 );
    imagedestroy( $im );
    return $ok;
}

/** Prelama tekst na redove koji staju u $max_w piksela. */
function pzfilm_og_wrap( $text, $font, $size, $max_w ) {
    $lines = array();
    $cur = '';
    foreach ( preg_split( '/\s+/u', trim( $text ) ) as $word ) {
        $try = '' === $cur ? $word : $cur . ' ' . $word;
        $box = imagettfbbox( $size, 0, $font, $try );
        if ( abs( $box[2] - $box[0] ) > $max_w && '' !== $cur ) {
            $lines[] = $cur;
            $cur = $word;
        } else {
            $cur = $try;
        }
    }
    if ( '' !== $cur ) {
        $lines[] = $cur;
    }
    return $lines;
}


/* -------------------------------------------------------------------------
 * v4.10 (8): filmografija, brojke, zanimanje, mesto rođenja
 * ---------------------------------------------------------------------- */

/** Uloga u kojoj osoba igra sebe (Self, Herself, Himself, "sebe"). */
function pzfilm_person_is_self( $m ) {
    return (bool) preg_match( '/\b(himself|herself|themselves|self)\b|\bsebe\b/iu', (string) ( $m['character'] ?? '' ) );
}

/** Lista za filmografiju i brojke: objavljeni filmovi sa datumom, bez pojavljivanja kao sebe (najnoviji prvi). */
function pzfilm_person_film_list( $main ) {
    $today = gmdate( 'Y-m-d' );
    return array_values(
        array_filter(
            (array) $main,
            static fn( $m ) => ! empty( $m['release_date'] ) && $m['release_date'] <= $today && ! pzfilm_person_is_self( $m )
        )
    );
}

/** count, first, last, best, top_genre iz liste filmova (ista pravila kao keš, ali bez "Self" zasluga). */
function pzfilm_person_film_stats( $list ) {
    $out = array( 'count' => count( $list ), 'first' => null, 'last' => null, 'best' => null, 'top_genre' => '', 'top_genre_id' => 0 );
    if ( ! $list ) {
        return $out;
    }
    $out['last']  = $list[0];
    $out['first'] = $list[ count( $list ) - 1 ];
    foreach ( array( 500, 100, 30 ) as $min ) {
        $pool = array_filter( $list, static fn( $m ) => ( $m['vote_count'] ?? 0 ) >= $min );
        if ( $pool ) {
            usort( $pool, static fn( $a, $b ) => $b['vote_average'] <=> $a['vote_average'] );
            $out['best'] = reset( $pool );
            break;
        }
    }
    $count = array();
    $pop   = array();
    foreach ( $list as $m ) {
        foreach ( (array) ( $m['genre_ids'] ?? array() ) as $g ) {
            if ( 10770 === (int) $g ) {
                continue; // "TV film" nije žanr
            }
            $count[ $g ] = ( $count[ $g ] ?? 0 ) + 1;
            $pop[ $g ]   = ( $pop[ $g ] ?? 0 ) + (float) ( $m['popularity'] ?? 0 );
        }
    }
    if ( $count && count( $list ) >= 3 ) {
        uksort( $count, static fn( $a, $b ) => ( $count[ $b ] <=> $count[ $a ] ) ?: ( ( $pop[ $b ] ?? 0 ) <=> ( $pop[ $a ] ?? 0 ) ) );
        $top = array_key_first( $count );
        if ( isset( PZFILM_TMDB_GENRES[ $top ] ) ) {
            $out['top_genre']    = PZFILM_TMDB_GENRES[ $top ];
            $out['top_genre_id'] = (int) $top;
        }
    }
    return $out;
}

/** Slug naše kategorije za TMDB žanr (za link "Najčešći žanr"), '' ako ne postoji. */
function pzfilm_tmdb_genre_category_url( $genre_id ) {
    $map  = array( 28 => 'akcioni', 12 => 'avanturisticki', 16 => 'crtani', 35 => 'komedija', 80 => 'krimi', 99 => 'dokumentarni', 18 => 'drama', 10751 => 'porodicni', 14 => 'fantastika', 36 => 'istorijski', 27 => 'horor', 10402 => 'muzicki', 9648 => 'misterija', 10749 => 'ljubavni', 878 => 'naucna-fantastika', 53 => 'triler', 10752 => 'ratni', 37 => 'vestern' );
    $slug = $map[ (int) $genre_id ] ?? '';
    $term = $slug ? get_category_by_slug( $slug ) : null;
    return ( $term && $term->count > 0 ) ? get_category_link( $term->term_id ) : '';
}

/**
 * "Zanimanje" za Ukratko: imenica po polu (TMDB 1 = žensko, 2 = muško) i odeljenjima sa zaslugama, najviše dva,
 * spojena sa "i" ("Glumica i rediteljka"). Pol nepoznat -> null (ostaje stari tekst).
 * Prag za drugo zanimanje: režija 1 film, scenario i produkcija 3 filma (scenario/produkcija se popunjavaju posle
 * sledećeg osvežavanja keša glumca sa TMDB-a, crew_depts).
 */
function pzfilm_person_occupation( $v ) {
    $g = (int) ( $v['gender'] ?? 0 );
    if ( 1 !== $g && 2 !== $g ) {
        return null;
    }
    $nouns  = array(
        'Acting'     => array( 'glumica', 'glumac' ),
        'Directing'  => array( 'rediteljka', 'reditelj' ),
        'Writing'    => array( 'scenaristkinja', 'scenarista' ),
        'Production' => array( 'producentkinja', 'producent' ),
    );
    $acting = count( array_filter( (array) ( $v['acting'] ?? array() ), static fn( $m ) => ! pzfilm_person_is_self( $m ) ) );
    $counts = array(
        'Acting'     => $acting,
        'Directing'  => count( (array) ( $v['directed'] ?? array() ) ),
        'Writing'    => (int) ( $v['crew_depts']['Writing'] ?? 0 ),
        'Production' => (int) ( $v['crew_depts']['Production'] ?? 0 ),
    );
    $min     = array( 'Acting' => 1, 'Directing' => 1, 'Writing' => 3, 'Production' => 3 );
    $primary = isset( $nouns[ $v['dept'] ?? '' ] ) ? $v['dept'] : ( $acting ? 'Acting' : '' );
    if ( ! $primary ) {
        return null;
    }
    $second = '';
    $best   = 0;
    foreach ( $counts as $dept => $n ) {
        if ( $dept !== $primary && $n >= $min[ $dept ] && $n > $best ) {
            $second = $dept;
            $best   = $n;
        }
    }
    $i   = 1 === $g ? 0 : 1;
    $out = ucfirst( $nouns[ $primary ][ $i ] );
    if ( $second ) {
        $out .= ' i ' . $nouns[ $second ][ $i ];
    }
    return $out;
}

/** Mesto rođenja: grad ostaje kako ga daje TMDB, država (poslednji deo) se prevodi. */
function pzfilm_place_of_birth_sr( $place ) {
    $place = trim( (string) $place );
    if ( '' === $place ) {
        return '';
    }
    $countries = array(
        'USA' => 'SAD', 'U.S.A.' => 'SAD', 'United States' => 'SAD', 'United States of America' => 'SAD', 'US' => 'SAD',
        'UK' => 'Velika Britanija', 'United Kingdom' => 'Velika Britanija', 'England' => 'Engleska', 'Scotland' => 'Škotska',
        'Wales' => 'Vels', 'Northern Ireland' => 'Severna Irska', 'Canada' => 'Kanada', 'Australia' => 'Australija',
        'France' => 'Francuska', 'Germany' => 'Nemačka', 'West Germany' => 'Zapadna Nemačka', 'Italy' => 'Italija',
        'Spain' => 'Španija', 'Ireland' => 'Irska', 'Serbia' => 'Srbija', 'Yugoslavia' => 'Jugoslavija',
        'New Zealand' => 'Novi Zeland', 'Mexico' => 'Meksiko', 'Brazil' => 'Brazil', 'Argentina' => 'Argentina',
        'Sweden' => 'Švedska', 'Norway' => 'Norveška', 'Denmark' => 'Danska', 'Netherlands' => 'Holandija',
        'Belgium' => 'Belgija', 'Switzerland' => 'Švajcarska', 'Austria' => 'Austrija', 'Poland' => 'Poljska',
        'Russia' => 'Rusija', 'Ukraine' => 'Ukrajina', 'Israel' => 'Izrael', 'Japan' => 'Japan', 'China' => 'Kina',
        'Hong Kong' => 'Hongkong', 'South Korea' => 'Južna Koreja', 'India' => 'Indija', 'South Africa' => 'Južna Afrika',
        'Puerto Rico' => 'Portoriko', 'Cuba' => 'Kuba', 'Chile' => 'Čile', 'Colombia' => 'Kolumbija', 'Greece' => 'Grčka',
        'Croatia' => 'Hrvatska', 'Bosnia and Herzegovina' => 'Bosna i Hercegovina', 'Montenegro' => 'Crna Gora',
        'Hungary' => 'Mađarska', 'Czech Republic' => 'Češka', 'Czechoslovakia' => 'Čehoslovačka', 'Romania' => 'Rumunija',
        'Turkey' => 'Turska', 'Lebanon' => 'Liban', 'Iran' => 'Iran', 'Taiwan' => 'Tajvan', 'Philippines' => 'Filipini',
        'Kenya' => 'Kenija', 'Nigeria' => 'Nigerija', 'Jamaica' => 'Jamajka', 'Portugal' => 'Portugalija', 'Finland' => 'Finska',
        'Iceland' => 'Island', 'Soviet Union' => 'Sovjetski Savez', 'USSR' => 'SSSR',
    );
    $parts = array_map( 'trim', explode( ',', $place ) );
    $last  = array_pop( $parts );
    $key   = rtrim( $last, '.' );
    $tr    = $countries[ $last ] ?? ( $countries[ $key ] ?? $last );
    $parts[] = $tr;
    return implode( ', ', $parts );
}

/* -------------------------------------------------------------------------
 * v4.12 (1): fotografija glumca kao featured image.
 * Filmovi ne koriste priloge iz Media Library: slika je spoljni TMDb URL iz meta polja (poster_path).
 * Glumci rade isto: profile_path -> image.tmdb.org, bez preuzimanja fajlova i bez _thumbnail_id.
 * has_post_thumbnail() i get_the_post_thumbnail() rade preko filtera, pa šabloni i kartice ne trebaju poseban kod.
 * Napomena: get_the_post_thumbnail_url() u WP jezgru vraća false pre filtera kad nema priloga - za URL koristiti
 * pzfilm_person_photo_url(). Važi za sve glumce sa fotografijom odjednom (i grupe 1-100 i kontrolnu grupu).
 * ---------------------------------------------------------------------- */

/** TMDb veličine fotografije glumca: oznaka => [putanja, širina, visina] (2:3; h632 je visina, širina ~421). */
function pzfilm_person_photo_sizes() {
    return array(
        'w185'     => array( 'w185', 185, 278 ),
        'w300'     => array( 'w300_and_h450_bestv2', 300, 450 ),
        'h632'     => array( 'h632', 421, 632 ),
        'original' => array( 'original', 0, 0 ),
    );
}

function pzfilm_person_photo_path( $post_id ) {
    $post_id = (int) $post_id;
    if ( ! $post_id || 'pz_person' !== get_post_type( $post_id ) ) {
        return '';
    }
    $p = trim( (string) get_post_meta( $post_id, 'profile_path', true ) );
    return '' === $p ? '' : '/' . ltrim( $p, '/' );
}

function pzfilm_person_photo_url( $post_id, $size = 'h632' ) {
    $path = pzfilm_person_photo_path( $post_id );
    if ( '' === $path ) {
        return '';
    }
    $sizes = pzfilm_person_photo_sizes();
    $seg = $sizes[ $size ][0] ?? 'h632';
    return 'https://image.tmdb.org/t/p/' . $seg . $path;
}

/** srcset sa TMDb veličinama (w185, w300, h632). */
function pzfilm_person_photo_srcset( $post_id ) {
    $out = array();
    foreach ( array( 'w185', 'w300', 'h632' ) as $k ) {
        $url = pzfilm_person_photo_url( $post_id, $k );
        if ( '' !== $url ) {
            $out[] = $url . ' ' . pzfilm_person_photo_sizes()[ $k ][1] . 'w';
        }
    }
    return implode( ', ', $out );
}

/** Alt tekst: "Ime (Ime na srpskom)", a bez srpskog imena samo ime. */
function pzfilm_person_photo_alt( $post_id ) {
    $name = trim( html_entity_decode( get_the_title( $post_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
    $sr = trim( (string) get_post_meta( $post_id, 'pz_name_sr', true ) );
    return ( '' !== $sr && mb_strtolower( $sr ) !== mb_strtolower( $name ) ) ? $name . ' (' . $sr . ')' : $name;
}

add_filter(
    'has_post_thumbnail',
    static function ( $has, $post, $thumbnail_id ) {
        if ( $has ) {
            return $has;
        }
        $post = get_post( $post );
        return ( $post && 'pz_person' === $post->post_type && '' !== pzfilm_person_photo_path( $post->ID ) ) ? true : $has;
    },
    10,
    3
);

add_filter(
    'post_thumbnail_html',
    static function ( $html, $post_id, $thumbnail_id, $size, $attr ) {
        if ( '' !== (string) $html || 'pz_person' !== get_post_type( $post_id ) || '' === pzfilm_person_photo_path( $post_id ) ) {
            return $html;
        }
        // thumbnail/medium -> w185, sve ostalo -> h632; srcset pokriva ekrane veće gustine.
        $key = in_array( $size, array( 'thumbnail', 'medium', 'w185' ), true ) ? 'w185' : 'h632';
        $dims = pzfilm_person_photo_sizes()[ $key ];
        $attr = wp_parse_args(
            (array) $attr,
            array(
                'src'      => pzfilm_person_photo_url( $post_id, $key ),
                'srcset'   => pzfilm_person_photo_srcset( $post_id ),
                'sizes'    => $dims[1] . 'px',
                'width'    => $dims[1],
                'height'   => $dims[2],
                'alt'      => pzfilm_person_photo_alt( $post_id ),
                'loading'  => 'lazy',
                'decoding' => 'async',
                'class'    => 'pz-person-photo',
            )
        );
        if ( false === $attr['loading'] || '' === $attr['loading'] ) {
            unset( $attr['loading'] );
        }
        $out = '<img';
        foreach ( $attr as $k => $v ) {
            $out .= ' ' . esc_attr( $k ) . '="' . ( 'src' === $k ? esc_url( $v ) : esc_attr( (string) $v ) ) . '"';
        }
        return $out . '>';
    },
    10,
    5
);

/**
 * Yoast graf na stranici glumca sa fotografijom: jedan ImageObject (#primaryimage), WebPage.primaryImageOfPage i
 * WebPage.image pokazuju na njega, Person.image takođe ({"@id"}). Sve u istom (jedinom) Yoast JSON-LD bloku.
 * Glumac bez fotografije: bez slike u schemi i bez generičke zamene.
 */
add_filter(
    'wpseo_schema_graph',
    static function ( $graph ) {
        if ( ! is_array( $graph ) || ! is_singular( 'pz_person' ) ) {
            return $graph;
        }
        $post_id = (int) get_queried_object_id();
        $url = pzfilm_person_photo_url( $post_id, 'original' );
        if ( '' === $url ) {
            return $graph;
        }
        $img_id = get_permalink( $post_id ) . '#primaryimage';
        $has_img = false;
        foreach ( $graph as $i => $piece ) {
            $t = $piece['@type'] ?? '';
            $types = is_array( $t ) ? $t : array( $t );
            if ( array_intersect( $types, array( 'WebPage', 'ProfilePage', 'ItemPage' ) ) ) {
                $graph[ $i ]['primaryImageOfPage'] = array( '@id' => $img_id );
                $graph[ $i ]['image'] = array( '@id' => $img_id );
                $graph[ $i ]['thumbnailUrl'] = pzfilm_person_photo_url( $post_id, 'h632' );
            }
            if ( in_array( 'Person', $types, true ) && isset( $piece['url'] ) && false !== strpos( (string) ( $piece['@id'] ?? '' ), '#person' ) ) {
                $graph[ $i ]['image'] = array( '@id' => $img_id );
            }
            if ( ( $piece['@id'] ?? '' ) === $img_id ) {
                $has_img = true;
            }
        }
        if ( ! $has_img ) {
            $graph[] = array(
                '@type'      => 'ImageObject',
                '@id'        => $img_id,
                'url'        => $url,
                'contentUrl' => $url,
                'caption'    => pzfilm_person_photo_alt( $post_id ),
                'inLanguage' => 'sr-RS',
            );
        }
        return $graph;
    },
    25
);
