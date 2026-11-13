<?php
/**
 * READ-ONLY: nalazi `movie` postove sa sumnjivim sadržajem ili bez važećeg TMDB ID-ja.
 * Ništa ne menja i ništa ne briše.
 *
 * Pokretanje:
 *   wp eval-file wp-content/themes/preporuka-za-film/tools/pz-suspicious-movies.php
 *   wp eval-file .../pz-suspicious-movies.php verify      # + provera ID-ja na TMDB-u (1 poziv po filmu, sa pauzom)
 *   wp eval-file .../pz-suspicious-movies.php verify 200  # proveri najviše 200 filmova
 * Izlaz: tabela u konzoli + CSV u wp-content/uploads/pz-reports/suspicious-movies-YYYYmmdd-His.csv
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $wpdb;

$args = isset( $args ) && is_array( $args ) ? $args : array();
$verify = in_array( 'verify', $args, true );
$verify_limit = 0;
foreach ( $args as $a ) {
    if ( ctype_digit( (string) $a ) ) {
        $verify_limit = (int) $a;
    }
}

$spam_words = array(
    'casino', 'kazino', 'viagra', 'cialis', 'crypto', 'bitcoin', 'forex', 'loan', 'kredit bez', 'porn', 'xxx', 'sex',
    'escort', 'betting', 'kladionic', 'online sa prevodom', 'sa prevodom online', 'besplatno online', 'filmovizija',
    'gledalica', 'filmotopia', 'putlocker', '123movies', 'fmovies', 'yts', 'torrent', 'download free', 'free download',
    'telegram', 'whatsapp', 'click here', 'klikni ovde', 'buy now',
);

$rows = $wpdb->get_results(
    "SELECT p.ID, p.post_title, p.post_content, p.post_status, p.post_author, p.post_date,
            MAX(CASE WHEN pm.meta_key='movie_id' THEN pm.meta_value END) AS tmdb_id,
            MAX(CASE WHEN pm.meta_key='poster_path' THEN pm.meta_value END) AS poster_path,
            MAX(CASE WHEN pm.meta_key='release_date' THEN pm.meta_value END) AS release_date,
            MAX(CASE WHEN pm.meta_key='adult' THEN pm.meta_value END) AS adult,
            MAX(CASE WHEN pm.meta_key='homepage' THEN pm.meta_value END) AS homepage
     FROM {$wpdb->posts} p
     LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key IN ('movie_id','poster_path','release_date','adult','homepage')
     WHERE p.post_type = 'movie' AND p.post_status NOT IN ('auto-draft','inherit')
     GROUP BY p.ID
     ORDER BY p.ID",
    ARRAY_A
);

$dupes = array();
foreach ( $rows as $r ) {
    $id = trim( (string) $r['tmdb_id'] );
    if ( '' !== $id ) {
        $dupes[ $id ][] = (int) $r['ID'];
    }
}

$found = array();
$verified = 0;

foreach ( $rows as $r ) {
    $reasons = array();
    $tmdb_id = trim( (string) $r['tmdb_id'] );
    $title = (string) $r['post_title'];
    $content = (string) $r['post_content'];
    $hay = mb_strtolower( $title . ' ' . $content );

    if ( '' === $tmdb_id ) {
        $reasons[] = 'nema movie_id';
    } elseif ( ! ctype_digit( $tmdb_id ) || (int) $tmdb_id <= 0 ) {
        $reasons[] = 'movie_id nije pozitivan broj (' . mb_substr( $tmdb_id, 0, 30 ) . ')';
    } elseif ( count( $dupes[ $tmdb_id ] ) > 1 ) {
        $reasons[] = 'isti movie_id kao post(ovi) ' . implode( ',', array_diff( $dupes[ $tmdb_id ], array( (int) $r['ID'] ) ) );
    }

    if ( '' === trim( $title ) || 'Naslov nedostupan' === $title ) {
        $reasons[] = 'prazan naslov';
    }
    if ( mb_strlen( $title ) > 150 ) {
        $reasons[] = 'naslov duži od 150 znakova';
    }
    if ( preg_match( '~https?://|www\.|<\s*(script|iframe|a\s|img|style|object|embed)~i', $title . ' ' . $content ) ) {
        $reasons[] = 'link ili HTML u naslovu/opisu';
    }
    foreach ( $spam_words as $w ) {
        if ( preg_match( '~(?<![\p{L}\p{N}])' . preg_quote( $w, '~' ) . '(?![\p{L}\p{N}])~u', $hay ) ) {
            $reasons[] = 'sumnjiva reč: "' . $w . '"';
            break;
        }
    }
    if ( in_array( strtolower( (string) $r['adult'] ), array( '1', 'true' ), true ) ) {
        $reasons[] = 'adult=true';
    }
    if ( '' === trim( (string) $r['poster_path'] ) && '' === trim( (string) $r['release_date'] ) ) {
        $reasons[] = 'nema ni poster ni datum (verovatno nije sa TMDB-a)';
    }
    if ( '' !== (string) $r['poster_path'] && ! preg_match( '~^/?[A-Za-z0-9_\-]+\.(jpg|jpeg|png|webp|svg)$~', (string) $r['poster_path'] ) ) {
        $reasons[] = 'neobičan poster_path';
    }

    if ( $verify && ctype_digit( $tmdb_id ) && ( ! $verify_limit || $verified < $verify_limit ) ) {
        $verified++;
        $res = function_exists( 'pzfilm_tmdb_get' ) ? pzfilm_tmdb_get( '/movie/' . (int) $tmdb_id, array( 'language' => 'en-US' ), 7 * DAY_IN_SECONDS ) : null;
        if ( is_wp_error( $res ) ) {
            if ( 'tmdb_not_found' === $res->get_error_code() ) {
                $reasons[] = 'TMDB ID ne postoji na TMDB-u';
            } elseif ( 'tmdb_rate_limited' === $res->get_error_code() ) {
                WP_CLI::warning( 'TMDB limit - provera prekinuta posle ' . $verified . ' filmova.' );
                $verify = false;
            }
        } elseif ( is_array( $res ) && ! empty( $res['adult'] ) ) {
            $reasons[] = 'TMDB: adult';
        }
        usleep( 60000 );
    }

    if ( $reasons ) {
        $found[] = array(
            'ID'      => (int) $r['ID'],
            'status'  => $r['post_status'],
            'tmdb_id' => $tmdb_id,
            'naslov'  => mb_substr( $title, 0, 60 ),
            'datum'   => substr( (string) $r['post_date'], 0, 10 ),
            'url'     => get_permalink( (int) $r['ID'] ),
            'razlozi' => implode( '; ', $reasons ),
        );
    }
}

$dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'pz-reports';
wp_mkdir_p( $dir );
$file = $dir . '/suspicious-movies-' . gmdate( 'Ymd-His' ) . '.csv';
$fh = fopen( $file, 'w' );
fputcsv( $fh, array( 'ID', 'status', 'tmdb_id', 'naslov', 'datum', 'url', 'razlozi' ) );
foreach ( $found as $f ) {
    fputcsv( $fh, $f );
}
fclose( $fh );

WP_CLI::log( sprintf( 'Pregledano filmova: %d. Sumnjivih: %d.%s', count( $rows ), count( $found ), $verified ? " TMDB provera: $verified." : '' ) );
if ( $found ) {
    WP_CLI\Utils\format_items( 'table', $found, array( 'ID', 'status', 'tmdb_id', 'naslov', 'razlozi' ) );
}
WP_CLI::log( 'CSV: ' . $file );
