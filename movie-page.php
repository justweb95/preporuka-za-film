<?php
/**
 * B2 - stranica filma: podaci i SEO.
 *
 *  - Dopuna filmova sa TMDB-a (originalni naslov, watch/providers za RS/HR/BA/ME/MK, zvanični trejler):
 *    pzfilm_movie_backfill_one(). Pokreće se paketno kroz Action Scheduler iz admina
 *    (Alati -> PZ dopuna filmova, vidi admin-tools.php) ili WP-CLI `wp pz backfill-movies`.
 *    Nikad se ne poziva tokom renderovanja stranice.
 *  - Veza post <-> film ("Ovaj film je na našim listama"): pzfilm_index_post_mentions().
 *  - Title, meta description i Movie JSON-LD: pzfilm_movie_seo().
 */

const PZFILM_WATCH_COUNTRIES = array(
    'RS' => array( 'name' => 'Srbija', 'locative' => 'u Srbiji' ),
    'HR' => array( 'name' => 'Hrvatska', 'locative' => 'u Hrvatskoj' ),
    'BA' => array( 'name' => 'Bosna i Hercegovina', 'locative' => 'u Bosni i Hercegovini' ),
    'ME' => array( 'name' => 'Crna Gora', 'locative' => 'u Crnoj Gori' ),
    'MK' => array( 'name' => 'Severna Makedonija', 'locative' => 'u Severnoj Makedoniji' ),
);

const PZFILM_WATCH_GROUPS = array(
    'flatrate' => 'Streaming (pretplata)',
    'free'     => 'Besplatno',
    'ads'      => 'Besplatno uz reklame',
    'rent'     => 'Iznajmljivanje',
    'buy'      => 'Kupovina',
);

/* -------------------------------------------------------------------------
 * Dopuna jednog filma
 * ---------------------------------------------------------------------- */

/** Iz TMDB watch/providers odgovora uzima samo naše zemlje i potrebna polja. */
function pzfilm_extract_watch_providers( $results ) {
    $out = array();
    foreach ( array_keys( PZFILM_WATCH_COUNTRIES ) as $cc ) {
        $row = is_array( $results[ $cc ] ?? null ) ? $results[ $cc ] : null;
        if ( ! $row ) {
            continue;
        }
        $country = array( 'link' => esc_url_raw( $row['link'] ?? '' ) );
        foreach ( array_keys( PZFILM_WATCH_GROUPS ) as $group ) {
            if ( empty( $row[ $group ] ) || ! is_array( $row[ $group ] ) ) {
                continue;
            }
            $list = array();
            foreach ( $row[ $group ] as $p ) {
                $list[] = array(
                    'id'        => absint( $p['provider_id'] ?? 0 ),
                    'name'      => sanitize_text_field( $p['provider_name'] ?? '' ),
                    'logo_path' => sanitize_text_field( $p['logo_path'] ?? '' ),
                    'priority'  => (int) ( $p['display_priority'] ?? 99 ),
                );
            }
            usort( $list, static fn( $a, $b ) => $a['priority'] <=> $b['priority'] );
            $country[ $group ] = $list;
        }
        $out[ $cc ] = $country;
    }
    return $out;
}

/**
 * Dopunjuje jedan film. Vraća true, ili WP_Error (tmdb_rate_limited => pozivalac čeka i nastavlja).
 * Upisuje: original_title, original_language, pz_watch_providers, pz_watch_fetched_at,
 * video_trailer (samo ako je pronađen pravi trejler), video_is_trailer, pz_backfill_done.
 * Ništa ne briše: ako trejlera nema, postojeći video ostaje (samo se ne zove "trejler").
 */
function pzfilm_movie_backfill_one( $post_id ) {
    $post_id = absint( $post_id );
    $tmdb_id = absint( get_post_meta( $post_id, 'movie_id', true ) );
    if ( ! $tmdb_id ) {
        update_post_meta( $post_id, 'pz_backfill_error', 'nema movie_id' );
        update_post_meta( $post_id, 'pz_backfill_done', time() );
        return new WP_Error( 'no_tmdb_id', 'Film nema TMDB ID.' );
    }

    $full = pzfilm_tmdb_get(
        '/movie/' . $tmdb_id,
        array(
            'language'               => 'sr-SR',
            'append_to_response'     => 'videos,watch/providers',
            'include_video_language' => 'en,sr,null',
        ),
        6 * HOUR_IN_SECONDS
    );

    if ( is_wp_error( $full ) ) {
        if ( 'tmdb_rate_limited' !== $full->get_error_code() ) {
            update_post_meta( $post_id, 'pz_backfill_error', $full->get_error_code() );
            update_post_meta( $post_id, 'pz_backfill_done', time() );
        }
        return $full;
    }

    if ( ! empty( $full['original_title'] ) ) {
        update_post_meta( $post_id, 'original_title', sanitize_text_field( $full['original_title'] ) );
    }
    if ( ! empty( $full['original_language'] ) ) {
        update_post_meta( $post_id, 'original_language', sanitize_key( $full['original_language'] ) );
    }

    update_post_meta( $post_id, 'pz_watch_providers', pzfilm_extract_watch_providers( $full['watch/providers']['results'] ?? array() ) );
    update_post_meta( $post_id, 'pz_watch_fetched_at', time() );

    $pick = pzfilm_pick_movie_video( $full['videos']['results'] ?? array() );
    if ( $pick['is_trailer'] && ! empty( $pick['video'] ) ) {
        update_post_meta( $post_id, 'video_trailer', wp_json_encode( $pick['video'] ) );
        update_post_meta( $post_id, 'video_is_trailer', '1' );
    } else {
        update_post_meta( $post_id, 'video_is_trailer', '0' );
    }

    delete_post_meta( $post_id, 'pz_backfill_error' );
    update_post_meta( $post_id, 'pz_backfill_done', time() );
    return true;
}

/* -------------------------------------------------------------------------
 * Direktni linkovi ka striming servisima (umesto TMDB/JustWatch stranice)
 * ---------------------------------------------------------------------- */

/**
 * Partnerski parametri po servisu. Popunjava se kad se dobije partnerski nalog (npr. Apple 'at' token);
 * prazno = link bez parametra. Može i preko filtera 'pzfilm_provider_link'.
 */
const PZFILM_PROVIDER_AFFILIATE = array(
    'amazon' => 'preporukazafi-20', // isti tag kao postojeći Amazon link na sajtu
    'apple'  => '',
);

/**
 * Link ka filmu na samom servisu: pretraga servisa za naslov (servisi nemaju javne direktne linkove
 * ka filmu u TMDB podacima), ili početna strana servisa ako nema javnu pretragu.
 * Nepoznat servis => $fallback (JustWatch/TMDB stranica).
 */
function pzfilm_provider_link( $provider_name, $title, $fallback ) {
    $n = strtolower( (string) $provider_name );
    $q = rawurlencode( (string) $title );
    $aff = PZFILM_PROVIDER_AFFILIATE;
    $url = '';

    if ( str_contains( $n, 'amazon channel' ) || str_contains( $n, 'prime video' ) ) {
        $url = 'https://www.primevideo.com/search/?phrase=' . $q;
    } elseif ( str_contains( $n, 'amazon' ) ) { // Amazon Video: kupovina / iznajmljivanje
        $url = 'https://www.amazon.com/s?k=' . $q . '&i=instant-video' . ( $aff['amazon'] ? '&tag=' . rawurlencode( $aff['amazon'] ) : '' );
    } elseif ( str_contains( $n, 'netflix' ) ) {
        $url = 'https://www.netflix.com/search?q=' . $q;
    } elseif ( str_contains( $n, 'hbo' ) || 'max' === $n ) {
        $url = 'https://www.hbomax.com/';
    } elseif ( str_contains( $n, 'disney' ) ) {
        $url = 'https://www.disneyplus.com/search?q=' . $q;
    } elseif ( str_contains( $n, 'apple' ) || str_contains( $n, 'itunes' ) ) {
        $url = 'https://tv.apple.com/search?term=' . $q . ( $aff['apple'] ? '&at=' . rawurlencode( $aff['apple'] ) : '' );
    } elseif ( str_contains( $n, 'google play' ) ) {
        $url = 'https://play.google.com/store/search?q=' . $q . '&c=movies';
    } elseif ( str_contains( $n, 'youtube' ) ) {
        $url = 'https://www.youtube.com/results?search_query=' . $q;
    } elseif ( str_contains( $n, 'mubi' ) ) {
        $url = 'https://mubi.com/search/films?query=' . $q;
    } elseif ( str_contains( $n, 'skyshowtime' ) || str_contains( $n, 'sky showtime' ) ) {
        $url = 'https://www.skyshowtime.com/';
    } elseif ( str_contains( $n, 'rakuten' ) ) {
        $url = 'https://www.rakuten.tv/';
    } elseif ( str_contains( $n, 'hrti' ) ) {
        $url = 'https://hrti.hrt.hr/';
    }

    return (string) apply_filters( 'pzfilm_provider_link', $url ?: $fallback, $provider_name, $title, $fallback );
}

/** Da li je link partnerski (za rel="sponsored"). */
function pzfilm_provider_link_is_sponsored( $url ) {
    return str_contains( (string) $url, 'tag=' ) || str_contains( (string) $url, '&at=' );
}


function pzfilm_movie_video( $post_id ) {
    $video = json_decode( (string) get_post_meta( $post_id, 'video_trailer', true ), true );
    if ( ! is_array( $video ) || empty( $video['key'] ) || ! preg_match( '/^[A-Za-z0-9_\-]{6,20}$/', $video['key'] ) ) {
        return null;
    }
    $flag = get_post_meta( $post_id, 'video_is_trailer', true );
    $is_trailer = '' === $flag ? ( 'Trailer' === ( $video['type'] ?? '' ) ) : ( '1' === $flag );
    return array(
        'key'          => $video['key'],
        'name'         => sanitize_text_field( $video['name'] ?? '' ),
        'type'         => sanitize_text_field( $video['type'] ?? '' ),
        'published_at' => sanitize_text_field( $video['published_at'] ?? '' ),
        'is_trailer'   => $is_trailer,
        'thumbnail'    => 'https://i.ytimg.com/vi/' . $video['key'] . '/hqdefault.jpg',
        'embed'        => 'https://www.youtube-nocookie.com/embed/' . $video['key'],
    );
}

function pzfilm_movie_watch_data( $post_id ) {
    $providers = get_post_meta( $post_id, 'pz_watch_providers', true );
    $providers = is_array( $providers ) ? $providers : array();
    $has_any = false;
    foreach ( $providers as $country ) {
        foreach ( array_keys( PZFILM_WATCH_GROUPS ) as $g ) {
            if ( ! empty( $country[ $g ] ) ) {
                $has_any = true;
                break 2;
            }
        }
    }
    return array(
        'providers'  => $providers,
        'fetched_at' => absint( get_post_meta( $post_id, 'pz_watch_fetched_at', true ) ),
        'has_any'    => $has_any,
    );
}

/** pz_person permalink-ovi po tačnom imenu (bez pravljenja novih postova). Jedan upit. */
function pzfilm_person_links_by_names( $names ) {
    global $wpdb;
    $names = array_values( array_unique( array_filter( array_map( 'trim', (array) $names ) ) ) );
    if ( empty( $names ) ) {
        return array();
    }
    $placeholders = implode( ',', array_fill( 0, count( $names ), '%s' ) );
    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type='pz_person' AND post_status='publish' AND post_title IN ($placeholders) ORDER BY ID ASC",
            $names
        )
    );
    $map = array();
    foreach ( $rows as $r ) {
        if ( ! isset( $map[ $r->post_title ] ) ) {
            $map[ $r->post_title ] = get_permalink( $r->ID );
        }
    }
    return $map;
}

/**
 * Glavna podela i režija za HTML i JSON-LD: iz tmdb_people_cache (sa linkovima), a kad keša još nema,
 * iz imena u meta poljima `cast`/`director` uz link samo ako naša stranica glumca već postoji.
 */
function pzfilm_movie_people( $post_id, $cast_limit = 12 ) {
    $cache = get_post_meta( $post_id, 'tmdb_people_cache', true );
    $cast = array();
    $directors = array();

    if ( is_array( $cache ) && ( ! empty( $cache['cast'] ) || ! empty( $cache['directors'] ) ) ) {
        foreach ( array_slice( (array) ( $cache['cast'] ?? array() ), 0, $cast_limit ) as $p ) {
            $cast[] = array(
                'name'      => $p['name'] ?? '',
                'character' => $p['character'] ?? '',
                'url'       => $p['permalink'] ?? '',
                'image'     => $p['profile_url'] ?? '',
            );
        }
        foreach ( (array) ( $cache['directors'] ?? array() ) as $p ) {
            $directors[] = array(
                'name' => $p['name'] ?? '',
                'url'  => $p['permalink'] ?? '',
            );
        }
    } else {
        $cast_names = array_slice( array_filter( (array) get_post_meta( $post_id, 'cast', true ) ), 0, $cast_limit );
        $dir_names = array_slice( array_filter( (array) get_post_meta( $post_id, 'director', true ) ), 0, 3 );
        $links = pzfilm_person_links_by_names( array_merge( $cast_names, $dir_names ) );
        foreach ( $cast_names as $n ) {
            $cast[] = array( 'name' => $n, 'character' => '', 'url' => $links[ $n ] ?? '', 'image' => '' );
        }
        foreach ( $dir_names as $n ) {
            $directors[] = array( 'name' => $n, 'url' => $links[ $n ] ?? '' );
        }
    }

    $cast = array_values( array_filter( $cast, static fn( $p ) => '' !== trim( (string) $p['name'] ) ) );
    $directors = array_values( array_filter( $directors, static fn( $p ) => '' !== trim( (string) $p['name'] ) ) );
    return array( 'cast' => $cast, 'directors' => $directors );
}

/** Prosek naših ocena iz komentara (1-5). Vraća null ako nema nijednog glasa. */
function pzfilm_movie_user_rating( $post_id ) {
    global $wpdb;
    $row = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT COUNT(*) AS c, AVG(CAST(cm.meta_value AS DECIMAL(4,2))) AS a
             FROM {$wpdb->comments} c
             JOIN {$wpdb->commentmeta} cm ON cm.comment_id = c.comment_ID AND cm.meta_key = 'rating'
             WHERE c.comment_post_ID = %d AND c.comment_approved = '1' AND cm.meta_value BETWEEN 1 AND 5",
            $post_id
        )
    );
    if ( ! $row || (int) $row->c < 1 ) {
        return null;
    }
    return array( 'value' => round( (float) $row->a, 1 ), 'count' => (int) $row->c );
}

/* -------------------------------------------------------------------------
 * Veza post <-> film
 * ---------------------------------------------------------------------- */

/** Naslovi koji se ne traže u tekstu (prekratki ili obične reči => lažni pogoci). */
function pzfilm_mention_title_ok( $title, $is_original = false ) {
    $title = trim( (string) $title );
    if ( '' === $title ) {
        return false;
    }
    $words = preg_split( '/\s+/u', $title );
    if ( count( $words ) >= 2 ) {
        return mb_strlen( $title ) >= 6;
    }
    // Jedna reč: srpski naslovi od jedne reči su često obične reči ("Pretraživanje", "Početak") - ne traže se.
    // Originalni (najčešće engleski) naslov od jedne reči traži se samo uz tačno poklapanje velikih/malih slova.
    if ( ! $is_original ) {
        return false;
    }
    $common = array( 'undefined', 'netflix', 'avatar', 'home', 'love', 'life', 'family', 'night', 'war', 'run', 'up', 'it', 'us', 'her', 'him', 'them', 'nope', 'pearl', 'smile', 'barbarian' );
    return mb_strlen( $title ) >= 6 && ! in_array( mb_strtolower( $title ), $common, true ) && preg_match( '/^\p{Lu}/u', $title );
}

/** Mapa naslov => movie post ID (srpski i originalni naslov), keš 6h. */
function pzfilm_movie_title_map() {
    $map = get_transient( 'pzfilm_movie_title_map' );
    if ( is_array( $map ) ) {
        return $map;
    }
    global $wpdb;
    $rows = $wpdb->get_results(
        "SELECT p.ID, p.post_title, pm.meta_value AS original_title
         FROM {$wpdb->posts} p
         LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = 'original_title'
         WHERE p.post_type = 'movie' AND p.post_status = 'publish'"
    );
    $by_title = array();
    foreach ( $rows as $r ) {
        foreach ( array( 'sr' => $r->post_title, 'orig' => $r->original_title ) as $kind => $t ) {
            $t = trim( html_entity_decode( (string) $t, ENT_QUOTES, 'UTF-8' ) );
            if ( ! pzfilm_mention_title_ok( $t, 'orig' === $kind ) ) {
                continue;
            }
            $single = 1 === count( preg_split( '/\s+/u', $t ) );
            $key = $single ? 'cs:' . $t : mb_strtolower( $t );
            $by_title[ $key ][ (int) $r->ID ] = true;
        }
    }
    // Naslovi koje deli više filmova (rimejkovi, duplikati) su dvosmisleni - preskaču se.
    // Ključ "cs:<Naslov>" = jedna reč, traži se uz tačna velika/mala slova.
    $map = array();
    foreach ( $by_title as $key => $ids ) {
        if ( 1 === count( $ids ) ) {
            $map[ $key ] = (int) array_key_first( $ids );
        }
    }
    set_transient( 'pzfilm_movie_title_map', $map, 6 * HOUR_IN_SECONDS );
    return $map;
}

/** Nalazi filmove pomenute u postu (linkovi ka /single-movie/... + tačni naslovi). Upisuje pz_mentioned_movies. */
function pzfilm_index_post_mentions( $post_id ) {
    $post = get_post( $post_id );
    if ( ! $post || 'post' !== $post->post_type ) {
        return array();
    }
    if ( 'publish' !== $post->post_status ) {
        delete_post_meta( $post->ID, 'pz_mentioned_movies' );
        return array();
    }

    $ids = array();
    if ( preg_match_all( '~/single-movie/([a-z0-9\-%]+)/?~i', $post->post_content, $m ) ) {
        foreach ( array_unique( $m[1] ) as $slug ) {
            $movie = get_page_by_path( sanitize_title( urldecode( $slug ) ), OBJECT, 'movie' );
            if ( $movie && 'publish' === $movie->post_status ) {
                $ids[ $movie->ID ] = true;
            }
        }
    }

    $text = ' ' . html_entity_decode( wp_strip_all_tags( $post->post_title . ' ' . $post->post_content ), ENT_QUOTES, 'UTF-8' ) . ' ';
    $lower = mb_strtolower( $text );
    // Najduži naslovi prvi; pronađeni deo teksta se maskira da kraći naslov ne bi bio pogođen unutar
    // dužeg ("The Matrix" unutar "The Matrix Resurrections").
    $title_map = pzfilm_movie_title_map();
    uksort( $title_map, static fn( $a, $b ) => mb_strlen( $b ) <=> mb_strlen( $a ) );
    foreach ( $title_map as $key => $movie_id ) {
        $case_sensitive = 0 === strpos( $key, 'cs:' );
        $title = $case_sensitive ? substr( $key, 3 ) : $key;
        if ( false === ( $case_sensitive ? mb_strpos( $text, $title ) : mb_strpos( $lower, $title ) ) ) {
            continue;
        }
        $re = '~(?<![\p{L}\p{N}])' . preg_quote( $title, '~' ) . '(?![\p{L}\p{N}])~u' . ( $case_sensitive ? '' : 'i' );
        if ( preg_match( $re, $text ) ) {
            $ids[ $movie_id ] = true;
            $text = preg_replace_callback( $re, static fn( $m ) => str_repeat( '#', mb_strlen( $m[0] ) ), $text );
            $lower = mb_strtolower( $text );
        }
    }

    $ids = array_map( 'intval', array_keys( $ids ) );
    update_post_meta( $post->ID, 'pz_mentioned_movies', $ids );
    return $ids;
}

/** Postovi (objavljeni) koji pominju film. Najnoviji prvi. */
function pzfilm_posts_mentioning_movies( $movie_ids, $limit = 6 ) {
    global $wpdb;
    $movie_ids = array_values( array_filter( array_map( 'absint', (array) $movie_ids ) ) );
    if ( empty( $movie_ids ) ) {
        return array();
    }
    $likes = array();
    $args = array();
    foreach ( $movie_ids as $id ) {
        $likes[] = 'pm.meta_value LIKE %s';
        $args[] = '%i:' . $id . ';%';
    }
    $args[] = (int) $limit;
    $sql = "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = 'pz_mentioned_movies'
            WHERE p.post_type = 'post' AND p.post_status = 'publish' AND (" . implode( ' OR ', $likes ) . ')
            ORDER BY p.post_date DESC LIMIT %d';
    $post_ids = $wpdb->get_col( $wpdb->prepare( $sql, $args ) );

    // Potvrdi preko unserialize (LIKE '%i:12;%' bi pogodio i ključ niza).
    $out = array();
    foreach ( $post_ids as $pid ) {
        $list = array_map( 'intval', (array) get_post_meta( $pid, 'pz_mentioned_movies', true ) );
        if ( array_intersect( $list, $movie_ids ) ) {
            $out[] = (int) $pid;
        }
    }
    return $out;
}

/** Naša recenzija filma: post iz kategorije "recenzije" koji pominje film. */
function pzfilm_movie_review_post( $movie_id ) {
    $movie = get_post( $movie_id );
    if ( ! $movie ) {
        return 0;
    }
    $names = array_filter(
        array(
            mb_strtolower( html_entity_decode( $movie->post_title, ENT_QUOTES, 'UTF-8' ) ),
            mb_strtolower( (string) get_post_meta( $movie_id, 'original_title', true ) ),
        )
    );
    foreach ( pzfilm_posts_mentioning_movies( array( $movie_id ), 10 ) as $pid ) {
        if ( ! has_category( 'recenzije', $pid ) ) {
            continue;
        }
        // Recenzija TOG filma: post linkuje film ili ima naslov filma u svom naslovu (ne samo usputno pominjanje).
        $post = get_post( $pid );
        $links = false !== strpos( $post->post_content, '/single-movie/' . $movie->post_name );
        $post_title = mb_strtolower( html_entity_decode( $post->post_title, ENT_QUOTES, 'UTF-8' ) );
        $in_title = false;
        foreach ( $names as $n ) {
            if ( '' !== $n && false !== mb_strpos( $post_title, $n ) ) {
                $in_title = true;
            }
        }
        if ( $links || $in_title ) {
            return $pid;
        }
    }
    return 0;
}

add_action(
    'save_post_post',
    static function ( $post_id ) {
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }
        pzfilm_index_post_mentions( $post_id );
    },
    20
);

add_action(
    'save_post_movie',
    static function () {
        delete_transient( 'pzfilm_movie_title_map' );
    }
);

/* -------------------------------------------------------------------------
 * SEO: title, description, JSON-LD
 * ---------------------------------------------------------------------- */

function pzfilm_mb_trim_to( $text, $max ) {
    $text = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );
    if ( mb_strlen( $text ) <= $max ) {
        return $text;
    }
    $cut = mb_substr( $text, 0, $max - 1 );
    $space = mb_strrpos( $cut, ' ' );
    if ( false !== $space && $space > $max * 0.6 ) {
        $cut = mb_substr( $cut, 0, $space );
    }
    return rtrim( $cut, " ,.;:-–" ) . '…';
}

/** "Akcioni" => "akcioni film", "Drama" => "drama", "Naučna fantastika" => "naučna fantastika". */
function pzfilm_genre_phrase( $genre ) {
    $g = mb_strtolower( trim( (string) $genre ) );
    if ( '' === $g || 'nepoznato' === $g ) {
        return 'film';
    }
    return preg_match( '/i$/u', $g ) ? $g . ' film' : $g;
}

function pzfilm_iso_duration( $minutes ) {
    $minutes = (int) $minutes;
    if ( $minutes <= 0 ) {
        return '';
    }
    $h = intdiv( $minutes, 60 );
    $m = $minutes % 60;
    return 'PT' . ( $h ? $h . 'H' : '' ) . ( $m ? $m . 'M' : '' );
}

/**
 * Sve što head i hero trebaju za film. Keš po zahtevu (statična promenljiva).
 */
function pzfilm_movie_seo( $post_id ) {
    static $memo = array();
    $post_id = absint( $post_id );
    if ( isset( $memo[ $post_id ] ) ) {
        return $memo[ $post_id ];
    }

    $title = trim( html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ) );
    $original = trim( (string) get_post_meta( $post_id, 'original_title', true ) );
    $release_date = (string) get_post_meta( $post_id, 'release_date', true );
    $year = preg_match( '/^(\d{4})/', $release_date, $ym ) ? $ym[1] : '';
    $genre = trim( (string) get_post_meta( $post_id, 'genres', true ), " \"" );
    if ( '' === $genre ) {
        $cats = get_the_category( $post_id );
        $genre = $cats ? $cats[0]->name : '';
    }
    $runtime = (int) get_post_meta( $post_id, 'runtime', true );
    $poster = ltrim( (string) get_post_meta( $post_id, 'poster_path', true ), '/' );
    $people = pzfilm_movie_people( $post_id, 12 );
    $watch = pzfilm_movie_watch_data( $post_id );
    $review_id = pzfilm_movie_review_post( $post_id );
    $video = pzfilm_movie_video( $post_id );
    $rating = pzfilm_movie_user_rating( $post_id );
    $url = get_permalink( $post_id );

    $show_original = '' !== $original && mb_strtolower( $original ) !== mb_strtolower( $title );
    $ty = $title . ( $year ? " ($year)" : '' );

    // Title: najviše 65 znakova, skraćuje se kraj.
    $tail_watch = $watch['has_any'];
    $prefix = $review_id ? 'recenzija, ' : '';
    $candidates = $tail_watch
        ? array( "– {$prefix}radnja, glumci i gde gledati", "– {$prefix}radnja i gde gledati", '– gde gledati' )
        : array( "– {$prefix}radnja, glumci i slični filmovi", "– {$prefix}radnja i slični filmovi", '– slični filmovi' );
    if ( $review_id ) {
        $candidates[] = '– recenzija';
    }
    $meta_title = '';
    foreach ( $candidates as $tail ) {
        $try = $ty . ' ' . $tail;
        if ( mb_strlen( $try ) <= 65 ) {
            $meta_title = $try;
            break;
        }
    }
    if ( '' === $meta_title ) {
        $meta_title = pzfilm_mb_trim_to( $ty, 65 );
    }

    // Meta description: 140-160 znakova iz podataka (ne odsečen sinopsis).
    $director = $people['directors'][0]['name'] ?? '';
    $actors = array_slice( array_column( $people['cast'], 'name' ), 0, 2 );
    // Imena se ne menjaju po padežima (strana imena) - zato oblik "Režija: X. Glavne uloge: A i B."
    $offer_long = $tail_watch ? 'Radnja, glumci, gde gledati legalno i slični filmovi.' : 'Radnja, glumci, ocene i slični filmovi.';
    $offer_short = $tail_watch ? 'Radnja, gde gledati i slični filmovi.' : 'Radnja i slični filmovi.';
    $head = $ty . ': ' . pzfilm_genre_phrase( $genre ) . '.';
    $dir_part = $director ? ' Režija: ' . $director . '.' : '';
    $act2 = count( $actors ) >= 2 ? ' Glavne uloge: ' . $actors[0] . ' i ' . $actors[1] . '.' : ( $actors ? ' Glavna uloga: ' . $actors[0] . '.' : '' );
    $act1 = $actors ? ' Glavna uloga: ' . $actors[0] . '.' : '';
    $parts_variants = array(
        $head . $dir_part . $act2 . ' ' . $offer_long,
        $head . $dir_part . $act2 . ' ' . $offer_short,
        $head . $act2 . ' ' . $offer_long,
        $head . $dir_part . $act1 . ' ' . $offer_short,
        $head . $act2 . ' ' . $offer_short,
        $head . $act1 . ' ' . $offer_short,
        $head . ' ' . $offer_short,
    );
    $meta_description = '';
    foreach ( $parts_variants as $v ) {
        if ( mb_strlen( $v ) <= 160 ) {
            $meta_description = $v;
            break;
        }
    }
    if ( '' === $meta_description ) {
        $meta_description = pzfilm_mb_trim_to( end( $parts_variants ), 160 );
    }
    if ( mb_strlen( $meta_description ) < 140 ) {
        foreach ( array( ' Sve na Preporuka Za Film.', ' Ocene gledalaca i preporuke.', ' Besplatno.' ) as $extra ) {
            if ( mb_strlen( $meta_description . $extra ) <= 160 ) {
                $meta_description .= $extra;
                if ( mb_strlen( $meta_description ) >= 140 ) {
                    break;
                }
            }
        }
    }

    // Movie JSON-LD
    $schema = array(
        '@context' => 'https://schema.org',
        '@type'    => 'Movie',
        'name'     => $title,
        'url'      => $url,
    );
    if ( $show_original ) {
        $schema['alternateName'] = $original;
    }
    if ( $release_date ) {
        $schema['datePublished'] = $release_date;
    }
    // v4.15: svi žanrovi filma (glavni prvi); schema.org dozvoljava niz.
    $genre_list = array_values( array_filter( array_map( 'pzfilm_genre_term_name', pzfilm_movie_genre_terms( $post_id ) ), static fn( $g ) => 'Nepoznato' !== $g ) );
    if ( count( $genre_list ) > 1 ) {
        $schema['genre'] = $genre_list;
    } elseif ( $genre && 'Nepoznato' !== $genre ) {
        $schema['genre'] = $genre;
    }
    $schema['description'] = $meta_description;
    if ( $poster ) {
        $schema['image'] = 'https://image.tmdb.org/t/p/w780/' . $poster;
    }
    if ( $runtime ) {
        $schema['duration'] = pzfilm_iso_duration( $runtime );
    }
    $person_node = static function ( $p ) {
        $n = array( '@type' => 'Person', 'name' => $p['name'] );
        if ( ! empty( $p['url'] ) ) {
            $n['url'] = $p['url'];
        }
        return $n;
    };
    if ( $people['directors'] ) {
        $schema['director'] = array_map( $person_node, array_slice( $people['directors'], 0, 3 ) );
    }
    if ( $people['cast'] ) {
        $schema['actor'] = array_map( $person_node, array_slice( $people['cast'], 0, 10 ) );
    }
    if ( $video && $video['is_trailer'] ) {
        $trailer = array(
            '@type'        => 'VideoObject',
            'name'         => $title . ' – trejler',
            'description'  => 'Zvanični trejler za film ' . $ty . '.',
            'thumbnailUrl' => $video['thumbnail'],
            'embedUrl'     => $video['embed'],
        );
        if ( $video['published_at'] ) {
            $trailer['uploadDate'] = $video['published_at'];
        }
        $schema['trailer'] = $trailer;
    }
    if ( $rating ) {
        $schema['aggregateRating'] = array(
            '@type'       => 'AggregateRating',
            'ratingValue' => $rating['value'],
            'ratingCount' => $rating['count'],
            'bestRating'  => 5,
            'worstRating' => 1,
        );
    }

    return $memo[ $post_id ] = array(
        'title'            => $title,
        'original'         => $original,
        'show_original'    => $show_original,
        'year'             => $year,
        'meta_title'       => $meta_title,
        'meta_description' => $meta_description,
        'people'           => $people,
        'watch'            => $watch,
        'review_id'        => $review_id,
        'video'            => $video,
        'rating'           => $rating,
        'schema'           => $schema,
    );
}

/* -------------------------------------------------------------------------
 * v4 (C2): klasteri - postovi za kategoriju žanra ("Naše liste i recenzije")
 * ---------------------------------------------------------------------- */

/**
 * Do $limit objavljenih postova (najnoviji prvo) koji su u kategoriji žanra ILI pominju film iz nje
 * (indeks pz_mentioned_movies iz B2). Keš 12 h; poništava se pri čuvanju bilo kog posta.
 */
function pzfilm_category_cluster_posts( $term_id, $limit = 8 ) {
    global $wpdb;
    $term_id = absint( $term_id );
    if ( ! $term_id ) {
        return array();
    }
    $key = 'pzfilm_cluster_' . $term_id . '_' . (int) get_option( 'pzfilm_cluster_ver', 1 );
    $cached = get_transient( $key );
    if ( is_array( $cached ) ) {
        return array_slice( $cached, 0, $limit );
    }

    // 1) Postovi direktno u kategoriji.
    $ids = get_posts(
        array(
            'post_type'        => 'post',
            'post_status'      => 'publish',
            'cat'              => $term_id,
            'numberposts'      => 20,
            'fields'           => 'ids',
            'no_found_rows'    => true,
            'suppress_filters' => true,
        )
    );

    // 2) Postovi koji pominju film iz ove kategorije.
    $rows = $wpdb->get_results(
        "SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = 'pz_mentioned_movies' AND p.post_type = 'post' AND p.post_status = 'publish' AND pm.meta_value <> 'a:0:{}'"
    );
    $by_post = array();
    $all_movies = array();
    foreach ( $rows as $r ) {
        $list = array_filter( array_map( 'intval', (array) maybe_unserialize( $r->meta_value ) ) );
        if ( $list ) {
            $by_post[ (int) $r->post_id ] = $list;
            $all_movies = array_merge( $all_movies, $list );
        }
    }
    if ( $all_movies ) {
        $all_movies = array_values( array_unique( $all_movies ) );
        $in = implode( ',', array_map( 'intval', $all_movies ) );
        $in_cat = array_map(
            'intval',
            $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT tr.object_id FROM {$wpdb->term_relationships} tr JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
                     WHERE tt.taxonomy = 'category' AND tt.term_id = %d AND tr.object_id IN ($in)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    $term_id
                )
            )
        );
        foreach ( $by_post as $pid => $list ) {
            if ( array_intersect( $list, $in_cat ) ) {
                $ids[] = $pid;
            }
        }
    }

    $ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
    if ( $ids ) {
        $ids = get_posts(
            array(
                'post_type'        => 'post',
                'post_status'      => 'publish',
                'post__in'         => $ids,
                'orderby'          => 'date',
                'order'            => 'DESC',
                'numberposts'      => 20,
                'fields'           => 'ids',
                'suppress_filters' => true,
            )
        );
    }
    set_transient( $key, $ids, 12 * HOUR_IN_SECONDS );
    return array_slice( $ids, 0, $limit );
}

add_action(
    'save_post_post',
    static function () {
        update_option( 'pzfilm_cluster_ver', (int) get_option( 'pzfilm_cluster_ver', 1 ) + 1, false );
    }
);

/* -------------------------------------------------------------------------
 * v4 (C6): canonical za dvostruke filmove (pz_canonical_to = ID ili URL originalnog filma).
 * Kad je popunjeno, canonical stranice pokazuje na original (Yoast filter -> i dalje JEDAN canonical).
 * Bez brisanja, bez 301, bez noindex-a. Popunjava se ručno u adminu.
 * ---------------------------------------------------------------------- */

/** URL originalnog filma za duplikat, ili '' (prazno / neispravno / pokazuje na samog sebe). */
function pzfilm_movie_canonical_target( $post_id ) {
    $raw = trim( (string) get_post_meta( $post_id, 'pz_canonical_to', true ) );
    if ( '' === $raw ) {
        return '';
    }
    if ( ctype_digit( $raw ) ) {
        $target = get_post( (int) $raw );
        if ( ! $target || 'movie' !== $target->post_type || 'publish' !== $target->post_status || (int) $raw === (int) $post_id ) {
            return '';
        }
        return (string) get_permalink( $target );
    }
    $url = esc_url_raw( $raw );
    $home = wp_parse_url( home_url(), PHP_URL_HOST );
    if ( ! $url || wp_parse_url( $url, PHP_URL_HOST ) !== $home || untrailingslashit( $url ) === untrailingslashit( get_permalink( $post_id ) ) ) {
        return ''; // samo naš sajt, i ne sam na sebe
    }
    return $url;
}

$pzfilm_canonical_filter = static function ( $canonical ) {
    if ( is_singular( 'movie' ) ) {
        $target = pzfilm_movie_canonical_target( get_queried_object_id() );
        if ( '' !== $target ) {
            return $target;
        }
    }
    return $canonical;
};
add_filter( 'wpseo_canonical', $pzfilm_canonical_filter, 20 );
add_filter( 'get_canonical_url', $pzfilm_canonical_filter, 20 ); // bez Yoast-a (WP core rel=canonical) + og:url teme

add_action(
    'add_meta_boxes_movie',
    static function () {
        add_meta_box( 'pzfilm_canonical_to', 'Duplikat filma – canonical', 'pzfilm_canonical_metabox', 'movie', 'side', 'default' );
    }
);

function pzfilm_canonical_metabox( $post ) {
    wp_nonce_field( 'pzfilm_canonical_to', 'pzfilm_canonical_to_nonce' );
    $val = (string) get_post_meta( $post->ID, 'pz_canonical_to', true );
    $target = pzfilm_movie_canonical_target( $post->ID );
    ?>
    <p><label for="pz_canonical_to">ID ili URL originalnog filma</label>
        <input type="text" id="pz_canonical_to" name="pz_canonical_to" class="widefat" value="<?php echo esc_attr( $val ); ?>" placeholder="npr. 12345"></p>
    <p class="description">Popuni samo ako je ovo dvostruka stranica istog filma. Canonical će pokazivati na original; stranica se ne briše i nema preusmeravanja.</p>
    <?php if ( '' !== $val ) : ?>
        <p><?php echo '' !== $target ? 'Canonical → <a href="' . esc_url( $target ) . '" target="_blank">' . esc_html( $target ) . '</a>' : '<strong style="color:#b32d2e">Neispravna vrednost – ignoriše se.</strong>'; ?></p>
    <?php endif;
}

add_action(
    'save_post_movie',
    static function ( $post_id ) {
        if ( ! isset( $_POST['pzfilm_canonical_to_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pzfilm_canonical_to_nonce'] ) ), 'pzfilm_canonical_to' ) ) {
            return;
        }
        if ( wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        $val = trim( sanitize_text_field( wp_unslash( $_POST['pz_canonical_to'] ?? '' ) ) );
        if ( '' === $val ) {
            delete_post_meta( $post_id, 'pz_canonical_to' );
        } else {
            update_post_meta( $post_id, 'pz_canonical_to', ctype_digit( $val ) ? $val : esc_url_raw( $val ) );
        }
    }
);

/**
 * v4.10 (7): sažetak ponude za karticu i prozor "Gde gledati".
 * Opcija = jedan servis u jednoj grupi (npr. Apple TV iznajmljivanje i Apple TV kupovina su 2 opcije).
 *
 * @return array{countries: array<string, array{count:int, flatrate:int, distinct: array}>, any: bool}
 */
function pzfilm_watch_summary( $watch ) {
    $out = array( 'countries' => array(), 'any' => false );
    foreach ( array_keys( PZFILM_WATCH_COUNTRIES ) as $cc ) {
        $row      = $watch['providers'][ $cc ] ?? array();
        $count    = 0;
        $distinct = array();
        foreach ( array( 'flatrate', 'free', 'ads', 'rent', 'buy' ) as $g ) {
            foreach ( (array) ( $row[ $g ] ?? array() ) as $p ) {
                $count++;
                $key = $p['id'] ? $p['id'] : $p['name'];
                if ( ! isset( $distinct[ $key ] ) ) {
                    $distinct[ $key ] = $p + array( 'group' => $g );
                }
            }
        }
        $out['countries'][ $cc ] = array(
            'count'    => $count,
            'flatrate' => count( (array) ( $row['flatrate'] ?? array() ) ),
            'free'     => count( (array) ( $row['free'] ?? array() ) ) + count( (array) ( $row['ads'] ?? array() ) ),
            'distinct' => array_values( $distinct ),
        );
        if ( $count ) {
            $out['any'] = true;
        }
    }
    return $out;
}

/** Srpska množina: 1 opcija, 2-4 opcije, 5+ opcija (11-14 = množina). */
function pzfilm_plural( $n, $one, $few, $many ) {
    $n   = abs( (int) $n );
    $m10 = $n % 10;
    $m100 = $n % 100;
    if ( 1 === $m10 && 11 !== $m100 ) {
        return $one;
    }
    if ( $m10 >= 2 && $m10 <= 4 && ( $m100 < 12 || $m100 > 14 ) ) {
        return $few;
    }
    return $many;
}

/** Zastavica zemlje (WebP 72×54, flag-icons, MIT) kao <img>. */
function pzfilm_flag( $cc, $w = 24, $h = 18 ) {
    $cc = strtolower( (string) $cc );
    if ( ! in_array( $cc, array( 'rs', 'hr', 'ba', 'me', 'mk' ), true ) ) {
        return '';
    }
    return sprintf(
        '<img class="pz-flag" src="%s" width="%d" height="%d" alt="" aria-hidden="true" loading="lazy" decoding="async">',
        esc_url( asset( 'images/flags/' . $cc . '.webp' )->uri() ),
        (int) $w,
        (int) $h
    );
}
