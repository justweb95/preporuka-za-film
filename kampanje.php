<?php
/**
 * v4.14 (kampanja Viasat Kino, decembar 2026): plaćeni sadržaj na sajtu. Bez prekidača: sve se uključuje
 * i isključuje po datumima iz podešavanja (Europe/Belgrade, isti "danas" kao Filmske premijere).
 *
 *  A. TV red u sekciji "Filmske premijere" (naslovna)
 *     - Polja na filmu (meta box "TV premijera", REST kao pz_cinema_*):
 *       pz_tv_channel, pz_tv_airings (JSON [{"start":"2026-12-25T21:00:00+01:00","pz_tv_premiere":true}, …]),
 *       pz_tv_link, pz_tv_blurb (220), pz_tv_sponsored ("1" ili prazno), pz_tv_title (v4.14.6, naziv na kanalu).
 *     - v4.14.6: linkovi klijenta po mestima (pz_tv_row_link_home, pz_tv_row_link_watch, pz_gs_link_banner) idu u HTML
 *       tačno kako su upisani, bez našeg UTM-a.
 *     - Podešavanje: Izgled → Prilagodi → "Filmske premijere – TV red" (theme_mod pz_tv_row_*).
 *     - Logika: pzfilm_tv_row() / pzfilm_tv_item(); partial pages/home/home-premijere-tv.blade.php.
 *     - Uvoz termina: Alati → PZ SEO alati → "Uvoz TV termina" i `wp pz import-tv` (pzfilm_tv_import()).
 *  B. Sponzor žanra (kartica 226×338 među filmovima na kategoriji)
 *     - Podešavanje: Izgled → Prilagodi → "Sponzor žanra" (theme_mod pz_gs_*).
 *     - Logika: pzfilm_genre_sponsor( $term ); partial placements/zanr-sponzor.blade.php (category-list.blade.php).
 *  C. Sponzorisani tekst (post)
 *     - Meta box "Sponzorisano": pz_sponsored, pz_sponsor_with ("u saradnji sa Viasat Kinom"), pz_sponsor_domain.
 *     - Oznaka ispod potpisa autora (pzfilm_sponsored_label()), rel="sponsored noopener" za linkove ka domenu sponzora.
 *  Keš: Public Post Preview (?_ppp=) se ne kešira; granični dani kampanje i izmena podešavanja čiste keš.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

const PZFILM_TV_MAX        = 5;
const PZFILM_TV_BLURB_MAX  = 220;
const PZFILM_TV_NIGHT_HOUR = 6; // termin pre 06:00 je "noć" prethodnog dana (25.12. u 02:45 = noć 24/25.12.)

/* =========================================================================
 * A. TV red: polja na filmu
 * ====================================================================== */

/** Ključevi polja => tip (za sanitizaciju). */
function pzfilm_tv_fields() {
    return array(
        'pz_tv_channel'   => 'text',
        'pz_tv_title'     => 'text', // v4.14.6: naziv filma na kanalu (TV red), prazno = naslov stranice filma
        'pz_tv_airings'   => 'airings',
        'pz_tv_link'      => 'url',
        'pz_tv_blurb'     => 'blurb',
        'pz_tv_sponsored' => 'bool',
    );
}

function pzfilm_tv_tz() {
    return new DateTimeZone( PZFILM_PREM_TZ );
}

/**
 * Jedan termin u DateTimeImmutable (Beograd) ili null. Prima "2026-12-25 21:00", "2026-12-25T21:00",
 * "2026-12-25T21:00:00+01:00" (ISO sa pomakom se prebacuje u beogradsko vreme).
 */
function pzfilm_tv_parse_time( $value ) {
    $value = trim( (string) $value );
    if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})[T ](\d{1,2}):(\d{2})(?::\d{2})?(Z|[+-]\d{2}:?\d{2})?$/', $value, $m ) ) {
        return null;
    }
    if ( ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || (int) $m[4] > 23 || (int) $m[5] > 59 ) {
        return null;
    }
    try {
        $dt = empty( $m[6] )
            ? new DateTimeImmutable( sprintf( '%s-%s-%s %02d:%s:00', $m[1], $m[2], $m[3], (int) $m[4], $m[5] ), pzfilm_tv_tz() )
            : new DateTimeImmutable( $value );
    } catch ( Exception $e ) {
        return null;
    }
    return $dt->setTimezone( pzfilm_tv_tz() );
}

/**
 * Lista termina u čist niz [['start' => ISO sa pomakom, 'pz_tv_premiere' => bool], …], po vremenu, bez duplikata.
 * Prima JSON string, niz stringova ili niz objekata (start|datum, pz_tv_premiere|premijera).
 */
function pzfilm_tv_normalize_airings( $value ) {
    if ( is_string( $value ) ) {
        $decoded = json_decode( $value, true );
        $value   = is_array( $decoded ) ? $decoded : array();
    }
    $out = array();
    foreach ( (array) $value as $a ) {
        $start = is_array( $a ) ? ( $a['start'] ?? $a['datum'] ?? '' ) : $a;
        $prem  = is_array( $a ) ? ( $a['pz_tv_premiere'] ?? $a['premijera'] ?? false ) : false;
        $dt    = pzfilm_tv_parse_time( $start );
        if ( ! $dt ) {
            continue;
        }
        $iso         = $dt->format( 'Y-m-d\TH:i:sP' );
        $out[ $iso ] = array(
            'start'          => $iso,
            'pz_tv_premiere' => filter_var( $prem, FILTER_VALIDATE_BOOLEAN ) || 'da' === mb_strtolower( (string) $prem ),
        );
    }
    ksort( $out );
    return array_values( $out );
}

function pzfilm_tv_sanitize( $value, $type ) {
    if ( 'airings' === $type ) {
        $list = pzfilm_tv_normalize_airings( $value );
        return $list ? wp_json_encode( $list, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) : '';
    }
    if ( 'bool' === $type ) {
        return in_array( mb_strtolower( trim( (string) $value ) ), array( '1', 'true', 'da', 'yes', 'on' ), true ) ? '1' : '';
    }
    if ( 'blurb' === $type ) {
        return pzfilm_tv_shorten( sanitize_textarea_field( (string) $value ), PZFILM_TV_BLURB_MAX );
    }
    return pzfilm_premiere_sanitize( $value, $type ); // text, url (premijere.php)
}

/** Skraćuje tekst na $max znakova, na celu reč, sa "…" (kraći tekst ostaje isti). */
function pzfilm_tv_shorten( $text, $max ) {
    $text = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );
    if ( mb_strlen( $text ) <= $max ) {
        return $text;
    }
    $cut = mb_substr( $text, 0, $max - 1 );
    $sp  = mb_strrpos( $cut, ' ' );
    return rtrim( $sp ? mb_substr( $cut, 0, $sp ) : $cut, ' ,;.-–' ) . '…';
}

add_action(
    'init',
    static function () {
        foreach ( pzfilm_tv_fields() as $key => $type ) {
            register_post_meta(
                'movie',
                $key,
                array(
                    'type'              => 'string', // i termini (JSON) i "plaćeno" ("1" ili prazno), kao pz_cinema_*
                    'single'            => true,
                    'default'           => '',
                    'show_in_rest'      => true,
                    'sanitize_callback' => static fn( $v ) => pzfilm_tv_sanitize( $v, $type ),
                    'auth_callback'     => static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', (int) $post_id ),
                )
            );
        }
    }
);

// REST čitanje samo za one koji smeju da menjaju film (isto kao pz_cinema_* u premijere.php).
add_filter(
    'rest_prepare_movie',
    static function ( $response, $post ) {
        if ( current_user_can( 'edit_post', $post->ID ) ) {
            return $response;
        }
        $data = $response->get_data();
        if ( isset( $data['meta'] ) && is_array( $data['meta'] ) ) {
            foreach ( array_keys( pzfilm_tv_fields() ) as $key ) {
                unset( $data['meta'][ $key ] );
            }
            $response->set_data( $data );
        }
        return $response;
    },
    10,
    2
);

/* ---------- meta box "TV premijera" (ispod "Bioskopska premijera") ---------- */

add_action(
    'add_meta_boxes_movie',
    static function () {
        add_meta_box( 'pzfilm_tv', 'TV premijera', 'pzfilm_tv_metabox', 'movie', 'normal', 'high' );
    },
    20
);

/** Termini kao redovi za polje u adminu: "2026-12-25 21:00 premijera". */
function pzfilm_tv_airings_to_lines( $json ) {
    $lines = array();
    foreach ( pzfilm_tv_normalize_airings( $json ) as $a ) {
        $dt      = pzfilm_tv_parse_time( $a['start'] );
        $lines[] = $dt->format( 'Y-m-d H:i' ) . ( $a['pz_tv_premiere'] ? ' premijera' : '' );
    }
    return implode( "\n", $lines );
}

/** Redovi iz admina ("2026-12-25 21:00 premijera", jedan termin po redu) → niz za pzfilm_tv_normalize_airings(). */
function pzfilm_tv_lines_to_airings( $text ) {
    $out = array();
    foreach ( preg_split( '/[\r\n;]+/', (string) $text ) as $line ) {
        $line = trim( $line );
        if ( '' === $line ) {
            continue;
        }
        $prem = (bool) preg_match( '/\s+(premijera|premiere|p)\s*$/iu', $line );
        $line = trim( preg_replace( '/\s+(premijera|premiere|p)\s*$/iu', '', $line ) );
        // "25.12.2026. 21:00" → "2026-12-25 21:00"
        if ( preg_match( '/^(\d{1,2})\.(\d{1,2})\.(\d{4})\.?\s+(\d{1,2}):(\d{2})$/', $line, $m ) ) {
            $line = sprintf( '%04d-%02d-%02d %02d:%s', $m[3], $m[2], $m[1], $m[4], $m[5] );
        }
        $out[] = array( 'start' => $line, 'pz_tv_premiere' => $prem );
    }
    return $out;
}

function pzfilm_tv_metabox( $post ) {
    wp_nonce_field( 'pzfilm_tv', 'pzfilm_tv_nonce' );
    $v = array();
    foreach ( array_keys( pzfilm_tv_fields() ) as $key ) {
        $v[ $key ] = (string) get_post_meta( $post->ID, $key, true );
    }
    $item = pzfilm_tv_item( $post->ID, pzfilm_premiere_today() );
    ?>
    <p class="description">Film se prikazuje u TV redu sekcije „Filmske premijere“ na naslovnoj dok traje period iz podešavanja (Izgled → Prilagodi → „Filmske premijere – TV red“) i dok ne prođe dan poslednjeg termina. Vreme je beogradsko.</p>
    <table class="form-table" role="presentation">
        <tr>
            <th><label for="pz_tv_channel">Kanal</label></th>
            <td><input type="text" id="pz_tv_channel" name="pz_tv_channel" class="regular-text" value="<?php echo esc_attr( $v['pz_tv_channel'] ); ?>" placeholder="npr. Viasat Kino"></td>
        </tr>
        <tr>
            <th><label for="pz_tv_title">Naziv na kanalu</label></th>
            <td><input type="text" id="pz_tv_title" name="pz_tv_title" class="regular-text" value="<?php echo esc_attr( $v['pz_tv_title'] ); ?>" placeholder="npr. Istrebljivač 2">
                <p class="description">Opciono. Naziv pod kojim kanal emituje film, ispisuje se u TV redu na naslovnoj. Prazno = naslov stranice filma. Naslov i URL stranice filma se ne menjaju.</p></td>
        </tr>
        <tr>
            <th><label for="pz_tv_airings">Termini emitovanja</label></th>
            <td><textarea id="pz_tv_airings" name="pz_tv_airings" class="large-text code" rows="4" placeholder="2026-12-25 21:00 premijera&#10;2026-12-28 23:40"><?php echo esc_textarea( pzfilm_tv_airings_to_lines( $v['pz_tv_airings'] ) ); ?></textarea>
                <p class="description">Jedan termin po redu, „GGGG-MM-DD SS:MM“ (može i „25.12.2026. 21:00“). Reč „premijera“ na kraju reda označava premijerni termin. Termin pre 06:00 se računa kao noć prethodnog dana („Noćas u 02:45“).</p></td>
        </tr>
        <tr>
            <th><label for="pz_tv_link">Link ka tekstu</label></th>
            <td><input type="url" id="pz_tv_link" name="pz_tv_link" class="large-text" value="<?php echo esc_attr( $v['pz_tv_link'] ); ?>" placeholder="npr. link ka našem blog postu">
                <p class="description">Opciono. Ako je prazno, link vodi na stranicu filma. Samo naš sadržaj, bez UTM-a.</p></td>
        </tr>
        <tr>
            <th><label for="pz_tv_blurb">Kratak opis</label></th>
            <td><textarea id="pz_tv_blurb" name="pz_tv_blurb" class="large-text" rows="3" maxlength="<?php echo (int) PZFILM_TV_BLURB_MAX; ?>"><?php echo esc_textarea( $v['pz_tv_blurb'] ); ?></textarea>
                <p class="description">Do <?php echo (int) PZFILM_TV_BLURB_MAX; ?> znakova. Ako je prazno, uzima se skraćeni opis filma.</p></td>
        </tr>
        <tr>
            <th>Plaćeno</th>
            <td><label><input type="checkbox" name="pz_tv_sponsored" value="1" <?php checked( '1', $v['pz_tv_sponsored'] ); ?>> Plaćeno mesto (u redu se prikazuje oznaka „Sponzorisano“)</label></td>
        </tr>
    </table>
    <?php if ( $item ) : ?>
        <p><strong>Danas u TV redu:</strong> <?php echo esc_html( $item['badge'] ); ?><?php echo pzfilm_tv_row_settings()['active'] ? '' : ' (TV red je trenutno van perioda iz podešavanja)'; ?></p>
    <?php endif;
}

add_action(
    'save_post_movie',
    static function ( $post_id ) {
        if ( ! isset( $_POST['pzfilm_tv_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pzfilm_tv_nonce'] ) ), 'pzfilm_tv' ) ) {
            return;
        }
        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        foreach ( pzfilm_tv_fields() as $key => $type ) {
            $raw = wp_unslash( $_POST[ $key ] ?? '' );
            if ( 'pz_tv_airings' === $key ) {
                $raw = pzfilm_tv_lines_to_airings( $raw );
            }
            $val = pzfilm_tv_sanitize( $raw, $type );
            if ( '' === $val ) {
                delete_post_meta( $post_id, $key );
            } else {
                update_post_meta( $post_id, $key, $val );
            }
        }
    }
);

// Izmena TV polja (admin, REST, uvoz) čisti keš naslovne (isti mehanizam kao pz_cinema_*).
$pzfilm_tv_meta_changed = static function ( $meta_id, $object_id, $meta_key ) {
    if ( array_key_exists( (string) $meta_key, pzfilm_tv_fields() ) && 'movie' === get_post_type( $object_id ) ) {
        pzfilm_premieres_flag_purge();
    }
};
add_action( 'added_post_meta', $pzfilm_tv_meta_changed, 10, 3 );
add_action( 'updated_post_meta', $pzfilm_tv_meta_changed, 10, 3 );
add_action( 'deleted_post_meta', static function ( $meta_ids, $object_id, $meta_key ) use ( $pzfilm_tv_meta_changed ) {
    $pzfilm_tv_meta_changed( 0, $object_id, $meta_key );
}, 10, 3 );

/* =========================================================================
 * Podešavanja (Customizer, isto mesto kao partner sekcije): TV red i Sponzor žanra
 * ====================================================================== */

add_action(
    'customize_register',
    static function ( $wp_customize ) {
        $date = static fn( $v ) => pzfilm_premiere_sanitize( $v, 'date' );

        // ---------- TV red ----------
        $wp_customize->add_section(
            'pzfilm_tv_row',
            array(
                'title'       => 'Filmske premijere – TV red',
                'description' => 'Red sa TV filmovima ispod bioskopskih filmova u sekciji „Filmske premijere“. Prikazuje se samo od datuma „od“ do datuma „do“ (uključivo, beogradsko vreme) i samo ako bar jedan film ima termin. Termini se upisuju na filmu (meta box „TV premijera“) ili kroz Alati → PZ SEO alati → „Uvoz TV termina“.',
                'priority'    => 161,
            )
        );
        $tv = array(
            'pz_tv_row_title'        => array( 'Naslov reda', 'text', 'sanitize_text_field' ),
            'pz_tv_row_subtitle'     => array( 'Podnaslov (opciono, jedna rečenica)', 'text', 'sanitize_text_field' ), // v4.14.1
            'pz_tv_row_sponsor_name' => array( 'Naziv sponzora', 'text', 'sanitize_text_field' ),
            // 'pz_tv_row_sponsor_url'  => array( 'URL sponzora (opciono; prazno = logo bez linka)', 'url', 'esc_url_raw' ),
            // v4.14.6: poseban link klijenta za svako mesto, ispisuje se tačno kako je upisan (bez našeg UTM-a).
            'pz_tv_row_link_home'    => array( 'Link za sekciju na naslovnoj (logo, „Ceo praznični program“ i dugme; tačno kako ga je klijent poslao, prazno = logo bez linka, dugme na sponzorisani tekst)', 'url', 'esc_url_raw' ),
            'pz_tv_row_link_watch'   => array( 'Link za prozor Gde gledati (dugme na stranici filma; tačno kako ga je klijent poslao, prazno = sponzorisani tekst)', 'url', 'esc_url_raw' ),
            'pz_tv_row_from'         => array( 'Datum od', 'date', $date ),
            'pz_tv_row_to'           => array( 'Datum do', 'date', $date ),
            'pz_tv_row_campaign'     => array( 'Oznaka kampanje za GA4 (parametar campaign)', 'text', 'sanitize_key' ),
        );
        foreach ( $tv as $id => $c ) {
            $wp_customize->add_setting( $id, array( 'type' => 'theme_mod', 'sanitize_callback' => $c[2], 'default' => '' ) );
            $wp_customize->add_control( $id, array( 'section' => 'pzfilm_tv_row', 'label' => $c[0], 'type' => $c[1] ) );
        }
        $wp_customize->add_setting( 'pz_tv_row_sponsor_logo', array( 'type' => 'theme_mod', 'sanitize_callback' => 'absint', 'default' => 0 ) );
        $wp_customize->add_control(
            new WP_Customize_Media_Control(
                $wp_customize,
                'pz_tv_row_sponsor_logo',
                array( 'section' => 'pzfilm_tv_row', 'label' => 'Logo sponzora (vodoravni, PNG/SVG; prazno = naziv kao tekst)', 'mime_type' => 'image', 'priority' => 25 )
            )
        );

        // ---------- Sponzor žanra ----------
        $wp_customize->add_section(
            'pzfilm_genre_sponsor',
            array(
                'title'       => 'Sponzor žanra',
                'description' => 'Baner 226×338 na svim mestima za karticu među filmovima na izabranoj kategoriji (sve strane i sortiranja), umesto AdSense-a, od datuma „od“ do datuma „do“ (uključivo). Jedna slika = ista na svim mestima; više slika = mesta ih prikazuju redom. Slika 2x (452×676) je opciona, za oštriji prikaz. Link za baner se ispisuje tačno kako je upisan; ako je prazan, baner vodi na sponzorisani tekst (interni link).',
                'priority'    => 162,
            )
        );
        $choices = array( '' => '– nijedna –' );
        foreach ( get_categories( array( 'parent' => 0, 'hide_empty' => false ) ) as $cat ) {
            $choices[ $cat->slug ] = pzfilm_fix_digraphs( $cat->name );
        }
        $wp_customize->add_setting( 'pz_gs_category', array( 'type' => 'theme_mod', 'sanitize_callback' => 'sanitize_title', 'default' => '' ) );
        $wp_customize->add_control( 'pz_gs_category', array( 'section' => 'pzfilm_genre_sponsor', 'label' => 'Kategorija', 'type' => 'select', 'choices' => $choices, 'priority' => 1 ) );
        for ( $i = 1; $i <= 4; $i++ ) {
            foreach ( array( '' => '226×338', '_2x' => '2x, 452×676, opciono' ) as $suffix => $size ) {
                $id = 'pz_gs_img' . $i . $suffix;
                $wp_customize->add_setting( $id, array( 'type' => 'theme_mod', 'sanitize_callback' => 'absint', 'default' => 0 ) );
                $wp_customize->add_control(
                    new WP_Customize_Media_Control(
                        $wp_customize,
                        $id,
                        array( 'section' => 'pzfilm_genre_sponsor', 'label' => 'Slika ' . $i . ' (' . $size . ')', 'mime_type' => 'image', 'priority' => 2 + $i )
                    )
                );
            }
        }
        $gs = array(
            'pz_gs_name'         => array( 'Naziv sponzora (dugme „Poseti …“ ispod banera)', 'text', 'sanitize_text_field' ), // v4.14.1
            // 'pz_gs_url'          => array( 'URL sponzora (prazno = sponzorisani tekst)', 'url', 'esc_url_raw' ),
            'pz_gs_link_banner'  => array( 'Link za baner (baner i dugme ispod njega; tačno kako ga je klijent poslao, prazno = sponzorisani tekst)', 'url', 'esc_url_raw' ), // v4.14.6
            'pz_gs_internal_url' => array( 'Sponzorisani tekst (interni link; prazno = najnoviji post označen kao sponzorisan)', 'url', 'esc_url_raw' ),
            'pz_gs_alt'          => array( 'Alt tekst', 'text', 'sanitize_text_field' ),
            'pz_gs_from'         => array( 'Datum od', 'date', $date ),
            'pz_gs_to'           => array( 'Datum do', 'date', $date ),
            // 'pz_gs_campaign'     => array( 'Oznaka kampanje (GA4 campaign i utm_campaign)', 'text', 'sanitize_key' ),
            'pz_gs_campaign'     => array( 'Oznaka kampanje za GA4 (parametar campaign)', 'text', 'sanitize_key' ), // v4.14.6: više ne ide u URL
        );
        foreach ( $gs as $id => $c ) {
            $wp_customize->add_setting( $id, array( 'type' => 'theme_mod', 'sanitize_callback' => $c[2], 'default' => '' ) );
            $wp_customize->add_control( $id, array( 'section' => 'pzfilm_genre_sponsor', 'label' => $c[0], 'type' => $c[1], 'priority' => 10 ) );
        }
    }
);

// Izmena podešavanja kampanje menja naslovnu i kategoriju: ceo keš (retko, samo pri čuvanju u Prilagodi).
add_action(
    'customize_save_after',
    static function () {
        add_action( 'shutdown', 'pzfilm_campaign_purge_all', 2 );
    }
);

/* =========================================================================
 * A. TV red: logika prikaza
 * ====================================================================== */

/** Podešavanja TV reda + da li je red danas aktivan (između od i do, uključivo). */
function pzfilm_tv_row_settings( $today = null ) {
    $today = $today ?? pzfilm_premiere_today();
    $s     = array(
        'title'        => trim( (string) get_theme_mod( 'pz_tv_row_title', '' ) ),
        'subtitle'     => trim( (string) get_theme_mod( 'pz_tv_row_subtitle', '' ) ),
        'sponsor_name' => trim( (string) get_theme_mod( 'pz_tv_row_sponsor_name', '' ) ),
        // 'sponsor_url'  => (string) get_theme_mod( 'pz_tv_row_sponsor_url', '' ),
        'sponsor_url'  => trim( (string) get_theme_mod( 'pz_tv_row_link_home', '' ) ),  // v4.14.6: link za sekciju na naslovnoj
        'watch_url'    => trim( (string) get_theme_mod( 'pz_tv_row_link_watch', '' ) ), // v4.14.6: link za prozor Gde gledati
        'sponsor_logo' => absint( get_theme_mod( 'pz_tv_row_sponsor_logo', 0 ) ),
        'from'         => (string) get_theme_mod( 'pz_tv_row_from', '' ),
        'to'           => (string) get_theme_mod( 'pz_tv_row_to', '' ),
        'campaign'     => (string) get_theme_mod( 'pz_tv_row_campaign', '' ),
    );
    $s['active'] = '' !== $s['from'] && '' !== $s['to'] && $s['from'] <= $today && $today <= $s['to'];
    return $s;
}

/** "Sub 20. dec." (kratki dan u nedelji + datum). */
function pzfilm_tv_short_day( DateTimeImmutable $d ) {
    $days = array( 'Ned', 'Pon', 'Uto', 'Sre', 'Čet', 'Pet', 'Sub' );
    return $days[ (int) $d->format( 'w' ) ] . ' ' . pzfilm_premiere_short_date( $d->format( 'Y-m-d' ) );
}

/**
 * Natpis za sledeći termin: ['text' => 'Danas u 21:00', 'now' => true (zeleno) | false (narandžasto)].
 * Dan termina: pre 06:00 = noć prethodnog dana ("Noćas u 02:45" od jutra tog dana).
 * Kada je termin daleko, datum je pravi kalendarski datum emitovanja ("Pet 25. dec. u 02:45").
 */
function pzfilm_tv_badge( DateTimeImmutable $dt, $premiere, $today ) {
    $time  = $dt->format( 'H:i' );
    $night = (int) $dt->format( 'G' ) < PZFILM_TV_NIGHT_HOUR;
    $day   = $night ? $dt->modify( '-1 day' )->format( 'Y-m-d' ) : $dt->format( 'Y-m-d' );
    $tomorrow = ( new DateTimeImmutable( $today, pzfilm_tv_tz() ) )->modify( '+1 day' )->format( 'Y-m-d' );

    // v4.14.1: uz ceo natpis ('text') i delovi za red programa: 'day' ("Danas", "Noćas", "Sutra", "Sub 20. dec."), 'time'.
    if ( $day <= $today ) { // danas (ili noć koja je počela juče, a film je i dalje vidljiv do kraja dana)
        return array( 'text' => $night ? ( $premiere ? 'Premijera noćas u ' : 'Noćas u ' ) . $time : ( $premiere ? 'Premijera danas u ' : 'Danas u ' ) . $time, 'now' => true, 'day' => $night ? 'Noćas' : 'Danas', 'time' => $time );
    }
    if ( $day === $tomorrow && ! $night ) {
        return array( 'text' => ( $premiere ? 'Premijera sutra u ' : 'Sutra u ' ) . $time, 'now' => false, 'day' => 'Sutra', 'time' => $time );
    }
    // Premijera: "Premijera 24. dec. u 21:00" (bez dana u nedelji, da stane na plakat); ostalo "Sub 20. dec. u 21:00".
    $date = $premiere ? pzfilm_premiere_short_date( $dt->format( 'Y-m-d' ) ) : pzfilm_tv_short_day( $dt );
    return array( 'text' => ( $premiere ? 'Premijera ' : '' ) . $date . ' u ' . $time, 'now' => false, 'day' => pzfilm_tv_short_day( $dt ), 'time' => $time );
}

/** Natpis i tip linka kartice (ista pravila kao bioskopski red, ali iz polja pz_tv_link). */
function pzfilm_tv_link( $post_id ) {
    $custom = (string) get_post_meta( $post_id, 'pz_tv_link', true );
    $movie  = get_permalink( $post_id );
    if ( '' === $custom || untrailingslashit( $custom ) === untrailingslashit( $movie ) ) {
        return array( 'url' => $movie, 'label' => 'O filmu', 'cta' => 'kartica' );
    }
    $target = url_to_postid( $custom );
    if ( $target && 'movie' === get_post_type( $target ) ) {
        return array( 'url' => $custom, 'label' => 'O filmu', 'cta' => 'kartica' );
    }
    if ( $target && 'post' === get_post_type( $target ) && has_category( 'recenzije', $target ) ) {
        return array( 'url' => $custom, 'label' => 'Pročitaj recenziju', 'cta' => 'procitaj' );
    }
    return array( 'url' => $custom, 'label' => 'Pročitaj više', 'cta' => 'procitaj' );
}

/** v4.14.6: naziv filma u TV redu = "Naziv na kanalu" (pz_tv_title) ili naslov stranice filma. */
function pzfilm_tv_title( $post_id ) {
    $title = trim( (string) get_post_meta( $post_id, 'pz_tv_title', true ) );
    return '' !== $title ? $title : pzfilm_plain_title( $post_id );
}

/**
 * Jedan film za TV red ili null (nema termina, prošao je dan poslednjeg termina, nije objavljen).
 * Sledeći termin = prvi termin čiji kalendarski dan nije prošao (film ostaje vidljiv do kraja tog dana).
 */
function pzfilm_tv_item( $post_id, $today ) {
    if ( 'publish' !== get_post_status( $post_id ) ) {
        return null;
    }
    $next = null;
    foreach ( pzfilm_tv_normalize_airings( (string) get_post_meta( $post_id, 'pz_tv_airings', true ) ) as $a ) {
        $dt = pzfilm_tv_parse_time( $a['start'] );
        if ( $dt->format( 'Y-m-d' ) >= $today ) {
            $next = array( 'dt' => $dt, 'premiere' => $a['pz_tv_premiere'] );
            break;
        }
    }
    if ( ! $next ) {
        return null;
    }
    $badge = pzfilm_tv_badge( $next['dt'], $next['premiere'], $today );
    $link  = pzfilm_tv_link( $post_id );
    return array(
        'id'        => (int) $post_id,
        // 'title'     => pzfilm_plain_title( $post_id ),
        'title'     => pzfilm_tv_title( $post_id ), // v4.14.6: naziv na kanalu, ako je upisan
        'genre'     => pzfilm_premiere_genre( $post_id ),
        'channel'   => (string) get_post_meta( $post_id, 'pz_tv_channel', true ),
        'next'      => $next['dt']->format( 'Y-m-d\TH:i:sP' ),
        'next_ts'   => $next['dt']->getTimestamp(),
        'badge'     => $badge['text'],
        'badge_now' => $badge['now'],
        'day'       => $badge['day'],      // v4.14.1: red programa
        'time'      => $badge['time'],
        'premiere'  => (bool) $next['premiere'],
        'sponsored' => '1' === (string) get_post_meta( $post_id, 'pz_tv_sponsored', true ),
        'url'       => $link['url'],
        'label'     => $link['label'],
        'cta_type'  => $link['cta'],
        'poster'    => ltrim( (string) get_post_meta( $post_id, 'poster_path', true ), '/' ),
    );
}

/**
 * TV red za naslovnu ili null. Najviše 5 filmova, po sledećem terminu (bez obzira koliko je daleko).
 * ['title', 'sponsor' => ['name','url','logo_id'] | null, 'sponsored' => bool, 'campaign', 'items' => [...]]
 */
function pzfilm_tv_row( $today = null ) {
    $today = $today ?? pzfilm_premiere_today();
    $s     = pzfilm_tv_row_settings( $today );
    if ( ! $s['active'] ) {
        return null;
    }
    $ids = get_posts(
        array(
            'post_type'              => 'movie',
            'post_status'            => 'publish',
            'posts_per_page'         => 100,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'suppress_filters'       => false,
            'update_post_term_cache' => true,
            'meta_query'             => array(
                array( 'key' => 'pz_tv_airings', 'value' => '', 'compare' => '!=' ),
            ),
        )
    );
    $items = array();
    foreach ( $ids as $id ) {
        $item = pzfilm_tv_item( $id, $today );
        if ( $item ) {
            $items[] = $item;
        }
    }
    if ( ! $items ) {
        return null;
    }
    usort( $items, static fn( $a, $b ) => ( $a['next_ts'] <=> $b['next_ts'] ) ?: strcmp( $a['title'], $b['title'] ) );
    $items = array_slice( $items, 0, PZFILM_TV_MAX );
    $name = '' !== $s['sponsor_name'] ? $s['sponsor_name'] : '';
    return array(
        'subtitle'  => $s['subtitle'], // v4.14.1
        'program'   => $s['sponsor_url'], // v4.14.6: tekstualni link "Ceo praznični program" u zaglavlju (samo kad je link upisan)
        'cta'       => pzfilm_campaign_cta( $s['sponsor_url'], $name, $s['campaign'], 'naslovna_dugme', 'Ceo praznični program' ), // v4.14.1
        'title'     => '' !== $s['title'] ? $s['title'] : 'Filmovi na TV-u',
        'sponsor'   => '' !== $s['sponsor_name'] || $s['sponsor_logo'] ? array( 'name' => $s['sponsor_name'], 'url' => $s['sponsor_url'], 'logo_id' => $s['sponsor_logo'] ) : null,
        'sponsored' => (bool) array_filter( wp_list_pluck( $items, 'sponsored' ) ),
        'campaign'  => $s['campaign'],
        'items'     => $items,
    );
}

/**
 * v4.14.5: blok "Na TV-u" u prozoru "Gde gledati" na stranici filma ili null.
 * Samo dok traje period TV reda (Prilagodi → "Filmske premijere – TV red") i dok film ima termin čiji dan nije prošao.
 * Najviše 3 sledeća termina; dugme kao na naslovnoj ("Ceo praznični program" / "Poseti Viasat Kino" sa UTM-om).
 * ['channel', 'sponsored', 'campaign', 'cta' => [...] | null, 'airings' => [['text', 'datetime', 'premiere'], …]]
 */
function pzfilm_tv_watch_block( $post_id, $today = null ) {
    $today = $today ?? pzfilm_premiere_today();
    $s     = pzfilm_tv_row_settings( $today );
    if ( ! $s['active'] ) {
        return null;
    }
    $airings = array();
    foreach ( pzfilm_tv_normalize_airings( (string) get_post_meta( $post_id, 'pz_tv_airings', true ) ) as $a ) {
        $dt    = pzfilm_tv_parse_time( $a['start'] );
        $night = (int) $dt->format( 'G' ) < PZFILM_TV_NIGHT_HOUR;
        $day   = $night ? $dt->modify( '-1 day' )->format( 'Y-m-d' ) : $dt->format( 'Y-m-d' );
        if ( $dt->format( 'Y-m-d' ) < $today && $day < $today ) {
            continue;
        }
        $badge     = pzfilm_tv_badge( $dt, false, $today );
        $airings[] = array(
            'text'     => $badge['day'] . ' u ' . $badge['time'],
            'datetime' => $dt->format( 'Y-m-d\TH:i:sP' ),
            'premiere' => (bool) $a['pz_tv_premiere'],
        );
        if ( count( $airings ) >= 3 ) {
            break;
        }
    }
    if ( ! $airings ) {
        return null;
    }
    $channel = trim( (string) get_post_meta( $post_id, 'pz_tv_channel', true ) );
    return array(
        'channel'   => '' !== $channel ? $channel : ( '' !== $s['sponsor_name'] ? $s['sponsor_name'] : 'TV' ),
        'sponsored' => '1' === (string) get_post_meta( $post_id, 'pz_tv_sponsored', true ),
        'campaign'  => $s['campaign'],
        // 'cta'       => pzfilm_campaign_cta( $s['sponsor_url'], $s['sponsor_name'], $s['campaign'], 'film_gde_gledati', 'Ceo praznični program' ),
        'cta'       => pzfilm_campaign_cta( $s['watch_url'], $s['sponsor_name'], $s['campaign'], 'film_gde_gledati', 'Ceo praznični program' ), // v4.14.6
        'airings'   => $airings,
    );
}

/** <img> loga sponzora TV reda, visina 24 px, alt = naziv sponzora (ili ''). */
function pzfilm_tv_sponsor_logo( $sponsor ) {
    if ( ! $sponsor || ! $sponsor['logo_id'] ) {
        return '';
    }
    $img = pzfilm_premiere_partner_logo( array( 'name' => $sponsor['name'], 'logo_id' => $sponsor['logo_id'] ), 34 ); // v4.14.5: bio 24
    return str_replace( 'class="pzprem-logo', 'class="pzprem-tv-logo', $img );
}

/* =========================================================================
 * B. Sponzor žanra
 * ====================================================================== */

/** Podešavanja sponzora žanra (sirovo). */
function pzfilm_genre_sponsor_settings() {
    $images = array();
    for ( $i = 1; $i <= 4; $i++ ) {
        $id = absint( get_theme_mod( 'pz_gs_img' . $i, 0 ) );
        if ( $id && wp_attachment_is_image( $id ) ) {
            $x2       = absint( get_theme_mod( 'pz_gs_img' . $i . '_2x', 0 ) );
            $images[] = array( 'id' => $id, 'x2' => ( $x2 && wp_attachment_is_image( $x2 ) ) ? $x2 : 0, 'n' => $i );
        }
    }
    return array(
        'category'     => (string) get_theme_mod( 'pz_gs_category', '' ),
        'images'       => $images,
        // 'url'          => (string) get_theme_mod( 'pz_gs_url', '' ),
        'url'          => trim( (string) get_theme_mod( 'pz_gs_link_banner', '' ) ), // v4.14.6: link za baner
        'name'         => trim( (string) get_theme_mod( 'pz_gs_name', '' ) ),
        'internal_url' => (string) get_theme_mod( 'pz_gs_internal_url', '' ),
        'alt'          => trim( (string) get_theme_mod( 'pz_gs_alt', '' ) ),
        'from'         => (string) get_theme_mod( 'pz_gs_from', '' ),
        'to'           => (string) get_theme_mod( 'pz_gs_to', '' ),
        'campaign'     => (string) get_theme_mod( 'pz_gs_campaign', '' ),
    );
}

/** Najnoviji objavljen post označen kao sponzorisan (za link banera dok nema URL-a sponzora) ili ''. */
function pzfilm_latest_sponsored_post_url() {
    $ids = get_posts(
        array(
            'post_type'   => 'post',
            'post_status' => 'publish',
            'numberposts' => 1,
            'fields'      => 'ids',
            'meta_key'    => 'pz_sponsored',
            'meta_value'  => '1',
        )
    );
    return $ids ? get_permalink( $ids[0] ) : '';
}

/**
 * v4.14.1: dugme kampanje. Upisan URL sponzora → "Poseti {naziv}" (novi prozor, rel=sponsored; od v4.14.6 link tačno kako je upisan, bez UTM-a);
 * inače → naš sponzorisani tekst sa natpisom $internal_label (bez UTM-a). null kad nema kuda.
 * ['href', 'label', 'external']
 */
function pzfilm_campaign_cta( $url, $name, $campaign, $utm_content, $internal_label, $internal_url = '' ) {
    if ( '' !== (string) $url ) {
        return array(
            // v4.14.6: link klijenta se ispisuje tačno kako je upisan, bez našeg UTM-a ($campaign i $utm_content se više ne koriste).
            'href'     => (string) $url,
            /* 'href'     => add_query_arg(
                array(
                    'utm_source'   => 'preporukazafilm',
                    'utm_medium'   => 'display',
                    'utm_campaign' => '' !== (string) $campaign ? $campaign : 'sponzor',
                    'utm_content'  => $utm_content,
                ),
                $url
            ), */
            'label'    => '' !== (string) $name ? 'Poseti ' . $name : 'Saznaj više',
            'external' => true,
        );
    }
    $href = '' !== (string) $internal_url ? $internal_url : pzfilm_latest_sponsored_post_url();
    return '' === $href ? null : array( 'href' => $href, 'label' => $internal_label, 'external' => false );
}

/**
 * Sponzor za kategoriju (WP_Term) danas ili null. Van perioda od–do, bez slika ili za drugu kategoriju: null
 * (mesto se ponaša kao pre, AdSense + Lovac). Vraća i gotov link (spoljni sa UTM-om ili interni).
 */
function pzfilm_genre_sponsor( $term, $today = null ) {
    if ( ! $term instanceof WP_Term ) {
        return null;
    }
    $today = $today ?? pzfilm_premiere_today();
    $s     = pzfilm_genre_sponsor_settings();
    if ( '' === $s['category'] || $term->slug !== $s['category'] || ! $s['images'] ) {
        return null;
    }
    if ( '' === $s['from'] || '' === $s['to'] || $today < $s['from'] || $today > $s['to'] ) {
        return null;
    }
    if ( '' !== $s['url'] ) {
        $href = $s['url']; // v4.14.6: link za baner tačno kako je upisan, bez našeg UTM-a
        /* $href = add_query_arg(
            array(
                'utm_source'   => 'preporukazafilm',
                'utm_medium'   => 'display',
                'utm_campaign' => '' !== $s['campaign'] ? $s['campaign'] : 'zanr_sponzor',
                'utm_content'  => $term->slug . '_kartica',
            ),
            $s['url']
        ); */
        $external = true;
    } else {
        $href     = '' !== $s['internal_url'] ? $s['internal_url'] : pzfilm_latest_sponsored_post_url();
        $external = false;
    }
    return array(
        // v4.14.1: dugme ispod banera ("Poseti Viasat Kino" sa UTM-om ili "Pogledaj program" na sponzorisani tekst)
        'button'   => pzfilm_campaign_cta( $s['url'], $s['name'], $s['campaign'], $term->slug . '_dugme', 'Pogledaj program', $s['internal_url'] ),
        'images'   => $s['images'],
        'href'     => $href,
        'external' => $external,
        'alt'      => '' !== $s['alt'] ? $s['alt'] : 'Reklama',
        'campaign' => $s['campaign'],
    );
}

/**
 * v4.14.3: raspored banera na jednoj strani – niz indeksa slika (0…n-1) za $slots mesta.
 * Jedna slika: ista na svim mestima. Dve ili više: nasumično, ali na strani sa 2+ mesta nikad sva ista
 * (prva dva mesta u nizu su dve različite slike, ostala nasumična, pa se sve promeša; 3 mesta i 2 slike = 2 + 1).
 * Bira se na serveru pri svakom generisanju strane; sa kešom (WP Rocket, LiteSpeed) raspored stoji dok se keš ne obnovi.
 */
function pzfilm_genre_sponsor_plan( $gs, $slots ) {
    $n     = count( $gs['images'] );
    $slots = max( 0, (int) $slots );
    if ( $n <= 1 || $slots <= 1 ) {
        return $slots ? array_fill( 0, $slots, $n > 1 ? random_int( 0, $n - 1 ) : 0 ) : array();
    }
    $order = range( 0, $n - 1 );
    shuffle( $order );
    $plan = array( $order[0], $order[1] );
    while ( count( $plan ) < $slots ) {
        $plan[] = random_int( 0, $n - 1 );
    }
    shuffle( $plan );
    return $plan;
}

/** <img> banera za mesto $slot (0, 1, 2…): slike redom, pa ispočetka. width/height 226×338, srcset 1x/2x.
 *  v4.14.3: $index (iz pzfilm_genre_sponsor_plan()) ima prednost nad redosledom; 'creative' = "v1", "v2"… (redni broj slike u podešavanju). */
function pzfilm_genre_sponsor_img( $gs, $slot, $eager = false, $index = null ) {
    // $img = $gs['images'][ $slot % count( $gs['images'] ) ];
    $img = $gs['images'][ null !== $index ? ( (int) $index % count( $gs['images'] ) ) : ( $slot % count( $gs['images'] ) ) ];
    $src = wp_get_attachment_image_src( $img['id'], 'full' );
    if ( ! $src ) {
        return array( 'html' => '', 'n' => $img['n'], 'creative' => 'v' . $img['n'] );
    }
    $srcset = '';
    if ( $img['x2'] ) {
        $x2 = wp_get_attachment_image_src( $img['x2'], 'full' );
        if ( $x2 ) {
            $srcset = ' srcset="' . esc_url( $src[0] ) . ' 1x, ' . esc_url( $x2[0] ) . ' 2x"';
        }
    }
    $html = sprintf(
        '<img src="%s"%s width="226" height="338" alt="%s" loading="%s" decoding="async">',
        esc_url( $src[0] ),
        $srcset,
        esc_attr( $gs['alt'] ),
        $eager ? 'eager' : 'lazy'
    );
    return array( 'html' => $html, 'n' => $img['n'], 'creative' => 'v' . $img['n'] );
}

/* =========================================================================
 * C. Sponzorisani tekst (post)
 * ====================================================================== */

function pzfilm_sponsored_fields() {
    return array(
        'pz_sponsored'      => 'bool',
        'pz_sponsor_with'   => 'text',
        'pz_sponsor_domain' => 'domain',
    );
}

function pzfilm_sponsored_sanitize( $value, $type ) {
    if ( 'domain' === $type ) {
        $v    = mb_strtolower( trim( (string) $value ) );
        $host = wp_parse_url( preg_match( '#^https?://#', $v ) ? $v : 'https://' . $v, PHP_URL_HOST );
        $host = preg_replace( '/^www\./', '', (string) $host );
        return preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}$/', $host ) ? $host : '';
    }
    return pzfilm_tv_sanitize( $value, $type ); // bool, text
}

add_action(
    'init',
    static function () {
        foreach ( pzfilm_sponsored_fields() as $key => $type ) {
            register_post_meta(
                'post',
                $key,
                array(
                    'type'              => 'string',
                    'single'            => true,
                    'default'           => '',
                    'show_in_rest'      => true,
                    'sanitize_callback' => static fn( $v ) => pzfilm_sponsored_sanitize( $v, $type ),
                    'auth_callback'     => static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', (int) $post_id ),
                )
            );
        }
    }
);

add_action(
    'add_meta_boxes_post',
    static function () {
        add_meta_box( 'pzfilm_sponsored', 'Sponzorisano', 'pzfilm_sponsored_metabox', 'post', 'side', 'high' );
    }
);

function pzfilm_sponsored_metabox( $post ) {
    wp_nonce_field( 'pzfilm_sponsored', 'pzfilm_sponsored_nonce' );
    $on     = '1' === (string) get_post_meta( $post->ID, 'pz_sponsored', true );
    $with   = (string) get_post_meta( $post->ID, 'pz_sponsor_with', true );
    $domain = (string) get_post_meta( $post->ID, 'pz_sponsor_domain', true );
    ?>
    <p><label><input type="checkbox" name="pz_sponsored" value="1" <?php checked( $on ); ?>> Sponzorisani tekst</label></p>
    <p><label for="pz_sponsor_with"><strong>Saradnja</strong></label><br>
        <input type="text" id="pz_sponsor_with" name="pz_sponsor_with" class="widefat" value="<?php echo esc_attr( $with ); ?>" placeholder="u saradnji sa Viasat Kinom"></p>
    <p class="description">Ceo tekst posle „Sponzorisani tekst,“ (padež piše urednik). Na stranici: „Sponzorisani tekst, u saradnji sa Viasat Kinom“.</p>
    <p><label for="pz_sponsor_domain"><strong>Domen sponzora</strong></label><br>
        <input type="text" id="pz_sponsor_domain" name="pz_sponsor_domain" class="widefat" value="<?php echo esc_attr( $domain ); ?>" placeholder="npr. viasatkino.rs"></p>
    <p class="description">Linkovi u tekstu ka ovom domenu (i poddomenima) dobijaju rel="sponsored noopener". Ostali linkovi se ne menjaju. Oznaka ostaje trajno.</p>
    <?php
}

add_action(
    'save_post_post',
    static function ( $post_id ) {
        if ( ! isset( $_POST['pzfilm_sponsored_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pzfilm_sponsored_nonce'] ) ), 'pzfilm_sponsored' ) ) {
            return;
        }
        if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }
        foreach ( pzfilm_sponsored_fields() as $key => $type ) {
            $val = pzfilm_sponsored_sanitize( wp_unslash( $_POST[ $key ] ?? '' ), $type );
            if ( '' === $val ) {
                delete_post_meta( $post_id, $key );
            } else {
                update_post_meta( $post_id, $key, $val );
            }
        }
    }
);

/** "Sponzorisani tekst, u saradnji sa Viasat Kinom" ili '' (post nije sponzorisan). */
function pzfilm_sponsored_label( $post_id ) {
    if ( '1' !== (string) get_post_meta( $post_id, 'pz_sponsored', true ) ) {
        return '';
    }
    $with = trim( (string) get_post_meta( $post_id, 'pz_sponsor_with', true ) );
    return 'Sponzorisani tekst' . ( '' !== $with ? ', ' . $with : '' );
}

/** Da li je host linka domen sponzora ili njegov poddomen. */
function pzfilm_sponsored_host_match( $url, $domain ) {
    $host = preg_replace( '/^www\./', '', mb_strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) ) );
    return '' !== $host && '' !== $domain && ( $host === $domain || str_ends_with( $host, '.' . $domain ) );
}

/** rel="sponsored noopener" za linkove ka domenu sponzora (ostali rel tokeni ostaju, ostali linkovi se ne diraju). */
function pzfilm_sponsored_rel( $html, $domain ) {
    if ( '' === $domain || false === stripos( $html, '<a' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
        return $html;
    }
    $p = new WP_HTML_Tag_Processor( $html );
    while ( $p->next_tag( 'a' ) ) {
        $href = (string) $p->get_attribute( 'href' );
        if ( ! pzfilm_sponsored_host_match( $href, $domain ) ) {
            continue;
        }
        $rel = preg_split( '/\s+/', mb_strtolower( trim( (string) $p->get_attribute( 'rel' ) ) ), -1, PREG_SPLIT_NO_EMPTY );
        $rel = array_values( array_unique( array_merge( $rel, array( 'sponsored', 'noopener' ) ) ) );
        $p->set_attribute( 'rel', implode( ' ', $rel ) );
    }
    return $p->get_updated_html();
}

add_filter(
    'the_content',
    static function ( $content ) {
        $id = get_the_ID();
        if ( ! $id || 'post' !== get_post_type( $id ) || '1' !== (string) get_post_meta( $id, 'pz_sponsored', true ) ) {
            return $content;
        }
        return pzfilm_sponsored_rel( $content, (string) get_post_meta( $id, 'pz_sponsor_domain', true ) );
    },
    99
);

/* =========================================================================
 * Keš
 * ====================================================================== */

/**
 * Public Post Preview (?_ppp=…): pregled pre objave se nikad ne kešira (WP Rocket poštuje DONOTCACHEPAGE,
 * LiteSpeed X-LiteSpeed-Cache-Control i litespeed_control_set_nocache). Na live-u WP Rocket ionako ne kešira
 * URL-ove sa nepoznatim parametrima, ali LiteSpeed kešira i URL-ove sa parametrima, pa je ovo obavezno.
 */
add_action(
    'template_redirect',
    static function () {
        if ( ! isset( $_GET['_ppp'] ) && ! is_preview() ) {
            return;
        }
        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true );
        }
        do_action( 'litespeed_control_set_nocache', 'pregled posta (Public Post Preview)' );
        if ( ! headers_sent() ) {
            nocache_headers();
            header( 'X-LiteSpeed-Cache-Control: no-cache' );
        }
    },
    1
);

/** Ceo keš stranica (WP Rocket + LiteSpeed). Samo granični dani kampanje i izmena podešavanja. */
function pzfilm_campaign_purge_all() {
    $done = array();
    if ( function_exists( 'rocket_clean_domain' ) ) {
        rocket_clean_domain();
        $done[] = 'wp-rocket';
    }
    if ( defined( 'LSCWP_V' ) || has_action( 'litespeed_purge_all' ) ) {
        do_action( 'litespeed_purge_all' );
        $done[] = 'litespeed';
    }
    update_option( 'pzfilm_campaign_last_purge', array( 'time' => time(), 'done' => $done ), false );
    return $done;
}

/**
 * WP-Cron 00:05 (isti događaj kao Filmske premijere, koji svaki dan čisti naslovnu): na dan početka sponzora žanra
 * i dan posle kraja čisti se ceo keš, da kategorija dobije ili izgubi baner tog jutra.
 */
add_action(
    PZFILM_PREM_CRON_HOOK,
    static function () {
        $today = pzfilm_premiere_today();
        $s     = pzfilm_genre_sponsor_settings();
        if ( '' === $s['from'] || '' === $s['to'] ) {
            return;
        }
        $after = ( new DateTimeImmutable( $s['to'], pzfilm_tv_tz() ) )->modify( '+1 day' )->format( 'Y-m-d' );
        if ( $today === $s['from'] || $today === $after ) {
            pzfilm_campaign_purge_all();
        }
    },
    20
);

/* =========================================================================
 * Uvoz TV termina (JSON ili CSV) – koristi ga PZ SEO alati i `wp pz import-tv`
 * ====================================================================== */

/**
 * CSV → niz kao JSON. Zaglavlje: tmdb_id,kanal,termini,link,opis,placeno
 * termini: "2026-12-25 21:00 premijera; 2026-12-28 23:40"; placeno: da/ne/1/0.
 */
function pzfilm_tv_parse_csv( $text ) {
    $fh = fopen( 'php://temp', 'r+' );
    fwrite( $fh, preg_replace( '/^\xEF\xBB\xBF/', '', (string) $text ) );
    rewind( $fh );
    $head = fgetcsv( $fh, 0, ',', '"', '\\' );
    if ( ! $head ) {
        return array();
    }
    $head = array_map( static fn( $h ) => sanitize_key( remove_accents( (string) $h ) ), $head );
    $rows = array();
    while ( false !== ( $r = fgetcsv( $fh, 0, ',', '"', '\\' ) ) ) {
        if ( array( null ) === $r ) {
            continue;
        }
        $row = array_combine( $head, array_pad( array_slice( $r, 0, count( $head ) ), count( $head ), '' ) );
        $row['termini'] = pzfilm_tv_lines_to_airings( $row['termini'] ?? '' );
        $rows[]         = $row;
    }
    fclose( $fh );
    return $rows;
}

/**
 * Uvoz: [['tmdb_id', 'kanal', 'termini' => [['datum' => '2026-12-25 21:00', 'premijera' => true], …], 'link', 'opis', 'placeno'], …]
 * ili {"filmovi": [...]}. Film se traži po TMDb ID-ju (meta movie_id); filmovi kojih nema na sajtu se preskaču.
 * Upis menja sva TV polja filma (termini se zamenjuju celom listom iz fajla; prazan link/opis briše polje).
 */
function pzfilm_tv_import( $data, $dry_run = true ) {
    $list   = isset( $data['filmovi'] ) && is_array( $data['filmovi'] ) ? $data['filmovi'] : $data;
    $report = array( 'dry_run' => $dry_run, 'total' => 0, 'valid' => 0, 'invalid' => 0, 'missing' => 0, 'written' => 0, 'rows' => array() );
    foreach ( (array) $list as $f ) {
        if ( ! is_array( $f ) ) {
            continue;
        }
        $report['total']++;
        $tmdb = absint( $f['tmdb_id'] ?? 0 );
        $row  = array( 'tmdb_id' => $tmdb, 'title' => (string) ( $f['naslov'] ?? '' ), 'post_id' => 0, 'status' => '', 'messages' => array() );
        $airings = pzfilm_tv_normalize_airings( $f['termini'] ?? array() );
        $raw_cnt = is_array( $f['termini'] ?? null ) ? count( $f['termini'] ) : 0;
        if ( ! $tmdb ) {
            $row['messages'][] = 'nema TMDb ID-ja';
        }
        if ( ! $airings ) {
            $row['messages'][] = 'nema ispravnih termina';
        } elseif ( $raw_cnt > count( $airings ) ) {
            $row['messages'][] = ( $raw_cnt - count( $airings ) ) . ' termin(a) neispravno ili dupli';
        }
        $blurb_raw = trim( (string) ( $f['opis'] ?? '' ) );
        $values    = array(
            'pz_tv_channel'   => pzfilm_tv_sanitize( $f['kanal'] ?? '', 'text' ),
            'pz_tv_title'     => pzfilm_tv_sanitize( $f['naziv_na_kanalu'] ?? '', 'text' ), // v4.14.6
            'pz_tv_airings'   => pzfilm_tv_sanitize( $airings, 'airings' ),
            'pz_tv_link'      => pzfilm_tv_sanitize( $f['link'] ?? '', 'url' ),
            'pz_tv_blurb'     => pzfilm_tv_sanitize( $blurb_raw, 'blurb' ),
            'pz_tv_sponsored' => pzfilm_tv_sanitize( is_bool( $f['placeno'] ?? null ) ? ( $f['placeno'] ? '1' : '' ) : ( $f['placeno'] ?? '' ), 'bool' ),
        );
        if ( mb_strlen( $blurb_raw ) > PZFILM_TV_BLURB_MAX ) {
            $row['messages'][] = 'opis skraćen na ' . PZFILM_TV_BLURB_MAX . ' znakova';
        }
        if ( '' !== (string) ( $f['link'] ?? '' ) && '' === $values['pz_tv_link'] ) {
            $row['messages'][] = 'link nije ispravan URL';
        }
        if ( ! $tmdb || ! $airings ) {
            $row['status'] = 'greška';
            $report['invalid']++;
            $report['rows'][] = $row;
            continue;
        }
        $ids = get_posts( array( 'post_type' => 'movie', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => 'movie_id', 'meta_value' => (string) $tmdb ) );
        if ( ! $ids ) {
            $row['status']     = 'nema na sajtu';
            $row['messages'][] = 'dodaj film: Filmovi → Dodaj sa TMDb-a, TMDb ID ' . $tmdb . ', pa ponovi uvoz';
            $report['missing']++;
            $report['rows'][] = $row;
            continue;
        }
        $row['post_id'] = (int) $ids[0];
        $row['title']   = pzfilm_plain_title( $ids[0] );
        $report['valid']++;
        $lines = array();
        foreach ( $airings as $a ) {
            $lines[] = pzfilm_tv_parse_time( $a['start'] )->format( 'd.m.Y. H:i' ) . ( $a['pz_tv_premiere'] ? ' (premijera)' : '' );
        }
        $row['messages'][] = ( '' !== $values['pz_tv_title'] ? 'naziv na kanalu „' . $values['pz_tv_title'] . '“, ' : '' ) . implode( ', ', $lines );
        if ( ! $dry_run ) {
            foreach ( $values as $key => $val ) {
                if ( '' === $val ) {
                    delete_post_meta( $row['post_id'], $key );
                } else {
                    update_post_meta( $row['post_id'], $key, wp_slash( $val ) );
                }
            }
            $report['written']++;
            $row['status'] = 'upisano';
        } else {
            $row['status'] = 'spremno';
        }
        $report['rows'][] = $row;
    }
    return $report;
}
