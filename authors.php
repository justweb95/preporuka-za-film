<?php
/**
 * v4.6 (5): autori.
 *  - Polje "Fotografija autora" u profilu korisnika (wp-admin -> Korisnici), izbor slike iz biblioteke medija.
 *    Meta: pz_author_photo (ID priloga).
 *  - pzfilm_author_avatar(): prava fotografija ako postoji, inače krug sa inicijalima (inline SVG, bez Gravatar-a).
 *  - Person.image u schemi samo kad postoji prava fotografija (Yoast inače stavlja Gravatar - uklanja se).
 *  - Arhiva autora bez objavljenih postova vraća 404 (WordPress za postojećeg korisnika inače daje praznu
 *    stranicu sa statusom 200). Ništa se ne preusmerava.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** ID priloga sa fotografijom autora ili 0. */
function pzfilm_author_photo_id( $user_id ) {
    $id = (int) get_user_meta( (int) $user_id, 'pz_author_photo', true );
    return ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
}

/** URL fotografije autora ('' ako je nema). */
function pzfilm_author_photo_url( $user_id, $size = 'medium' ) {
    $id = pzfilm_author_photo_id( $user_id );
    return $id ? (string) wp_get_attachment_image_url( $id, $size ) : '';
}

/** Inicijali iz prikazanog imena: "Pavle Pesic" -> "PP", "Luka" -> "L". */
function pzfilm_author_initials( $name ) {
    $parts    = preg_split( '/\s+/u', trim( (string) $name ), -1, PREG_SPLIT_NO_EMPTY );
    $initials = '';
    foreach ( array_slice( $parts, 0, 2 ) as $p ) {
        $initials .= mb_strtoupper( mb_substr( $p, 0, 1 ) );
    }
    return '' !== $initials ? $initials : 'PZ';
}

/**
 * HTML avatara autora: <img> fotografije ili inline SVG sa inicijalima (boje sajta).
 *
 * @param int    $user_id
 * @param int    $size  širina i visina u px
 * @param string $class klasa elementa
 */
function pzfilm_author_avatar( $user_id, $size = 96, $class = 'pz-author-avatar-img' ) {
    $user_id = (int) $user_id;
    $name    = (string) get_the_author_meta( 'display_name', $user_id );
    $photo   = pzfilm_author_photo_id( $user_id );
    if ( $photo ) {
        return wp_get_attachment_image(
            $photo,
            $size > 150 ? 'medium' : 'thumbnail',
            false,
            array(
                'class'    => $class,
                'width'    => $size,
                'height'   => $size,
                'alt'      => $name,
                'loading'  => 'lazy',
                'decoding' => 'async',
            )
        );
    }
    $initials = pzfilm_author_initials( $name );
    $font     = mb_strlen( $initials ) > 1 ? 38 : 46;
    return sprintf(
        '<svg class="%1$s pz-author-initials" width="%2$d" height="%2$d" viewBox="0 0 100 100" role="img" aria-label="%3$s">'
        . '<defs><linearGradient id="pzag%4$d" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#18BF7C"/><stop offset="1" stop-color="#0B6E4F"/></linearGradient></defs>'
        . '<circle cx="50" cy="50" r="50" fill="url(#pzag%4$d)"/>'
        . '<text x="50" y="50" dy=".35em" text-anchor="middle" font-family="Red Hat Display, Arial, sans-serif" font-weight="800" font-size="%5$d" fill="#06131E">%6$s</text>'
        . '</svg>',
        esc_attr( $class ),
        (int) $size,
        esc_attr( $name ),
        $user_id,
        $font,
        esc_html( $initials )
    );
}

/* ---------- Polje u profilu korisnika ---------- */

function pzfilm_author_photo_field( $user ) {
    if ( ! user_can( $user, 'edit_posts' ) || ! current_user_can( 'edit_user', $user->ID ) ) {
        return;
    }
    $id  = pzfilm_author_photo_id( $user->ID );
    $url = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
    wp_nonce_field( 'pz_author_photo', 'pz_author_photo_nonce' );
    ?>
    <h2>Preporuka za film</h2>
    <table class="form-table" role="presentation">
        <tr>
            <th><label for="pz_author_photo">Fotografija autora</label></th>
            <td>
                <input type="hidden" name="pz_author_photo" id="pz_author_photo" value="<?php echo esc_attr( $id ?: '' ); ?>">
                <img id="pz_author_photo_preview" src="<?php echo esc_url( $url ); ?>" alt="" style="width:96px;height:96px;border-radius:50%;object-fit:cover;<?php echo $url ? '' : 'display:none;'; ?>">
                <p>
                    <button type="button" class="button" id="pz_author_photo_pick">Izaberi sliku</button>
                    <button type="button" class="button-link-delete" id="pz_author_photo_remove" style="<?php echo $id ? '' : 'display:none;'; ?>">Ukloni</button>
                </p>
                <p class="description">Prikazuje se na stranici autora i uz potpis ispod teksta, i ide u schemu (Person.image). Bez fotografije se prikazuje krug sa inicijalima. Kvadratna slika, najmanje 300×300 px.</p>
            </td>
        </tr>
    </table>
    <script>
    (function () {
        var input = document.getElementById('pz_author_photo');
        var img = document.getElementById('pz_author_photo_preview');
        var remove = document.getElementById('pz_author_photo_remove');
        var frame;
        document.getElementById('pz_author_photo_pick').addEventListener('click', function (e) {
            e.preventDefault();
            if (!window.wp || !wp.media) return;
            if (!frame) {
                frame = wp.media({ title: 'Fotografija autora', button: { text: 'Izaberi' }, library: { type: 'image' }, multiple: false });
                frame.on('select', function () {
                    var a = frame.state().get('selection').first().toJSON();
                    input.value = a.id;
                    img.src = (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url);
                    img.style.display = '';
                    remove.style.display = '';
                });
            }
            frame.open();
        });
        remove.addEventListener('click', function (e) {
            e.preventDefault();
            input.value = '';
            img.style.display = 'none';
            remove.style.display = 'none';
        });
    })();
    </script>
    <?php
}
add_action( 'show_user_profile', 'pzfilm_author_photo_field' );
add_action( 'edit_user_profile', 'pzfilm_author_photo_field' );

add_action(
    'admin_enqueue_scripts',
    static function ( $hook ) {
        if ( in_array( $hook, array( 'profile.php', 'user-edit.php' ), true ) && current_user_can( 'upload_files' ) ) {
            wp_enqueue_media();
        }
    }
);

function pzfilm_author_photo_save( $user_id ) {
    if ( ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['pz_author_photo_nonce'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pz_author_photo_nonce'] ) ), 'pz_author_photo' ) ) {
        return;
    }
    $id = isset( $_POST['pz_author_photo'] ) ? absint( $_POST['pz_author_photo'] ) : 0;
    if ( $id && wp_attachment_is_image( $id ) ) {
        update_user_meta( $user_id, 'pz_author_photo', $id );
    } else {
        delete_user_meta( $user_id, 'pz_author_photo' );
    }
}
add_action( 'personal_options_update', 'pzfilm_author_photo_save' );
add_action( 'edit_user_profile_update', 'pzfilm_author_photo_save' );

/* ---------- Schema: Person.image samo za pravu fotografiju ---------- */

add_filter(
    'wpseo_schema_graph',
    static function ( $graph ) {
        if ( ! is_array( $graph ) ) {
            return $graph;
        }
        foreach ( $graph as $i => $piece ) {
            $types = (array) ( $piece['@type'] ?? array() );
            if ( ! in_array( 'Person', $types, true ) || empty( $piece['name'] ) ) {
                continue;
            }
            $users = get_users(
                array(
                    'search'         => $piece['name'],
                    'search_columns' => array( 'display_name' ),
                    'number'         => 1,
                    'fields'         => array( 'ID' ),
                )
            );
            if ( empty( $users ) ) {
                continue;
            }
            $url = pzfilm_author_photo_url( (int) $users[0]->ID, 'medium' );
            if ( '' !== $url ) {
                $graph[ $i ]['image'] = array(
                    '@type'   => 'ImageObject',
                    'url'     => $url,
                    'caption' => $piece['name'],
                );
            } else {
                unset( $graph[ $i ]['image'] );
            }
        }
        return $graph;
    },
    30
);

/* ---------- Arhiva autora bez postova -> 404 ---------- */

add_action(
    'template_redirect',
    static function () {
        global $wp_query;
        if ( is_author() && ! is_paged() && 0 === (int) $wp_query->post_count ) {
            $wp_query->set_404();
            status_header( 404 );
            nocache_headers();
        }
    },
    1
);
