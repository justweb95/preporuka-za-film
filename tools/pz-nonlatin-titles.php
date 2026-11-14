<?php
/**
 * READ-ONLY (v4.4): filmovi čiji naslov NIJE na latinici ni ćirilici (isto pravilo kao "Pogodi film",
 * pzfilm_guess_title_ok). Ništa ne menja.
 *
 * Pokretanje:
 *   wp eval-file wp-content/themes/preporuka-za-film/tools/pz-nonlatin-titles.php
 *   wp eval-file .../pz-nonlatin-titles.php tmdb   # + engleski naslov sa TMDb-a (1 keširan poziv po filmu)
 * Izlaz: tabela + CSV u wp-content/uploads/pz-reports/nonlatin-titles-YYYYmmdd-His.csv
 * Baza nema engleski naslov ni broj prikaza: engleski naslov samo uz "tmdb", prikazi iz GA4/Search Console.
 */

if ( ! defined( 'ABSPATH' ) || ! function_exists( 'pzfilm_guess_title_ok' ) ) {
    exit;
}
$args = isset( $args ) && is_array( $args ) ? $args : array();
$with_tmdb = in_array( 'tmdb', $args, true );

$ids = get_posts( array( 'post_type' => 'movie', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC' ) );
$rows = array();
foreach ( $ids as $id ) {
    $title = get_the_title( $id );
    if ( pzfilm_guess_title_ok( $title ) ) {
        continue;
    }
    $tmdb = (int) get_post_meta( $id, 'movie_id', true );
    $en = '';
    if ( $with_tmdb && $tmdb && function_exists( 'pzfilm_tmdb_get' ) ) {
        $r = pzfilm_tmdb_get( '/movie/' . $tmdb, array( 'language' => 'en-US' ), WEEK_IN_SECONDS );
        $en = is_wp_error( $r ) ? '(TMDb: ' . $r->get_error_code() . ')' : (string) ( $r['title'] ?? '' );
        usleep( 250000 );
    }
    $rows[] = array(
        'id'          => $id,
        'url'         => get_permalink( $id ),
        'naslov'      => html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ),
        'original'    => (string) get_post_meta( $id, 'original_title', true ),
        'jezik'       => (string) get_post_meta( $id, 'original_language', true ),
        'tmdb_id'     => $tmdb,
        'engleski'    => $en,
        'vote_count'  => (int) get_post_meta( $id, 'vote_count', true ),
    );
}

$up = wp_upload_dir();
$dir = trailingslashit( $up['basedir'] ) . 'pz-reports';
wp_mkdir_p( $dir );
$file = $dir . '/nonlatin-titles-' . gmdate( 'Ymd-His' ) . '.csv';
$fh = fopen( $file, 'w' );
fputcsv( $fh, array_keys( $rows[0] ?? array( 'id' => '' ) ) );
foreach ( $rows as $r ) {
    fputcsv( $fh, $r );
}
fclose( $fh );

if ( defined( 'WP_CLI' ) && WP_CLI && $rows ) {
    WP_CLI\Utils\format_items( 'table', $rows, array_keys( $rows[0] ) );
}
echo count( $rows ) . " filmova; CSV: $file\n";
