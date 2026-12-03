<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use App\Controllers\NotificationManager;
/*
|--------------------------------------------------------------------------
| Register The Auto Loader
|--------------------------------------------------------------------------
|
| Composer provides a convenient, automatically generated class loader for
| our theme. We will simply require it into the script here so that we
| don't have to worry about manually loading any of our classes later on.
|
*/

if (! file_exists($composer = __DIR__.'/vendor/autoload.php')) {
    wp_die(__('Error locating autoloader. Please run <code>composer install</code>.', 'sage'));
}

require $composer;

/*
|--------------------------------------------------------------------------
| Register The Bootloader
|--------------------------------------------------------------------------
|
| The first thing we will do is schedule a new Acorn application container
| to boot when WordPress is finished loading the theme. The application
| serves as the "glue" for all the components of Laravel and is
| the IoC container for the system binding all of the various parts.
|
*/

if (! function_exists('\Roots\bootloader')) {
    wp_die(
        __('You need to install Acorn to use this theme.', 'sage'),
        '',
        [
            'link_url' => 'https://roots.io/acorn/docs/installation/',
            'link_text' => __('Acorn Docs: Installation', 'sage'),
        ]
    );
}

\Roots\bootloader()->boot();

/*
|--------------------------------------------------------------------------
| Register Sage Theme Files
|--------------------------------------------------------------------------
|
| Out of the box, Sage ships with categorically named theme files
| containing common functionality and setup to be bootstrapped with your
| theme. Simply add (or remove) files from the array below to change what
| is registered alongside Sage.
|
*/

collect(['setup', 'filters'])
    ->each(function ($file) {
        if (! locate_template($file = "app/{$file}.php", true, true)) {
            wp_die(
                /* translators: %s is replaced with the relative file path */
                sprintf(__('Error locating <code>%s</code> for inclusion.', 'sage'), $file)
            );
        }
    });

// Dot env load
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__); 
$dotenv->load();

// TMDB people (actors/writers/directors)
add_action('init', function () {
    register_post_type(
        'pz_person',
        array(
            'labels' => array(
                'name'          => 'Glumci',
                'singular_name' => 'Glumac',
            ),
            'public'       => true,
            'show_in_rest' => true,
            'has_archive'  => false,
            'rewrite'      => array('slug' => 'glumac'),
            'supports'     => array('title', 'editor', 'thumbnail', 'custom-fields'),
            'menu_icon'    => 'dashicons-admin-users',
        )
    );
});

// Code for handle movie register custom post and saving
require_once get_template_directory() . '/tmdb-service.php';
require_once get_template_directory() . '/movie-genres.php'; // v4.15: do 3 žanra po filmu + glavni žanr
require_once get_template_directory() . '/movie_controler.php';

// SEO: jedan izvor za svaki head tag (tema + Yoast), vidi seo-controller.php
require_once get_template_directory() . '/seo-controller.php';

// B2: stranica filma (dostupnost, trejler, veza sa postovima, SEO) + admin alati / WP-CLI
require_once get_template_directory() . '/movie-page.php';
require_once get_template_directory() . '/admin-tools.php';

// B3: stranica glumca (keš v3, srpski tekstovi, partneri, SEO, uvoz)
require_once get_template_directory() . '/person-page.php';

// Not Activated User Redirect
require_once get_template_directory() . '/auth-controller.php';

// My Profile Controller
require_once get_template_directory() . '/profile-controller.php';

// Game Controller
require_once get_template_directory() . '/games-controller.php';
require_once get_template_directory() . '/pogodi-film-v49.php'; // v4.9: tajmer, bodovi, liste najboljih, niz po žanru
require_once get_template_directory() . '/brza-preporuka.php'; // v4.3: Brza preporuka (anketa) - pozivi

// Google AdSense — konfiguracija reklamnih mesta
require_once get_template_directory() . '/ads-controller.php';
require_once get_template_directory() . '/authors.php'; // v4.6: avatar sa inicijalima, fotografija autora, 404 bez postova
require_once get_template_directory() . '/premijere.php'; // v4.13: sekcija "Filmske premijere" na naslovnoj (polja filma, REST, keš, cron)
require_once get_template_directory() . '/kampanje.php'; // v4.14: plaćene kampanje (TV red, sponzor žanra, sponzorisani tekst)
require_once get_template_directory() . '/poster-color.php'; // v4.13: boja postera za sjaj kartice filma (WP-Cron, GD)



// Star Reviews
// Add star rating field to comment form
function add_star_rating_field() {
    echo '<p class="comment-form-rating">
    <span class="stars-container">
        <input type="radio" name="rating" id="rating-5" value="5">
        <label for="rating-5">
            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="20" viewBox="0 0 21 20" fill="none">
            <circle cx="10.2998" cy="10" r="9.3" stroke="white" stroke-width="1.4"/>
            <mask id="path-2-inside-1_342_1697" fill="white">
                <path d="M5.2998 11C5.2998 11.6566 5.42913 12.3068 5.68041 12.9134C5.93168 13.52 6.29998 14.0712 6.76427 14.5355C7.22856 14.9998 7.77976 15.3681 8.38639 15.6194C8.99301 15.8707 9.6432 16 10.2998 16C10.9564 16 11.6066 15.8707 12.2132 15.6194C12.8198 15.3681 13.371 14.9998 13.8353 14.5355C14.2996 14.0712 14.6679 13.52 14.9192 12.9134C15.1705 12.3068 15.2998 11.6566 15.2998 11L10.2998 11L5.2998 11Z"/>
            </mask>
            <path d="M5.2998 11C5.2998 11.6566 5.42913 12.3068 5.68041 12.9134C5.93168 13.52 6.29998 14.0712 6.76427 14.5355C7.22856 14.9998 7.77976 15.3681 8.38639 15.6194C8.99301 15.8707 9.6432 16 10.2998 16C10.9564 16 11.6066 15.8707 12.2132 15.6194C12.8198 15.3681 13.371 14.9998 13.8353 14.5355C14.2996 14.0712 14.6679 13.52 14.9192 12.9134C15.1705 12.3068 15.2998 11.6566 15.2998 11L10.2998 11L5.2998 11Z" stroke="white" stroke-width="2.8" mask="url(#path-2-inside-1_342_1697)"/>
            <circle cx="7.2998" cy="8" r="1" fill="white"/>
            <circle cx="13.2998" cy="8" r="1" fill="white"/>
            </svg>
            Odličan
        </label>
        
        <input type="radio" name="rating" id="rating-4" value="4">
        <label for="rating-4">
            <svg width="21" height="20" viewBox="0 0 21 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="10.8994" cy="10" r="9.3" stroke="#EDFEEC" stroke-width="1.4"/>
                <path fill-rule="evenodd" clip-rule="evenodd" d="M14.3593 12C13.9259 13.5017 12.5412 14.6 10.9 14.6C9.25874 14.6 7.87403 13.5017 7.44069 12H6C6.46327 14.2822 8.48102 16 10.9 16C13.3189 16 15.3367 14.2822 15.8 12H14.3593Z" fill="#EDFEEC"/>
                <circle cx="7.89941" cy="8" r="1" fill="#EDFEEC"/>
                <circle cx="13.8994" cy="8" r="1" fill="#EDFEEC"/>
            </svg>
            Vrlo Dobar
        </label>
        
        <input type="radio" name="rating" id="rating-3" value="3">
        <label for="rating-3">
            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="20" viewBox="0 0 21 20" fill="none">
                <circle cx="10.5" cy="10" r="9.3" stroke="#EDFEEC" stroke-width="1.4"/>
                <circle cx="7.5" cy="8" r="1" fill="#EDFEEC"/>
                <circle cx="13.5" cy="8" r="1" fill="#EDFEEC"/>
                <path fill-rule="evenodd" clip-rule="evenodd" d="M14.5 13.6998H6.5V12.2998H14.5V13.6998Z" fill="#EDFEEC"/>
            </svg>
            Prosek
        </label>
        
        <input type="radio" name="rating" id="rating-2" value="2">
        <label for="rating-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="20" viewBox="0 0 21 20" fill="none">
                <circle cx="10.5996" cy="10" r="9.3" stroke="#EDFEEC" stroke-width="1.4"/>
                <circle cx="7.59961" cy="8" r="1" fill="#EDFEEC"/>
                <circle cx="13.5996" cy="8" r="1" fill="#EDFEEC"/>
                <path fill-rule="evenodd" clip-rule="evenodd" d="M10.0508 13.0503C8.91342 13.3916 7.98952 13.9625 7.0197 14.6899L6.17969 13.5699C7.20986 12.7972 8.28596 12.1182 9.64855 11.7094C11.0122 11.3003 12.6135 11.1761 14.6865 11.4353L14.5129 12.8245C12.5859 12.5836 11.1872 12.7094 10.0508 13.0503Z" fill="#EDFEEC"/>
            </svg>
            Loš
        </label>
        
        <input type="radio" name="rating" id="rating-1" value="1">
        <label for="rating-1">
            <svg xmlns="http://www.w3.org/2000/svg" width="21" height="20" viewBox="0 0 21 20" fill="none">
                <circle cx="10.7012" cy="10" r="9.3" stroke="#EDFEEC" stroke-width="1.4"/>
                <path fill-rule="evenodd" clip-rule="evenodd" d="M14.0604 15C13.6271 13.4983 12.2424 12.4 10.6012 12.4C8.95992 12.4 7.5752 13.4983 7.14186 15H5.70117C6.16444 12.7178 8.1822 11 10.6012 11C13.0201 11 15.0379 12.7178 15.5011 15H14.0604Z" fill="#EDFEEC"/>
                <circle cx="7.70117" cy="8" r="1" fill="#EDFEEC"/>
                <circle cx="13.7012" cy="8" r="1" fill="#EDFEEC"/>
            </svg>
            Užasan
        </label>
    </span>
    </p>';
}
add_action( 'comment_form_logged_in_after', 'add_star_rating_field' );
add_action( 'comment_form_after_fields', 'add_star_rating_field' );


// Save star rating value with comment
function save_star_rating( $comment_id ) {
    if ( isset( $_POST['rating'] ) ) {
        $rating = intval( $_POST['rating'] );
        add_comment_meta( $comment_id, 'rating', $rating );
    }
}
add_action( 'comment_post', 'save_star_rating' );

// Display star rating in comments
function display_star_rating( $comment_text, $comment ) {
    $rating = get_comment_meta( $comment->comment_ID, 'rating', true );
    if ( $rating ) {
        $stars = '';
        for ( $i = 1; $i <= 5; $i++ ) {
            $stars .= ( $i <= $rating ) ? '★' : '☆';
        }
        $comment_text .= '<div class="star-rating">' . $stars . '</div>';
    }
    return $comment_text;
}
add_filter( 'comment_text', 'display_star_rating', 10, 2 );


add_action('save_post_movie', function($post_id) {
    if (isset($_POST['our_recommendations'])) {
        update_post_meta($post_id, 'our_recommendations', 'true');
    } else {
        update_post_meta($post_id, 'our_recommendations', 'false');
    }
});



// Custom pagination rewrite rule
// function custom_movie_pagination_rewrite() {
//     // Rewrite rule for category-based pagination for movie post type
//     add_rewrite_rule(
//         '^category/([^/]+)/page/([0-9]+)/?$',
//         'index.php?category_name=$matches[1]&paged=$matches[2]&post_type=movie',
//         'top'
//     );
// }
// add_action('init', 'custom_movie_pagination_rewrite');

// // Flush rewrite rules on theme activation
// function custom_flush_rewrite_rules() {
//     custom_movie_pagination_rewrite();
//     flush_rewrite_rules();
// }
// add_action('after_switch_theme', 'custom_flush_rewrite_rules');
// add_action('init', 'custom_flush_rewrite_rules');


// function myprefix_modify_movie_category_archive( $query ) {
//     // Only modify the main query on the front end on category archives
//     if ( ! is_admin() && $query->is_main_query() && $query->is_category() ) {
//       // Set the query to pull the 'movie' post type posts
//       $query->set( 'post_type', 'movie' );
//       $query->set( 'posts_per_page', 20 );
//     }
//   }
//   add_action( 'pre_get_posts', 'myprefix_modify_movie_category_archive' );





function modify_category_and_blog_archive( $query ) {
    if ( ! is_admin() && $query->is_main_query() ) {
        // Check if it's the 'vesti' category and has a parent category 'blog'
        if ( $query->is_category('vesti') ) {
            // Get the current category object
            $current_cat = get_queried_object();
            // Check if the parent category is 'blog' (by slug)
            if ( $current_cat && $current_cat->parent ) {
                $parent_cat = get_term( $current_cat->parent, 'category' );
                if ( $parent_cat->slug === 'blog' ) {
                    // Show ONLY 'post' type for this specific category
                    $query->set( 'post_type', 'post' );
                    $query->set( 'posts_per_page', 20 );
                    return; // Exit early to avoid conflicting rules
                }
            }
        }
        
        // Default behavior for other categories and the blog posts index
        if ( $query->is_category() || $query->is_home() ) {
            // Include both 'movie' and 'post'
            $query->set( 'post_type', array( 'movie', 'post' ) );
            $query->set( 'posts_per_page', 20 );
        }
    }
}
add_action( 'pre_get_posts', 'modify_category_and_blog_archive' );




add_action('phpmailer_init', function ($phpmailer) {
    $php_mailer_username = env('PHP_MAILER_USERNAME');
    $php_mailer_password = env('PHP_MAILER_PASSWORD');

    $phpmailer->isSMTP();
    $phpmailer->Host       = 'mail.preporukazafilm.com'; // SMTP server
    $phpmailer->SMTPAuth   = true;
    $phpmailer->Port       = 465; // SMTP port
    $phpmailer->Username   = $php_mailer_username; // SMTP username
    $phpmailer->Password   = $php_mailer_password; // SMTP password
    $phpmailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Use SSL/TLS
    $phpmailer->From       = 'info@preporukazafilm.com'; // From email address
    $phpmailer->FromName   = 'Preporuka Za Film'; // From name
});


function custom_query_override($query) {
    if (!is_admin() && $query->is_main_query()) {
        if (is_category(array('vesti', 'recenzije', 'top-liste'))) {
            $query->set('posts_per_page', 6); // Show 6 posts per page
        }
    }
}
add_action('pre_get_posts', 'custom_query_override');




function enqueue_profile_main_js() {
    // v4.6: ranije se ovde učitavao SIROV resources/scripts/profile/profile-main.js (ES modul bez type="module")
    // -> greška "Cannot use import statement outside a module" u konzoli na svakoj stranici i jedan zahtev više.
    // Isti kod je već u app.js (import enableUserProfile). Ostaje samo prazan handle koji nosi ajax_object.
    wp_register_script('profile-main', false, array(), null, true);
    wp_enqueue_script('profile-main');


    wp_localize_script('profile-main', 'ajax_object', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'security' => wp_create_nonce('google_token_login_nonce')
    ));
}
add_action('wp_enqueue_scripts', 'enqueue_profile_main_js');

// functions.php

function pzfilm_enqueue_global_js_data() {
    // Register a dummy global script (or attach to a main theme script)
    wp_register_script('pzfilm-global', '', [], null, true);

    // Localize the script with data to be available in all JS
    wp_localize_script('pzfilm-global', 'pzfilm_globals', [
        'ajaxurl' => admin_url('admin-ajax.php'),
        'site_url' => get_site_url(),
        'theme_uri' => get_template_directory_uri(),
        'current_user_id' => get_current_user_id(),
        'nonce' => wp_create_nonce('pzfilm_global_nonce'),
        'delete_nonce' => wp_create_nonce('user_delete_action'), // dedicated
    ]);

    wp_enqueue_script('pzfilm-global');
}
add_action('wp_enqueue_scripts', 'pzfilm_enqueue_global_js_data');


add_action('init', function() {
    if (!isset($_SERVER['HTTP_ORIGIN'])) {
        return;
    }

    $origin = wp_unslash($_SERVER['HTTP_ORIGIN']);
    $allowed_origins = [
        'http://localhost:4000',
        'https://preporukazafilm.com',
        'https://staging.preporukazafilm.com',
    ];

    if (!in_array($origin, $allowed_origins, true)) {
        return;
    }

    header('Vary: Origin');
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-WP-Nonce, X-Requested-With');

    $is_ajax_request = isset($_REQUEST['action']) || (
        isset($_SERVER['REQUEST_URI'])
        && strpos(wp_unslash($_SERVER['REQUEST_URI']), 'admin-ajax.php') !== false
    );

    if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS' && $is_ajax_request) {
        status_header(200);
        exit;
    }
});


/**
 * Create a notification when a new blog post is published
 */
add_action('publish_post', function($post_id) {
    $post = get_post($post_id);

    if ($post && $post->post_type === 'post') {
        $title   = 'Novi blog post!';
        $message = 'Pogledajte naš najnoviji blog post: ' . get_the_title($post_id);
        $icon    = 'star';
        $type    = 'marketing';
        $expires = 7; // expires in 7 days
        $link    = get_permalink($post_id); // link to the post

        if (class_exists(NotificationManager::class)) {
            $notificationManager = new NotificationManager(null); // broadcast
            $notificationManager->addNotification(
                null,       // user_id = null → all users
                $type,
                $title,
                $message,
                $icon,
                $expires,
                $link       // pass the post URL
            );
        }
    }
});

// ========================================
// AUTOMATSKI ALT TEXT ZA FEATURED IMAGES
// ========================================
function auto_image_alt_text($attr, $attachment, $size) {
    if (!empty($attr['alt'])) {
        return $attr;
    }

    $parent_post = get_post($attachment->post_parent);
    if ($parent_post) {
        $post_title = $parent_post->post_title;
        $categories = 'movie' === $parent_post->post_type ? pzfilm_movie_genre_terms($parent_post->ID) : []; // v4.15: glavni žanr
        if (!$categories) {
            $categories = get_the_category($parent_post->ID);
        }

        if (!empty($categories)) {
            // v4.6: gramatički naziv žanra ("Get Hard - Komedije, preporuka") umesto "Komedija film preporuka".
            $attr['alt'] = $post_title . ' - ' . pzfilm_genre_plural($categories[0]->slug, $categories[0]->name) . ', preporuka';
        } else {
            $attr['alt'] = $post_title . ' - Film preporuka';
        }
    } else {
        $attr['alt'] = get_the_title($attachment->ID);
    }

    return $attr;
}
add_filter('wp_get_attachment_image_attributes', 'auto_image_alt_text', 10, 3);



add_action('wp_ajax_call_perplexity', 'pzfilm_call_perplexity');
add_action('wp_ajax_nopriv_call_perplexity', 'pzfilm_call_perplexity');

function pzfilm_call_perplexity() {

    if (
        !isset($_POST['nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'pzfilm_global_nonce')
    ) {
        wp_send_json_error('Invalid request', 403);
    }

    if (empty($_POST['prompt'])) {
        wp_send_json_error('Prompt missing');
    }

    // Plaćeni Perplexity poziv - ograničenje po IP-u (isti mehanizam kao save_movie).
    pzfilm_rate_limit_or_die('call_perplexity', 30);

    $prompt = wp_unslash($_POST['prompt']);
    // Proxy nije opšti AI servis: odbij preduge upite (napredna pretraga sa dugim listama odgledanih ostaje ispod ovoga).
    if (strlen($prompt) > 20000) {
        wp_send_json_error('Prompt too long', 400);
    }
    $is_advanced = isset($_POST['advanced']) && wp_unslash($_POST['advanced']) === '1';
    $api_key = env('PERPLEXITY_API_KEY') ?: getenv('PERPLEXITY_API_KEY') ?: env('PUBLIC_PERPLEXITY_API_KEY');

    if (empty($api_key)) {
        wp_send_json_error('Perplexity API key missing on server');
    }

    $payload = [
        'model' => 'sonar',
        'messages' => [
            [
                'role' => 'system',
                'content' => $is_advanced
                    ? 'You are a helpful movie recommendation expert. Return ONLY valid JSON matching this exact format: an array of objects with keys "movie_title" (string) and "movie_year" (integer). No extra text.'
                    : 'You are a helpful movie recommendation expert, skilled at understanding user preferences and using the TMDB API.',
            ],
            [
                'role' => 'user',
                'content' => $prompt,
            ],
        ],
        'max_tokens' => $is_advanced ? 1700 : 500,
        'temperature' => 0.4,
        'top_p' => 0.9,
    ];

    if ($is_advanced) {
        $payload['search_domain_filter'] = [
            'themoviedb.org',
            'imdb.com',
            'rottentomatoes.com',
            'metacritic.com',
            'letterboxd.com',
        ];

        $payload['response_format'] = [
            'type' => 'json_schema',
            'json_schema' => [
                'schema' => [
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => 5,
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['movie_title', 'movie_year'],
                        'properties' => [
                            'movie_title' => ['type' => 'string'],
                            'movie_year' => ['type' => 'integer'],
                        ],
                    ],
                ],
            ],
        ];
    }

    $response = wp_remote_post(
        'https://api.perplexity.ai/chat/completions',
        [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json'
            ],
            'body' => wp_json_encode($payload),
            'timeout' => 60
        ]
    );

    if (is_wp_error($response)) {
        wp_send_json_error($response->get_error_message());
    }

    $status_code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    $decoded_body = json_decode($body, true);

    if ($status_code >= 400) {
        $error_message = is_array($decoded_body) && isset($decoded_body['error']['message'])
            ? $decoded_body['error']['message']
            : $body;

        wp_send_json_error($error_message, $status_code);
    }

    wp_send_json_success($decoded_body);
}

// v4.5 (brzina): WordPress emoji skripta i stilovi se ne koriste u temi (6 KB JS + inline CSS na svakoj stranici).
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');

// v4.6 (4): CSS blok editora (wp-block-library, global-styles, classic-theme-styles) samo gde treba.
// Postovi se pišu u klasičnom editoru; blokove (<!-- wp:) imaju samo neke stranice (npr. Privacy Policy),
// pa na tim stranicama CSS ostaje (has_blocks proverava sadržaj stranice koja se prikazuje).
// WP 7 global-styles štampa u wp_footer i prebacuje u <head> (wp_hoist_late_printed_styles), pa se uklanja i ta akcija.
add_action('template_redirect', static function () {
    if (is_singular() && has_blocks((int) get_queried_object_id())) {
        return;
    }
    remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
    remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
    add_action('wp_enqueue_scripts', static function () {
        foreach (['wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'core-block-supports'] as $pz_handle) {
            wp_dequeue_style($pz_handle);
        }
    }, 100);
});

/**
 * v4.6 (3): digrafi Lj, Nj, Dž. Naziv termina u bazi je "LJubavni" (obična slova L i J) - pri ispisu se
 * normalizuje u "Ljubavni". Unicode digrafi (ǅ ǆ Ǆ ǈ ǉ Ǉ ǋ ǌ Ǌ) se rastavljaju na dva slova.
 * "LJUBAVNI" (sve velikim) ostaje kakvo jeste.
 */
function pzfilm_fix_digraphs($text)
{
    $text = (string) $text;
    if ($text === '') {
        return $text;
    }
    $text = strtr($text, ['ǅ' => 'Dž', 'ǆ' => 'dž', 'Ǆ' => 'DŽ', 'ǈ' => 'Lj', 'ǉ' => 'lj', 'Ǉ' => 'LJ', 'ǋ' => 'Nj', 'ǌ' => 'nj', 'Ǌ' => 'NJ']);
    return (string) preg_replace_callback('/(LJ|NJ|DŽ)(?=\p{Ll})/u', static fn($m) => mb_substr($m[1], 0, 1) . mb_strtolower(mb_substr($m[1], 1)), $text);
}

// Svaki termin učitan na frontendu (kategorije u meniju, listama, karticama, breadcrumbs) ima ispravan naziv.
add_filter('get_term', static function ($term) {
    if ($term instanceof WP_Term && (!is_admin() || wp_doing_ajax())) { // i AJAX igara (Žanr u nagoveštaju)
        $term->name = pzfilm_fix_digraphs($term->name);
    }
    return $term;
});

/**
 * v4.6 (3): nazivi žanrova - jedna mapa za ceo sajt (H1, breadcrumbs, rezervni title, kartice).
 * 'najbolji' = H1 kategorije (v4.4), 'mn' = množina za breadcrumbs i natpise ("Komedije", "Ljubavni filmovi").
 */
function pzfilm_genre_names()
{
    return [
        'akcioni' => ['Najbolji akcioni filmovi', 'Akcioni filmovi'],
        'avanturisticki' => ['Najbolji avanturistički filmovi', 'Avanturistički filmovi'],
        'blog' => ['Blog o filmovima', 'Blog'],
        'crtani' => ['Najbolji crtani filmovi', 'Crtani filmovi'],
        'dokumentarni' => ['Najbolji dokumentarni filmovi', 'Dokumentarni filmovi'],
        'drama' => ['Najbolje drame', 'Drame'],
        'fantastika' => ['Najbolji filmovi fantastike', 'Filmovi fantastike'],
        'horor' => ['Najbolji horor filmovi', 'Horor filmovi'],
        'istorijski' => ['Najbolji istorijski filmovi', 'Istorijski filmovi'],
        'komedija' => ['Najbolje komedije', 'Komedije'],
        'krimi' => ['Najbolji krimi filmovi', 'Krimi filmovi'],
        'ljubavni' => ['Najbolji ljubavni filmovi', 'Ljubavni filmovi'],
        'misterija' => ['Najbolji filmovi misterije', 'Filmovi misterije'],
        'muzicki' => ['Najbolji muzički filmovi', 'Muzički filmovi'],
        'naucna-fantastika' => ['Najbolji filmovi naučne fantastike', 'Filmovi naučne fantastike'],
        'nepoznato' => ['Filmovi nepoznatog žanra', 'Filmovi nepoznatog žanra'],
        'porodicni' => ['Najbolji porodični filmovi', 'Porodični filmovi'],
        'ratni' => ['Najbolji ratni filmovi', 'Ratni filmovi'],
        'triler' => ['Najbolji trileri', 'Trileri'],
        'uncategorized' => ['Filmovi bez kategorije', 'Filmovi bez kategorije'],
        'vestern' => ['Najbolji vesterni', 'Vesterni'],
    ];
}

/** "Najbolje komedije" za slug; nova kategorija bez unosa -> "Najbolji {naziv malim slovima} filmovi". */
function pzfilm_genre_best($slug, $name = '')
{
    $map = pzfilm_genre_names();
    return $map[$slug][0] ?? ('Najbolji ' . mb_strtolower(pzfilm_fix_digraphs($name)) . ' filmovi');
}

/** "Komedije" / "Ljubavni filmovi" za slug; nova kategorija -> "{Naziv} filmovi". */
function pzfilm_genre_plural($slug, $name = '')
{
    $map = pzfilm_genre_names();
    if (isset($map[$slug])) {
        return $map[$slug][1];
    }
    $name = pzfilm_fix_digraphs($name);
    return mb_strtoupper(mb_substr($name, 0, 1)) . mb_strtolower(mb_substr($name, 1)) . ' filmovi';
}

/**
 * v4.12 (2): naslov posta kao običan tekst (bez HTML entiteta). get_the_title() vraća wptexturize entitete
 * (" - " -> "&#8211;", apostrof -> "&#8217;"), a Blade {{ }} ih escapuje još jednom pa se na stranici vidi "&#8211;".
 * U Blade-u: {{ pzfilm_plain_title($id) }} (escapuje se tačno jednom). Sadržaj postova se ne menja.
 */
function pzfilm_plain_title($post = 0)
{
    return html_entity_decode((string) get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// v4.6 (3): breadcrumbs u Yoast schemi (BreadcrumbList) - isti naziv kao vidljivi breadcrumb ("Ljubavni filmovi").
add_filter('wpseo_breadcrumb_links', static function ($links) {
    foreach ((array) $links as $i => $link) {
        if (!empty($link['term_id'])) {
            $t = get_term((int) $link['term_id']);
            if ($t instanceof WP_Term && $t->taxonomy === 'category') {
                $links[$i]['text'] = pzfilm_genre_plural($t->slug, $t->name);
            }
        } elseif (isset($link['text'])) {
            // v4.12 (2): bez entiteta ("Top Gan &#8211; Maverik" u BreadcrumbList); Yoast HTML breadcrumb ga sam escapuje.
            // $links[$i]['text'] = pzfilm_fix_digraphs($link['text']);
            $links[$i]['text'] = pzfilm_fix_digraphs(html_entity_decode((string) $link['text'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
    }
    return $links;
});

/**
 * v4.8 (7): oznaka vrste teksta na kartici posta (Top liste, Recenzije, Vesti).
 * Ranije: prva kategorija po abecedi (get_the_category()[0]) - post u "Top listama" i "Vestima" dobijao je "Vesti"
 * ili naziv žanra. Sada redom:
 *  1. Yoast primarna kategorija, ako je dodeljena postu;
 *  2. podkategorija "Blog" po prioritetu top-liste > recenzije > vesti;
 *  3. bilo koja druga podkategorija "Blog", pa prva kategorija koja nije pomoćna.
 */
function pzfilm_post_type_category($post_id)
{
    $cats = get_the_category((int) $post_id);
    if (empty($cats)) {
        return null;
    }
    $by_id = [];
    foreach ($cats as $c) {
        $by_id[(int) $c->term_id] = $c;
    }
    $primary = (int) get_post_meta((int) $post_id, '_yoast_wpseo_primary_category', true);
    if ($primary && isset($by_id[$primary])) {
        return $by_id[$primary];
    }
    $blog = get_category_by_slug('blog');
    $blog_id = $blog ? (int) $blog->term_id : 0;
    foreach (['top-liste', 'recenzije', 'vesti'] as $slug) {
        foreach ($cats as $c) {
            if ($c->slug === $slug) {
                return $c;
            }
        }
    }
    foreach ($cats as $c) {
        if ($blog_id && (int) $c->parent === $blog_id) {
            return $c;
        }
    }
    foreach ($cats as $c) {
        if (!in_array($c->slug, ['blog', 'uncategorized', 'nepoznato'], true)) {
            return $c;
        }
    }
    return $cats[0];
}

/**
 * v4.12 (3): [caption] iz klasičnog editora ispisuje <figure class="wp-caption" style="width: 1024px">, pa slika sa
 * potpisom izlazi iz kolone teksta. Bez inline širine figure prati kolonu (CSS u pz-v412.css), a <img> zadržava
 * width/height atribute (CLS 0). Zamenjuje Pavlovu ručnu izmenu na live-u (figure { width: 100% !important }).
 */
add_filter('img_caption_shortcode_width', '__return_zero');
