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
    'zaglavlje', 'kategorija_vrh', 'film_vrh', 'film_dno', 'blog_sredina', 'blog_kraj', 'glumac', '404',
    'pretraga_prazno', 'futer',
);

/** Prvo pitanje ankete: tekst, da li je višestruki izbor i odgovori (ključ = vrednost u URL-u p1). */
function pzfilm_anketa_q1() {
    return array(
        'text'    => 'Kakav film želite da gledate večeras?',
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
