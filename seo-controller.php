<?php
/**
 * SEO higijena (B1): tačno jedan izvor za svaki head tag.
 *
 * Podela (dogovoreno):
 *   - Yoast:  canonical, robots (uključujući postojeće noindex-e), rel prev/next, schema graf
 *             (WebSite, Organization, WebPage, BreadcrumbList...).
 *   - Tema:   <title>, meta description, Open Graph, Twitter Card i Movie/Person JSON-LD koji se
 *             ubacuje U Yoast graf (wpseo_schema_graph), bez posebnog WebSite čvora teme.
 *   - Kad Yoast NIJE aktivan (npr. lokalno bez plugina), tema i dalje ispisuje sve sama (fallback).
 *
 * Tema poštuje ručno unete Yoast vrednosti (SEO naslov / meta opis) na postovima, stranicama,
 * kategorijama i početnoj - vidi pzfilm_yoast_manual_title() / pzfilm_yoast_manual_description().
 */

function pzfilm_yoast_active() {
    return defined( 'WPSEO_VERSION' );
}

/**
 * Iz Yoast izlaza uklanja sve što ispisuje tema: title, meta description, OG, Twitter i Slack
 * (twitter:label "Est. reading time"). Canonical, robots, rel prev/next, schema i verifikacije ostaju.
 */
add_filter(
    'wpseo_frontend_presenters',
    static function ( $presenters ) {
        return array_values(
            array_filter(
                (array) $presenters,
                static function ( $presenter ) {
                    $class = is_object( $presenter ) ? get_class( $presenter ) : '';
                    foreach ( array( '\\Open_Graph\\', '\\Twitter\\', '\\Slack\\' ) as $ns ) {
                        if ( false !== strpos( $class, $ns ) ) {
                            return false;
                        }
                    }
                    return ! in_array(
                        $class,
                        array(
                            'Yoast\\WP\\SEO\\Presenters\\Title_Presenter',
                            'Yoast\\WP\\SEO\\Presenters\\Meta_Description_Presenter',
                        ),
                        true
                    );
                }
            )
        );
    },
    20
);

/** Rezervna zaštita: čak i ako neki presenter promakne, Yoast ne ispisuje svoj opis. */
add_filter( 'wpseo_metadesc', '__return_false', 20 );

/**
 * Movie / Person čvor koji tema napravi u app.blade.php ubacuje se u Yoast graf, i povezuje sa
 * WebPage čvorom (mainEntity). Jezik grafa: sr-RS (Yoast inače piše en-US iz podešavanja sajta).
 */
add_filter(
    'wpseo_schema_graph',
    static function ( $graph ) {
        if ( ! is_array( $graph ) ) {
            return $graph;
        }

        $node = $GLOBALS['pzfilm_page_schema'] ?? null;
        if ( is_array( $node ) && ! empty( $node['@type'] ) ) {
            unset( $node['@context'] );
            $node_id = ( $node['url'] ?? home_url( '/' ) ) . '#' . strtolower( (string) $node['@type'] );
            $node['@id'] = $node_id;

            foreach ( $graph as $i => $piece ) {
                $type = $piece['@type'] ?? '';
                $types = is_array( $type ) ? $type : array( $type );
                if ( in_array( 'WebPage', $types, true ) || in_array( 'ProfilePage', $types, true ) || in_array( 'ItemPage', $types, true ) ) {
                    $graph[ $i ]['mainEntity'] = array( '@id' => $node_id );
                }
            }
            $graph[] = $node;
        }

        array_walk_recursive(
            $graph,
            static function ( &$value, $key ) {
                if ( 'inLanguage' === $key ) {
                    $value = 'sr-RS';
                }
            }
        );

        return $graph;
    },
    20
);

/** Prikazuje Yoast promenljive (%%title%%, %%sep%% ...) kao Yoast. */
function pzfilm_yoast_render( $value, $object = null ) {
    $value = trim( (string) $value );
    if ( '' === $value ) {
        return '';
    }
    if ( function_exists( 'wpseo_replace_vars' ) && false !== strpos( $value, '%%' ) ) {
        $value = wpseo_replace_vars( $value, $object ?: array() );
    }
    return trim( wp_strip_all_tags( html_entity_decode( $value, ENT_QUOTES, 'UTF-8' ) ) );
}

/**
 * Ručno uneta Yoast vrednost za trenutnu stranicu ('title' ili 'desc'), ili '' ako je nema.
 * Pokriva: post/page (post meta), kategoriju (wpseo_taxonomy_meta) i početnu
 * (statična stranica => njena post meta; inače wpseo_titles title-home-wpseo / metadesc-home-wpseo).
 */
function pzfilm_yoast_manual_value( $field ) {
    if ( ! pzfilm_yoast_active() ) {
        return '';
    }

    $post_key = 'title' === $field ? '_yoast_wpseo_title' : '_yoast_wpseo_metadesc';

    if ( is_front_page() && 'page' === get_option( 'show_on_front' ) ) {
        $page_id = (int) get_option( 'page_on_front' );
        return $page_id ? pzfilm_yoast_render( get_post_meta( $page_id, $post_key, true ), get_post( $page_id ) ) : '';
    }

    if ( is_front_page() || is_home() ) {
        $titles = get_option( 'wpseo_titles' );
        $key = 'title' === $field ? 'title-home-wpseo' : 'metadesc-home-wpseo';
        return is_array( $titles ) ? pzfilm_yoast_render( $titles[ $key ] ?? '' ) : '';
    }

    // Filmovi i glumci imaju sopstvene formule (B2/B3); ručne Yoast vrednosti važe za postove i stranice.
    if ( is_singular( array( 'post', 'page' ) ) ) {
        $post = get_queried_object();
        return $post instanceof WP_Post ? pzfilm_yoast_render( get_post_meta( $post->ID, $post_key, true ), $post ) : '';
    }

    if ( is_category() || is_tag() || is_tax() ) {
        $term = get_queried_object();
        if ( $term instanceof WP_Term ) {
            $meta = get_option( 'wpseo_taxonomy_meta' );
            $raw = $meta[ $term->taxonomy ][ $term->term_id ][ 'title' === $field ? 'wpseo_title' : 'wpseo_desc' ] ?? '';
            return pzfilm_yoast_render( $raw, $term );
        }
    }

    return '';
}

function pzfilm_yoast_manual_title() {
    return pzfilm_yoast_manual_value( 'title' );
}

function pzfilm_yoast_manual_description() {
    return pzfilm_yoast_manual_value( 'desc' );
}

/** Bez Yoast-a tema sama ispisuje robots; core-ov wp_robots ('max-image-preview:large') bi bio drugi tag. */
add_action(
    'wp',
    static function () {
        if ( ! pzfilm_yoast_active() ) {
            remove_action( 'wp_head', 'wp_robots', 1 );
        }
    }
);

/**
 * v4 (C3): autori u schema grafu (dopuna Yoast čvorova, bez novih/duplih čvorova).
 *  - Post: Article.author dobija i name + url (stranica autora), ne samo @id.
 *  - Stranica autora: ProfilePage.mainEntity -> Person; srpski naziv stranice; Person.url (+ opis iz
 *    WP biografije ako postoji).
 */
add_filter(
    'wpseo_schema_graph',
    static function ( $graph ) {
        if ( ! is_array( $graph ) ) {
            return $graph;
        }
        $types_of = static function ( $piece ) {
            $t = $piece['@type'] ?? '';
            return is_array( $t ) ? $t : array( $t );
        };

        if ( is_singular( 'post' ) ) {
            $author_id = (int) get_post_field( 'post_author', get_queried_object_id() );
            foreach ( $graph as $i => $piece ) {
                if ( in_array( 'Article', $types_of( $piece ), true ) && $author_id ) {
                    $graph[ $i ]['author'] = array_filter(
                        array(
                            '@id'  => $piece['author']['@id'] ?? null,
                            'name' => get_the_author_meta( 'display_name', $author_id ),
                            'url'  => get_author_posts_url( $author_id ),
                        )
                    );
                }
            }
        }

        if ( is_author() ) {
            $user = get_queried_object();
            if ( $user instanceof WP_User ) {
                $person_id = null;
                foreach ( $graph as $i => $piece ) {
                    if ( in_array( 'Person', $types_of( $piece ), true ) && ( $piece['name'] ?? '' ) === $user->display_name ) {
                        $person_id = $piece['@id'] ?? null;
                        $graph[ $i ]['url'] = get_author_posts_url( $user->ID );
                        $bio = trim( wp_strip_all_tags( (string) get_the_author_meta( 'description', $user->ID ) ) );
                        if ( '' !== $bio ) {
                            $graph[ $i ]['description'] = $bio;
                        }
                    }
                }
                foreach ( $graph as $i => $piece ) {
                    if ( in_array( 'ProfilePage', $types_of( $piece ), true ) ) {
                        $graph[ $i ]['name'] = $user->display_name . ' – autor na Preporuka za film';
                        if ( $person_id ) {
                            $graph[ $i ]['mainEntity'] = array( '@id' => $person_id );
                        }
                    }
                }
            }
        }
        return $graph;
    },
    25
);

/**
 * v4 (C1): /blog/ je WP stranica sa šablonom koji sam paginira (/blog/page/2/). Yoast za statičnu
 * stranicu daje canonical bez broja strane - ovde svaka strana dobija sopstveni canonical (kao arhive).
 */
add_filter(
    'wpseo_canonical',
    static function ( $canonical ) {
        $paged = max( (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
        if ( is_page( 'blog' ) && $paged > 1 ) {
            return get_pagenum_link( $paged );
        }
        return $canonical;
    },
    20
);
