<?php
/**
 * v4.13: sekcija "Filmske premijere" na naslovnoj.
 *
 *  - Meta box "Bioskopska premijera" na tipu `movie` (bez novog post type-a).
 *    Ključevi: pz_cinema_from, pz_cinema_to, pz_cinema_distributor, pz_cinema_link, pz_cinema_blurb,
 *    v4.14: pz_cinema_distributor_url (link distributera), pz_cinema_distributor_logo (ID slike iz medija).
 *    REST: /wp-json/wp/v2/movies/<id> → "meta" (čitanje i upis samo za korisnike koji smeju da menjaju post).
 *  - Partner sekcije: Izgled → Prilagodi → "Filmske premijere – partner" (naziv, logo, URL).
 *  - Logika prikaza: pzfilm_premieres() (Europe/Belgrade), partial pages/home/home-premijere.blade.php.
 *  - Keš naslovne: pzfilm_premieres_purge_home() (WP Rocket + LiteSpeed, šta je instalirano), WP-Cron
 *    `pzfilm_premieres_daily` svakog dana u 00:05 po beogradskom vremenu + pri izmeni ovih polja.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const PZFILM_PREM_TZ          = 'Europe/Belgrade';
const PZFILM_PREM_MAX         = 5;
const PZFILM_PREM_DEFAULT_DAYS = 28;
const PZFILM_PREM_BLURB_MAX   = 220;
const PZFILM_PREM_CRON_HOOK   = 'pzfilm_premieres_daily';

/** Ključevi polja => tip (za sanitizaciju). */
function pzfilm_premiere_fields() {
    return array(
        'pz_cinema_from'        => 'date',
        'pz_cinema_to'          => 'date',
        'pz_cinema_distributor' => 'text',
        'pz_cinema_link'        => 'url',
        'pz_cinema_blurb'       => 'blurb',
        // v4.14
        'pz_cinema_distributor_url'  => 'url',
        'pz_cinema_distributor_logo' => 'image',
    );
}

function pzfilm_premiere_sanitize( $value, $type ) {
    $value = is_scalar( $value ) ? trim( (string) $value ) : '';
    switch ( $type ) {
        case 'date':
            if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
                return '';
            }
            return $value;
        case 'url':
            return '' === $value ? '' : esc_url_raw( $value, array( 'http', 'https' ) );
        case 'blurb':
            $value = sanitize_textarea_field( $value );
            $value = trim( preg_replace( '/\s+/u', ' ', $value ) );
            return mb_substr( $value, 0, PZFILM_PREM_BLURB_MAX );
        case 'image':
            // v4.14: ID slike iz biblioteke medija; sve ostalo (i 0) = prazno.
            $id = absint( $value );
            return ( $id && wp_attachment_is_image( $id ) ) ? (string) $id : '';
        default:
            return sanitize_text_field( $value );
    }
}

/* -------------------------------------------------------------------------
 * REST: tip movie u REST-u (rest_base "movies" je već bio zadat, ali show_in_rest nije).
 * Editor filma ostaje klasičan (bez blok editora), URL-ovi stranica se ne menjaju.
 * ---------------------------------------------------------------------- */

add_filter(
    'register_post_type_args',
    static function ( $args, $post_type ) {
        if ( 'movie' === $post_type ) {
            $args['show_in_rest'] = true;
        }
        return $args;
    },
    10,
    2
);

add_filter(
    'use_block_editor_for_post_type',
    static function ( $use, $post_type ) {
        return 'movie' === $post_type ? false : $use;
    },
    10,
    2
);

add_action(
    'init',
    static function () {
        foreach ( pzfilm_premiere_fields() as $key => $type ) {
            register_post_meta(
                'movie',
                $key,
                array(
                    'type'              => 'string', // i logo (ID slike) je string, kao ostala polja; prazno = nema
                    'single'            => true,
                    'default'           => '',
                    'show_in_rest'      => true,
                    'sanitize_callback' => static fn( $v ) => pzfilm_premiere_sanitize( $v, $type ),
                    'auth_callback'     => static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', (int) $post_id ),
                )
            );
        }
    }
);

// Čitanje preko REST-a samo za one koji smeju da menjaju film (ostali ne vide ova polja u odgovoru).
add_filter(
    'rest_prepare_movie',
    static function ( $response, $post ) {
        if ( current_user_can( 'edit_post', $post->ID ) ) {
            return $response;
        }
        $data = $response->get_data();
        if ( isset( $data['meta'] ) && is_array( $data['meta'] ) ) {
            foreach ( array_keys( pzfilm_premiere_fields() ) as $key ) {
                unset( $data['meta'][ $key ] );
            }
            $response->set_data( $data );
        }
        return $response;
    },
    10,
    2
);

/* -------------------------------------------------------------------------
 * Meta box "Bioskopska premijera"
 * ---------------------------------------------------------------------- */

add_action(
    'add_meta_boxes_movie',
    static function () {
        add_meta_box( 'pzfilm_cinema', 'Bioskopska premijera', 'pzfilm_premiere_metabox', 'movie', 'normal', 'high' );
    }
);

function pzfilm_premiere_metabox( $post ) {
    wp_nonce_field( 'pzfilm_cinema', 'pzfilm_cinema_nonce' );
    $v = array();
    foreach ( array_keys( pzfilm_premiere_fields() ) as $key ) {
        $v[ $key ] = (string) get_post_meta( $post->ID, $key, true );
    }
    $state = pzfilm_premiere_state_for( $post->ID );
    ?>
    <p class="description">Film se prikazuje na naslovnoj u sekciji „Filmske premijere“ dok traje bioskopska distribucija (najviše 5 filmova). Datumi su po beogradskom vremenu.</p>
    <table class="form-table" role="presentation">
        <tr>
            <th><label for="pz_cinema_from">U bioskopima od</label></th>
            <td><input type="date" id="pz_cinema_from" name="pz_cinema_from" value="<?php echo esc_attr( $v['pz_cinema_from'] ); ?>">
                <p class="description">Obavezno za prikaz.</p></td>
        </tr>
        <tr>
            <th><label for="pz_cinema_to">U bioskopima do</label></th>
            <td><input type="date" id="pz_cinema_to" name="pz_cinema_to" value="<?php echo esc_attr( $v['pz_cinema_to'] ); ?>">
                <p class="description">Opciono. Ako je prazno, film se prikazuje <?php echo (int) PZFILM_PREM_DEFAULT_DAYS; ?> dana posle datuma „od“.</p></td>
        </tr>
        <tr>
            <th><label for="pz_cinema_distributor">Distributer</label></th>
            <td><input type="text" id="pz_cinema_distributor" name="pz_cinema_distributor" class="regular-text" value="<?php echo esc_attr( $v['pz_cinema_distributor'] ); ?>"></td>
        </tr>
        <tr>
            <th><label for="pz_cinema_distributor_url">Link distributera</label></th>
            <td><input type="url" id="pz_cinema_distributor_url" name="pz_cinema_distributor_url" class="large-text" value="<?php echo esc_attr( $v['pz_cinema_distributor_url'] ); ?>" placeholder="https://">
                <p class="description">Opciono. Naziv i logo distributera na kartici vode na ovaj link (otvara se u novom prozoru).</p></td>
        </tr>
        <tr>
            <th>Logo distributera</th>
            <td class="pzfilm-cinema-logo">
                <?php $logo_id = absint( $v['pz_cinema_distributor_logo'] ); ?>
                <input type="hidden" id="pz_cinema_distributor_logo" name="pz_cinema_distributor_logo" value="<?php echo $logo_id ? (int) $logo_id : ''; ?>">
                <span class="pzfilm-cinema-logo-preview" style="display:inline-flex;align-items:center;justify-content:center;min-width:120px;height:64px;padding:6px 10px;margin-right:10px;vertical-align:middle;background:#F4EBDD;border:1px solid #dcdcde;border-radius:6px">
                    <?php echo $logo_id ? wp_get_attachment_image( $logo_id, 'medium', false, array( 'style' => 'max-height:52px;width:auto;max-width:160px' ) ) : '<em style="color:#8c8f94">nema loga</em>'; ?>
                </span>
                <button type="button" class="button pzfilm-cinema-logo-pick">Izaberi logo</button>
                <button type="button" class="button-link pzfilm-cinema-logo-clear" style="margin-left:8px;color:#b32d2e<?php echo $logo_id ? '' : ';display:none'; ?>">Ukloni</button>
                <p class="description">Opciono. PNG ili SVG sa providnom pozadinom, vodoravni logo. Na kartici stoji na svetloj (krem) podlozi, visina oko 40 px. Ako je prazno, a distributer je isti kao partner sekcije, koristi se logo partnera.</p>
            </td>
        </tr>
        <tr>
            <th><label for="pz_cinema_link">Link ka tekstu</label></th>
            <td><input type="url" id="pz_cinema_link" name="pz_cinema_link" class="large-text" value="<?php echo esc_attr( $v['pz_cinema_link'] ); ?>" placeholder="npr. link ka našem blog postu o filmu">
                <p class="description">Opciono. Ako je prazno, link vodi na stranicu filma.</p></td>
        </tr>
        <tr>
            <th><label for="pz_cinema_blurb">Kratak opis</label></th>
            <td><textarea id="pz_cinema_blurb" name="pz_cinema_blurb" class="large-text" rows="3" maxlength="<?php echo (int) PZFILM_PREM_BLURB_MAX; ?>"><?php echo esc_textarea( $v['pz_cinema_blurb'] ); ?></textarea>
                <p class="description">Do <?php echo (int) PZFILM_PREM_BLURB_MAX; ?> znakova, za istaknutu karticu (kad je na naslovnoj samo jedan film). Ako je prazno, uzima se skraćeni opis filma.</p></td>
        </tr>
    </table>
    <?php if ( $state ) : ?>
        <p><strong>Danas na naslovnoj:</strong> <?php echo esc_html( $state ); ?></p>
    <?php endif;
    $tz    = new DateTimeZone( PZFILM_PREM_TZ );
    $next  = wp_next_scheduled( PZFILM_PREM_CRON_HOOK );
    $last  = get_option( 'pzfilm_premieres_last_purge' );
    ?>
    <p class="description">Keš naslovne (WP-Cron <code><?php echo esc_html( PZFILM_PREM_CRON_HOOK ); ?></code>):
        sledeće čišćenje <?php echo $next ? esc_html( wp_date( 'd.m.Y. H:i', $next, $tz ) ) : '<strong style="color:#b32d2e">nije zakazano</strong>'; ?>;
        poslednje <?php echo ! empty( $last['time'] ) ? esc_html( wp_date( 'd.m.Y. H:i', (int) $last['time'], $tz ) . ' (' . ( $last['done'] ? implode( ', ', $last['done'] ) : 'nema WP Rocket ni LiteSpeed' ) . ')' ) : '–'; ?>.</p>
    <?php
}

/** Tekst za admin ("Stiže 25. nov.", "Sada u bioskopima", "Ne prikazuje se"). */
function pzfilm_premiere_state_for( $post_id ) {
    $item = pzfilm_premiere_item( $post_id, pzfilm_premiere_today() );
    if ( null === $item ) {
        return '' === (string) get_post_meta( $post_id, 'pz_cinema_from', true ) ? '' : 'ne prikazuje se (prošao je datum „do“)';
    }
    return $item['upcoming'] ? $item['badge'] : 'Sada u bioskopima (do ' . pzfilm_sr_date( $item['to'] ) . ')';
}

// v4.14: izbor loga distributera iz biblioteke medija (samo na ekranu za izmenu filma).
add_action(
    'admin_enqueue_scripts',
    static function ( $hook ) {
        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'movie' !== get_current_screen()->post_type ) {
            return;
        }
        wp_enqueue_media();
        wp_add_inline_script(
            'media-editor',
            <<<'JS'
jQuery(function ($) {
  var $cell = $('.pzfilm-cinema-logo');
  if (!$cell.length) { return; }
  var $input = $cell.find('#pz_cinema_distributor_logo'), $prev = $cell.find('.pzfilm-cinema-logo-preview'),
      $clear = $cell.find('.pzfilm-cinema-logo-clear'), frame;
  $cell.on('click', '.pzfilm-cinema-logo-pick', function (e) {
    e.preventDefault();
    if (!frame) {
      frame = wp.media({ title: 'Logo distributera', library: { type: 'image' }, button: { text: 'Koristi ovaj logo' }, multiple: false });
      frame.on('select', function () {
        var a = frame.state().get('selection').first().toJSON();
        var url = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
        $input.val(a.id);
        $prev.empty().append($('<img>', { src: url, alt: '', style: 'max-height:52px;width:auto;max-width:160px' }));
        $clear.show();
      });
    }
    frame.open();
  });
  $cell.on('click', '.pzfilm-cinema-logo-clear', function (e) {
    e.preventDefault();
    $input.val('');
    $prev.html('<em style="color:#8c8f94">nema loga</em>');
    $clear.hide();
  });
});
JS
        );
    }
);

add_action(
    'save_post_movie',
    static function ( $post_id ) {
        if ( ! isset( $_POST['pzfilm_cinema_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pzfilm_cinema_nonce'] ) ), 'pzfilm_cinema' ) ) {
            return;
        }
        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        foreach ( pzfilm_premiere_fields() as $key => $type ) {
            $val = pzfilm_premiere_sanitize( wp_unslash( $_POST[ $key ] ?? '' ), $type );
            if ( '' === $val ) {
                delete_post_meta( $post_id, $key );
            } else {
                update_post_meta( $post_id, $key, $val );
            }
        }
    }
);

/* -------------------------------------------------------------------------
 * Keš naslovne: čisti se kad se promeni neko od ovih polja (admin ili REST), kad se sačuva film sa
 * popunjenim datumom, i svakog dana u 00:05 (natpisi "Stiže" → "Sada u bioskopima", nestanak posle "do").
 * ---------------------------------------------------------------------- */

$pzfilm_prem_meta_changed = static function ( $meta_id, $object_id, $meta_key ) {
    if ( array_key_exists( (string) $meta_key, pzfilm_premiere_fields() ) && 'movie' === get_post_type( $object_id ) ) {
        pzfilm_premieres_flag_purge();
    }
};
add_action( 'added_post_meta', $pzfilm_prem_meta_changed, 10, 3 );
add_action( 'updated_post_meta', $pzfilm_prem_meta_changed, 10, 3 );
add_action( 'deleted_post_meta', static function ( $meta_ids, $object_id, $meta_key ) use ( $pzfilm_prem_meta_changed ) {
    $pzfilm_prem_meta_changed( 0, $object_id, $meta_key );
}, 10, 3 );

// Sačuvan film sa popunjenim datumom (naslov, poster, opis... se vide u sekciji).
add_action(
    'save_post_movie',
    static function ( $post_id ) {
        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
            return;
        }
        if ( '' !== (string) get_post_meta( $post_id, 'pz_cinema_from', true ) ) {
            pzfilm_premieres_flag_purge();
            delete_transient( 'pzfilm_prem_cast_' . (int) $post_id );
        }
    },
    20
);

function pzfilm_premieres_flag_purge() {
    static $hooked = false;
    if ( $hooked ) {
        return;
    }
    $hooked = true;
    add_action( 'shutdown', 'pzfilm_premieres_purge_home', 1 );
}

/** Čisti keš naslovne u WP Rocket-u i LiteSpeed-u (šta je instalirano). Vraća spisak urađenog. */
function pzfilm_premieres_purge_home() {
    $done = array();
    $home = home_url( '/' );

    if ( function_exists( 'rocket_clean_home' ) ) {
        rocket_clean_home();
        $done[] = 'wp-rocket';
    }
    if ( defined( 'LSCWP_V' ) || has_action( 'litespeed_purge_url' ) ) {
        do_action( 'litespeed_purge_url', $home );
        $front = (int) get_option( 'page_on_front' );
        if ( $front ) {
            do_action( 'litespeed_purge_post', $front );
        }
        $done[] = 'litespeed';
    }
    update_option( 'pzfilm_premieres_last_purge', array( 'time' => time(), 'done' => $done ), false );
    return $done;
}

/* -------------------------------------------------------------------------
 * WP-Cron: svakog dana u 00:05 po beogradskom vremenu.
 * Ponavljanje "daily" je 24 h, pa se posle promene letnjeg/zimskog vremena termin sam vraća na 00:05.
 * ---------------------------------------------------------------------- */

/** Sledeći trenutak 00:05 u Beogradu (Unix timestamp). */
function pzfilm_premieres_next_run( $now = null ) {
    $tz  = new DateTimeZone( PZFILM_PREM_TZ );
    $now = ( new DateTimeImmutable( '@' . ( $now ?? time() ) ) )->setTimezone( $tz );
    $run = $now->setTime( 0, 5, 0 );
    if ( $run <= $now ) {
        $run = $run->modify( '+1 day' )->setTime( 0, 5, 0 );
    }
    return $run->getTimestamp();
}

add_action(
    'init',
    static function () {
        if ( ! wp_next_scheduled( PZFILM_PREM_CRON_HOOK ) ) {
            wp_schedule_event( pzfilm_premieres_next_run(), 'daily', PZFILM_PREM_CRON_HOOK );
        }
    }
);

add_action(
    PZFILM_PREM_CRON_HOOK,
    static function () {
        pzfilm_premieres_purge_home();
        // Ispravka termina posle promene sata (DST): sledeće pokretanje tačno u 00:05.
        $next   = wp_next_scheduled( PZFILM_PREM_CRON_HOOK );
        $wanted = pzfilm_premieres_next_run();
        if ( $next && abs( $next - $wanted ) > 120 ) {
            wp_clear_scheduled_hook( PZFILM_PREM_CRON_HOOK );
            wp_schedule_event( $wanted, 'daily', PZFILM_PREM_CRON_HOOK );
        }
    }
);

add_action(
    'switch_theme',
    static function () {
        wp_clear_scheduled_hook( PZFILM_PREM_CRON_HOOK );
    }
);

/* -------------------------------------------------------------------------
 * Partner sekcije (Customizer): naziv, logo, URL. Prazan naziv = red "U saradnji sa …" se ne prikazuje.
 * ---------------------------------------------------------------------- */

add_action(
    'customize_register',
    static function ( $wp_customize ) {
        $wp_customize->add_section(
            'pzfilm_premieres',
            array(
                'title'       => 'Filmske premijere – partner',
                'description' => 'Partner sekcije „Filmske premijere“ na naslovnoj. Kada je naziv prazan, red „U saradnji sa …“ se ne prikazuje. Logo distributera na istaknutoj kartici se prikazuje samo kad je distributer filma isti kao partner.',
                'priority'    => 160,
            )
        );
        $wp_customize->add_setting( 'pz_prem_partner_name', array( 'type' => 'theme_mod', 'sanitize_callback' => 'sanitize_text_field', 'default' => '' ) );
        $wp_customize->add_control( 'pz_prem_partner_name', array( 'section' => 'pzfilm_premieres', 'label' => 'Naziv partnera', 'type' => 'text' ) );
        $wp_customize->add_setting( 'pz_prem_partner_logo', array( 'type' => 'theme_mod', 'sanitize_callback' => 'absint', 'default' => 0 ) );
        $wp_customize->add_control(
            new WP_Customize_Media_Control(
                $wp_customize,
                'pz_prem_partner_logo',
                array( 'section' => 'pzfilm_premieres', 'label' => 'Logo partnera', 'mime_type' => 'image' )
            )
        );
        $wp_customize->add_setting( 'pz_prem_partner_url', array( 'type' => 'theme_mod', 'sanitize_callback' => 'esc_url_raw', 'default' => '' ) );
        $wp_customize->add_control( 'pz_prem_partner_url', array( 'section' => 'pzfilm_premieres', 'label' => 'URL partnera', 'type' => 'url' ) );
    }
);

// Izmena partnera menja naslovnu.
add_action( 'customize_save_after', static function () { pzfilm_premieres_flag_purge(); } );

/** Partner ili null. ['name','url','logo_id'] */
function pzfilm_premiere_partner() {
    $name = trim( (string) get_theme_mod( 'pz_prem_partner_name', '' ) );
    if ( '' === $name ) {
        return null;
    }
    return array(
        'name'    => $name,
        'url'     => (string) get_theme_mod( 'pz_prem_partner_url', '' ),
        'logo_id' => absint( get_theme_mod( 'pz_prem_partner_logo', 0 ) ),
    );
}

/** <img> loga partnera (ili ''), visina $h px. */
function pzfilm_premiere_partner_logo( $partner, $h = 32 ) {
    if ( ! $partner || ! $partner['logo_id'] ) {
        return '';
    }
    $src = wp_get_attachment_image_src( $partner['logo_id'], 'medium' );
    if ( ! $src ) {
        return '';
    }
    $w = $src[2] ? (int) round( $h * $src[1] / $src[2] ) : $h;
    return wp_get_attachment_image(
        $partner['logo_id'],
        'medium',
        false,
        array(
            'class'    => 'pzprem-logo',
            'width'    => $w,
            'height'   => $h,
            'alt'      => $partner['name'],
            'loading'  => 'lazy',
            'decoding' => 'async',
            'sizes'    => $w . 'px',
        )
    );
}

function pzfilm_premiere_same_name( $a, $b ) {
    $n = static fn( $s ) => mb_strtolower( trim( preg_replace( '/\s+/u', ' ', (string) $s ) ) );
    return '' !== $n( $a ) && $n( $a ) === $n( $b );
}

/* -------------------------------------------------------------------------
 * Logika prikaza
 * ---------------------------------------------------------------------- */

/** Današnji datum u Beogradu (Y-m-d). Filter `pzfilm_premiere_today` služi samo testovima. */
function pzfilm_premiere_today() {
    $today = ( new DateTimeImmutable( 'now', new DateTimeZone( PZFILM_PREM_TZ ) ) )->format( 'Y-m-d' );
    $test  = (string) apply_filters( 'pzfilm_premiere_today', $today );
    return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $test ) ? $test : $today;
}

/** "2026-11-25" => "25. nov." (maj, jun i jul bez tačke jer su puni nazivi). */
function pzfilm_premiere_short_date( $ymd ) {
    if ( ! preg_match( '/^\d{4}-(\d{2})-(\d{2})$/', (string) $ymd, $m ) ) {
        return '';
    }
    $short = array( 1 => 'jan.', 'feb.', 'mar.', 'apr.', 'maj', 'jun', 'jul', 'avg.', 'sep.', 'okt.', 'nov.', 'dec.' );
    return (int) $m[2] . '. ' . $short[ (int) $m[1] ];
}

/** "2026-11-25" => "25. novembra" (bez godine). */
function pzfilm_premiere_long_date( $ymd ) {
    if ( ! preg_match( '/^\d{4}-(\d{2})-(\d{2})$/', (string) $ymd, $m ) ) {
        return '';
    }
    return (int) $m[2] . '. ' . pzfilm_sr_month( (int) $m[1] );
}

/** Žanr filma kao imenica u jednini ("Komedija", "Akcioni film") + slug. */
function pzfilm_premiere_genre( $post_id ) {
    $labels = array(
        'akcioni'           => 'Akcioni film',
        'avanturisticki'    => 'Avanturistički film',
        'crtani'            => 'Crtani film',
        'dokumentarni'      => 'Dokumentarni film',
        'drama'             => 'Drama',
        'fantastika'        => 'Fantastika',
        'horor'             => 'Horor',
        'istorijski'        => 'Istorijski film',
        'komedija'          => 'Komedija',
        'krimi'             => 'Krimi film',
        'ljubavni'          => 'Ljubavni film',
        'misterija'         => 'Misterija',
        'muzicki'           => 'Muzički film',
        'naucna-fantastika' => 'Naučna fantastika',
        'porodicni'         => 'Porodični film',
        'ratni'             => 'Ratni film',
        'triler'            => 'Triler',
        'vestern'           => 'Vestern',
    );
    foreach ( (array) pzfilm_movie_genre_terms( $post_id ) as $c ) { // v4.15: glavni žanr prvi
        if ( 0 === (int) $c->parent && isset( $labels[ $c->slug ] ) ) {
            return $labels[ $c->slug ];
        }
    }
    $g = trim( pzfilm_fix_digraphs( (string) get_post_meta( $post_id, 'genres', true ) ) );
    $slug = sanitize_title( remove_accents( $g ) );
    if ( isset( $labels[ $slug ] ) ) {
        return $labels[ $slug ];
    }
    return '' === $g ? 'Film' : $g;
}

/** Natpis i tip dugmeta za link kartice. */
function pzfilm_premiere_link( $post_id ) {
    $custom = (string) get_post_meta( $post_id, 'pz_cinema_link', true );
    $movie  = get_permalink( $post_id );
    if ( '' === $custom || untrailingslashit( $custom ) === untrailingslashit( $movie ) ) {
        return array( 'url' => $movie, 'label' => 'O filmu' );
    }
    $target = url_to_postid( $custom );
    if ( $target && 'movie' === get_post_type( $target ) ) {
        return array( 'url' => $custom, 'label' => 'O filmu' );
    }
    if ( $target && 'post' === get_post_type( $target ) && has_category( 'recenzije', $target ) ) {
        return array( 'url' => $custom, 'label' => 'Pročitaj recenziju' );
    }
    return array( 'url' => $custom, 'label' => 'Pročitaj više' );
}

/**
 * Jedan film za sekciju ili null (bez datuma "od", prošao datum "do", nije objavljen).
 */
function pzfilm_premiere_item( $post_id, $today ) {
    $from = (string) get_post_meta( $post_id, 'pz_cinema_from', true );
    if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) || 'publish' !== get_post_status( $post_id ) ) {
        return null;
    }
    $to = (string) get_post_meta( $post_id, 'pz_cinema_to', true );
    if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ) {
        $to = ( new DateTimeImmutable( $from, new DateTimeZone( PZFILM_PREM_TZ ) ) )->modify( '+' . PZFILM_PREM_DEFAULT_DAYS . ' days' )->format( 'Y-m-d' );
    }
    if ( $to < $today ) {
        return null;
    }
    $upcoming = $today < $from;
    $link     = pzfilm_premiere_link( $post_id );
    return array(
        'id'          => (int) $post_id,
        'title'       => pzfilm_plain_title( $post_id ),
        'from'        => $from,
        'to'          => $to,
        'upcoming'    => $upcoming,
        'badge'       => $upcoming ? 'Stiže ' . pzfilm_premiere_short_date( $from ) : 'Sada u bioskopima',
        'badge_long'  => $upcoming ? 'U bioskopima od ' . pzfilm_premiere_long_date( $from ) : 'Sada u bioskopima',
        'genre'       => pzfilm_premiere_genre( $post_id ),
        'distributor' => (string) get_post_meta( $post_id, 'pz_cinema_distributor', true ),
        'distributor_url'  => (string) get_post_meta( $post_id, 'pz_cinema_distributor_url', true ),
        'distributor_logo' => absint( get_post_meta( $post_id, 'pz_cinema_distributor_logo', true ) ),
        'today'       => $today,
        'days_left'   => $upcoming ? (int) ( new DateTimeImmutable( $today ) )->diff( new DateTimeImmutable( $from ) )->days : 0,
        'url'         => $link['url'],
        'movie_url'   => get_permalink( $post_id ), // v4.14: poster i naslov istaknute kartice uvek vode na stranicu filma
        'label'       => $link['label'],
        'poster'      => ltrim( (string) get_post_meta( $post_id, 'poster_path', true ), '/' ),
        'featured'    => false,
    );
}

/**
 * Filmovi za sekciju: datum "do" danas ili kasnije, najviše 5. Prvo oni koji tek stižu (od najranijeg
 * datuma), pa oni koji su već u bioskopima (od najnovijeg). Prvi koji tek stiže dobija 'featured' (okvir).
 */
function pzfilm_premieres( $today = null ) {
    $today = $today ?? pzfilm_premiere_today();
    $ids   = get_posts(
        array(
            'post_type'              => 'movie',
            'post_status'            => 'publish',
            'posts_per_page'         => 100,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'suppress_filters'       => false,
            'update_post_term_cache' => true,
            'meta_query'             => array(
                array( 'key' => 'pz_cinema_from', 'value' => '', 'compare' => '!=' ),
            ),
        )
    );
    $upcoming = array();
    $now      = array();
    foreach ( $ids as $id ) {
        $item = pzfilm_premiere_item( $id, $today );
        if ( ! $item ) {
            continue;
        }
        if ( $item['upcoming'] ) {
            $upcoming[] = $item;
        } else {
            $now[] = $item;
        }
    }
    usort( $upcoming, static fn( $a, $b ) => strcmp( $a['from'], $b['from'] ) ?: strcmp( $a['title'], $b['title'] ) );
    usort( $now, static fn( $a, $b ) => strcmp( $b['from'], $a['from'] ) ?: strcmp( $a['title'], $b['title'] ) );
    $list = array_slice( array_merge( $upcoming, $now ), 0, PZFILM_PREM_MAX );
    if ( $list && $list[0]['upcoming'] ) {
        $list[0]['featured'] = true;
    }
    return $list;
}

/** Atributi postera (TMDb: samo JPG, bez WebP). */
function pzfilm_premiere_poster_attrs( $poster, $sizes ) {
    if ( '' === $poster ) {
        return array( 'src' => \Roots\asset( 'images/blog/default-blog.webp' )->uri(), 'srcset' => '' );
    }
    $base = 'https://image.tmdb.org/t/p/';
    return array(
        'src'    => $base . 'w342/' . $poster,
        'srcset' => $base . 'w185/' . $poster . ' 185w, ' . $base . 'w342/' . $poster . ' 342w, ' . $base . 'w500/' . $poster . ' 500w',
        'sizes'  => $sizes,
    );
}

/* -------------------------------------------------------------------------
 * Istaknuta kartica: "Komedija sa Robertom de Nirom, Benom Stilerom i Arijanom Grande"
 * ---------------------------------------------------------------------- */

/**
 * Instrumental imena ("Ben Stiler" → "Benom Stilerom", "Arijana Grande" → "Arijanom Grande").
 * Pol: 1 = žensko, 2 = muško (TMDb), 0 = nepoznat (ime na -a se uzima kao žensko).
 * Muška imena: svaka reč se menja (osim čestica de, van, fon, di, da, la, le, del, dela, d', mek);
 * ženska: menjaju se samo reči na -a (prezimena na drugi glas ostaju: "Grande", "Blanšet").
 */
function pzfilm_sr_instrumental( $name, $gender = 0 ) {
    $words = preg_split( '/\s+/u', trim( (string) $name ) );
    if ( ! $words || '' === $words[0] ) {
        return (string) $name;
    }
    if ( 0 === (int) $gender ) {
        $gender = preg_match( '/a$/u', $words[0] ) ? 1 : 2;
    }
    $particles = array( 'de', 'van', 'von', 'fon', 'di', 'da', 'la', 'le', 'del', 'dela', 'der', 'den', 'mek', 'el', 'al', 'bin', 'ibn' );
    $out = array();
    $last = count( $words ) - 1;
    foreach ( $words as $i => $w ) {
        if ( ( $i < $last && in_array( mb_strtolower( $w ), $particles, true ) ) || ! preg_match( '/\p{L}$/u', $w ) || mb_strlen( $w ) < 2 ) {
            $out[] = $w;
            continue;
        }
        // Reči sa crticom ("Keri-En"): menja se poslednji deo.
        $parts = explode( '-', $w );
        $p     = array_pop( $parts );
        $lower = mb_strtolower( $p );
        if ( 1 === (int) $gender ) {
            $p = preg_match( '/a$/u', $lower ) ? mb_substr( $p, 0, -1 ) . 'om' : $p;
        } elseif ( preg_match( '/a$/u', $lower ) ) {
            $p = mb_substr( $p, 0, -1 ) . 'om';           // Luka → Lukom
        } elseif ( preg_match( '/o$/u', $lower ) ) {
            $p = mb_substr( $p, 0, -1 ) . 'om';           // Niro → Nirom
        } elseif ( preg_match( '/[ie]$/u', $lower ) ) {
            $p = $p . 'jem';                               // Kluni → Klunijem
        } elseif ( preg_match( '/(lj|nj|[čćšžđjc])$/u', $lower ) ) {
            $p = $p . 'em';                                // Džordž → Džordžem
        } elseif ( preg_match( '/[\p{L}]$/u', $lower ) ) {
            $p = $p . 'om';                                // Stiler → Stilerom
        }
        $parts[] = $p;
        $out[]   = implode( '-', $parts );
    }
    return implode( ' ', $out );
}

/**
 * Do tri glavna glumca: [['name' => srpsko ime ako postoji (pz_name_sr), 'gender' => 0|1|2], …].
 * Izvor: TMDb credits (redosled i pol; poziv je keširan), rezerva meta `cast`. Keš 7 dana po filmu.
 */
function pzfilm_premiere_cast( $post_id ) {
    $key    = 'pzfilm_prem_cast_' . (int) $post_id;
    $cached = get_transient( $key );
    if ( is_array( $cached ) ) {
        return $cached;
    }
    $out  = array();
    $tmdb = absint( get_post_meta( $post_id, 'movie_id', true ) );
    if ( $tmdb && function_exists( 'pzfilm_tmdb_get' ) ) {
        $credits = pzfilm_tmdb_get( '/movie/' . $tmdb . '/credits', array(), WEEK_IN_SECONDS );
        if ( ! is_wp_error( $credits ) && ! empty( $credits['cast'] ) ) {
            $cast = (array) $credits['cast'];
            usort( $cast, static fn( $a, $b ) => (int) ( $a['order'] ?? 99 ) <=> (int) ( $b['order'] ?? 99 ) );
            foreach ( array_slice( $cast, 0, 3 ) as $c ) {
                $out[] = array( 'name' => pzfilm_premiere_person_name( (int) ( $c['id'] ?? 0 ), (string) ( $c['name'] ?? '' ) ), 'gender' => (int) ( $c['gender'] ?? 0 ) );
            }
        }
    }
    if ( ! $out ) {
        foreach ( array_slice( array_filter( (array) get_post_meta( $post_id, 'cast', true ) ), 0, 3 ) as $n ) {
            $out[] = array( 'name' => (string) $n, 'gender' => 0 );
        }
    }
    $out = array_values( array_filter( $out, static fn( $c ) => '' !== trim( $c['name'] ) ) );
    set_transient( $key, $out, $out ? WEEK_IN_SECONDS : HOUR_IN_SECONDS );
    return $out;
}

/** Srpsko ime glumca sa sajta (pz_name_sr), ako postoji; inače ime sa TMDb-a. */
function pzfilm_premiere_person_name( $tmdb_person_id, $fallback ) {
    if ( $tmdb_person_id ) {
        $pid = get_posts(
            array(
                'post_type'   => 'pz_person',
                'post_status' => 'publish',
                'numberposts' => 1,
                'fields'      => 'ids',
                'meta_key'    => 'tmdb_person_id',
                'meta_value'  => (string) $tmdb_person_id,
            )
        );
        if ( $pid ) {
            $sr = trim( (string) get_post_meta( $pid[0], 'pz_name_sr', true ) );
            if ( '' !== $sr ) {
                return $sr;
            }
        }
    }
    return $fallback;
}

/** "Komedija sa Robertom de Nirom, Benom Stilerom i Arijanom Grande" (ili samo žanr). */
function pzfilm_premiere_cast_line( $item ) {
    $names = array_map( static fn( $c ) => pzfilm_sr_instrumental( $c['name'], $c['gender'] ), pzfilm_premiere_cast( $item['id'] ) );
    if ( ! $names ) {
        return $item['genre'];
    }
    $last = array_pop( $names );
    return $item['genre'] . ' sa ' . ( $names ? implode( ', ', $names ) . ' i ' : '' ) . $last;
}

/** Kratak opis: polje pz_cinema_blurb ili skraćeni opis filma (do 220 znakova, na celu reč). */
function pzfilm_premiere_blurb( $post_id ) {
    $b = trim( (string) get_post_meta( $post_id, 'pz_cinema_blurb', true ) );
    if ( '' !== $b ) {
        return $b;
    }
    $post = get_post( $post_id );
    $text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( (string) ( $post->post_excerpt ?: $post->post_content ) ) ) ) );
    if ( mb_strlen( $text ) <= PZFILM_PREM_BLURB_MAX ) {
        return $text;
    }
    $cut = mb_substr( $text, 0, PZFILM_PREM_BLURB_MAX - 1 );
    $sp  = mb_strrpos( $cut, ' ' );
    return rtrim( $sp ? mb_substr( $cut, 0, $sp ) : $cut, ' ,;.-–' ) . '…';
}

/** Trejler na stranici filma ili ''. Dugme samo za pravi trejler (ne za drugi video). */
function pzfilm_premiere_trailer_url( $post_id ) {
    $v = function_exists( 'pzfilm_movie_video' ) ? pzfilm_movie_video( $post_id ) : null;
    return ( $v && $v['is_trailer'] ) ? get_permalink( $post_id ) . '#trejler' : '';
}

/* -------------------------------------------------------------------------
 * v4.14: istaknuta kartica kao "premijerna ulaznica" (pozadina filma, odsečak sa datumom i distributerom).
 * ---------------------------------------------------------------------- */

/** "dan" / "dana" (1, 21, 31 → dan; ostalo dana; 11 → dana). */
function pzfilm_sr_days_word( $n ) {
    $n = abs( (int) $n );
    return ( 1 === $n % 10 && 11 !== $n % 100 ) ? 'dan' : 'dana';
}

/**
 * Podaci za odsečak ulaznice:
 * ['day' => '25', 'month' => 'NOV', 'weekday' => 'sreda', 'kicker' => 'Premijera', 'count' => 'još 4 dana', 'datetime' => '2026-11-25'].
 * Na dan premijere: "Premijera", datum "od", count "danas". Posle toga: "U bioskopima do", datum "do", count "od 25. nov.".
 * Natpis se menja svakog dana; keš naslovne čisti WP-Cron u 00:05.
 */
function pzfilm_premiere_ticket( $item ) {
    $months = array( 1 => 'JAN', 'FEB', 'MAR', 'APR', 'MAJ', 'JUN', 'JUL', 'AVG', 'SEP', 'OKT', 'NOV', 'DEC' );
    $days   = array( 'nedelja', 'ponedeljak', 'utorak', 'sreda', 'četvrtak', 'petak', 'subota' );
    $today  = $item['today'] ?? pzfilm_premiere_today();
    $first  = ! $item['upcoming'] && $item['from'] === $today;
    $ymd    = ( $item['upcoming'] || $first ) ? $item['from'] : $item['to'];
    $d      = new DateTimeImmutable( $ymd, new DateTimeZone( PZFILM_PREM_TZ ) );
    if ( $item['upcoming'] ) {
        $n      = (int) $item['days_left'];
        $kicker = 'Premijera';
        $count  = 1 === $n ? 'sutra' : 'još ' . $n . ' ' . pzfilm_sr_days_word( $n );
    } elseif ( $first ) {
        $kicker = 'Premijera';
        $count  = 'danas';
    } else {
        $kicker = 'U bioskopima do';
        $count  = 'od ' . pzfilm_premiere_short_date( $item['from'] );
    }
    return array(
        'day'      => $d->format( 'j' ),
        'month'    => $months[ (int) $d->format( 'n' ) ],
        'weekday'  => $days[ (int) $d->format( 'w' ) ],
        'kicker'   => $kicker,
        'count'    => $count,
        'datetime' => $ymd,
    );
}

/**
 * Distributer za karticu: ['name', 'url', 'logo' => <img> ili '']. Polja filma imaju prednost;
 * ako ih nema, a distributer je isti kao partner sekcije, uzimaju se logo i URL partnera. null = nema distributera.
 */
function pzfilm_premiere_distributor( $item, $partner, $h = 40 ) {
    if ( '' === $item['distributor'] && ! $item['distributor_logo'] ) {
        return null;
    }
    $same = $partner && pzfilm_premiere_same_name( $item['distributor'], $partner['name'] );
    $url  = '' !== $item['distributor_url'] ? $item['distributor_url'] : ( $same ? $partner['url'] : '' );
    // Logo i naziv se prikazuju zajedno; kad naziv postoji, alt loga je prazan (da se ime ne čita dva puta).
    $alt     = '' !== $item['distributor'] ? '' : 'Distributer';
    $logo_id = $item['distributor_logo'] ? $item['distributor_logo'] : ( $same ? $partner['logo_id'] : 0 );
    $logo    = $logo_id ? pzfilm_premiere_partner_logo( array( 'name' => $alt, 'logo_id' => $logo_id ), $h ) : '';
    if ( '' === $alt && '' !== $logo ) {
        $logo = preg_replace( '/\salt="[^"]*"/', ' alt=""', $logo, 1 ); // filter na sajtu prazan alt menja naslovom stranice
    }
    return array( 'name' => $item['distributor'], 'url' => $url, 'logo' => $logo );
}

/** Pozadina filma (TMDb backdrop) za karticu: ['src','srcset'] ili null. */
function pzfilm_premiere_backdrop_attrs( $post_id ) {
    $b = ltrim( (string) get_post_meta( $post_id, 'backdrop_path', true ), '/' );
    if ( '' === $b ) {
        return null;
    }
    $base = 'https://image.tmdb.org/t/p/';
    return array(
        'src'    => $base . 'w780/' . $b,
        'srcset' => $base . 'w780/' . $b . ' 780w, ' . $base . 'w1280/' . $b . ' 1280w',
    );
}
