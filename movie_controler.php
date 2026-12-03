<?php

// Register Custom Post Type for Movies
function create_movie_post_type() {

    $labels = array(
        'name'                  => 'Movies',
        'singular_name'         => 'Movie',
        'menu_name'             => 'Movies',
        'name_admin_bar'        => 'Movie',
        'add_new'               => 'Add New',
        'add_new_item'          => 'Add New Movie',
        'new_item'              => 'New Movie',
        'edit_item'             => 'Edit Movie',
        'view_item'             => 'View Movie',
        'all_items'             => 'All Movies',
        'search_items'          => 'Search Movies',
        'parent_item_colon'     => 'Parent Movies:',
        'not_found'             => 'No movies found.',
        'not_found_in_trash'    => 'No movies found in Trash.',
        'featured_image'        => 'Movie Poster',
        'set_featured_image'    => 'Set movie poster',
        'remove_featured_image' => 'Remove movie poster',
        'use_featured_image'    => 'Use as movie poster',
        'archives'              => 'Movie Archives',
        'insert_into_item'      => 'Insert into movie',
        'uploaded_to_this_item' => 'Uploaded to this movie',
        'filter_items_list'     => 'Filter movies list',
        'items_list_navigation' => 'Movies list navigation',
        'items_list'            => 'Movies list',
    );

    $args = array(
        'label'                 => 'Movie',
        'description'           => 'A custom post type for movies.',
        'labels'                => $labels,
        'supports'              => array( 'title', 'editor', 'author', 'thumbnail', 'excerpt', 'custom-fields', 'comments' ),
        'hierarchical'          => false,
        'public'                => true,
        'show_ui'               => true,
        'show_in_menu'          => true,
        'show_in_admin_bar'     => true,
        'menu_position'         => 5,
        'menu_icon'             => 'dashicons-video-alt2', // Dashicon for Movies
        'can_export'            => true,
        'has_archive'           => true,
        'rewrite'               => array( 'slug' => 'single-movie', 'paged' => true ),
        'rest_base'             => 'movies',
        'rest_controller_class' => 'WP_REST_Posts_Controller',
        'taxonomies'            => array( 'category', 'tags', 'paged' ), // Enable categories
    );

    register_post_type( 'movie', $args );
}

add_action( 'init', 'create_movie_post_type', 0 );


    // // Enqueue the custom JavaScript for the frontend
    function enqueue_movie_frontend_scripts() {
        // Enqueue the anketa.js script located in the specified directory (without jQuery dependency)
        wp_enqueue_script( 'home-js', get_template_directory_uri() . '/resources/scripts/pages/home.js', array(), null, true );
        
        // Localize the script to pass Ajax URL and nonce to JavaScript
        wp_localize_script( 'home-js', 'movieAjax', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ), // URL for AJAX requests
            'nonce' => wp_create_nonce( 'movie_nonce' ),  // Security nonce
        ));
    }
    add_action( 'wp_enqueue_scripts', 'enqueue_movie_frontend_scripts' );


    /**
     * Pravi `movie` post za film iz preporuke (anketa / napredna preporuka).
     * Tačka 0 (bezbednost): browser šalje SAMO TMDB ID + nonce; naslov, opis, ekipu, žanr itd. server
     * sam povlači sa TMDB-a (pzfilm_tmdb_movie_payload). Ograničenje: 30 novih zahteva na sat po IP-u.
     * Odgovor je isti kao ranije (post_url), pa frontend radi kao i pre.
     */
    function save_movie() {
        if ( ! pzfilm_verify_public_nonce() ) {
            wp_send_json_error( array( 'message' => 'Invalid request' ), 403 );
        }
        pzfilm_rate_limit_or_die( 'save_movie', 60 );

        $movie_id = isset( $_POST['tmdb_id'] ) ? absint( $_POST['tmdb_id'] ) : 0;
        if ( ! $movie_id ) {
            wp_send_json_error( array( 'message' => 'Nedostaje TMDB ID.' ), 400 );
        }

        // Postoji li već? (isto kao ranije: post_status any)
        $existing_movie = get_posts( array(
            'post_type'   => 'movie',
            'meta_key'    => 'movie_id',
            'meta_value'  => $movie_id,
            'post_status' => 'any',
            'numberposts' => 1,
            'fields'      => 'ids',
        ) );

        if ( $existing_movie ) {
            wp_send_json_success( array( 'message' => 'Movie with this ID already exists', 'post_url' => get_permalink( $existing_movie[0] ) ) );
        }

        // Novi filmovi: strože ograničenje (svaki pravi post + do ~25 glumaca kasnije).
        pzfilm_rate_limit_or_die( 'save_movie_create', 30 );

        /* v4.13: pravljenje filma je izdvojeno u pzfilm_create_movie_from_tmdb() (ispod) – isto koristi i plugin „PZ Dodaj film“.
           Stari kod:
        $data = pzfilm_tmdb_movie_payload( $movie_id );
        if ( is_wp_error( $data ) ) {
            wp_send_json_error( array( 'message' => 'Failed to create movie.' ), 'tmdb_not_found' === $data->get_error_code() ? 404 : 502 );
        }

        if ( ! empty( $data['adult'] ) || '' === trim( (string) $data['title'] ) || 'Naslov nedostupan' === $data['title'] ) {
            wp_send_json_error( array( 'message' => 'Failed to create movie.' ), 422 );
        }

        $names = static function ( $list ) {
            return array_values( array_filter( array_map( static fn( $p ) => sanitize_text_field( $p['name'] ?? '' ), (array) $list ) ) );
        };

        $title        = sanitize_text_field( $data['title'] );
        $content      = sanitize_textarea_field( $data['overview'] );
        $genres       = sanitize_text_field( $data['genres'] );
        $watch_link   = esc_url_raw( $data['movie_watch_on']['link'] ?? '' );
        $video        = $data['video_trailer'];

        $category_id = wp_create_category( $genres );
        $post_id = wp_insert_post( array(
            'post_title'     => $title,
            'post_content'   => $content,
            'post_status'    => 'publish',
            'post_type'      => 'movie',
            'post_author'    => get_current_user_id(),
            'comment_status' => 'open',
        ) );

        if ( ! $post_id || is_wp_error( $post_id ) ) {
            wp_send_json_error( array( 'message' => 'Failed to create movie.' ) );
        }

        wp_set_post_categories( $post_id, array( $category_id ) );
        update_post_meta( $post_id, 'movie_id', $movie_id );
        update_post_meta( $post_id, 'adult', false );
        update_post_meta( $post_id, 'backdrop_path', sanitize_text_field( $data['backdrop_path'] ) );
        update_post_meta( $post_id, 'poster_path', sanitize_text_field( $data['poster_path'] ) );
        update_post_meta( $post_id, 'budget', (int) $data['budget'] );
        update_post_meta( $post_id, 'genres', $genres );
        update_post_meta( $post_id, 'homepage', esc_url_raw( $data['homepage'] ) );
        update_post_meta( $post_id, 'imdb_id', sanitize_text_field( $data['imdb_id'] ) );
        update_post_meta( $post_id, 'watch_link', $watch_link );
        update_post_meta( $post_id, 'production_companies', wp_json_encode( $data['production_companies'] ) );
        update_post_meta( $post_id, 'release_date', sanitize_text_field( $data['release_date'] ) );
        update_post_meta( $post_id, 'runtime', (int) $data['runtime'] );
        update_post_meta( $post_id, 'status', sanitize_text_field( $data['status'] ) );
        update_post_meta( $post_id, 'tagline', sanitize_text_field( $data['tagline'] ) );
        update_post_meta( $post_id, 'vote_average', (float) $data['vote_average'] );
        update_post_meta( $post_id, 'vote_count', (int) $data['vote_count'] );
        update_post_meta( $post_id, 'director', $names( $data['single_movie_director'] ) );
        update_post_meta( $post_id, 'cast', $names( $data['single_movie_cast'] ) );
        update_post_meta( $post_id, 'writing', $names( $data['single_movie_writer'] ) );
        update_post_meta( $post_id, 'video_trailer', $video ? wp_json_encode( $video ) : '' );
        update_post_meta( $post_id, 'video_is_trailer', ! empty( $data['video_is_trailer'] ) ? '1' : '0' );
        update_post_meta( $post_id, 'original_title', sanitize_text_field( $data['original_title'] ) );
        update_post_meta( $post_id, 'our_recommendations', 'false' );

        // B2: odmah i dostupnost (RS/HR/BA/ME/MK) - isti keširani TMDB odgovor, bez novog poziva.
        if ( function_exists( 'pzfilm_movie_backfill_one' ) ) {
            pzfilm_movie_backfill_one( $post_id );
        }

        */
        $created = pzfilm_create_movie_from_tmdb( $movie_id, get_current_user_id() );
        if ( is_wp_error( $created ) ) {
            $code = $created->get_error_code();
            wp_send_json_error( array( 'message' => 'Failed to create movie.' ), 'tmdb_not_found' === $code ? 404 : ( 'invalid_movie' === $code ? 422 : ( 'tmdb_error' === $code ? 502 : 500 ) ) );
        }
        $post_id = $created['post_id'];

        wp_send_json_success( array(
            'message'  => 'Movie created successfully!',
            'post_url' => get_permalink( $post_id ),
        ) );
    }

    /**
     * v4.13: pravi `movie` post iz TMDb ID-ja (isti podaci kao ranije u save_movie): naslov, opis, žanr (kategorija),
     * poster, pozadina, ekipa, trejler, dostupnost (pzfilm_movie_backfill_one). Ako film već postoji, ne pravi novi.
     *
     * @return array{post_id:int, created:bool}|WP_Error  kodovi: tmdb_not_found, tmdb_error, invalid_movie, insert_failed
     */
    function pzfilm_create_movie_from_tmdb( $movie_id, $author_id = 0 ) {
        $movie_id = absint( $movie_id );
        if ( ! $movie_id ) {
            return new WP_Error( 'tmdb_not_found', 'Nedostaje TMDB ID.' );
        }
        $existing_movie = get_posts( array(
            'post_type'   => 'movie',
            'meta_key'    => 'movie_id',
            'meta_value'  => $movie_id,
            'post_status' => 'any',
            'numberposts' => 1,
            'fields'      => 'ids',
        ) );
        if ( $existing_movie ) {
            return array( 'post_id' => (int) $existing_movie[0], 'created' => false );
        }

        $data = pzfilm_tmdb_movie_payload( $movie_id );
        if ( is_wp_error( $data ) ) {
            return new WP_Error( 'tmdb_not_found' === $data->get_error_code() ? 'tmdb_not_found' : 'tmdb_error', $data->get_error_message() );
        }
        if ( ! empty( $data['adult'] ) || '' === trim( (string) $data['title'] ) || 'Naslov nedostupan' === $data['title'] ) {
            return new WP_Error( 'invalid_movie', 'Film nema naslov ili je označen kao film za odrasle.' );
        }

        $names = static function ( $list ) {
            return array_values( array_filter( array_map( static fn( $p ) => sanitize_text_field( $p['name'] ?? '' ), (array) $list ) ) );
        };

        $title        = sanitize_text_field( $data['title'] );
        $content      = sanitize_textarea_field( $data['overview'] );
        $genres       = sanitize_text_field( $data['genres'] );
        $watch_link   = esc_url_raw( $data['movie_watch_on']['link'] ?? '' );
        $video        = $data['video_trailer'];

        $post_id = wp_insert_post( array(
            'post_title'     => $title,
            'post_content'   => $content,
            'post_status'    => 'publish',
            'post_type'      => 'movie',
            'post_author'    => (int) $author_id,
            'comment_status' => 'open',
        ) );

        if ( ! $post_id || is_wp_error( $post_id ) ) {
            return new WP_Error( 'insert_failed', 'Film nije upisan u bazu.' );
        }

        update_post_meta( $post_id, 'movie_id', $movie_id );
        update_post_meta( $post_id, 'adult', false );
        update_post_meta( $post_id, 'backdrop_path', sanitize_text_field( $data['backdrop_path'] ) );
        update_post_meta( $post_id, 'poster_path', sanitize_text_field( $data['poster_path'] ) );
        update_post_meta( $post_id, 'budget', (int) $data['budget'] );
        update_post_meta( $post_id, 'genres', $genres );
        update_post_meta( $post_id, 'homepage', esc_url_raw( $data['homepage'] ) );
        update_post_meta( $post_id, 'imdb_id', sanitize_text_field( $data['imdb_id'] ) );
        update_post_meta( $post_id, 'watch_link', $watch_link );
        update_post_meta( $post_id, 'production_companies', wp_json_encode( $data['production_companies'] ) );
        update_post_meta( $post_id, 'release_date', sanitize_text_field( $data['release_date'] ) );
        update_post_meta( $post_id, 'runtime', (int) $data['runtime'] );
        update_post_meta( $post_id, 'status', sanitize_text_field( $data['status'] ) );
        update_post_meta( $post_id, 'tagline', sanitize_text_field( $data['tagline'] ) );
        update_post_meta( $post_id, 'vote_average', (float) $data['vote_average'] );
        update_post_meta( $post_id, 'vote_count', (int) $data['vote_count'] );
        update_post_meta( $post_id, 'director', $names( $data['single_movie_director'] ) );
        update_post_meta( $post_id, 'cast', $names( $data['single_movie_cast'] ) );
        update_post_meta( $post_id, 'writing', $names( $data['single_movie_writer'] ) );
        update_post_meta( $post_id, 'video_trailer', $video ? wp_json_encode( $video ) : '' );
        update_post_meta( $post_id, 'video_is_trailer', ! empty( $data['video_is_trailer'] ) ? '1' : '0' );
        update_post_meta( $post_id, 'original_title', sanitize_text_field( $data['original_title'] ) );
        update_post_meta( $post_id, 'our_recommendations', 'false' );
        // v4.15: do 3 žanra (glavni prvi) umesto samo prvog TMDB žanra; upisuje i meta `genres` (glavni).
        pzfilm_movie_set_genres( $post_id, pzfilm_pick_movie_genres( $data['genre_ids'] ?? array() ) );

        // B2: odmah i dostupnost (RS/HR/BA/ME/MK) - isti keširani TMDB odgovor, bez novog poziva.
        if ( function_exists( 'pzfilm_movie_backfill_one' ) ) {
            pzfilm_movie_backfill_one( $post_id );
        }
        // v4.13: boja postera za sjaj kartice (računa se u pozadini).
        if ( function_exists( 'pzfilm_poster_color' ) ) {
            pzfilm_poster_color( $post_id );
        }

        return array( 'post_id' => (int) $post_id, 'created' => true );
    }

    add_action( 'wp_ajax_save_movie', 'save_movie' );
    add_action( 'wp_ajax_nopriv_save_movie', 'save_movie' );


    function pzfilm_fetch_tmdb_movie_overview_en( $tmdb_movie_id ) {
        $tmdb_api_key = pzfilm_tmdb_token();

        if ( empty( $tmdb_api_key ) || empty( $tmdb_movie_id ) ) {
            return new WP_Error( 'missing_tmdb_config', 'TMDB konfiguracija nije dostupna.' );
        }

        $response = wp_remote_get(
            sprintf( 'https://api.themoviedb.org/3/movie/%d?language=en-US', absint( $tmdb_movie_id ) ),
            array(
                'headers' => array(
                    'accept'        => 'application/json',
                    'Authorization' => 'Bearer ' . $tmdb_api_key,
                ),
                'timeout' => 20,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( 429 === (int) $status_code ) {
            $retry_after = (int) wp_remote_retrieve_header( $response, 'retry-after' );
            return new WP_Error(
                'tmdb_rate_limited',
                'TMDB limit je dostignut.',
                array(
                    'status'      => 429,
                    'retry_after' => $retry_after,
                )
            );
        }

        if ( $status_code >= 400 || empty( $body['overview'] ) ) {
            return new WP_Error( 'tmdb_overview_missing', 'Engleski opis nije dostupan na TMDB-u.' );
        }

        return sanitize_textarea_field( $body['overview'] );
    }

    function pzfilm_clean_translated_movie_overview( $text ) {
        $text = wp_strip_all_tags( $text );
        $text = preg_replace( '/\[\d+(?:\s*,\s*\d+)*\]/', '', $text );
        $text = preg_replace( '/https?:\/\/\S+/i', '', $text );
        $text = preg_replace( '/[`*_#>]/', '', $text );
        $text = preg_replace( '/\s+/', ' ', $text );

        return sanitize_textarea_field( trim( $text ) );
    }

    function pzfilm_is_valid_translated_movie_overview( $translated_text, $source_text ) {
        $translated_length = function_exists( 'mb_strlen' ) ? mb_strlen( $translated_text ) : strlen( $translated_text );
        $source_length = function_exists( 'mb_strlen' ) ? mb_strlen( $source_text ) : strlen( $source_text );

        if ( $translated_length < 20 ) {
            return false;
        }

        if ( $source_length > 0 ) {
            $ratio = $translated_length / $source_length;

            if ( $ratio < 0.45 || $ratio > 1.8 ) {
                return false;
            }
        }

        if ( preg_match( '/\[[0-9,\s]+\]/', $translated_text ) ) {
            return false;
        }

        if ( preg_match( '/https?:\/\//i', $translated_text ) ) {
            return false;
        }

        if ( preg_match( '/\*\*|__|```/', $translated_text ) ) {
            return false;
        }

        if ( preg_match( '/^(evo|naravno|prevod|opis:|translated)/i', $translated_text ) ) {
            return false;
        }

        return true;
    }

    function pzfilm_translate_movie_overview_to_serbian( $text ) {
        $perplexity_api_key = env( 'PUBLIC_PERPLEXITY_API_KEY' );

        if ( empty( $perplexity_api_key ) ) {
            return new WP_Error( 'missing_translation_config', 'Prevod servis nije konfigurisan.' );
        }

        $payload = array(
            'model' => 'sonar',
            'messages' => array(
                array(
                    'role'    => 'system',
                    'content' => 'You are a strict translator. Translate only the exact movie synopsis provided by the user into natural Serbian Latin. Do not use web search, outside knowledge, citations, markdown, notes, introductions, conclusions, or added facts. Return only one clean translated paragraph.',
                ),
                array(
                    'role'    => 'user',
                    'content' => "Translate only the text inside <overview> tags to Serbian Latin and return only the translation. <overview>{$text}</overview>",
                ),
            ),
            'temperature' => 0,
            'max_tokens'  => 500,
        );

        $response = wp_remote_post(
            'https://api.perplexity.ai/chat/completions',
            array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $perplexity_api_key,
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode( $payload ),
                'timeout' => 30,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        $translated_text = trim( $body['choices'][0]['message']['content'] ?? '' );
        $translated_text = pzfilm_clean_translated_movie_overview( $translated_text );

        if ( $status_code >= 400 || empty( $translated_text ) ) {
            return new WP_Error( 'translation_failed', 'Prevod opisa nije uspeo.' );
        }

        if ( ! pzfilm_is_valid_translated_movie_overview( $translated_text, $text ) ) {
            return new WP_Error( 'translation_invalid', 'Prevedeni opis nije validan.' );
        }

        return $translated_text;
    }

    /**
     * Generise "Za koga je / Za koga nije ovaj film" - kratak tekst (~200 reci) + 3 bullet-a po
     * sekciji, bez spojlera, na osnovu podataka koje vec imamo o filmu (bez novog TMDB poziva).
     * Jedan Perplexity poziv sa JSON schema odgovorom (isti response_format pattern kao
     * pzfilm_call_perplexity u functions.php) vraca sve cetiri stavke odjednom.
     *
     * @param int $post_id
     * @return array|WP_Error {for_text, for_bullets[], not_text, not_bullets[], generated_at}
     */
    function pzfilm_generate_for_who_content( $post_id ) {
        $perplexity_api_key = env( 'PUBLIC_PERPLEXITY_API_KEY' );

        if ( empty( $perplexity_api_key ) ) {
            return new WP_Error( 'missing_translation_config', 'AI servis nije konfigurisan.' );
        }

        $title = get_the_title( $post_id );
        $genres = get_post_meta( $post_id, 'genres', true );
        $genres = is_string( $genres ) ? html_entity_decode( trim( $genres, '"' ) ) : '';
        $overview = trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) );
        $runtime = get_post_meta( $post_id, 'runtime', true );
        $release_date = get_post_meta( $post_id, 'release_date', true );
        $release_year = $release_date ? date( 'Y', strtotime( $release_date ) ) : 'nepoznata';

        $prompt = sprintf(
            "Film: \"%s\" (%s). Zanr: %s. Trajanje: %s minuta. Kratak opis: %s\n\n" .
            "Napisi na srpskom jeziku (latinica), BEZ SPOJLERA (ne otkrivaj kraj filma niti kljucne obrte):\n" .
            "1. za_koga_je - tekst od otprilike 180 do 220 reci o tome kome ce se ovaj film dopasti i zasto (kakvo raspolozenje, ukus, tip gledaoca odgovara ovom filmu).\n" .
            "2. za_koga_nije - tekst od otprilike 180 do 220 reci o tome kome ovaj film verovatno NECE odgovarati (tempo, ton, zahtevnost, zanr koji se ne poklapa) - i dalje bez otkrivanja radnje ili kraja.\n" .
            "3. za_koga_je_bullets - niz od tacno 3 kratke stavke (do 12 reci svaka), sazetak dela 1, svaka pocinje sa 'Ako...' ili slicnom konstrukcijom.\n" .
            "4. za_koga_nije_bullets - niz od tacno 3 kratke stavke (do 12 reci svaka), sazetak dela 2, na isti nacin.\n" .
            'Vrati iskljucivo trazeni JSON, bez dodatnog teksta, uvoda ili napomena.',
            $title,
            $release_year,
            $genres ?: 'nepoznat',
            $runtime ?: 'nepoznato',
            $overview !== '' ? $overview : 'Opis nije dostupan.'
        );

        $payload = array(
            'model' => 'sonar',
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => 'Ti si strucnjak za filmove koji pise kratke, jasne preporuke bez spojlera na srpskom jeziku (latinica). Vracas iskljucivo trazeni JSON format, bez uvoda, zakljucka ili dodatnih napomena, bez markdown formatiranja.',
                ),
                array(
                    'role' => 'user',
                    'content' => $prompt,
                ),
            ),
            'temperature' => 0.4,
            'max_tokens' => 900,
            'response_format' => array(
                'type' => 'json_schema',
                'json_schema' => array(
                    'schema' => array(
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => array( 'za_koga_je', 'za_koga_nije', 'za_koga_je_bullets', 'za_koga_nije_bullets' ),
                        'properties' => array(
                            'za_koga_je' => array( 'type' => 'string' ),
                            'za_koga_nije' => array( 'type' => 'string' ),
                            'za_koga_je_bullets' => array(
                                'type' => 'array',
                                'minItems' => 3,
                                'maxItems' => 3,
                                'items' => array( 'type' => 'string' ),
                            ),
                            'za_koga_nije_bullets' => array(
                                'type' => 'array',
                                'minItems' => 3,
                                'maxItems' => 3,
                                'items' => array( 'type' => 'string' ),
                            ),
                        ),
                    ),
                ),
            ),
        );

        $response = wp_remote_post(
            'https://api.perplexity.ai/chat/completions',
            array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $perplexity_api_key,
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode( $payload ),
                'timeout' => 40,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $status_code >= 400 ) {
            return new WP_Error( 'for_who_failed', 'Generisanje sadrzaja nije uspelo.' );
        }

        $content_raw = trim( $body['choices'][0]['message']['content'] ?? '' );
        // Perplexity ume da obmota JSON u markdown code-fence uprkos response_format - skini ga.
        $content_raw = preg_replace( '/^```(?:json)?\s*|\s*```$/', '', $content_raw );
        $parsed = json_decode( $content_raw, true );

        if ( ! is_array( $parsed ) || empty( $parsed['za_koga_je'] ) || empty( $parsed['za_koga_nije'] ) ) {
            return new WP_Error( 'for_who_invalid', 'Odgovor AI servisa nije validan.' );
        }

        $clean_bullets = function ( $bullets ) {
            return array_slice(
                array_values(
                    array_filter(
                        array_map(
                            function ( $bullet ) {
                                return pzfilm_clean_translated_movie_overview( (string) $bullet );
                            },
                            (array) $bullets
                        )
                    )
                ),
                0,
                3
            );
        };

        $cache = array(
            'for_text'     => pzfilm_clean_translated_movie_overview( (string) $parsed['za_koga_je'] ),
            'for_bullets'  => $clean_bullets( $parsed['za_koga_je_bullets'] ?? array() ),
            'not_text'     => pzfilm_clean_translated_movie_overview( (string) $parsed['za_koga_nije'] ),
            'not_bullets'  => $clean_bullets( $parsed['za_koga_nije_bullets'] ?? array() ),
            'generated_at' => time(),
        );

        update_post_meta( $post_id, 'pzfilm_for_who_cache', $cache );

        return $cache;
    }

    /**
     * AJAX: "Za koga je / za koga nije" - isti "proveri default -> generisi -> sacuvaj -> sledeci
     * put citaj iz baze" obrazac kao refresh_movie_description ispod, samo za ove dve sekcije.
     * Namerno se okida sa klijenta posle page load-a (ne blokira inicijalni render) - videti
     * docs/research-single-movie-updates.md za diskusiju o ovoj odluci.
     */
    function pzfilm_for_who_ajax() {
        check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );

        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

        if ( ! $post_id ) {
            wp_send_json_error( array( 'message' => 'Nedostaje ID filma.' ), 400 );
        }

        $post = get_post( $post_id );
        if ( ! $post || 'movie' !== $post->post_type ) {
            wp_send_json_error( array( 'message' => 'Film nije pronadjen.' ), 404 );
        }

        $rate_limited_until = absint( get_post_meta( $post_id, 'pzfilm_for_who_rate_limited_until', true ) );
        if ( $rate_limited_until && time() < $rate_limited_until ) {
            wp_send_json_success( array( 'ready' => false, 'source' => 'rate_limited' ) );
        }

        $cache = get_post_meta( $post_id, 'pzfilm_for_who_cache', true );

        if ( is_array( $cache ) && ! empty( $cache['for_text'] ) && ! empty( $cache['not_text'] ) ) {
            wp_send_json_success( array_merge( array( 'ready' => true, 'source' => 'database' ), $cache ) );
        }

        // Plaćeni Perplexity poziv - limit po IP-u (keširani odgovori iznad se ne broje).
        pzfilm_rate_limit_or_die( 'for_who_generate', 20 );

        $generated = pzfilm_generate_for_who_content( $post_id );

        if ( is_wp_error( $generated ) ) {
            update_post_meta( $post_id, 'pzfilm_for_who_rate_limited_until', time() + 3 * HOUR_IN_SECONDS );
            wp_send_json_error( array( 'message' => $generated->get_error_message() ), 500 );
        }

        wp_send_json_success( array_merge( array( 'ready' => true, 'source' => 'generated' ), $generated ) );
    }
    add_action( 'wp_ajax_pzfilm_for_who', 'pzfilm_for_who_ajax' );
    add_action( 'wp_ajax_nopriv_pzfilm_for_who', 'pzfilm_for_who_ajax' );

    function refresh_movie_description() {
        check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );

        $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
        $tmdb_movie_id = isset( $_POST['tmdb_movie_id'] ) ? absint( $_POST['tmdb_movie_id'] ) : 0;

        if ( ! $post_id || ! $tmdb_movie_id ) {
            wp_send_json_error( array( 'message' => 'Nedostaju podaci za opis filma.' ), 400 );
        }

        $post = get_post( $post_id );

        if ( ! $post || 'movie' !== $post->post_type ) {
            wp_send_json_error( array( 'message' => 'Film nije pronađen.' ), 404 );
        }

        $rate_limited_until = absint( get_post_meta( $post_id, 'tmdb_movie_description_rate_limited_until', true ) );
        if ( $rate_limited_until && time() < $rate_limited_until ) {
            // Avoid hammering TMDB/OpenAI when we already know we are rate-limited.
            wp_send_json_success( array( 'overview' => '', 'source' => 'rate_limited' ) );
        }

        $current_content = trim( wp_strip_all_tags( $post->post_content ) );

        if ( ! empty( $current_content ) && 'Opis filma trenutno nije dostupan' !== $current_content ) {
            wp_send_json_success( array( 'overview' => $current_content, 'source' => 'database' ) );
        }

        // TMDB + plaćeni Perplexity prevod - limit po IP-u (opis iz baze iznad se ne broji).
        pzfilm_rate_limit_or_die( 'refresh_movie_description', 20 );

        $english_overview = pzfilm_fetch_tmdb_movie_overview_en( $tmdb_movie_id );

        if ( is_wp_error( $english_overview ) ) {
            if ( 'tmdb_rate_limited' === $english_overview->get_error_code() ) {
                $retry_after = absint( ( $english_overview->get_error_data()['retry_after'] ?? 0 ) );
                $cooldown = $retry_after ? $retry_after : ( 6 * HOUR_IN_SECONDS );
                update_post_meta( $post_id, 'tmdb_movie_description_rate_limited_until', time() + $cooldown );
                wp_send_json_success( array( 'overview' => '', 'source' => 'rate_limited' ) );
            }

            wp_send_json_error( array( 'message' => $english_overview->get_error_message() ), 500 );
        }

        $translated_overview = pzfilm_translate_movie_overview_to_serbian( $english_overview );

        if ( is_wp_error( $translated_overview ) ) {
            wp_send_json_error( array( 'message' => $translated_overview->get_error_message() ), 500 );
        }

        wp_update_post(
            array(
                'ID'           => $post_id,
                'post_content' => $translated_overview,
            )
        );

        wp_send_json_success( array( 'overview' => $translated_overview, 'source' => 'translated' ) );
    }

    add_action( 'wp_ajax_refresh_movie_description', 'refresh_movie_description' );
    add_action( 'wp_ajax_nopriv_refresh_movie_description', 'refresh_movie_description' );


function pzfilm_tmdb_profile_image_url( $profile_path ) {
    if ( empty( $profile_path ) ) {
        return '';
    }

    $profile_path = trim( (string) $profile_path );
    if ( '' === $profile_path ) {
        return '';
    }

    if ( '/' !== $profile_path[0] ) {
        $profile_path = '/' . $profile_path;
    }

    // Face-optimized size from TMDB.
    return 'https://image.tmdb.org/t/p/w138_and_h175_face' . $profile_path;
}

function pzfilm_normalize_people_cache( $cache ) {
    if ( ! is_array( $cache ) ) {
        return array();
    }

    foreach ( array( 'directors', 'writers', 'cast' ) as $bucket ) {
        if ( empty( $cache[ $bucket ] ) || ! is_array( $cache[ $bucket ] ) ) {
            continue;
        }

        foreach ( $cache[ $bucket ] as $idx => $person ) {
            if ( ! is_array( $person ) ) {
                continue;
            }

            $profile_path = sanitize_text_field( $person['profile_path'] ?? '' );

            // Recompute the derived URL so old/bad cached values self-heal.
            $person['profile_path'] = $profile_path;
            $person['profile_url']  = $profile_path ? pzfilm_tmdb_profile_image_url( $profile_path ) : '';

            $cache[ $bucket ][ $idx ] = $person;
        }
    }

    return $cache;
}

function pzfilm_fetch_tmdb_movie_credits_en( $tmdb_movie_id ) {
    $tmdb_api_key = pzfilm_tmdb_token();
    $tmdb_movie_id = absint( $tmdb_movie_id );

    if ( empty( $tmdb_api_key ) || empty( $tmdb_movie_id ) ) {
        return new WP_Error( 'missing_tmdb_config', 'TMDB konfiguracija nije dostupna.' );
    }

    $cache_key = 'pzfilm_tmdb_movie_credits_en_' . $tmdb_movie_id;
    $cached = get_transient( $cache_key );
    if ( is_array( $cached ) ) {
        return $cached;
    }

    $response = wp_remote_get(
        sprintf( 'https://api.themoviedb.org/3/movie/%d/credits', $tmdb_movie_id ),
        array(
            'headers' => array(
                'accept'        => 'application/json',
                'Authorization' => 'Bearer ' . $tmdb_api_key,
            ),
            'timeout' => 20,
        )
    );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( 429 === (int) $status_code ) {
        $retry_after = (int) wp_remote_retrieve_header( $response, 'retry-after' );
        return new WP_Error( 'tmdb_rate_limited', 'TMDB limit je dostignut.', array( 'status' => 429, 'retry_after' => $retry_after ) );
    }

    if ( $status_code >= 400 || empty( $body ) || ! is_array( $body ) ) {
        return new WP_Error( 'tmdb_credits_failed', 'Ne mogu da povučem credits sa TMDB-a.' );
    }

    set_transient( $cache_key, $body, 12 * HOUR_IN_SECONDS );
    return $body;
}

function pzfilm_tmdb_movie_poster_url( $poster_path ) {
    if ( empty( $poster_path ) ) {
        return '';
    }

    $poster_path = trim( (string) $poster_path );
    if ( '' === $poster_path ) {
        return '';
    }

    if ( '/' !== $poster_path[0] ) {
        $poster_path = '/' . $poster_path;
    }

    return 'https://image.tmdb.org/t/p/w300_and_h450_bestv2' . $poster_path;
}

function pzfilm_fetch_tmdb_person_details_en( $tmdb_person_id ) {
    $tmdb_api_key = pzfilm_tmdb_token();
    $tmdb_person_id = absint( $tmdb_person_id );

    if ( empty( $tmdb_api_key ) || empty( $tmdb_person_id ) ) {
        return new WP_Error( 'missing_tmdb_config', 'TMDB konfiguracija nije dostupna.' );
    }

    $cache_key = 'pzfilm_tmdb_person_details_en_' . $tmdb_person_id;
    $cached = get_transient( $cache_key );
    if ( is_array( $cached ) ) {
        return $cached;
    }

    $response = wp_remote_get(
        sprintf( 'https://api.themoviedb.org/3/person/%d?language=en-US', $tmdb_person_id ),
        array(
            'headers' => array(
                'accept'        => 'application/json',
                'Authorization' => 'Bearer ' . $tmdb_api_key,
            ),
            'timeout' => 20,
        )
    );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( 429 === (int) $status_code ) {
        $retry_after = (int) wp_remote_retrieve_header( $response, 'retry-after' );
        return new WP_Error( 'tmdb_rate_limited', 'TMDB limit je dostignut.', array( 'status' => 429, 'retry_after' => $retry_after ) );
    }

    if ( $status_code >= 400 || empty( $body ) || ! is_array( $body ) ) {
        return new WP_Error( 'tmdb_person_failed', 'Ne mogu da povučem podatke o glumcu sa TMDB-a.' );
    }

    set_transient( $cache_key, $body, 24 * HOUR_IN_SECONDS );
    return $body;
}


function pzfilm_google_translate_request( $text, $target_lang ) {
    $text = trim( (string) $text );
    $target_lang = sanitize_key( $target_lang );

    if ( '' === $text || '' === $target_lang ) {
        return new WP_Error( 'invalid_translation_request', 'Nedostaje tekst za prevod.' );
    }

    $url = add_query_arg(
        array(
            'client' => 'gtx',
            'sl'     => 'auto',
            'tl'     => $target_lang,
            'dt'     => 't',
            'dj'     => '1',
            'q'      => $text,
        ),
        'https://translate.googleapis.com/translate_a/single'
    );

    $response = wp_remote_get(
        $url,
        array(
            'headers' => array(
                'accept' => 'application/json',
            ),
            'timeout' => 20,
        )
    );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $status_code = (int) wp_remote_retrieve_response_code( $response );
    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( $status_code >= 400 || empty( $body ) || ! is_array( $body ) ) {
        return new WP_Error( 'google_translate_failed', 'Ne mogu da prevedem biografiju.' );
    }

    $translated = '';
    $sentences = is_array( $body['sentences'] ?? null ) ? $body['sentences'] : array();
    foreach ( $sentences as $sentence ) {
        $translated .= (string) ( $sentence['trans'] ?? '' );
    }

    return array(
        'translated_text' => trim( $translated ),
        'source_language' => sanitize_key( $body['src'] ?? '' ),
    );
}

function pzfilm_cyrillic_to_latin( $text ) {
    return strtr(
        (string) $text,
        array(
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd',
            'ђ' => 'đ', 'е' => 'e', 'ж' => 'ž', 'з' => 'z', 'и' => 'i',
            'ј' => 'j', 'к' => 'k', 'л' => 'l', 'љ' => 'lj', 'м' => 'm',
            'н' => 'n', 'њ' => 'nj', 'о' => 'o', 'п' => 'p', 'р' => 'r',
            'с' => 's', 'т' => 't', 'ћ' => 'ć', 'у' => 'u', 'ф' => 'f',
            'х' => 'h', 'ц' => 'c', 'ч' => 'č', 'џ' => 'dž', 'ш' => 'š',
            'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D',
            'Ђ' => 'Đ', 'Е' => 'E', 'Ж' => 'Ž', 'З' => 'Z', 'И' => 'I',
            'Ј' => 'J', 'К' => 'K', 'Л' => 'L', 'Љ' => 'Lj', 'М' => 'M',
            'Н' => 'N', 'Њ' => 'Nj', 'О' => 'O', 'П' => 'P', 'Р' => 'R',
            'С' => 'S', 'Т' => 'T', 'Ћ' => 'Ć', 'У' => 'U', 'Ф' => 'F',
            'Х' => 'H', 'Ц' => 'C', 'Ч' => 'Č', 'Џ' => 'Dž', 'Ш' => 'Š',
        )
    );
}

function pzfilm_detect_biography_language( $text ) {
    $sample = trim( preg_replace( '/\s+/', ' ', (string) $text ) );
    if ( '' === $sample ) {
        return '';
    }

    if ( function_exists( 'mb_substr' ) ) {
        $sample = mb_substr( $sample, 0, 900 );
    } else {
        $sample = substr( $sample, 0, 900 );
    }

    $result = pzfilm_google_translate_request( $sample, 'sr' );
    if ( is_wp_error( $result ) ) {
        return '';
    }

    return sanitize_key( $result['source_language'] ?? '' );
}

function pzfilm_translate_biography_to_serbian( $text ) {
    $text = trim( (string) $text );
    if ( '' === $text ) {
        return '';
    }

    $paragraphs = preg_split( '/\n\s*\n/', str_replace( array( "\r\n", "\r" ), "\n", $text ) );
    if ( ! is_array( $paragraphs ) || empty( $paragraphs ) ) {
        $paragraphs = array( $text );
    }

    $translated_paragraphs = array();

    foreach ( $paragraphs as $paragraph ) {
        $paragraph = trim( (string) $paragraph );
        if ( '' === $paragraph ) {
            continue;
        }

        $result = pzfilm_google_translate_request( $paragraph, 'sr' );
        if ( is_wp_error( $result ) ) {
            return $result;
        }

        $translated = trim( (string) ( $result['translated_text'] ?? '' ) );
        if ( '' === $translated ) {
            return new WP_Error( 'empty_translation', 'Prevod biografije je prazan.' );
        }

        $translated_paragraphs[] = pzfilm_cyrillic_to_latin( $translated );
    }

    return implode( "\n\n", $translated_paragraphs );
}

function pzfilm_fetch_tmdb_person_combined_credits_en( $tmdb_person_id ) {
    $tmdb_api_key = pzfilm_tmdb_token();
    $tmdb_person_id = absint( $tmdb_person_id );

    if ( empty( $tmdb_api_key ) || empty( $tmdb_person_id ) ) {
        return new WP_Error( 'missing_tmdb_config', 'TMDB konfiguracija nije dostupna.' );
    }

    $cache_key = 'pzfilm_tmdb_person_combined_credits_en_' . $tmdb_person_id;
    $cached = get_transient( $cache_key );
    if ( is_array( $cached ) ) {
        return $cached;
    }

    $response = wp_remote_get(
        sprintf( 'https://api.themoviedb.org/3/person/%d/combined_credits?language=en-US', $tmdb_person_id ),
        array(
            'headers' => array(
                'accept'        => 'application/json',
                'Authorization' => 'Bearer ' . $tmdb_api_key,
            ),
            'timeout' => 20,
        )
    );

    if ( is_wp_error( $response ) ) {
        return $response;
    }

    $status_code = wp_remote_retrieve_response_code( $response );
    $body = json_decode( wp_remote_retrieve_body( $response ), true );

    if ( 429 === (int) $status_code ) {
        $retry_after = (int) wp_remote_retrieve_header( $response, 'retry-after' );
        return new WP_Error( 'tmdb_rate_limited', 'TMDB limit je dostignut.', array( 'status' => 429, 'retry_after' => $retry_after ) );
    }

    if ( $status_code >= 400 || empty( $body ) || ! is_array( $body ) ) {
        return new WP_Error( 'tmdb_person_credits_failed', 'Ne mogu da povučem filmografiju sa TMDB-a.' );
    }

    set_transient( $cache_key, $body, 24 * HOUR_IN_SECONDS );
    return $body;
}

function pzfilm_find_movie_post_id_by_tmdb_id( $tmdb_movie_id ) {
    $tmdb_movie_id = absint( $tmdb_movie_id );
    if ( ! $tmdb_movie_id ) {
        return 0;
    }

    $existing = get_posts(
        array(
            'post_type'      => 'movie',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'meta_key'       => 'movie_id',
            'meta_value'     => $tmdb_movie_id,
            'fields'         => 'ids',
        )
    );

    return ! empty( $existing ) ? absint( $existing[0] ) : 0;
}

/**
 * "Slicni filmovi" (similar movies) za single-movie stranicu.
 *
 * Povlaci TMDB /recommendations (kvalitetniji signal) i /similar (fallback/dopuna) za dati film,
 * pa filtrira rezultate na filmove koji VEC postoje kao `movie` CPT na ovom sajtu (ne kreira nove
 * postove ovde - vidi docs/research-single-movie-updates.md, tacka A3). Vraca listu spremnu za
 * prikaz u carousel-u (post_id, title, permalink, poster_url, vote_average, release_year).
 *
 * @param int $tmdb_movie_id TMDB ID filma za koji trazimo slicne.
 * @return array|WP_Error Lista slicnih filmova (moze biti prazan niz ako nista ne matchuje na
 *                         sajtu), ili WP_Error na konfiguracionu/rate-limit gresku.
 */
function pzfilm_fetch_tmdb_similar_movies( $tmdb_movie_id ) {
    $tmdb_api_key = pzfilm_tmdb_token();
    $tmdb_movie_id = absint( $tmdb_movie_id );

    if ( empty( $tmdb_api_key ) || empty( $tmdb_movie_id ) ) {
        return new WP_Error( 'missing_tmdb_config', 'TMDB konfiguracija nije dostupna.' );
    }

    $cache_key = 'pzfilm_tmdb_similar_onsite_' . $tmdb_movie_id;
    $cached = get_transient( $cache_key );
    if ( is_array( $cached ) ) {
        return $cached;
    }

    $seen_tmdb_ids = array(); // dedup kroz oba endpoint-a i sve stranice
    $on_site = array();
    $target_count = 8;
    $max_pages = 3; // TMDB similar/recommendations imaju do 20 rezultata po strani - ~60 po endpoint-u je dovoljno duboko da se ne padne prebrzo na kategorija-fallback

    $endpoints = array( 'recommendations', 'similar' );

    foreach ( $endpoints as $endpoint ) {
        for ( $page = 1; $page <= $max_pages; $page++ ) {
            if ( count( $on_site ) >= $target_count ) {
                break 2;
            }

            $response = wp_remote_get(
                sprintf( 'https://api.themoviedb.org/3/movie/%d/%s?language=en-US&page=%d', $tmdb_movie_id, $endpoint, $page ),
                array(
                    'headers' => array(
                        'accept'        => 'application/json',
                        'Authorization' => 'Bearer ' . $tmdb_api_key,
                    ),
                    'timeout' => 20,
                )
            );

            if ( is_wp_error( $response ) ) {
                break; // predji na sledeci endpoint
            }

            $status_code = wp_remote_retrieve_response_code( $response );

            if ( 429 === (int) $status_code ) {
                $retry_after = (int) wp_remote_retrieve_header( $response, 'retry-after' );
                return new WP_Error( 'tmdb_rate_limited', 'TMDB limit je dostignut.', array( 'status' => 429, 'retry_after' => $retry_after ) );
            }

            $body = json_decode( wp_remote_retrieve_body( $response ), true );

            if ( $status_code >= 400 || empty( $body['results'] ) || ! is_array( $body['results'] ) ) {
                break; // nema vise stranica (ili greska) za ovaj endpoint
            }

            foreach ( $body['results'] as $result ) {
                $result_id = absint( $result['id'] ?? 0 );
                if ( ! $result_id || isset( $seen_tmdb_ids[ $result_id ] ) ) {
                    continue;
                }
                $seen_tmdb_ids[ $result_id ] = true;

                $post_id = pzfilm_find_movie_post_id_by_tmdb_id( $result_id );
                if ( ! $post_id ) {
                    continue; // TMDB predlaze film koji jos ne postoji na sajtu - preskoci ga za sada
                }

                $release_date = get_post_meta( $post_id, 'release_date', true );

                $on_site[] = array(
                    'post_id'      => $post_id,
                    'tmdb_id'      => $result_id,
                    'title'        => get_the_title( $post_id ),
                    'permalink'    => get_permalink( $post_id ),
                    'poster_url'   => pzfilm_tmdb_movie_poster_url( get_post_meta( $post_id, 'poster_path', true ) ),
                    'vote_average' => (float) get_post_meta( $post_id, 'vote_average', true ),
                    'release_year' => $release_date ? date( 'Y', strtotime( $release_date ) ) : '',
                );

                if ( count( $on_site ) >= $target_count ) {
                    break 2; // dostigli cilj - ne trosi dalje TMDB pozive
                }
            }

            $total_pages = (int) ( $body['total_pages'] ?? 1 );
            if ( $page >= $total_pages ) {
                break; // nema vise stranica za ovaj endpoint
            }
        }
    }

    // Kesiramo i prazan rezultat (spreci ponovni TMDB poziv na svaki pregled stranice za filmove
    // bez slicnih na sajtu); kraci TTL nego "nema podataka" slucajevi jer katalog stalno raste.
    set_transient( $cache_key, $on_site, empty( $on_site ) ? 3 * HOUR_IN_SECONDS : 12 * HOUR_IN_SECONDS );

    return $on_site;
}

/**
 * Fallback za "slicni filmovi" kada TMDB similar/recommendations ne vrati nista sto vec postoji
 * na sajtu (mali katalog, rate limit, itd.) - isti princip kao single-blog-related-posts.blade.php:
 * ostali filmovi iz iste kategorije, nasumicnim redosledom.
 *
 * @param int $post_id ID trenutnog filma (izbacuje se iz rezultata).
 * @param int $limit Maksimalan broj filmova.
 * @return array Lista sa 'post_id' kljucem po filmu (ostala polja popunjava pozivalac po potrebi).
 */
function pzfilm_get_same_category_similar_movies( $post_id, $limit = 8 ) {
    $post_id = absint( $post_id );
    if ( ! $post_id ) {
        return array();
    }

    // v4.15: film ima do 3 žanra - dopuna ide iz glavnog žanra (Drakula: horori, ne ljubavni).
    $primary = function_exists( 'pzfilm_movie_primary_genre' ) ? pzfilm_movie_primary_genre( $post_id ) : null;
    $category_ids = $primary ? array( (int) $primary->term_id ) : wp_get_post_categories( $post_id );

    $args = array(
        'post_type'           => 'movie',
        'posts_per_page'      => $limit,
        'post__not_in'        => array( $post_id ),
        'ignore_sticky_posts' => true,
        // Najbolje ocenjeni iz iste kategorije - ne cist nasumican izbor. TMDB similar/
        // recommendations je i dalje primaran signal (vidi pzfilm_fetch_tmdb_similar_movies);
        // ovo je samo dopuna kad TMDB ne da dovoljno poklapanja sa katalogom.
        'meta_key'            => 'vote_average',
        'orderby'             => 'meta_value_num',
        'order'               => 'DESC',
    );

    if ( ! empty( $category_ids ) ) {
        $args['category__in'] = $category_ids;
    }

    $posts = get_posts( $args );

    return array_map(
        function ( $post ) {
            return array( 'post_id' => $post->ID );
        },
        $posts
    );
}

/**
 * Zajednicki "pool" slicnih filmova za carousel I versus widget - koristi TMDB similar/
 * recommendations kao prioritet, ali ga NADOPUNJUJE (ne zamenjuje) sa filmovima iz iste kategorije
 * kad TMDB da premalo poklapanja sa katalogom (npr. samo 1 film) - inace se uvek vrti isti mali
 * skup (npr. "Tvorac" kao jedini predlog za "Pocetak") umesto raznovrsnog izbora.
 *
 * @param int $post_id ID trenutnog filma.
 * @param int $tmdb_movie_id TMDB ID trenutnog filma (za similar/recommendations poziv).
 * @param int $limit Maksimalan broj filmova u pool-u.
 * @param int $min_desired Ako TMDB sam po sebi da manje od ovoga, dopuni fallback-om.
 * @return array Lista filmova (bar 'post_id' kljuc po stavci).
 */
function pzfilm_get_similar_movies_pool( $post_id, $tmdb_movie_id, $limit = 8, $min_desired = 4 ) {
    $similar = array();

    if ( $tmdb_movie_id ) {
        $tmdb_similar = pzfilm_fetch_tmdb_similar_movies( $tmdb_movie_id );
        if ( ! is_wp_error( $tmdb_similar ) ) {
            $similar = $tmdb_similar;
        }
    }

    if ( count( $similar ) < $min_desired ) {
        $existing_ids = wp_list_pluck( $similar, 'post_id' );
        $fallback = pzfilm_get_same_category_similar_movies( $post_id, $limit + count( $existing_ids ) + 6 );

        foreach ( $fallback as $fallback_movie ) {
            if ( count( $similar ) >= $limit ) {
                break;
            }
            if ( in_array( $fallback_movie['post_id'], $existing_ids, true ) ) {
                continue;
            }
            $similar[] = $fallback_movie;
            $existing_ids[] = $fallback_movie['post_id'];
        }
    }

    return array_slice( $similar, 0, $limit );
}

/**
 * AJAX: vraca gotov HTML (single-card-template.php kartice) za "Slicni filmovi" carousel na
 * single-movie stranici. Ucitava se lenjo posle page load-a (isti obrazac kao refresh_movie_people/
 * refresh_movie_description) da ne blokira inicijalni render spoljnim TMDB pozivom.
 */
function pzfilm_similar_movies_ajax() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );

    $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
    $tmdb_movie_id = isset( $_POST['tmdb_movie_id'] ) ? absint( $_POST['tmdb_movie_id'] ) : 0;

    if ( ! $post_id ) {
        wp_send_json_error( array( 'message' => 'Nedostaje ID filma.' ), 400 );
    }

    // Do 8 filmova u pool-u (5 vidljivo odjednom preko slider-item-show5, ostatak se skroluje).
    $similar = pzfilm_get_similar_movies_pool( $post_id, $tmdb_movie_id, 8, 6 );

    // Nikad ne prikazuj film cija je stranica trenutno otvorena.
    $similar = array_values(
        array_filter(
            $similar,
            function ( $movie ) use ( $post_id ) {
                return isset( $movie['post_id'] ) && (int) $movie['post_id'] !== $post_id;
            }
        )
    );

    if ( empty( $similar ) ) {
        wp_send_json_success( array( 'html' => '', 'count' => 0 ) );
    }

    ob_start();

    foreach ( $similar as $index => $movie ) {
        $movie_index = $index + 1;
        $movie_ID = absint( $movie['post_id'] );
        $poster_path = get_post_meta( $movie_ID, 'poster_path', true );
        $release_date = get_post_meta( $movie_ID, 'release_date', true );
        $release_year = $release_date ? date( 'Y', strtotime( $release_date ) ) : '';
        $vote_average = get_post_meta( $movie_ID, 'vote_average', true );
        $genres = get_post_meta( $movie_ID, 'genres', true );
        $our_recommendations = get_post_meta( $movie_ID, 'our_recommendations', true );
        // Stanje like/watched dugmica se boji posle ubacivanja preko postojeceg
        // getFavorites()/getWatched() iz single-movie-card.js (isti mehanizam kao za sve ostale
        // kartice na sajtu), zato ovde ostaju na pocetnoj (ne-obelezenoj) vrednosti.
        $is_favorite = false;
        $is_watched = false;

        include get_stylesheet_directory() . '/app/Template/single-card-template.php';
    }

    $html = ob_get_clean();

    wp_send_json_success( array( 'html' => $html, 'count' => count( $similar ) ) );
}
add_action( 'wp_ajax_pzfilm_similar_movies', 'pzfilm_similar_movies_ajax' );
add_action( 'wp_ajax_nopriv_pzfilm_similar_movies', 'pzfilm_similar_movies_ajax' );

// ========================================
// "KOJI BI RADIJE GLEDAO?" - A/B poredjenje (versus) na single-movie stranici
// ========================================
// Anonimno, bez naloga, jedan glas po (paru filmova x posetiocu). Protivnik dolazi iz istog
// "slicni filmovi" seta (pzfilm_fetch_tmdb_similar_movies / fallback po kategoriji). Rezultati se
// koriste za prikaz procenta odmah posle glasa; dugorocno mogu da hrane re-rangiranje "slicnih
// filmova" - vidi docs/research-single-movie-updates.md, tacka B2-v2.

function pzfilm_create_movie_versus_votes_table() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'pzfilm_movie_versus_votes';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$table_name} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        movie_a_id bigint(20) unsigned NOT NULL,
        movie_b_id bigint(20) unsigned NOT NULL,
        winner_id bigint(20) unsigned NOT NULL,
        voter_token varchar(64) NOT NULL,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY pair_voter_idx (movie_a_id, movie_b_id, voter_token),
        KEY pair_idx (movie_a_id, movie_b_id)
    ) {$charset_collate};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta( $sql );

    update_option( 'pzfilm_movie_versus_votes_table_version', '1.0.0' );
}

add_action( 'init', function () {
    $version = get_option( 'pzfilm_movie_versus_votes_table_version' );
    if ( '1.0.0' !== $version ) {
        pzfilm_create_movie_versus_votes_table();
    }
} );

/**
 * Uvek vraca (manji_id, veci_id) tako da isti par filmova uvek ima isti "adresu" u bazi bez
 * obzira koji je od njih trenutno gledana stranica.
 */
function pzfilm_normalize_versus_pair( $movie_id_1, $movie_id_2 ) {
    $movie_id_1 = absint( $movie_id_1 );
    $movie_id_2 = absint( $movie_id_2 );

    return $movie_id_1 <= $movie_id_2
        ? array( $movie_id_1, $movie_id_2 )
        : array( $movie_id_2, $movie_id_1 );
}

/**
 * Identifikator glasaca bez naloga: ulogovan korisnik -> user ID; gost -> UUID koji JS cuva u
 * localStorage (isti princip kao 'favorit' localStorage kljuc za omiljene filmove gostiju);
 * ako JS token ne stigne (blokiran localStorage i sl.) -> fallback na IP+UA hash.
 */
function pzfilm_get_voter_token() {
    $user_id = get_current_user_id();
    if ( $user_id ) {
        return 'user_' . $user_id;
    }

    $token = isset( $_POST['voter_token'] ) ? sanitize_text_field( wp_unslash( $_POST['voter_token'] ) ) : '';

    if ( $token && preg_match( '/^[a-zA-Z0-9\-_.]{8,64}$/', $token ) ) {
        return 'guest_' . $token;
    }

    $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
    $ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

    return 'ipua_' . md5( $ip . '|' . $ua );
}

function pzfilm_build_versus_card_payload( $post_id ) {
    $post_id = absint( $post_id );
    $poster_path = get_post_meta( $post_id, 'poster_path', true );
    $release_date = get_post_meta( $post_id, 'release_date', true );

    return array(
        'post_id'      => $post_id,
        'title'        => get_the_title( $post_id ),
        'permalink'    => get_permalink( $post_id ),
        'poster_url'   => pzfilm_tmdb_movie_poster_url( $poster_path ),
        'release_year' => $release_date ? date( 'Y', strtotime( $release_date ) ) : '',
        'vote_average' => (float) get_post_meta( $post_id, 'vote_average', true ),
    );
}

function pzfilm_get_versus_stats( $pair_a, $pair_b ) {
    global $wpdb;
    $table = $wpdb->prefix . 'pzfilm_movie_versus_votes';

    $total = (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE movie_a_id = %d AND movie_b_id = %d",
            $pair_a,
            $pair_b
        )
    );

    if ( ! $total ) {
        return array(
            'movie_a_id'      => $pair_a,
            'movie_a_percent' => 0,
            'movie_b_id'      => $pair_b,
            'movie_b_percent' => 0,
            'total'           => 0,
        );
    }

    $a_wins = (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE movie_a_id = %d AND movie_b_id = %d AND winner_id = %d",
            $pair_a,
            $pair_b,
            $pair_a
        )
    );

    $b_wins = $total - $a_wins;

    return array(
        'movie_a_id'      => $pair_a,
        'movie_a_percent' => (int) round( ( $a_wins / $total ) * 100 ),
        'movie_b_id'      => $pair_b,
        'movie_b_percent' => (int) round( ( $b_wins / $total ) * 100 ),
        'total'           => $total,
    );
}

/**
 * AJAX: bira protivnika (iz istog seta kao "slicni filmovi") za trenutni film i vraca podatke za
 * oba filma + da li je OVAJ posetilac vec glasao za OVAJ par (da widget odmah prikaze rezultat
 * umesto da ponovo trazi glas).
 */
function pzfilm_versus_matchup_ajax() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );

    $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
    $tmdb_movie_id = isset( $_POST['tmdb_movie_id'] ) ? absint( $_POST['tmdb_movie_id'] ) : 0;

    if ( ! $post_id ) {
        wp_send_json_error( array( 'message' => 'Nedostaje ID filma.' ), 400 );
    }

    $similar = pzfilm_get_similar_movies_pool( $post_id, $tmdb_movie_id, 8, 5 );

    $similar = array_values(
        array_filter(
            $similar,
            function ( $movie ) use ( $post_id ) {
                return isset( $movie['post_id'] ) && (int) $movie['post_id'] !== $post_id;
            }
        )
    );

    if ( empty( $similar ) ) {
        wp_send_json_success( array( 'available' => false ) );
    }

    $opponent_id = absint( $similar[ array_rand( $similar ) ]['post_id'] );

    list( $pair_a, $pair_b ) = pzfilm_normalize_versus_pair( $post_id, $opponent_id );
    $voter_token = pzfilm_get_voter_token();

    global $wpdb;
    $table = $wpdb->prefix . 'pzfilm_movie_versus_votes';

    $existing_winner = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT winner_id FROM {$table} WHERE movie_a_id = %d AND movie_b_id = %d AND voter_token = %s LIMIT 1",
            $pair_a,
            $pair_b,
            $voter_token
        )
    );

    $response = array(
        'available' => true,
        'current'   => pzfilm_build_versus_card_payload( $post_id ),
        'opponent'  => pzfilm_build_versus_card_payload( $opponent_id ),
        'has_voted' => (bool) $existing_winner,
    );

    if ( $existing_winner ) {
        $response['winner_id'] = (int) $existing_winner;
        $response['stats'] = pzfilm_get_versus_stats( $pair_a, $pair_b );
    }

    wp_send_json_success( $response );
}
add_action( 'wp_ajax_pzfilm_versus_matchup', 'pzfilm_versus_matchup_ajax' );
add_action( 'wp_ajax_nopriv_pzfilm_versus_matchup', 'pzfilm_versus_matchup_ajax' );

/**
 * AJAX: belezi glas (jednom po paru filmova x posetiocu, garantovano preko UNIQUE indeksa) i
 * vraca svez procenat za oba filma.
 */
function pzfilm_versus_vote_ajax() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );

    $movie_id = isset( $_POST['movie_id'] ) ? absint( $_POST['movie_id'] ) : 0;
    $opponent_id = isset( $_POST['opponent_id'] ) ? absint( $_POST['opponent_id'] ) : 0;
    $winner_id = isset( $_POST['winner_id'] ) ? absint( $_POST['winner_id'] ) : 0;

    if ( ! $movie_id || ! $opponent_id || ! $winner_id || ! in_array( $winner_id, array( $movie_id, $opponent_id ), true ) ) {
        wp_send_json_error( array( 'message' => 'Neispravan zahtev.' ), 400 );
    }

    list( $pair_a, $pair_b ) = pzfilm_normalize_versus_pair( $movie_id, $opponent_id );
    $voter_token = pzfilm_get_voter_token();

    global $wpdb;
    $table = $wpdb->prefix . 'pzfilm_movie_versus_votes';

    $existing_winner = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT winner_id FROM {$table} WHERE movie_a_id = %d AND movie_b_id = %d AND voter_token = %s LIMIT 1",
            $pair_a,
            $pair_b,
            $voter_token
        )
    );

    if ( ! $existing_winner ) {
        $wpdb->insert(
            $table,
            array(
                'movie_a_id'  => $pair_a,
                'movie_b_id'  => $pair_b,
                'winner_id'   => $winner_id,
                'voter_token' => $voter_token,
                'created_at'  => current_time( 'mysql' ),
            ),
            array( '%d', '%d', '%d', '%s', '%s' )
        );
        // Ako insert padne zbog UNIQUE indeksa (race - dva paralelna zahteva istog posetioca),
        // tretiramo to isto kao "vec glasao": samo vracamo trenutne statistike ispod.
    }

    $stats = pzfilm_get_versus_stats( $pair_a, $pair_b );
    $stats['winner_id'] = $existing_winner ? (int) $existing_winner : $winner_id;

    wp_send_json_success( $stats );
}
add_action( 'wp_ajax_pzfilm_versus_vote', 'pzfilm_versus_vote_ajax' );
add_action( 'wp_ajax_nopriv_pzfilm_versus_vote', 'pzfilm_versus_vote_ajax' );

function pzfilm_build_person_cache( $details, $combined_credits ) {
    $cache = array(
        'updated_at' => time(),
        'details'    => array(),
        'movies'     => array(),
    );

    $profile_path = sanitize_text_field( $details['profile_path'] ?? '' );

	$cache['details'] = array(
		'tmdb_id'              => absint( $details['id'] ?? 0 ),
		'name'                 => sanitize_text_field( $details['name'] ?? '' ),
		'known_for_department' => sanitize_text_field( $details['known_for_department'] ?? '' ),
		'biography_language'   => sanitize_text_field( $details['biography_language'] ?? '' ),
		'biography'            => sanitize_textarea_field( $details['biography'] ?? '' ),
		'birthday'             => sanitize_text_field( $details['birthday'] ?? '' ),
		'deathday'             => sanitize_text_field( $details['deathday'] ?? '' ),
		'place_of_birth'       => sanitize_text_field( $details['place_of_birth'] ?? '' ),
		'gender'               => absint( $details['gender'] ?? 0 ),
        'imdb_id'              => sanitize_text_field( $details['imdb_id'] ?? '' ),
        'homepage'             => esc_url_raw( $details['homepage'] ?? '' ),
        'profile_path'         => $profile_path,
        'profile_url'          => $profile_path ? pzfilm_tmdb_profile_image_url( $profile_path ) : '',
    );

    $seen = array();
    $cast = is_array( $combined_credits['cast'] ?? null ) ? $combined_credits['cast'] : array();

    foreach ( $cast as $credit ) {
        $media_type = sanitize_text_field( $credit['media_type'] ?? '' );
        if ( 'movie' !== $media_type ) {
            continue;
        }

        $id = absint( $credit['id'] ?? 0 );
        if ( ! $id || isset( $seen[ $id ] ) ) {
            continue;
        }
        $seen[ $id ] = true;

        $title = sanitize_text_field( $credit['title'] ?? '' );
        if ( '' === $title ) {
            continue;
        }

        $release_date = sanitize_text_field( $credit['release_date'] ?? '' );
        $poster_path = sanitize_text_field( $credit['poster_path'] ?? '' );
        $character = sanitize_text_field( $credit['character'] ?? '' );

        $movie_post_id = pzfilm_find_movie_post_id_by_tmdb_id( $id );

        $cache['movies'][] = array(
            'tmdb_id'       => $id,
            'title'         => $title,
            'release_date'  => $release_date,
            'character'     => $character,
            'poster_path'   => $poster_path,
            'poster_url'    => $poster_path ? pzfilm_tmdb_movie_poster_url( $poster_path ) : '',
            'permalink'     => $movie_post_id ? get_permalink( $movie_post_id ) : '',
            'tmdb_url'      => sprintf( 'https://www.themoviedb.org/movie/%d', $id ),
            'vote_average'  => isset( $credit['vote_average'] ) ? floatval( $credit['vote_average'] ) : 0,
            'popularity'    => isset( $credit['popularity'] ) ? floatval( $credit['popularity'] ) : 0,
        );
    }

    usort(
        $cache['movies'],
        static function ( $a, $b ) {
            $ad = $a['release_date'] ?? '';
            $bd = $b['release_date'] ?? '';
            if ( $ad === $bd ) {
                return ( $b['popularity'] ?? 0 ) <=> ( $a['popularity'] ?? 0 );
            }
            return strcmp( $bd, $ad );
        }
    );

    $cache['movies'] = array_slice( $cache['movies'], 0, 60 );

    return $cache;
}

function pzfilm_build_person_details_cache( $details ) {
    $profile_path = sanitize_text_field( $details['profile_path'] ?? '' );

	return array(
		'updated_at'         => time(),
		'details_updated_at' => time(),
		'movies_updated_at'  => 0,
		'details'            => array(
			'tmdb_id'              => absint( $details['id'] ?? 0 ),
			'name'                 => sanitize_text_field( $details['name'] ?? '' ),
			'known_for_department' => sanitize_text_field( $details['known_for_department'] ?? '' ),
			'biography_language'   => sanitize_text_field( $details['biography_language'] ?? '' ),
			'biography'            => sanitize_textarea_field( $details['biography'] ?? '' ),
			'birthday'             => sanitize_text_field( $details['birthday'] ?? '' ),
			'deathday'             => sanitize_text_field( $details['deathday'] ?? '' ),
			'place_of_birth'       => sanitize_text_field( $details['place_of_birth'] ?? '' ),
			'gender'               => absint( $details['gender'] ?? 0 ),
            'imdb_id'              => sanitize_text_field( $details['imdb_id'] ?? '' ),
            'homepage'             => esc_url_raw( $details['homepage'] ?? '' ),
            'profile_path'         => $profile_path,
            'profile_url'          => $profile_path ? pzfilm_tmdb_profile_image_url( $profile_path ) : '',
        ),
        'movies'             => array(),
    );
}

function pzfilm_build_person_movies_cache( $combined_credits ) {
    $movies = array();
    $seen = array();
    $cast = is_array( $combined_credits['cast'] ?? null ) ? $combined_credits['cast'] : array();

    foreach ( $cast as $credit ) {
        $media_type = sanitize_text_field( $credit['media_type'] ?? '' );
        if ( 'movie' !== $media_type ) {
            continue;
        }

        $id = absint( $credit['id'] ?? 0 );
        if ( ! $id || isset( $seen[ $id ] ) ) {
            continue;
        }
        $seen[ $id ] = true;

        $title = sanitize_text_field( $credit['title'] ?? '' );
        if ( '' === $title ) {
            continue;
        }

        $release_date = sanitize_text_field( $credit['release_date'] ?? '' );
        $poster_path = sanitize_text_field( $credit['poster_path'] ?? '' );
        $character = sanitize_text_field( $credit['character'] ?? '' );

        $movie_post_id = pzfilm_find_movie_post_id_by_tmdb_id( $id );

        $movies[] = array(
            'tmdb_id'      => $id,
            'title'        => $title,
            'release_date' => $release_date,
            'character'    => $character,
            'poster_path'  => $poster_path,
            'poster_url'   => $poster_path ? pzfilm_tmdb_movie_poster_url( $poster_path ) : '',
            'permalink'    => $movie_post_id ? get_permalink( $movie_post_id ) : '',
            'vote_average' => isset( $credit['vote_average'] ) ? floatval( $credit['vote_average'] ) : 0,
            'popularity'   => isset( $credit['popularity'] ) ? floatval( $credit['popularity'] ) : 0,
        );
    }

    usort(
        $movies,
        static function ( $a, $b ) {
            $ad = $a['release_date'] ?? '';
            $bd = $b['release_date'] ?? '';
            if ( $ad === $bd ) {
                return ( $b['popularity'] ?? 0 ) <=> ( $a['popularity'] ?? 0 );
            }
            return strcmp( $bd, $ad );
        }
    );

    return array_slice( $movies, 0, 60 );
}

function pzfilm_person_cache_fill_movie_permalinks( $cache ) {
    if ( ! is_array( $cache ) || empty( $cache['movies'] ) || ! is_array( $cache['movies'] ) ) {
        return $cache;
    }

    $missing_ids = array();
    foreach ( $cache['movies'] as $m ) {
        $tmdb_id = absint( $m['tmdb_id'] ?? 0 );
        $permalink = $m['permalink'] ?? '';
        if ( $tmdb_id && empty( $permalink ) ) {
            $missing_ids[ $tmdb_id ] = $tmdb_id;
        }
    }

    if ( empty( $missing_ids ) ) {
        return $cache;
    }

    global $wpdb;

    $ids = array_values( $missing_ids );
    $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );

    // One query to map TMDB movie ids -> our movie post IDs.
    $sql = $wpdb->prepare(
        "SELECT p.ID AS post_id, pm.meta_value AS tmdb_id
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
         WHERE p.post_type = 'movie'
           AND p.post_status = 'publish'
           AND pm.meta_key = 'movie_id'
           AND pm.meta_value IN ($placeholders)",
        $ids
    );

    $rows = $wpdb->get_results( $sql, ARRAY_A );
    if ( empty( $rows ) ) {
        return $cache;
    }

    $map = array();
    foreach ( $rows as $row ) {
        $map[ absint( $row['tmdb_id'] ?? 0 ) ] = absint( $row['post_id'] ?? 0 );
    }

    foreach ( $cache['movies'] as $idx => $m ) {
        $tmdb_id = absint( $m['tmdb_id'] ?? 0 );
        if ( ! $tmdb_id || ! empty( $m['permalink'] ) ) {
            continue;
        }

        $post_id = absint( $map[ $tmdb_id ] ?? 0 );
        if ( $post_id ) {
            $m['permalink'] = get_permalink( $post_id );
            $cache['movies'][ $idx ] = $m;
        }
    }

    return $cache;
}

function pzfilm_maybe_populate_person_cache() {
    if ( ! is_singular( 'pz_person' ) ) {
        return;
    }

    $person = get_queried_object();
    if ( ! $person || empty( $person->ID ) ) {
        return;
    }

    $post_id = absint( $person->ID );
    $tmdb_person_id = absint( get_post_meta( $post_id, 'tmdb_person_id', true ) );
    if ( ! $tmdb_person_id ) {
        return;
    }

    $rate_limited_until = absint( get_post_meta( $post_id, 'tmdb_person_rate_limited_until', true ) );
    if ( $rate_limited_until && time() < $rate_limited_until ) {
        return;
    }

    $cache = get_post_meta( $post_id, 'tmdb_person_cache', true );
    if ( is_array( $cache ) ) {
        $filled = pzfilm_person_cache_fill_movie_permalinks( $cache );
        if ( $filled !== $cache ) {
            update_post_meta( $post_id, 'tmdb_person_cache', $filled );
            $cache = $filled;
        }
    }

    // Only refresh "details" on page-load. Filmography (combined_credits) is loaded lazily via AJAX.
    $ttl = 30 * DAY_IN_SECONDS;
    if ( is_array( $cache ) && ! empty( $cache['details_updated_at'] ) && ( time() - absint( $cache['details_updated_at'] ) ) < $ttl ) {
        $cached_lang = sanitize_text_field( $cache['details']['biography_language'] ?? '' );
        $cached_bio = sanitize_textarea_field( $cache['details']['biography'] ?? '' );
        if ( '' === $cached_lang && '' !== $cached_bio ) {
            $cached_lang = pzfilm_detect_biography_language( $cached_bio );
        }

        if ( 'en' === $cached_lang && '' !== $cached_bio ) {
            $translated = pzfilm_translate_biography_to_serbian( $cached_bio );
            $translated = is_wp_error( $translated ) ? '' : trim( (string) $translated );
            if ( '' !== $translated ) {
                $cache['details']['biography'] = sanitize_textarea_field( $translated );
                $cache['details']['biography_language'] = 'sr';
                $cache['details_updated_at'] = time();
                $cache['updated_at'] = time();
                update_post_meta( $post_id, 'tmdb_person_cache', $cache );
            }
        }
        return;
    }

    $details = pzfilm_fetch_tmdb_person_details_en( $tmdb_person_id );
    if ( is_wp_error( $details ) ) {
        if ( 'tmdb_rate_limited' === $details->get_error_code() ) {
            $retry_after = absint( $details->get_error_data()['retry_after'] ?? 0 );
            $cooldown = $retry_after ? $retry_after : ( 6 * HOUR_IN_SECONDS );
            update_post_meta( $post_id, 'tmdb_person_rate_limited_until', time() + $cooldown );
        }
        return;
    }

    $bio = sanitize_textarea_field( $details['biography'] ?? '' );
    $bio_language = '' !== $bio ? pzfilm_detect_biography_language( $bio ) : '';

    if ( 'en' === $bio_language && '' !== $bio ) {
        $translated = pzfilm_translate_biography_to_serbian( $bio );
        $translated = is_wp_error( $translated ) ? '' : trim( (string) $translated );
        if ( '' !== $translated ) {
            $details['biography'] = sanitize_textarea_field( $translated );
            $details['biography_language'] = 'sr';
        } else {
            $details['biography_language'] = 'en';
        }
    } elseif ( '' !== $bio ) {
        $details['biography_language'] = 'sr' === $bio_language ? 'sr' : $bio_language;
    }

    $new_cache = is_array( $cache ) ? $cache : array();
    if ( empty( $new_cache ) ) {
        $new_cache = pzfilm_build_person_details_cache( $details );
    } else {
        $new_cache['details'] = pzfilm_build_person_details_cache( $details )['details'];
        $new_cache['details_updated_at'] = time();
        $new_cache['updated_at'] = time();
        if ( empty( $new_cache['movies'] ) ) {
            $new_cache['movies'] = array();
        }
        if ( empty( $new_cache['movies_updated_at'] ) ) {
            $new_cache['movies_updated_at'] = absint( $new_cache['movies_updated_at'] ?? 0 );
        }
    }

    update_post_meta( $post_id, 'tmdb_person_cache', $new_cache );

    $profile_path = sanitize_text_field( $details['profile_path'] ?? '' );
    if ( $profile_path ) {
        update_post_meta( $post_id, 'profile_path', $profile_path );
    }
}

add_action( 'template_redirect', 'pzfilm_maybe_populate_person_cache', 9 );

function pzfilm_person_filmography_ajax() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );

    $person_id = isset( $_POST['person_id'] ) ? absint( $_POST['person_id'] ) : 0;
    if ( ! $person_id ) {
        wp_send_json_error( array( 'message' => 'Nedostaje person_id.' ), 400 );
    }

    $post = get_post( $person_id );
    if ( ! $post || 'pz_person' !== $post->post_type ) {
        wp_send_json_error( array( 'message' => 'Glumac nije pronađen.' ), 404 );
    }

    $tmdb_person_id = absint( get_post_meta( $person_id, 'tmdb_person_id', true ) );
    if ( ! $tmdb_person_id ) {
        wp_send_json_success( array( 'movies' => array() ) );
    }

    $rate_limited_until = absint( get_post_meta( $person_id, 'tmdb_person_rate_limited_until', true ) );
    if ( $rate_limited_until && time() < $rate_limited_until ) {
        wp_send_json_success( array( 'movies' => array() ) );
    }

    $cache = get_post_meta( $person_id, 'tmdb_person_cache', true );
    $cache = is_array( $cache ) ? $cache : array();

    $ttl = 30 * DAY_IN_SECONDS;
    $needs_movies = empty( $cache['movies'] ) || ( ! empty( $cache['movies_updated_at'] ) && ( time() - absint( $cache['movies_updated_at'] ) ) > $ttl );

    if ( $needs_movies ) {
        $credits = pzfilm_fetch_tmdb_person_combined_credits_en( $tmdb_person_id );
        if ( is_wp_error( $credits ) ) {
            if ( 'tmdb_rate_limited' === $credits->get_error_code() ) {
                $retry_after = absint( $credits->get_error_data()['retry_after'] ?? 0 );
                $cooldown = $retry_after ? $retry_after : ( 6 * HOUR_IN_SECONDS );
                update_post_meta( $person_id, 'tmdb_person_rate_limited_until', time() + $cooldown );
            }
            wp_send_json_success( array( 'movies' => array() ) );
        }

        $cache['movies'] = pzfilm_build_person_movies_cache( $credits );
        $cache['movies_updated_at'] = time();
        $cache['updated_at'] = time();
        $cache = pzfilm_person_cache_fill_movie_permalinks( $cache );
        update_post_meta( $person_id, 'tmdb_person_cache', $cache );
    } else {
        $filled = pzfilm_person_cache_fill_movie_permalinks( $cache );
        if ( $filled !== $cache ) {
            update_post_meta( $person_id, 'tmdb_person_cache', $filled );
            $cache = $filled;
        }
    }

    $movies = array();
    foreach ( (array) ( $cache['movies'] ?? array() ) as $m ) {
        $release_date = sanitize_text_field( $m['release_date'] ?? '' );
        $year = $release_date ? substr( $release_date, 0, 4 ) : '';

        $movies[] = array(
            'title'      => sanitize_text_field( $m['title'] ?? '' ),
            'year'       => $year,
            'role'       => sanitize_text_field( $m['character'] ?? '' ),
            'poster_url' => esc_url_raw( $m['poster_url'] ?? '' ),
            'permalink'  => esc_url_raw( $m['permalink'] ?? '' ),
        );
    }

    wp_send_json_success( array( 'movies' => $movies ) );
}

add_action( 'wp_ajax_pzfilm_person_filmography', 'pzfilm_person_filmography_ajax' );
add_action( 'wp_ajax_nopriv_pzfilm_person_filmography', 'pzfilm_person_filmography_ajax' );

function pzfilm_get_or_create_person_post_id( $tmdb_person_id, $name, $profile_path ) {
    $tmdb_person_id = absint( $tmdb_person_id );
    $name = sanitize_text_field( $name );

    if ( ! $tmdb_person_id || empty( $name ) ) {
        return 0;
    }

    if ( ! post_type_exists( 'pz_person' ) ) {
        return 0;
    }

    $existing = get_posts(
        array(
            'post_type'      => 'pz_person',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'meta_key'       => 'tmdb_person_id',
            'meta_value'     => $tmdb_person_id,
            'fields'         => 'ids',
        )
    );

    if ( ! empty( $existing ) ) {
        $post_id = absint( $existing[0] );
        if ( $profile_path ) {
            update_post_meta( $post_id, 'profile_path', sanitize_text_field( $profile_path ) );
        }
        return $post_id;
    }

    $post_id = wp_insert_post(
        array(
            'post_type'   => 'pz_person',
            'post_status' => 'publish',
            'post_title'  => $name,
            'post_name'   => sanitize_title( $name . '-' . $tmdb_person_id ),
        ),
        true
    );

    if ( is_wp_error( $post_id ) ) {
        return 0;
    }

    update_post_meta( $post_id, 'tmdb_person_id', $tmdb_person_id );
    if ( $profile_path ) {
        update_post_meta( $post_id, 'profile_path', sanitize_text_field( $profile_path ) );
    }

    return absint( $post_id );
}

function pzfilm_build_people_cache_from_credits( $credits ) {
    $cache = array(
        'directors'  => array(),
        'writers'    => array(),
        'cast'       => array(),
        'updated_at' => time(),
    );

    $crew = is_array( $credits['crew'] ?? null ) ? $credits['crew'] : array();
    $cast = is_array( $credits['cast'] ?? null ) ? $credits['cast'] : array();

    $seen = array();

    foreach ( $crew as $member ) {
        $id = absint( $member['id'] ?? 0 );
        $job = sanitize_text_field( $member['job'] ?? '' );
        $department = sanitize_text_field( $member['department'] ?? '' );

        if ( ! $id ) {
            continue;
        }

        $name = sanitize_text_field( $member['name'] ?? '' );
        $profile_path = sanitize_text_field( $member['profile_path'] ?? '' );

        if ( empty( $name ) ) {
            continue;
        }

        if ( 'Director' === $job ) {
            if ( isset( $seen['director'][ $id ] ) ) {
                continue;
            }
            $seen['director'][ $id ] = true;

            $person_post_id = pzfilm_get_or_create_person_post_id( $id, $name, $profile_path );

            $cache['directors'][] = array(
                'tmdb_id'      => $id,
                'name'         => $name,
                'job'          => $job,
                'profile_path' => $profile_path,
                'profile_url'  => $profile_path ? pzfilm_tmdb_profile_image_url( $profile_path ) : '',
                'permalink'    => $person_post_id ? get_permalink( $person_post_id ) : '',
            );
        }

        if ( 'Writing' === $department || in_array( $job, array( 'Writer', 'Screenplay', 'Story' ), true ) ) {
            if ( isset( $seen['writer'][ $id ] ) ) {
                continue;
            }
            $seen['writer'][ $id ] = true;

            $person_post_id = pzfilm_get_or_create_person_post_id( $id, $name, $profile_path );

            $cache['writers'][] = array(
                'tmdb_id'      => $id,
                'name'         => $name,
                'job'          => $job ?: 'Writer',
                'profile_path' => $profile_path,
                'profile_url'  => $profile_path ? pzfilm_tmdb_profile_image_url( $profile_path ) : '',
                'permalink'    => $person_post_id ? get_permalink( $person_post_id ) : '',
            );
        }
    }

    $cast = array_slice( $cast, 0, 20 );
    foreach ( $cast as $member ) {
        $id = absint( $member['id'] ?? 0 );
        if ( ! $id ) {
            continue;
        }

        if ( isset( $seen['cast'][ $id ] ) ) {
            continue;
        }
        $seen['cast'][ $id ] = true;

        $name = sanitize_text_field( $member['name'] ?? '' );
        if ( empty( $name ) ) {
            continue;
        }

        $profile_path = sanitize_text_field( $member['profile_path'] ?? '' );
        $character = sanitize_text_field( $member['character'] ?? '' );

        $person_post_id = pzfilm_get_or_create_person_post_id( $id, $name, $profile_path );

        $cache['cast'][] = array(
            'tmdb_id'      => $id,
            'name'         => $name,
            'character'    => $character,
            'profile_path' => $profile_path,
            'profile_url'  => $profile_path ? pzfilm_tmdb_profile_image_url( $profile_path ) : '',
            'permalink'    => $person_post_id ? get_permalink( $person_post_id ) : '',
        );
    }

    return $cache;
}

function refresh_movie_people() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );
    // Tačka 0: ograničenje po IP-u (svaki poziv bez keša može da napravi do ~25 pz_person postova).
    pzfilm_rate_limit_or_die( 'refresh_movie_people', 60 );

    $post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
    $tmdb_movie_id = isset( $_POST['tmdb_movie_id'] ) ? absint( $_POST['tmdb_movie_id'] ) : 0;

    if ( ! $post_id || ! $tmdb_movie_id ) {
        wp_send_json_error( array( 'message' => 'Nedostaju podaci za ljude iz filma.' ), 400 );
    }

    $post = get_post( $post_id );

    if ( ! $post || 'movie' !== $post->post_type ) {
        wp_send_json_error( array( 'message' => 'Film nije pronađen.' ), 404 );
    }

    $rate_limited_until = absint( get_post_meta( $post_id, 'tmdb_movie_people_rate_limited_until', true ) );
    if ( $rate_limited_until && time() < $rate_limited_until ) {
        wp_send_json_success(
            array(
                'source'    => 'rate_limited',
                'directors' => array(),
                'writers'   => array(),
                'cast'      => array(),
            )
        );
    }

    $existing_cache = get_post_meta( $post_id, 'tmdb_people_cache', true );

    if ( is_array( $existing_cache ) && ( ! empty( $existing_cache['cast'] ) || ! empty( $existing_cache['directors'] ) || ! empty( $existing_cache['writers'] ) ) ) {
        $existing_cache = pzfilm_normalize_people_cache( $existing_cache );
        update_post_meta( $post_id, 'tmdb_people_cache', $existing_cache );

        wp_send_json_success(
            array(
                'source'    => 'database',
                'directors' => $existing_cache['directors'] ?? array(),
                'writers'   => $existing_cache['writers'] ?? array(),
                'cast'      => $existing_cache['cast'] ?? array(),
            )
        );
    }

    $credits = pzfilm_fetch_tmdb_movie_credits_en( $tmdb_movie_id );

    if ( is_wp_error( $credits ) ) {
        if ( 'tmdb_rate_limited' === $credits->get_error_code() ) {
            $retry_after = absint( ( $credits->get_error_data()['retry_after'] ?? 0 ) );
            $cooldown = $retry_after ? $retry_after : ( 6 * HOUR_IN_SECONDS );
            update_post_meta( $post_id, 'tmdb_movie_people_rate_limited_until', time() + $cooldown );

            wp_send_json_success(
                array(
                    'source'    => 'rate_limited',
                    'directors' => array(),
                    'writers'   => array(),
                    'cast'      => array(),
                )
            );
        }

        wp_send_json_error( array( 'message' => $credits->get_error_message() ), 500 );
    }

    $cache = pzfilm_build_people_cache_from_credits( $credits );

    update_post_meta( $post_id, 'tmdb_people_cache', $cache );

    // Also keep legacy string meta in sync (names only).
    if ( ! empty( $cache['directors'] ) ) {
        update_post_meta( $post_id, 'director', array_map( static fn( $p ) => $p['name'] ?? '', $cache['directors'] ) );
    }

    if ( ! empty( $cache['writers'] ) ) {
        update_post_meta( $post_id, 'writing', array_map( static fn( $p ) => $p['name'] ?? '', $cache['writers'] ) );
    }

    if ( ! empty( $cache['cast'] ) ) {
        update_post_meta( $post_id, 'cast', array_map( static fn( $p ) => $p['name'] ?? '', $cache['cast'] ) );
    }

    wp_send_json_success(
        array(
            'source'    => 'tmdb',
            'directors' => $cache['directors'],
            'writers'   => $cache['writers'],
            'cast'      => $cache['cast'],
        )
    );
}

add_action( 'wp_ajax_refresh_movie_people', 'refresh_movie_people' );
add_action( 'wp_ajax_nopriv_refresh_movie_people', 'refresh_movie_people' );







    function display_movie_data($post_id) {
        // Get the post object
        $post = get_post($post_id);

        // Check if the post exists and is of type 'movie'
        if (!$post || $post->post_type !== 'movie') {
            return 'Movie not found.';
        }

        // Get the movie metadata
        $movie_id = get_post_meta($post_id, 'movie_id', true);
        $adult = get_post_meta($post_id, 'adult', true);
        $backdrop_path = get_post_meta($post_id, 'backdrop_path', true);
        $budget = get_post_meta($post_id, 'budget', true);
        $genres = json_decode(get_post_meta($post_id, 'genres', true), true);
        $homepage = get_post_meta($post_id, 'homepage', true);
        $imdb_id = get_post_meta($post_id, 'imdb_id', true);
        $watch_link = get_post_meta($post_id, 'watch_link', true);
        $production_companies = json_decode(get_post_meta($post_id, 'production_companies', true), true);
        $release_date = get_post_meta($post_id, 'release_date', true);
        $runtime = get_post_meta($post_id, 'runtime', true);
        $status = get_post_meta($post_id, 'status', true);
        $tagline = get_post_meta($post_id, 'tagline', true);
        $vote_average = get_post_meta($post_id, 'vote_average', true);
        $vote_count = get_post_meta($post_id, 'vote_count', true);
        $our_recommendations = get_post_meta($post_id, 'our_recommendations', true);

        // Display the movie data
        ob_start();
        ?>
        <div class="movie-data">
            <h2><?php echo esc_html($post->post_title); ?></h2>
            <p><strong>ID:</strong> <?php echo esc_html($movie_id); ?></p>
            <p><strong>Adult:</strong> <?php echo esc_html($adult ? 'Yes' : 'No'); ?></p>
            <p><strong>Backdrop Path:</strong> <?php echo esc_html($backdrop_path); ?></p>
            <p><strong>Budget:</strong> <?php echo esc_html($budget); ?></p>
            <p><strong>Genres:</strong> <?php echo esc_html(implode(', ', $genres)); ?></p>
            <p><strong>Homepage:</strong> <a href="<?php echo esc_url($homepage); ?>"><?php echo esc_html($homepage); ?></a></p>
            <p><strong>IMDB ID:</strong> <?php echo esc_html($imdb_id); ?></p>
            <p><strong>Watch Link:</strong> <a href="<?php echo esc_url($watch_link); ?>"><?php echo esc_html($watch_link); ?></a></p>
            <p><strong>Production Companies:</strong> <?php echo esc_html(implode(', ', $production_companies)); ?></p>
            <p><strong>Release Date:</strong> <?php echo esc_html($release_date); ?></p>
            <p><strong>Runtime:</strong> <?php echo esc_html($runtime); ?> minutes</p>
            <p><strong>Status:</strong> <?php echo esc_html($status); ?></p>
            <p><strong>Tagline:</strong> <?php echo esc_html($tagline); ?></p>
            <p><strong>Vote Average:</strong> <?php echo esc_html($vote_average); ?></p>
            <p><strong>Vote Count:</strong> <?php echo esc_html($vote_count); ?></p>
            <p><strong>Our Recommendations</strong> <?php echo esc_html($our_recommendations); ?></p>
        </div>
        <?php
        return ob_get_clean();
    }



    add_action('add_meta_boxes', function () {
    add_meta_box(
        'movie_recommendation_box',
        'Naša preporuka',
        'render_movie_recommendation_box',
        'movie',
        'side',
        'high'
    );
});

function render_movie_recommendation_box($post) {
    $value = get_post_meta($post->ID, 'our_recommendations', true);
    wp_nonce_field('save_movie_recommendation', 'movie_recommendation_nonce');
    ?>
    <label>
        <input type="checkbox" name="our_recommendations" value="1" <?php checked($value, 'true'); ?> />
        Prikaži u “Našim preporukama”
    </label>
    <?php
}


add_action('save_post_movie', function ($post_id) {

    if (!isset($_POST['movie_recommendation_nonce']) ||
        !wp_verify_nonce($_POST['movie_recommendation_nonce'], 'save_movie_recommendation')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    if (isset($_POST['our_recommendations'])) {
        update_post_meta($post_id, 'our_recommendations', 'true');
    } else {
        update_post_meta($post_id, 'our_recommendations', 'false');
    }
});





    /**
     * v4.8 (5): JEDAN ispis datuma na srpskom za ceo sajt - "7. aprila 2026." (dan, mesec u genitivu,
     * godina sa tačkom). Ranije "April 07, 2026" preko strftime (zastarelo u PHP 8.1).
     * $which = 'published' (datum objave) ili 'modified' (datum izmene).
     */
    function get_serbian_post_date($post_id, $which = 'published') {
        $ymd = 'modified' === $which ? get_the_modified_date('Y-m-d', $post_id) : get_the_date('Y-m-d', $post_id);
        return pzfilm_sr_date((string) $ymd);
    }

    /** v4.8 (5): minuti čitanja (200 reči u minuti, reči sa č ć š ž đ se broje ispravno), najmanje 1. */
    function pzfilm_read_minutes($post) {
        $post = get_post($post);
        if (!$post) {
            return 1;
        }
        $words = preg_split('/\s+/u', trim(wp_strip_all_tags(strip_shortcodes((string) $post->post_content))), -1, PREG_SPLIT_NO_EMPTY);
        return max(1, (int) ceil(count($words) / 200));
    }

    /** v4.8 (5): "6 min čitanja" - isti tekst svuda. */
    function pzfilm_read_time_label($post) {
        return pzfilm_read_minutes($post) . ' min čitanja';
    }    
?>
