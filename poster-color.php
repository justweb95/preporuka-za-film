<?php
/**
 * v4.13: boja postera za sjaj kartice filma na hover (CSS promenljiva --pzfx-glow).
 *
 *  - pzfilm_poster_color( $post_id ) vraća "#rrggbb" ili '' (dok boja nije izračunata kartica ima zeleni sjaj).
 *  - Boja se NE računa dok se stranica učitava: film bez boje ide u red (opcija pzfilm_poster_color_queue),
 *    a WP-Cron `pzfilm_poster_color_batch` obrađuje po 30 filmova (TMDb slika w92, GD), dok red ne bude prazan.
 *  - Meta `pz_poster_color` = "#rrggbb|poster_path" (nova boja kad se promeni poster).
 *  - Prvi put se u red stavljaju svi filmovi sa posterom (opcija pzfilm_poster_color_seeded).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const PZFILM_PCOLOR_META  = 'pz_poster_color';
const PZFILM_PCOLOR_QUEUE = 'pzfilm_poster_color_queue';
const PZFILM_PCOLOR_HOOK  = 'pzfilm_poster_color_batch';
const PZFILM_PCOLOR_BATCH = 30;

/** "#rrggbb" za film ili '' (tada se film stavlja u red za računanje). */
function pzfilm_poster_color( $post_id ) {
    $post_id = (int) $post_id;
    $poster  = ltrim( (string) get_post_meta( $post_id, 'poster_path', true ), '/' );
    if ( ! $post_id || '' === $poster ) {
        return '';
    }
    $raw = (string) get_post_meta( $post_id, PZFILM_PCOLOR_META, true );
    if ( preg_match( '/^(#[0-9a-f]{6})?\|(.*)$/', $raw, $m ) && $m[2] === $poster ) {
        return (string) $m[1]; // '' = poster bez boje (crno-beli), ne računa se ponovo
    }
    pzfilm_poster_color_enqueue( $post_id );
    return '';
}

/** Atribut style="--pzfx-glow: #…" ili ''. */
function pzfilm_poster_glow_style( $post_id, $var = '--pzfx-glow' ) {
    $c = pzfilm_poster_color( $post_id );
    return '' === $c ? '' : ' style="' . esc_attr( $var ) . ': ' . esc_attr( $c ) . '"';
}

function pzfilm_poster_color_enqueue( $post_id ) {
    static $pending = null;
    if ( null === $pending ) {
        $pending = array();
        add_action(
            'shutdown',
            static function () use ( &$pending ) {
                if ( ! $pending ) {
                    return;
                }
                $queue = (array) get_option( PZFILM_PCOLOR_QUEUE, array() );
                $queue = array_values( array_unique( array_merge( array_map( 'intval', $queue ), array_keys( $pending ) ) ) );
                update_option( PZFILM_PCOLOR_QUEUE, $queue, false );
                pzfilm_poster_color_schedule();
            },
            5
        );
    }
    $pending[ (int) $post_id ] = true;
}

function pzfilm_poster_color_schedule( $delay = 30 ) {
    if ( ! wp_next_scheduled( PZFILM_PCOLOR_HOOK ) ) {
        wp_schedule_single_event( time() + $delay, PZFILM_PCOLOR_HOOK );
    }
}

// Prvi put: svi filmovi sa posterom u red (jednom, posle deploy-a).
add_action(
    'init',
    static function () {
        if ( get_option( 'pzfilm_poster_color_seeded' ) ) {
            return;
        }
        update_option( 'pzfilm_poster_color_seeded', time(), false );
        $ids = get_posts(
            array(
                'post_type'      => 'movie',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'no_found_rows'  => true,
                'meta_query'     => array( array( 'key' => 'poster_path', 'value' => '', 'compare' => '!=' ) ),
            )
        );
        if ( $ids ) {
            $queue = array_values( array_unique( array_merge( array_map( 'intval', (array) get_option( PZFILM_PCOLOR_QUEUE, array() ) ), array_map( 'intval', $ids ) ) ) );
            update_option( PZFILM_PCOLOR_QUEUE, $queue, false );
            pzfilm_poster_color_schedule( 10 );
        }
    },
    30
);

// Nov ili izmenjen film: boja se računa ponovo (ako se poster promenio, meta to i sama otkriva).
add_action(
    'save_post_movie',
    static function ( $post_id ) {
        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
            return;
        }
        pzfilm_poster_color( $post_id );
    },
    30
);

add_action(
    PZFILM_PCOLOR_HOOK,
    static function () {
        $queue = array_map( 'intval', (array) get_option( PZFILM_PCOLOR_QUEUE, array() ) );
        $batch = array_splice( $queue, 0, PZFILM_PCOLOR_BATCH );
        update_option( PZFILM_PCOLOR_QUEUE, $queue, false );
        foreach ( $batch as $id ) {
            pzfilm_poster_color_compute( $id );
        }
        if ( $queue ) {
            pzfilm_poster_color_schedule( 60 );
        }
    }
);

/**
 * Računa i upisuje boju postera. Vraća "#rrggbb", '' (crno-beli poster) ili null (greška, pokušava se kasnije).
 * Najzastupljenija živa boja: pikseli se grupišu po nijansi (24 grupe), težina = zasićenost² × svetlina;
 * pobednička boja se posvetli/zasiti da sjaj bude vidljiv na tamnoj pozadini.
 */
function pzfilm_poster_color_compute( $post_id ) {
    $poster = ltrim( (string) get_post_meta( $post_id, 'poster_path', true ), '/' );
    if ( '' === $poster || ! function_exists( 'imagecreatefromstring' ) ) {
        return null;
    }
    $res = wp_remote_get( 'https://image.tmdb.org/t/p/w92/' . rawurlencode( $poster ), array( 'timeout' => 8 ) );
    if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
        return null;
    }
    $img = @imagecreatefromstring( wp_remote_retrieve_body( $res ) );
    if ( ! $img ) {
        return null;
    }
    $hex = pzfilm_image_glow_color( $img );
    imagedestroy( $img );
    update_post_meta( $post_id, PZFILM_PCOLOR_META, $hex . '|' . $poster );
    return $hex;
}

/**
 * Najzastupljenija živa boja GD slike kao "#rrggbb" ('' = crno-bela slika).
 * Pikseli se grupišu po nijansi (24 grupe), težina = zasićenost² × svetlina; pobednička boja se
 * posvetli/zasiti da sjaj bude vidljiv na tamnoj pozadini.
 */
function pzfilm_image_glow_color( $img ) {
    $w = 24;
    $h = 36;
    $small = imagecreatetruecolor( $w, $h );
    imagecopyresampled( $small, $img, 0, 0, 0, 0, $w, $h, imagesx( $img ), imagesy( $img ) );

    $buckets = array();
    $total   = 0.0;
    for ( $y = 0; $y < $h; $y++ ) {
        for ( $x = 0; $x < $w; $x++ ) {
            $rgb = imagecolorat( $small, $x, $y );
            $r = ( $rgb >> 16 ) & 255;
            $g = ( $rgb >> 8 ) & 255;
            $b = $rgb & 255;
            list( $hue, $s, $v ) = pzfilm_rgb_to_hsv( $r, $g, $b );
            if ( $v < 0.18 || $s < 0.22 ) {
                continue; // crna, bela, siva
            }
            $weight = $s * $s * $v;
            $k = (int) floor( $hue / 15 ) % 24;
            if ( ! isset( $buckets[ $k ] ) ) {
                $buckets[ $k ] = array( 0.0, 0.0, 0.0, 0.0 );
            }
            $buckets[ $k ][0] += $weight;
            $buckets[ $k ][1] += $r * $weight;
            $buckets[ $k ][2] += $g * $weight;
            $buckets[ $k ][3] += $b * $weight;
            $total += $weight;
        }
    }
    imagedestroy( $small );

    $hex = '';
    if ( $buckets && $total > 4 ) { // dovoljno žive boje (inače poster je crno-beli → zeleni sjaj sajta)
        uasort( $buckets, static fn( $a, $b ) => $b[0] <=> $a[0] );
        $top = reset( $buckets );
        list( $hue, $s, $l ) = pzfilm_rgb_to_hsl( $top[1] / $top[0], $top[2] / $top[0], $top[3] / $top[0] );
        $s = max( 0.6, min( 1.0, $s * 1.15 ) );
        $l = max( 0.5, min( 0.62, $l ) );
        $hex = pzfilm_hsl_to_hex( $hue, $s, $l );
    }
    return $hex;
}

function pzfilm_rgb_to_hsv( $r, $g, $b ) {
    $r /= 255;
    $g /= 255;
    $b /= 255;
    $max = max( $r, $g, $b );
    $min = min( $r, $g, $b );
    $d   = $max - $min;
    $h   = 0.0;
    if ( $d > 0 ) {
        if ( $max === $r ) {
            $h = 60 * fmod( ( $g - $b ) / $d, 6 );
        } elseif ( $max === $g ) {
            $h = 60 * ( ( $b - $r ) / $d + 2 );
        } else {
            $h = 60 * ( ( $r - $g ) / $d + 4 );
        }
    }
    if ( $h < 0 ) {
        $h += 360;
    }
    return array( $h, $max > 0 ? $d / $max : 0.0, $max );
}

function pzfilm_rgb_to_hsl( $r, $g, $b ) {
    list( $h ) = pzfilm_rgb_to_hsv( $r, $g, $b );
    $r /= 255;
    $g /= 255;
    $b /= 255;
    $max = max( $r, $g, $b );
    $min = min( $r, $g, $b );
    $l   = ( $max + $min ) / 2;
    $d   = $max - $min;
    $s   = $d > 0 ? $d / ( 1 - abs( 2 * $l - 1 ) ) : 0.0;
    return array( $h, $s, $l );
}

function pzfilm_hsl_to_hex( $h, $s, $l ) {
    $c = ( 1 - abs( 2 * $l - 1 ) ) * $s;
    $x = $c * ( 1 - abs( fmod( $h / 60, 2 ) - 1 ) );
    $m = $l - $c / 2;
    $seg = (int) floor( $h / 60 ) % 6;
    $map = array( array( $c, $x, 0 ), array( $x, $c, 0 ), array( 0, $c, $x ), array( 0, $x, $c ), array( $x, 0, $c ), array( $c, 0, $x ) );
    list( $r, $g, $b ) = $map[ $seg ];
    return sprintf( '#%02x%02x%02x', (int) round( ( $r + $m ) * 255 ), (int) round( ( $g + $m ) * 255 ), (int) round( ( $b + $m ) * 255 ) );
}
