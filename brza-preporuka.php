<?php
/**
 * v4.3: "Brza preporuka" (anketa) - zajednički podaci i pomoćne funkcije za pozive ka anketi i igrama.
 *
 *  - pzfilm_anketa_q1(): prvo pitanje ankete (JEDINI izvor - koriste ga i anketa i traka "Prvo pitanje").
 *  - pzfilm_anketa_url(): URL ankete sa parametrima (p1, zanr, slicno, izvor); canonical ostaje /anketa/.
 *  - pzfilm_pf_day_number(): broj današnje zagonetke "Pogodi film dana" (dan 1 = 2026-08-13, vreme sajta).
 *  - pzfilm_insert_mid_strip(): traka u sredini posta (pre H2 najbližeg polovini teksta, ne u listi/tabeli).
 * Šabloni: resources/views/components/brza-strip.blade.php (2a), brza-end.blade.php (2b).
 */

/** Dozvoljena mesta (parametar izvor i GA4 placement). */
const PZFILM_CTA_PLACEMENTS = array(
    'zaglavlje', 'blog_arhiva', 'kategorija_vrh', 'film_vrh', 'film_dno', 'blog_sredina', 'blog_kraj', 'glumac', '404',
    'pretraga_prazno', 'futer', 'igra_kraj', // v4.9: igra_kraj = panel posle igre
);

/** Prvo pitanje ankete: tekst, da li je višestruki izbor i odgovori (ključ = vrednost u URL-u p1). */
function pzfilm_anketa_q1() {
    return array(
        'text'    => 'Kakav film želite da gledate večeras?', // u anketi (ne menja se)
        'text_ti' => 'Kakav film želiš da gledaš večeras?',   // v4.5: u traci, oblik sa "ti" kao ostatak sajta
        'multi'   => false, // radio - jedan odgovor
        'name'    => 'film',
        'options' => array(
            'uzbudljiv'  => array( 'value' => 'Exciting', 'label' => 'Uzbudljiv' ),
            'smesna'     => array( 'value' => 'Funny', 'label' => 'Smešan' ),
            'emotivan'   => array( 'value' => 'Emotional', 'label' => 'Emotivan' ),
            'opustajuci' => array( 'value' => 'Relaxing', 'label' => 'Opuštajući' ),
            'svejedno'   => array( 'value' => "Doesn't matter", 'label' => 'Svejedno' ),
        ),
    );
}

/** Kategorija žanra (slug) -> vrednost u pitanju 3 ankete (žanrovi). Žanr bez para se ignoriše. */
function pzfilm_anketa_genre_map() {
    return array(
        'akcioni'           => 'Action',
        'komedija'          => 'Comedy',
        'drama'             => 'Drama',
        'ljubavni'          => 'Romance',
        'triler'            => 'Thriller',
        'horor'             => 'Horror',
        'fantastika'        => 'Fantasy',
        'avanturisticki'    => 'Adventure',
        'misterija'         => 'Mystery',
        'krimi'             => 'Crime',
        'porodicni'         => 'Family',
        'muzicki'           => 'Music',
        'istorijski'        => 'History',
        'ratni'             => 'War',
        'crtani'            => 'Animation',
    );
}

/** URL stranice po slug-u (radi i lokalno pod /index.php/), uvek sa kosom crtom na kraju. */
function pzfilm_page_url( $slug ) {
    $page = get_page_by_path( $slug );
    return $page ? get_permalink( $page ) : trailingslashit( home_url( '/' . $slug ) );
}

/** URL ankete sa parametrima. $args: p1, zanr, slicno (bez praznih vrednosti). */
function pzfilm_anketa_url( $izvor = '', $args = array() ) {
    $q = array_filter( array_merge( $args, array( 'izvor' => in_array( $izvor, PZFILM_CTA_PLACEMENTS, true ) ? $izvor : '' ) ), static fn( $v ) => '' !== (string) $v && null !== $v );
    return add_query_arg( $q, pzfilm_page_url( 'anketa' ) );
}

/** Broj današnje zagonetke "Pogodi film dana" (isti račun kao u pogodi-film.js). */
function pzfilm_pf_day_number() {
    $today = new DateTimeImmutable( current_time( 'Y-m-d' ) );
    return (int) ( new DateTimeImmutable( '2026-08-13' ) )->diff( $today )->days + 1;
}

/** Glavni žanr filma (slug kategorije bez roditelja) ili ''. */
function pzfilm_movie_main_genre( $post_id ) {
    // v4.15: glavni žanr iz movie-genres.php (ranije prva kategorija po abecedi).
    $primary = function_exists( 'pzfilm_movie_primary_genre' ) ? pzfilm_movie_primary_genre( $post_id ) : null;
    if ( $primary && 'nepoznato' !== $primary->slug ) {
        return $primary->slug;
    }
    foreach ( (array) get_the_category( $post_id ) as $c ) {
        if ( 0 === (int) $c->parent && ! in_array( $c->slug, array( 'blog', 'uncategorized', 'nepoznato' ), true ) ) {
            return $c->slug;
        }
    }
    return '';
}

/**
 * Traka "Prvo pitanje" u sredini posta: pre H2 najbližeg polovini teksta. Samo ako post ima bar 4 H2
 * na najvišem nivou; H2 unutar liste ili tabele se ne broji i pre njega se nikad ne ubacuje.
 */
function pzfilm_insert_mid_strip( $html, $strip ) {
    if ( '' === trim( (string) $strip ) || ! preg_match_all( '~<h2\b~i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
        return $html;
    }
    $top = array();
    foreach ( $m[0] as $hit ) {
        $pos = (int) $hit[1];
        $before = substr( $html, 0, $pos );
        $depth = 0;
        foreach ( array( 'ul', 'ol', 'table', 'blockquote' ) as $tag ) {
            $depth += preg_match_all( '~<' . $tag . '\b~i', $before ) - preg_match_all( '~</' . $tag . '>~i', $before );
        }
        if ( $depth <= 0 ) {
            $top[] = $pos;
        }
    }
    if ( count( $top ) < 4 ) {
        return $html;
    }
    $half = strlen( $html ) / 2;
    $best = $top[1]; // nikad pre prvog H2 (to je i dalje uvod)
    foreach ( array_slice( $top, 1 ) as $pos ) {
        if ( abs( $pos - $half ) < abs( $best - $half ) ) {
            $best = $pos;
        }
    }
    return substr( $html, 0, $best ) . $strip . substr( $html, $best );
}

/** slicno=<tmdb_id> važi samo ako taj film postoji na sajtu. Vraća ['title','year'] ili null. */
function pzfilm_anketa_slicno( $tmdb_id ) {
    global $wpdb;
    $tmdb_id = absint( $tmdb_id );
    if ( ! $tmdb_id ) {
        return null;
    }
    $post_id = (int) $wpdb->get_var(
        $wpdb->prepare(
            "SELECT pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id AND p.post_type = 'movie' AND p.post_status = 'publish'
             WHERE pm.meta_key = 'movie_id' AND pm.meta_value = %s LIMIT 1",
            (string) $tmdb_id
        )
    );
    if ( ! $post_id ) {
        return null;
    }
    $orig = trim( (string) get_post_meta( $post_id, 'original_title', true ) );
    $date = (string) get_post_meta( $post_id, 'release_date', true );
    return array( 'title' => $orig ?: get_the_title( $post_id ), 'year' => $date ? substr( $date, 0, 4 ) : '' );
}

/**
 * v4.5: ponderisana ocena filma - ISTA formula kao sortiranje "Najbolje ocenjeni" na kategoriji
 * (category-list.blade.php je zove): WR = v/(v+m)*R + m/(v+m)*C, m = 300, C = 6.5; bez vote_count v = m.
 */
function pzfilm_movie_weighted_score( $movie_id ) {
    $imdb = (float) str_replace( ',', '.', (string) get_post_meta( $movie_id, 'imdb_rating', true ) );
    $vote = (float) str_replace( ',', '.', (string) get_post_meta( $movie_id, 'vote_average', true ) );
    $raw = $imdb > 0 ? $imdb : $vote;
    $count_raw = get_post_meta( $movie_id, 'vote_count', true );
    $m = 300;
    $c = 6.5;
    $v = '' === $count_raw ? $m : max( 0, (int) $count_raw );
    return $raw > 0 ? ( $v / ( $v + $m ) ) * $raw + ( $m / ( $v + $m ) ) * $c : 0;
}

/**
 * v4.5 (5): rezervni predlog kad AI nije dostupan (limit, greška, timeout) - 6 najbolje ocenjenih filmova
 * iz baze za žanr iz ankete (vrednost iz 3. pitanja, npr. "Action"), inače najbolje ocenjeni uopšte.
 * Bez AI poziva. Keš 6 h po žanru.
 */
add_action( 'wp_ajax_pzfilm_anketa_fallback', 'pzfilm_anketa_fallback_ajax' );
add_action( 'wp_ajax_nopriv_pzfilm_anketa_fallback', 'pzfilm_anketa_fallback_ajax' );

function pzfilm_anketa_fallback_ajax() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );
    if ( function_exists( 'pzfilm_rate_limit_or_die' ) ) {
        pzfilm_rate_limit_or_die( 'anketa_fallback', 120 );
    }
    $values = array_filter( array_map( 'sanitize_text_field', explode( ',', (string) wp_unslash( $_POST['zanr'] ?? '' ) ) ) );
    $by_value = array_flip( pzfilm_anketa_genre_map() ); // "Action" => "akcioni"
    $slug = '';
    foreach ( $values as $val ) {
        if ( isset( $by_value[ $val ] ) && get_category_by_slug( $by_value[ $val ] ) ) {
            $slug = $by_value[ $val ];
            break;
        }
    }
    $key = 'pzfilm_anketa_fb_' . ( $slug ?: 'sve' );
    $out = get_transient( $key );
    if ( ! is_array( $out ) ) {
        $args = array( 'post_type' => 'movie', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true );
        if ( $slug ) {
            $args['category_name'] = $slug;
        }
        $scored = array();
        foreach ( get_posts( $args ) as $id ) {
            $scored[ $id ] = pzfilm_movie_weighted_score( $id );
        }
        arsort( $scored );
        $out = array();
        foreach ( array_slice( array_keys( $scored ), 0, 6 ) as $id ) {
            $poster = ltrim( (string) get_post_meta( $id, 'poster_path', true ), '/' );
            $date = (string) get_post_meta( $id, 'release_date', true );
            $out[] = array(
                'title'  => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
                'url'    => get_permalink( $id ),
                'year'   => $date ? substr( $date, 0, 4 ) : '',
                'rating' => round( (float) get_post_meta( $id, 'vote_average', true ), 1 ),
                'poster' => $poster ? 'https://image.tmdb.org/t/p/w185/' . $poster : '',
            );
        }
        set_transient( $key, $out, 6 * HOUR_IN_SECONDS );
    }
    $genre = $slug ? get_category_by_slug( $slug ) : null;
    wp_send_json_success( array( 'genre' => $genre ? $genre->name : '', 'movies' => $out ) );
}

/**
 * v4.9 (7): obaveštenje o novom sajtu iznad zaglavlja. Prikazuje se do PZFILM_OBAVESTENJE_DO (uključujući taj dan).
 * Nova poruka ubuduće = nova PZFILM_OBAVESTENJE_VERZIJA (stara zatvaranja u localStorage tada ne važe).
 */
if ( ! defined( 'PZFILM_OBAVESTENJE_DO' ) ) {
    define( 'PZFILM_OBAVESTENJE_DO', '2026-12-15' );
}
if ( ! defined( 'PZFILM_OBAVESTENJE_VERZIJA' ) ) {
    define( 'PZFILM_OBAVESTENJE_VERZIJA', 'v1' );
}
function pzfilm_obavestenje_aktivno() {
    return current_time( 'Y-m-d' ) <= PZFILM_OBAVESTENJE_DO;
}

/**
 * v4.10 (9): fotografije (Unsplash, autori u docs/IMAGE-CREDITS.md). Samo 4 mesta: kraj posta i glumca (projektor),
 * okvir igre (sala), dno filma (publika), Karijera u brojkama (rolna). Uvek lazy + srcset/sizes + width/height.
 */
function pzfilm_photo( $key, $sizes, $class = '', $alt = null ) {
    $photos = array(
        'projektor' => array( 'file' => 'pzf-projektor', 'w' => array( 600 => 400, 1200 => 800 ), 'alt' => 'Stari projektor baca snop svetla kroz mračnu salu', 'credit' => 'Jeremy Yap, Unsplash' ),
        'sala'      => array( 'file' => 'pzf-sala', 'w' => array( 600 => 400, 1200 => 800 ), 'alt' => 'Prazna bioskopska sala sa redovima sedišta u tirkiznom svetlu', 'credit' => 'Gabriela, Unsplash' ),
        'publika'   => array( 'file' => 'pzf-publika', 'w' => array( 600 => 399, 1200 => 799 ), 'alt' => 'Publika u mračnoj bioskopskoj sali', 'credit' => 'Brands&People, Unsplash' ),
        'rolna'     => array( 'file' => 'pzf-rolna', 'w' => array( 400 => 267, 680 => 453 ), 'alt' => '', 'credit' => 'Eric Terrade, Unsplash' ),
    );
    if ( ! isset( $photos[ $key ] ) ) {
        return '';
    }
    $p      = $photos[ $key ];
    $srcset = array();
    foreach ( $p['w'] as $w => $h ) {
        $srcset[] = asset( 'images/photos/' . $p['file'] . '-' . $w . '.webp' )->uri() . ' ' . $w . 'w';
    }
    $widths = array_keys( $p['w'] );
    $max_w  = max( $widths );
    return sprintf(
        '<!-- Foto: %1$s --><img class="%2$s" src="%3$s" srcset="%4$s" sizes="%5$s" width="%6$d" height="%7$d" alt="%8$s" loading="lazy" decoding="async">',
        esc_html( $p['credit'] ),
        esc_attr( $class ),
        esc_url( asset( 'images/photos/' . $p['file'] . '-' . min( $widths ) . '.webp' )->uri() ),
        esc_attr( implode( ', ', $srcset ) ),
        esc_attr( $sizes ),
        $max_w,
        $p['w'][ $max_w ],
        esc_attr( null === $alt ? $p['alt'] : $alt )
    );
}
