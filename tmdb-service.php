<?php
/**
 * TMDB servis na serveru (tačka 0 - bezbednost).
 *
 * - Token se NIKAD ne šalje u browser. Čita se iz konstante PZ_TMDB_TOKEN (wp-config.php), da bi se
 *   posle rotacije zamenio bez izmene koda. Privremeni fallback: .env TMDB_API_TOKEN pa stari
 *   PUBLIC_TMDB_API_KEY (dok se konstanta ne doda na live-u).
 * - Svi pozivi idu kroz pzfilm_tmdb_get(): keš (transient), zajednički cooldown kad TMDB vrati 429.
 * - Frontend (anketa, napredna preporuka) koristi AJAX proxy `pzfilm_tmdb_movie` umesto direktnog
 *   poziva api.themoviedb.org, a `save_movie` prima samo TMDB ID - sve ostalo server povlači sam.
 * - Ograničenje broja zahteva po IP adresi: pzfilm_rate_limit().
 */

if ( ! function_exists( 'pzfilm_tmdb_token' ) ) {
    function pzfilm_tmdb_token() {
        if ( defined( 'PZ_TMDB_TOKEN' ) && PZ_TMDB_TOKEN ) {
            return (string) PZ_TMDB_TOKEN;
        }
        if ( function_exists( 'env' ) ) {
            $token = env( 'TMDB_API_TOKEN' ) ?: env( 'PUBLIC_TMDB_API_KEY' );
            if ( $token ) {
                return (string) $token;
            }
        }
        return '';
    }
}

/**
 * GET ka TMDB API-ju sa kešom. $path npr. '/movie/603'. Vraća niz ili WP_Error.
 * Kad TMDB vrati 429, svi pozivi se pauziraju (transient pzfilm_tmdb_cooldown) do isteka Retry-After.
 */
function pzfilm_tmdb_get( $path, $query = array(), $ttl = 12 * HOUR_IN_SECONDS ) {
    $token = pzfilm_tmdb_token();
    if ( '' === $token ) {
        return new WP_Error( 'missing_tmdb_config', 'TMDB konfiguracija nije dostupna.' );
    }

    $path = '/' . ltrim( (string) $path, '/' );
    ksort( $query );
    $cache_key = 'pz_tmdb_' . md5( $path . '?' . http_build_query( $query ) );

    if ( $ttl > 0 ) {
        $cached = get_transient( $cache_key );
        if ( is_array( $cached ) ) {
            return $cached;
        }
    }

    $cooldown = (int) get_transient( 'pzfilm_tmdb_cooldown' );
    if ( $cooldown && time() < $cooldown ) {
        return new WP_Error( 'tmdb_rate_limited', 'TMDB limit je dostignut.', array( 'status' => 429, 'retry_after' => $cooldown - time() ) );
    }

    $url = 'https://api.themoviedb.org/3' . $path;
    if ( ! empty( $query ) ) {
        $url = add_query_arg( array_map( 'rawurlencode', $query ), $url );
    }

    $response = wp_remote_get(
        $url,
        array(
            'headers' => array(
                'accept'        => 'application/json',
                'Authorization' => 'Bearer ' . $token,
            ),
            'timeout' => 15,
        )
    );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $code = (int) wp_remote_retrieve_response_code( $response );
    if ( 429 === $code ) {
        $retry_after = max( 10, (int) wp_remote_retrieve_header( $response, 'retry-after' ) );
        set_transient( 'pzfilm_tmdb_cooldown', time() + $retry_after, $retry_after );
        return new WP_Error( 'tmdb_rate_limited', 'TMDB limit je dostignut.', array( 'status' => 429, 'retry_after' => $retry_after ) );
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );
    if ( 404 === $code ) {
        return new WP_Error( 'tmdb_not_found', 'Nije pronađeno na TMDB-u.', array( 'status' => 404 ) );
    }
    if ( $code >= 400 || ! is_array( $body ) ) {
        return new WP_Error( 'tmdb_request_failed', 'TMDB zahtev nije uspeo.', array( 'status' => $code ) );
    }

    if ( $ttl > 0 ) {
        set_transient( $cache_key, $body, $ttl );
    }
    return $body;
}

/**
 * Jednostavno ograničenje: najviše $limit zahteva u $window sekundi po IP adresi i akciji.
 * Koristi REMOTE_ADDR (zaglavlja tipa X-Forwarded-For se ne veruju jer ih klijent može lažirati).
 */
function pzfilm_rate_limit( $action, $limit, $window = HOUR_IN_SECONDS ) {
    $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown';
    $key = 'pz_rl_' . substr( md5( $action . '|' . $ip ), 0, 20 );
    $bucket = get_transient( $key );
    $now = time();

    if ( ! is_array( $bucket ) || empty( $bucket['start'] ) || ( $now - (int) $bucket['start'] ) >= $window ) {
        $bucket = array( 'start' => $now, 'count' => 0 );
    }

    $bucket['count']++;
    set_transient( $key, $bucket, $window );

    return $bucket['count'] <= $limit;
}

function pzfilm_rate_limit_or_die( $action, $limit, $window = HOUR_IN_SECONDS ) {
    if ( ! pzfilm_rate_limit( $action, $limit, $window ) ) {
        wp_send_json_error( array( 'message' => 'Previše zahteva. Pokušaj ponovo kasnije.' ), 429 );
    }
}

/** Nonce koji šalju stare (movieAjax) i nove (pzfilm_globals) skripte - prihvata oba. */
function pzfilm_verify_public_nonce() {
    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( '' === $nonce ) {
        return false;
    }
    return (bool) ( wp_verify_nonce( $nonce, 'movie_nonce' ) || wp_verify_nonce( $nonce, 'pzfilm_global_nonce' ) );
}

/**
 * Bira video za film: prvo zvanični trejler (type=Trailer, official), pa bilo koji Trailer.
 * Vraća [ 'video' => niz|null, 'is_trailer' => bool ]. Ako trejlera nema, vraća prvi video
 * (postojeće ponašanje) ali sa is_trailer=false - prikaz ga onda NE zove "trejler".
 */
function pzfilm_pick_movie_video( $videos ) {
    $list = array_values(
        array_filter(
            (array) $videos,
            static function ( $v ) {
                return is_array( $v ) && 'YouTube' === ( $v['site'] ?? '' ) && ! empty( $v['key'] );
            }
        )
    );
    if ( empty( $list ) ) {
        return array( 'video' => null, 'is_trailer' => false );
    }

    $score = static function ( $v ) {
        $s = 0;
        if ( 'Trailer' === ( $v['type'] ?? '' ) ) {
            $s += 100;
        }
        if ( ! empty( $v['official'] ) ) {
            $s += 10;
        }
        if ( 'en' === ( $v['iso_639_1'] ?? '' ) ) {
            $s += 2;
        }
        return $s;
    };
    usort(
        $list,
        static function ( $a, $b ) use ( $score ) {
            return $score( $b ) <=> $score( $a );
        }
    );

    $best = $list[0];
    if ( 'Trailer' === ( $best['type'] ?? '' ) ) {
        return array( 'video' => $best, 'is_trailer' => true );
    }

    // Nema trejlera: zadrži stari izbor (prvi video sa TMDB-a), ali bez oznake "trejler".
    return array( 'video' => $list[0], 'is_trailer' => false );
}

/**
 * Pun skup podataka o filmu sa TMDB-a: detalji na srpskom + videi + watch/providers (jedan poziv,
 * append_to_response) i ekipa na engleskom (drugi poziv). Keš 12h.
 */
function pzfilm_tmdb_movie_full( $tmdb_id ) {
    $tmdb_id = absint( $tmdb_id );
    if ( ! $tmdb_id ) {
        return new WP_Error( 'invalid_tmdb_id', 'Neispravan TMDB ID.' );
    }
    $full = pzfilm_tmdb_get(
        '/movie/' . $tmdb_id,
        array(
            'language'               => 'sr-SR',
            'append_to_response'     => 'videos,watch/providers',
            'include_video_language' => 'en,sr,null',
        )
    );
    if ( is_wp_error( $full ) ) {
        return $full;
    }
    // Ekipa na engleskom (kao i ranije) - sa sr-SR TMDB vraća imena glumaca na ćirilici.
    $credits = pzfilm_tmdb_get( '/movie/' . $tmdb_id . '/credits', array( 'language' => 'en-US' ) );
    $full['credits'] = is_wp_error( $credits ) ? array() : $credits;
    return $full;
}

/**
 * Isti oblik objekta koji je frontend ranije sam sklapao u tmdbControler.js (da anketa i napredna
 * preporuka rade kao i pre): title/overview preslovljeni na latinicu, video_trailer, movie_watch_on (US),
 * single_movie_cast/director/writer, genres = naziv glavnog žanra (v4.15), genre_ids = svi TMDB žanrovi.
 */
function pzfilm_tmdb_movie_payload( $tmdb_id ) {
    $full = pzfilm_tmdb_movie_full( $tmdb_id );
    if ( is_wp_error( $full ) ) {
        return $full;
    }

    $to_lat = function_exists( 'pzfilm_cyrillic_to_latin' ) ? 'pzfilm_cyrillic_to_latin' : 'strval';
    $credits = is_array( $full['credits'] ?? null ) ? $full['credits'] : array();
    $crew = is_array( $credits['crew'] ?? null ) ? $credits['crew'] : array();
    $video = pzfilm_pick_movie_video( $full['videos']['results'] ?? array() );
    $providers = $full['watch/providers']['results'] ?? array();

    // v4.15: glavni žanr po pravilu iz movie-genres.php (ranije: uvek prvi TMDB žanr), plus svi ID-jevi za upis do 3 kategorije.
    $genre_ids = array_map( static fn( $g ) => (int) ( $g['id'] ?? 0 ), (array) ( $full['genres'] ?? array() ) );
    $genre = 'Nepoznato';
    $picked = function_exists( 'pzfilm_pick_movie_genres' ) ? pzfilm_pick_movie_genres( $genre_ids, 1 ) : array();
    foreach ( (array) ( $full['genres'] ?? array() ) as $g ) {
        $map = function_exists( 'pzfilm_tmdb_genre_map' ) ? pzfilm_tmdb_genre_map() : array();
        if ( $picked && isset( $map[ (int) $g['id'] ] ) && $map[ (int) $g['id'] ][0] === $picked[0] ) {
            $genre = call_user_func( $to_lat, trim( (string) ( $g['name'] ?? '' ), '"' ) ) ?: 'Nepoznato';
            break;
        }
    }

    $person = static function ( $p ) {
        return array(
            'id'           => absint( $p['id'] ?? 0 ),
            'name'         => sanitize_text_field( $p['name'] ?? '' ),
            'character'    => sanitize_text_field( $p['character'] ?? '' ),
            'job'          => sanitize_text_field( $p['job'] ?? '' ),
            'department'   => sanitize_text_field( $p['department'] ?? '' ),
            'profile_path' => sanitize_text_field( $p['profile_path'] ?? '' ),
        );
    };

    return array(
        'id'                    => absint( $full['id'] ?? 0 ),
        'title'                 => call_user_func( $to_lat, $full['title'] ?? '' ) ?: 'Naslov nedostupan',
        'original_title'        => (string) ( $full['original_title'] ?? '' ),
        'original_language'     => (string) ( $full['original_language'] ?? '' ),
        'overview'              => ! empty( $full['overview'] ) ? call_user_func( $to_lat, $full['overview'] ) : 'Opis filma trenutno nije dostupan',
        'adult'                 => ! empty( $full['adult'] ),
        'backdrop_path'         => (string) ( $full['backdrop_path'] ?? '' ),
        'poster_path'           => (string) ( $full['poster_path'] ?? '' ),
        'budget'                => (int) ( $full['budget'] ?? 0 ),
        'homepage'              => (string) ( $full['homepage'] ?? '' ),
        'imdb_id'               => (string) ( $full['imdb_id'] ?? '' ),
        'production_companies'  => array_map(
            static function ( $c ) {
                return array(
                    'id'             => absint( $c['id'] ?? 0 ),
                    'name'           => sanitize_text_field( $c['name'] ?? '' ),
                    'logo_path'      => sanitize_text_field( $c['logo_path'] ?? '' ),
                    'origin_country' => sanitize_text_field( $c['origin_country'] ?? '' ),
                );
            },
            (array) ( $full['production_companies'] ?? array() )
        ),
        'release_date'          => (string) ( $full['release_date'] ?? '' ),
        'runtime'               => (int) ( $full['runtime'] ?? 0 ),
        'status'                => (string) ( $full['status'] ?? '' ),
        'tagline'               => call_user_func( $to_lat, (string) ( $full['tagline'] ?? '' ) ),
        'vote_average'          => (float) ( $full['vote_average'] ?? 0 ),
        'vote_count'            => (int) ( $full['vote_count'] ?? 0 ),
        'genres'                => $genre,
        'genre_ids'             => $genre_ids,
        'video_trailer'         => $video['video'],
        'video_is_trailer'      => $video['is_trailer'],
        'movie_watch_on'        => ( is_array( $providers['US'] ?? null ) ? $providers['US'] : array( 'buy' => array() ) ),
        'single_movie_cast'     => array_map( $person, array_slice( (array) ( $credits['cast'] ?? array() ), 0, 5 ) ),
        'single_movie_director' => array_map( $person, array_values( array_filter( $crew, static fn( $m ) => 'Directing' === ( $m['department'] ?? '' ) ) ) ),
        'single_movie_writer'   => array_map( $person, array_values( array_filter( $crew, static fn( $m ) => 'Writing' === ( $m['department'] ?? '' ) ) ) ),
    );
}

/**
 * AJAX proxy za frontend: pretraga po naslovu + godini (isto kao stari direktni poziv iz browsera)
 * ili direktno po TMDB ID-ju. Vraća objekat istog oblika koji je tmdbControler.js ranije sklapao.
 */
function pzfilm_tmdb_movie_ajax() {
    if ( ! pzfilm_verify_public_nonce() ) {
        wp_send_json_error( array( 'message' => 'Invalid request' ), 403 );
    }
    pzfilm_rate_limit_or_die( 'tmdb_movie', 240 );

    $tmdb_id = isset( $_POST['tmdb_id'] ) ? absint( $_POST['tmdb_id'] ) : 0;

    if ( ! $tmdb_id ) {
        $title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
        $year = isset( $_POST['year'] ) ? preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['year'] ) ) : '';
        $title = mb_substr( $title, 0, 200 );
        if ( '' === $title ) {
            wp_send_json_error( array( 'message' => 'Nedostaje naslov.' ), 400 );
        }

        $query = array(
            'query'    => $title,
            'language' => 'sr-Latn',
        );
        if ( '' !== $year ) {
            $query['year'] = substr( $year, 0, 4 );
        }
        $search = pzfilm_tmdb_get( '/search/movie', $query, DAY_IN_SECONDS );
        if ( is_wp_error( $search ) ) {
            wp_send_json_error( array( 'message' => $search->get_error_message() ), 502 );
        }
        $tmdb_id = absint( $search['results'][0]['id'] ?? 0 );
        if ( ! $tmdb_id ) {
            wp_send_json_error( array( 'message' => 'Movie not found on TMDB' ), 404 );
        }
    }

    $payload = pzfilm_tmdb_movie_payload( $tmdb_id );
    if ( is_wp_error( $payload ) ) {
        wp_send_json_error( array( 'message' => $payload->get_error_message() ), 502 );
    }

    wp_send_json_success( $payload );
}
add_action( 'wp_ajax_pzfilm_tmdb_movie', 'pzfilm_tmdb_movie_ajax' );
add_action( 'wp_ajax_nopriv_pzfilm_tmdb_movie', 'pzfilm_tmdb_movie_ajax' );
