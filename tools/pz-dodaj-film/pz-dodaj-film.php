<?php
/**
 * Plugin Name: PZ Dodaj film
 * Description: Dodaje film sa TMDb-a u bazu sajta (tip „Filmovi“) – upišeš TMDb ID, link ili naslov, plugin povuče sve podatke (naslov, opis, žanr, poster, ekipa, trejler, dostupnost) i napravi film. Filmovi → Dodaj sa TMDb-a.
 * Version: 1.0.0
 * Author: Preporuka za film
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: pz-dodaj-film
 *
 * Radi samo uz temu „Preporuka za film“ v4.13 ili noviju (koristi pzfilm_create_movie_from_tmdb() i TMDb servis teme;
 * TMDb token ostaje u temi / wp-config.php, plugin ga ne čuva).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const PZDF_SLUG = 'pz-dodaj-film';
const PZDF_CAP  = 'publish_posts';

/** Da li tema ima sve što plugin koristi. */
function pzdf_theme_ready() {
    return function_exists( 'pzfilm_create_movie_from_tmdb' ) && function_exists( 'pzfilm_tmdb_get' );
}

add_action(
    'admin_menu',
    static function () {
        add_submenu_page(
            'edit.php?post_type=movie',
            'Dodaj film sa TMDb-a',
            'Dodaj sa TMDb-a',
            PZDF_CAP,
            PZDF_SLUG,
            'pzdf_render_page'
        );
    }
);

// Link "Dodaj sa TMDb-a" i na listi plugina.
add_filter(
    'plugin_action_links_' . plugin_basename( __FILE__ ),
    static function ( $links ) {
        array_unshift( $links, '<a href="' . esc_url( pzdf_page_url() ) . '">Dodaj film</a>' );
        return $links;
    }
);

function pzdf_page_url( $args = array() ) {
    return add_query_arg( array_merge( array( 'post_type' => 'movie', 'page' => PZDF_SLUG ), $args ), admin_url( 'edit.php' ) );
}

/** TMDb ID iz unosa: broj, ili link themoviedb.org/movie/1400336-naziv. 0 = unos je naslov. */
function pzdf_parse_id( $input ) {
    $input = trim( (string) $input );
    if ( ctype_digit( $input ) ) {
        return (int) $input;
    }
    if ( preg_match( '~themoviedb\.org/(?:[a-z-]+/)?movie/(\d+)~i', $input, $m ) ) {
        return (int) $m[1];
    }
    return 0;
}

/** Latinica za prikaz (TMDb sr-RS vraća ćirilicu). */
function pzdf_lat( $text ) {
    $text = (string) $text;
    return function_exists( 'pzfilm_cyrillic_to_latin' ) ? pzfilm_cyrillic_to_latin( $text ) : $text;
}

/** Već postojeći filmovi: TMDb ID => post ID (jedan upit). */
function pzdf_existing( array $tmdb_ids ) {
    $tmdb_ids = array_values( array_filter( array_map( 'absint', $tmdb_ids ) ) );
    if ( ! $tmdb_ids ) {
        return array();
    }
    global $wpdb;
    $in   = implode( ',', $tmdb_ids );
    $rows = $wpdb->get_results(
        "SELECT pm.meta_value AS tmdb, pm.post_id FROM {$wpdb->postmeta} pm
         JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = 'movie_id' AND pm.meta_value IN ({$in}) AND p.post_type = 'movie' AND p.post_status NOT IN ('trash','auto-draft')"
    );
    $out = array();
    foreach ( (array) $rows as $r ) {
        $out[ (int) $r->tmdb ] = (int) $r->post_id;
    }
    return $out;
}

/** Pretraga po naslovu (srpski, pa engleski ako srpski ne nađe ništa). Najviše 12 rezultata. */
function pzdf_search( $query ) {
    $results = array();
    foreach ( array( 'sr-RS', 'en-US' ) as $lang ) {
        $res = pzfilm_tmdb_get( '/search/movie', array( 'query' => $query, 'language' => $lang, 'include_adult' => 'false' ), HOUR_IN_SECONDS );
        if ( is_wp_error( $res ) ) {
            return $res;
        }
        $results = array_slice( (array) ( $res['results'] ?? array() ), 0, 12 );
        if ( $results ) {
            break;
        }
    }
    return $results;
}

/* -------------------------------------------------------------------------
 * Dodavanje (admin-post.php, POST + nonce)
 * ---------------------------------------------------------------------- */

add_action(
    'admin_post_pzdf_add',
    static function () {
        if ( ! current_user_can( PZDF_CAP ) ) {
            wp_die( 'Nemaš dozvolu za dodavanje filmova.', 403 );
        }
        check_admin_referer( 'pzdf_add' );
        $back = isset( $_POST['pzdf_q'] ) ? sanitize_text_field( wp_unslash( $_POST['pzdf_q'] ) ) : '';
        if ( ! pzdf_theme_ready() ) {
            wp_safe_redirect( pzdf_page_url( array( 'pzdf_err' => 'tema' ) ) );
            exit;
        }
        $tmdb_id = isset( $_POST['tmdb_id'] ) ? absint( $_POST['tmdb_id'] ) : 0;
        $res     = pzfilm_create_movie_from_tmdb( $tmdb_id, get_current_user_id() );
        if ( is_wp_error( $res ) ) {
            wp_safe_redirect( pzdf_page_url( array( 'pzdf_err' => $res->get_error_code(), 'pzdf_tmdb' => $tmdb_id, 'pzdf_q' => $back ) ) );
            exit;
        }
        wp_safe_redirect( pzdf_page_url( array( 'pzdf_ok' => $res['post_id'], 'pzdf_new' => $res['created'] ? 1 : 0, 'pzdf_q' => $back ) ) );
        exit;
    }
);

/* -------------------------------------------------------------------------
 * Stranica
 * ---------------------------------------------------------------------- */

function pzdf_render_page() {
    if ( ! current_user_can( PZDF_CAP ) ) {
        return;
    }
    $q = isset( $_GET['pzdf_q'] ) ? sanitize_text_field( wp_unslash( $_GET['pzdf_q'] ) ) : '';
    ?>
    <div class="wrap pzdf">
        <h1>Dodaj film sa TMDb-a</h1>
        <p>Upiši <strong>TMDb ID</strong> (npr. <code>1400336</code>), <strong>link</strong> sa themoviedb.org ili <strong>naslov</strong> filma.
            Za ID i link film se dodaje odmah; za naslov biraš film iz rezultata. Film koji već postoji se ne pravi ponovo.</p>

        <?php pzdf_notices(); ?>

        <?php if ( ! pzdf_theme_ready() ) : ?>
            <div class="notice notice-error"><p>Plugin radi samo uz temu „Preporuka za film“ v4.13 ili noviju (nedostaje <code>pzfilm_create_movie_from_tmdb()</code>).</p></div>
            <?php return; ?>
        <?php endif; ?>

        <form method="get" action="<?php echo esc_url( admin_url( 'edit.php' ) ); ?>" class="pzdf-search">
            <input type="hidden" name="post_type" value="movie">
            <input type="hidden" name="page" value="<?php echo esc_attr( PZDF_SLUG ); ?>">
            <input type="search" name="pzdf_q" value="<?php echo esc_attr( $q ); ?>" class="regular-text" placeholder="TMDb ID, link ili naslov filma" autofocus>
            <button class="button button-primary">Traži / dodaj</button>
        </form>

        <?php
        if ( '' === $q ) {
            echo '</div>';
            return;
        }

        $id = pzdf_parse_id( $q );
        if ( $id ) {
            pzdf_render_id( $id, $q );
        } else {
            pzdf_render_results( $q );
        }
        ?>
    </div>
    <style>
        .pzdf-search { display: flex; gap: 8px; margin: 16px 0 20px; }
        .pzdf-search input { max-width: 420px; width: 100%; }
        .pzdf-table td { vertical-align: middle; }
        .pzdf-table img { display: block; width: 46px; height: 69px; object-fit: cover; border-radius: 4px; background: #ddd; }
        .pzdf-orig { color: #646970; }
        .pzdf-overview { color: #50575e; max-width: 520px; font-size: 12px; }
    </style>
    <?php
}

/** Unet je ID/link: kratak pregled filma i dugme (ili link na postojeći). */
function pzdf_render_id( $id, $q ) {
    $existing = pzdf_existing( array( $id ) );
    $m = pzfilm_tmdb_get( '/movie/' . $id, array( 'language' => 'sr-RS' ), HOUR_IN_SECONDS );
    if ( is_wp_error( $m ) ) {
        echo '<div class="notice notice-error"><p>TMDb nema film sa ID-jem ' . (int) $id . ' (ili TMDb trenutno nije dostupan).</p></div>';
        return;
    }
    pzdf_table( array( $m ), $existing, $q );
}

function pzdf_render_results( $q ) {
    $results = pzdf_search( $q );
    if ( is_wp_error( $results ) ) {
        echo '<div class="notice notice-error"><p>TMDb pretraga nije uspela (' . esc_html( $results->get_error_message() ) . ').</p></div>';
        return;
    }
    if ( ! $results ) {
        echo '<p>Nema rezultata za „' . esc_html( $q ) . '“. Probaj originalni (engleski) naslov ili TMDb ID.</p>';
        return;
    }
    $existing = pzdf_existing( wp_list_pluck( $results, 'id' ) );
    pzdf_table( $results, $existing, $q );
}

function pzdf_table( array $movies, array $existing, $q ) {
    ?>
    <table class="widefat striped pzdf-table">
        <thead><tr><th style="width:56px"></th><th>Film</th><th>Godina</th><th>TMDb ID</th><th style="width:200px"></th></tr></thead>
        <tbody>
        <?php foreach ( $movies as $m ) :
            $tid    = (int) ( $m['id'] ?? 0 );
            $title  = pzdf_lat( $m['title'] ?? '' );
            $orig   = (string) ( $m['original_title'] ?? '' );
            $year   = substr( (string) ( $m['release_date'] ?? '' ), 0, 4 );
            $poster = ! empty( $m['poster_path'] ) ? 'https://image.tmdb.org/t/p/w92' . $m['poster_path'] : '';
            $ov     = pzdf_lat( wp_trim_words( (string) ( $m['overview'] ?? '' ), 22 ) );
            ?>
            <tr>
                <td><?php if ( $poster ) : ?><img src="<?php echo esc_url( $poster ); ?>" alt="" loading="lazy"><?php endif; ?></td>
                <td>
                    <strong><?php echo esc_html( $title ?: $orig ); ?></strong>
                    <?php if ( $orig && mb_strtolower( $orig ) !== mb_strtolower( $title ) ) : ?><br><span class="pzdf-orig"><?php echo esc_html( $orig ); ?></span><?php endif; ?>
                    <?php if ( $ov ) : ?><div class="pzdf-overview"><?php echo esc_html( $ov ); ?></div><?php endif; ?>
                </td>
                <td><?php echo esc_html( $year ?: '–' ); ?></td>
                <td><a href="<?php echo esc_url( 'https://www.themoviedb.org/movie/' . $tid ); ?>" target="_blank" rel="noopener"><?php echo (int) $tid; ?></a></td>
                <td>
                    <?php if ( isset( $existing[ $tid ] ) ) : ?>
                        Već je na sajtu<br>
                        <a href="<?php echo esc_url( get_permalink( $existing[ $tid ] ) ); ?>" target="_blank">Otvori</a> |
                        <a href="<?php echo esc_url( get_edit_post_link( $existing[ $tid ] ) ); ?>">Izmeni</a>
                    <?php elseif ( ! empty( $m['adult'] ) ) : ?>
                        <em>Film za odrasle – ne dodaje se</em>
                    <?php else : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                            <?php wp_nonce_field( 'pzdf_add' ); ?>
                            <input type="hidden" name="action" value="pzdf_add">
                            <input type="hidden" name="tmdb_id" value="<?php echo (int) $tid; ?>">
                            <input type="hidden" name="pzdf_q" value="<?php echo esc_attr( $q ); ?>">
                            <button class="button button-primary">Dodaj na sajt</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}

function pzdf_notices() {
    if ( isset( $_GET['pzdf_ok'] ) ) {
        $pid = absint( $_GET['pzdf_ok'] );
        $new = ! empty( $_GET['pzdf_new'] );
        if ( $pid && get_post( $pid ) ) {
            printf(
                '<div class="notice notice-success"><p>%s <strong>%s</strong>. <a href="%s" target="_blank">Otvori na sajtu</a> | <a href="%s">Izmeni (npr. „Bioskopska premijera“)</a></p></div>',
                $new ? 'Dodat je film' : 'Već je na sajtu film',
                esc_html( function_exists( 'pzfilm_plain_title' ) ? pzfilm_plain_title( $pid ) : get_the_title( $pid ) ),
                esc_url( get_permalink( $pid ) ),
                esc_url( get_edit_post_link( $pid ) )
            );
        }
    }
    if ( isset( $_GET['pzdf_err'] ) ) {
        $msgs = array(
            'tema'           => 'Tema „Preporuka za film“ v4.13+ nije aktivna.',
            'tmdb_not_found' => 'TMDb nema taj film.',
            'tmdb_error'     => 'TMDb trenutno nije dostupan (ili je dostignut limit). Probaj za minut.',
            'invalid_movie'  => 'Film nema naslov ili je označen kao film za odrasle – nije dodat.',
            'insert_failed'  => 'Film nije upisan u bazu.',
        );
        $code = sanitize_key( wp_unslash( $_GET['pzdf_err'] ) );
        echo '<div class="notice notice-error"><p>' . esc_html( $msgs[ $code ] ?? 'Film nije dodat.' ) . '</p></div>';
    }
}

/* -------------------------------------------------------------------------
 * WP-CLI: wp pz-film add <id|link>...   (za više filmova odjednom)
 * ---------------------------------------------------------------------- */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
    WP_CLI::add_command(
        'pz-film add',
        static function ( $args ) {
            if ( ! pzdf_theme_ready() ) {
                WP_CLI::error( 'Tema „Preporuka za film“ v4.13+ nije aktivna.' );
            }
            foreach ( $args as $a ) {
                $id = pzdf_parse_id( $a );
                if ( ! $id ) {
                    WP_CLI::warning( "„{$a}“ nije TMDb ID ni link – preskočeno." );
                    continue;
                }
                $res = pzfilm_create_movie_from_tmdb( $id, 0 );
                if ( is_wp_error( $res ) ) {
                    WP_CLI::warning( "{$id}: " . $res->get_error_message() );
                } else {
                    WP_CLI::success( ( $res['created'] ? 'Dodat' : 'Već postoji' ) . " {$id} → " . get_permalink( $res['post_id'] ) );
                }
            }
        }
    );
}
