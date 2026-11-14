<?php

if (!defined('ABSPATH')) {
    exit;
}

function pzfilm_create_game_scores_table() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'pzfilm_game_scores';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE {$table_name} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        game_key varchar(100) NOT NULL,
        player_name varchar(64) NOT NULL,
        movie_title varchar(120) NOT NULL DEFAULT '',
        score int(11) NOT NULL,
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY game_key_score_idx (game_key, score)
    ) {$charset_collate};";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);

    update_option('pzfilm_game_scores_table_version', '1.1.0');
}

add_action('init', function () {
    $version = get_option('pzfilm_game_scores_table_version');

    if ($version !== '1.1.0') {
        pzfilm_create_game_scores_table();
    }
});

add_action('wp_ajax_pzfilm_get_game_leaderboard', 'pzfilm_get_game_leaderboard_handler');
add_action('wp_ajax_nopriv_pzfilm_get_game_leaderboard', 'pzfilm_get_game_leaderboard_handler');

function pzfilm_get_game_leaderboard_handler() {
    global $wpdb;

    check_ajax_referer('pzfilm_global_nonce', 'nonce');

    $game_key = isset($_POST['game_key']) ? sanitize_key(wp_unslash($_POST['game_key'])) : '';

    if (empty($game_key)) {
        wp_send_json_error(['message' => 'Nedostaje game key.'], 400);
    }

    $table_name = $wpdb->prefix . 'pzfilm_game_scores';

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT player_name, movie_title, score FROM {$table_name}
             WHERE game_key = %s
             ORDER BY score DESC, created_at ASC, id ASC
             LIMIT 10",
            $game_key
        ),
        ARRAY_A
    );

    wp_send_json_success([
        'leaderboard' => array_map(
            static function ($row) {
                return [
                    'player_name' => (string) $row['player_name'],
                    'movie_title' => (string) ($row['movie_title'] ?? ''),
                    'score' => (int) $row['score'],
                ];
            },
            $rows ?: []
        ),
    ]);
}

add_action('wp_ajax_pzfilm_save_game_score', 'pzfilm_save_game_score_handler');
add_action('wp_ajax_nopriv_pzfilm_save_game_score', 'pzfilm_save_game_score_handler');

function pzfilm_save_game_score_handler() {
    global $wpdb;

    check_ajax_referer('pzfilm_global_nonce', 'nonce');

    $game_key = isset($_POST['game_key']) ? sanitize_key(wp_unslash($_POST['game_key'])) : '';
    $player_name = isset($_POST['player_name']) ? sanitize_text_field(wp_unslash($_POST['player_name'])) : '';
    $movie_title = isset($_POST['movie_title']) ? sanitize_text_field(wp_unslash($_POST['movie_title'])) : '';
    $score = isset($_POST['score']) ? (int) $_POST['score'] : 0;

    if (empty($game_key) || empty($player_name)) {
        wp_send_json_error(['message' => 'Nedostaju podaci.'], 400);
    }

    $player_name = mb_substr($player_name, 0, 24);
    $movie_title = mb_substr($movie_title, 0, 120);

    if ($score <= 0) {
        wp_send_json_error(['message' => 'Score mora biti veci od 0.'], 400);
    }

    $table_name = $wpdb->prefix . 'pzfilm_game_scores';

    $current_top = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT score FROM {$table_name}
             WHERE game_key = %s
             ORDER BY score DESC, created_at ASC, id ASC
             LIMIT 10",
            $game_key
        ),
        ARRAY_A
    );

    $qualifies = true;

    if (count($current_top) >= 10) {
        $lowest_top_score = (int) ($current_top[count($current_top) - 1]['score'] ?? 0);
        $qualifies = $score > $lowest_top_score;
    }

    if (!$qualifies) {
        wp_send_json_error(['message' => 'Rezultat nije dovoljno visok za top 10.'], 400);
    }

    $insert_result = $wpdb->insert(
        $table_name,
        [
            'game_key' => $game_key,
            'player_name' => $player_name,
            'movie_title' => $movie_title,
            'score' => $score,
            'created_at' => current_time('mysql'),
        ],
        ['%s', '%s', '%s', '%d', '%s']
    );

    if ($insert_result === false) {
        wp_send_json_error(['message' => 'Neuspesno cuvanje rezultata.'], 500);
    }

    $top_ids = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT id FROM {$table_name}
             WHERE game_key = %s
             ORDER BY score DESC, created_at ASC, id ASC
             LIMIT 10",
            $game_key
        )
    );

    if (!empty($top_ids)) {
        $in_sql = implode(',', array_map('intval', $top_ids));
        $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$table_name}
                 WHERE game_key = %s
                 AND id NOT IN ({$in_sql})",
                $game_key
            )
        );
    }

    $leaderboard = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT player_name, movie_title, score FROM {$table_name}
             WHERE game_key = %s
             ORDER BY score DESC, created_at ASC, id ASC
             LIMIT 10",
            $game_key
        ),
        ARRAY_A
    );

    wp_send_json_success([
        'leaderboard' => array_map(
            static function ($row) {
                return [
                    'player_name' => (string) $row['player_name'],
                    'movie_title' => (string) ($row['movie_title'] ?? ''),
                    'score' => (int) $row['score'],
                ];
            },
            $leaderboard ?: []
        ),
    ]);
}

// ========================================
// "POGODI FILM DANA" - dnevna igra pogadjanja (Framed/Wordle stil)
// ========================================
// Isti posetioci istog dana dobijaju isti film (deterministicki, po datumu). Identitet filma
// nikad ne ide ka klijentu dok se pogodak ne potvrdi ili dok se ne potrose svi pokusaji - klijent
// salje samo predlog (post_id jedne od 6 ponudjenih opcija), server proverava. Broj pokusaja i
// proteklo vreme se prate server-side preko sesijskog transient-a (vidi pzfilm_daily_guess_start_handler).

define('PZFILM_DAILY_GUESS_MAX_ATTEMPTS', 6);

/**
 * Bira film dana - deterministicki po datumu (isti film ceo dan, za sve posetioce), kesirano do
 * ponoci preko transient-a. Bira samo iz filmova koji imaju backdrop/poster (potrebno za zamucenu
 * sliku).
 */
function pzfilm_get_daily_guess_post_id() {
    $date_key = current_time('Y-m-d');
    $cache_key = 'pzfilm_daily_guess_' . $date_key;

    $cached = get_transient($cache_key);
    if ($cached) {
        return (int) $cached;
    }

    // v4.3: samo filmovi sa slikom i naslovom na latinici/ćirilici (pzfilm_guess_pool).
    $movie_ids = pzfilm_guess_pool();

    if (empty($movie_ids)) {
        return 0;
    }

    // crc32 datuma kao seme - isti datum uvek daje isti (deterministicki) izbor bez potrebe za
    // pamcenjem "vec koriscenih" filmova.
    $index = crc32($date_key) % count($movie_ids);
    $chosen_id = (int) $movie_ids[$index];

    $seconds_until_midnight = strtotime('tomorrow', current_time('timestamp')) - current_time('timestamp');
    set_transient($cache_key, $chosen_id, max($seconds_until_midnight, HOUR_IN_SECONDS));

    return $chosen_id;
}

/**
 * v4.3 (1d): naslov sme u igru samo ako su sva slova latinica ili ćirilica (npr. „மதராஸி“ ne sme).
 */
function pzfilm_guess_title_ok($title) {
    $title = html_entity_decode((string) $title, ENT_QUOTES, 'UTF-8');
    if ('' === trim($title)) {
        return false;
    }
    // Odbija se samo slovo iz drugog pisma; cifre i znakovi ("1917", "300") su u redu.
    return !preg_match('/[^\p{Latin}\p{Cyrillic}\P{L}]/u', $title);
}

/**
 * v4.3: filmovi koji smeju u "Pogodi film" - imaju sliku (backdrop ili poster) i ispravan naslov.
 * $term_id > 0 = samo filmovi iz te kategorije (režim po žanru). Keš 12 h.
 */
function pzfilm_guess_pool($term_id = 0) {
    $term_id = (int) $term_id;
    $key = 'pzfilm_guess_pool_' . $term_id;
    $cached = get_transient($key);
    if (is_array($cached)) {
        return $cached;
    }
    $args = [
        'post_type' => 'movie',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'orderby' => 'ID',
        'order' => 'ASC',
        'meta_query' => [
            'relation' => 'OR',
            ['key' => 'backdrop_path', 'value' => '', 'compare' => '!='],
            ['key' => 'poster_path', 'value' => '', 'compare' => '!='],
        ],
    ];
    if ($term_id) {
        $args['category__in'] = [$term_id];
    }
    $ids = array_values(array_filter(
        array_map('intval', get_posts($args)),
        static fn($id) => pzfilm_guess_title_ok(get_the_title($id))
    ));
    set_transient($key, $ids, 12 * HOUR_IN_SECONDS);
    return $ids;
}

/** Filmovi izbačeni iz igre zbog pisma naslova (za izveštaj / WP-CLI). */
function pzfilm_guess_excluded_titles() {
    $all = get_posts(['post_type' => 'movie', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids']);
    $out = [];
    foreach ($all as $id) {
        if (!pzfilm_guess_title_ok(get_the_title($id))) {
            $out[(int) $id] = get_the_title($id);
        }
    }
    return $out;
}

/** v4.3 (1g): žanrovi za "Igraj po žanru" - kategorije filmova sa bar 6 filmova u igri. */
function pzfilm_guess_genres() {
    $cached = get_transient('pzfilm_guess_genres');
    if (is_array($cached)) {
        return $cached;
    }
    $out = [];
    foreach (get_categories(['taxonomy' => 'category', 'parent' => 0, 'hide_empty' => true]) as $cat) {
        if (in_array($cat->slug, ['blog', 'uncategorized', 'nepoznato'], true)) {
            continue;
        }
        $n = count(pzfilm_guess_pool($cat->term_id));
        if ($n >= 6) {
            $out[] = ['slug' => $cat->slug, 'name' => $cat->name, 'term_id' => (int) $cat->term_id, 'count' => $n];
        }
    }
    set_transient('pzfilm_guess_genres', $out, 12 * HOUR_IN_SECONDS);
    return $out;
}

/** Pri čuvanju filma keš skupova za igru se briše (novi film / promenjen naslov ili slika). */
add_action('save_post_movie', static function () {
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_pzfilm\_guess\_%' OR option_name LIKE '\_transient\_timeout\_pzfilm\_guess\_%'");
});

/**
 * Gradi listu od najvise 5 progresivnih tragova (bez otkrivanja naslova), redosled od najmanje ka
 * najvise otkrivajucem.
 */
function pzfilm_build_daily_guess_hints($post_id) {
    $hints = [];

    $release_date = get_post_meta($post_id, 'release_date', true);
    if ($release_date) {
        $hints[] = 'Godina izlaska: ' . date('Y', strtotime($release_date));
    }

    $categories = get_the_category($post_id);
    if (!empty($categories)) {
        $hints[] = 'Žanr: ' . $categories[0]->name;
    }

    $runtime = get_post_meta($post_id, 'runtime', true);
    if ($runtime) {
        $hints[] = 'Trajanje: ' . (int) $runtime . ' minuta';
    }

    $director = get_post_meta($post_id, 'director', true);
    if (!empty($director) && is_array($director)) {
        $hints[] = 'Režija: ' . sanitize_text_field($director[0]);
    }

    $tagline = get_post_meta($post_id, 'tagline', true);
    if (!empty($tagline)) {
        $hints[] = 'Slogan filma: "' . sanitize_text_field($tagline) . '"';
    }

    return array_slice($hints, 0, 5);
}

/**
 * Bira ponudjene opcije za multiple-choice pogadjanje - tacan odgovor + distraktori.
 * Distraktori se biraju prvo iz istog zanra (da budu "verovatni" i igra bude izazovna),
 * a ako ih nema dovoljno popunjava se nasumicnim filmovima. Redosled se pomesa pre slanja
 * klijentu tako da tacan odgovor ne bude uvek na istoj poziciji.
 */
function pzfilm_daily_guess_pick_options($answer_post_id, $count = 6) {
    $categories = get_the_category($answer_post_id);
    $genre_id = !empty($categories) ? (int) $categories[0]->term_id : 0;

    $distractor_ids = [];

    // v4.3 (1d): ponuđeni naslovi samo na latinici/ćirilici - biraju se iz istog skupa kao igra.
    $pick = static function ($pool, $exclude, $n) {
        $pool = array_values(array_diff(array_map('intval', $pool), array_map('intval', $exclude)));
        shuffle($pool);
        return array_slice($pool, 0, max(0, $n));
    };

    if ($genre_id) {
        $distractor_ids = $pick(pzfilm_guess_pool($genre_id), [$answer_post_id], $count - 1);
    }

    if (count($distractor_ids) < $count - 1) {
        $needed = ($count - 1) - count($distractor_ids);
        $fallback_ids = $pick(pzfilm_guess_pool(), array_merge([$answer_post_id], $distractor_ids), $needed);
        $distractor_ids = array_merge($distractor_ids, $fallback_ids);
    }

    $all_ids = array_merge([(int) $answer_post_id], array_map('intval', $distractor_ids));
    shuffle($all_ids);

    return array_map(
        static function ($id) {
            $release_date = get_post_meta($id, 'release_date', true);
            return [
                'post_id' => $id,
                'title' => get_the_title($id),
                'year' => $release_date ? date('Y', strtotime($release_date)) : '',
            ];
        },
        $all_ids
    );
}

/**
 * Racuna bodove za tacan pogodak - baza po broju pokusaja (nagradjuje manje pokusaja) minus
 * kazna po proteklom vremenu kao tie-breaker (nagradjuje brzinu), kapirano da igrac nikad
 * ne izgubi sve poene za tacan pogodak.
 */
function pzfilm_daily_guess_calculate_score($attempts_used, $elapsed_minutes) {
    $base = 70 - ($attempts_used * 10);
    $penalty = min($elapsed_minutes, 50);

    return max(5, $base - $penalty);
}

add_action('wp_ajax_pzfilm_daily_guess_start', 'pzfilm_daily_guess_start_handler');
add_action('wp_ajax_nopriv_pzfilm_daily_guess_start', 'pzfilm_daily_guess_start_handler');

function pzfilm_daily_guess_start_handler() {
    check_ajax_referer('pzfilm_global_nonce', 'nonce');

    $post_id = pzfilm_get_daily_guess_post_id();

    if (!$post_id) {
        wp_send_json_error(['message' => 'Nema dostupnih filmova za igru.'], 404);
    }

    $backdrop_path = get_post_meta($post_id, 'backdrop_path', true);
    $poster_path = get_post_meta($post_id, 'poster_path', true);
    $image_path = $backdrop_path ?: $poster_path;
    $image_path = ltrim((string) $image_path, '/');
    $image_size = $backdrop_path ? 'w1280' : 'w780';

    // Sesijski token cuva koji je film u pitanju i kad je igrac krenuo - identitet filma i
    // proteklo vreme se drze SAMO server-side (transient), klijent samo prosledjuje token
    // nazad na verify. Ovo spurecava da klijent lazira attempt broj ili vreme radi vise poena.
    $session_token = bin2hex(random_bytes(16));
    set_transient('pzfilm_pf_sess_' . $session_token, [
        'post_id' => $post_id,
        'start' => time(),
        'attempts' => 0,
    ], 2 * HOUR_IN_SECONDS);

    wp_send_json_success([
        'date' => current_time('Y-m-d'),
        'session_token' => $session_token,
        'image_url' => $image_path ? "https://media.themoviedb.org/t/p/{$image_size}/{$image_path}" : '',
        'max_attempts' => PZFILM_DAILY_GUESS_MAX_ATTEMPTS,
        'hints' => pzfilm_build_daily_guess_hints($post_id),
        'options' => pzfilm_daily_guess_pick_options($post_id, 6),
    ]);
}

/**
 * v4.3 (1g): "Igraj po žanru" - neograničeno zagonetki iz filmova izabranog žanra (sa slikom i
 * ispravnim naslovom). Isti tok kao dnevna (sesija + verify), ali se ne računa u dnevni niz ni u
 * listu najboljih (to radi klijent). $_POST['seen'] = do 100 ID-jeva već viđenih, da se ne ponavljaju.
 */
add_action('wp_ajax_pzfilm_genre_guess_start', 'pzfilm_genre_guess_start_handler');
add_action('wp_ajax_nopriv_pzfilm_genre_guess_start', 'pzfilm_genre_guess_start_handler');

function pzfilm_genre_guess_start_handler() {
    check_ajax_referer('pzfilm_global_nonce', 'nonce');
    if (function_exists('pzfilm_rate_limit_or_die')) {
        pzfilm_rate_limit_or_die('genre_guess', 300);
    }

    $slug = isset($_POST['zanr']) ? sanitize_key(wp_unslash($_POST['zanr'])) : '';
    $genre = null;
    foreach (pzfilm_guess_genres() as $g) {
        if ($g['slug'] === $slug) {
            $genre = $g;
            break;
        }
    }
    if (!$genre) {
        wp_send_json_error(['message' => 'Nepoznat žanr.'], 400);
    }

    $seen = isset($_POST['seen']) ? array_slice(array_filter(array_map('absint', explode(',', (string) wp_unslash($_POST['seen'])))), 0, 100) : [];
    $pool = pzfilm_guess_pool($genre['term_id']);
    $candidates = array_values(array_diff($pool, $seen)) ?: $pool;
    $post_id = (int) $candidates[array_rand($candidates)];

    $backdrop_path = get_post_meta($post_id, 'backdrop_path', true);
    $poster_path = get_post_meta($post_id, 'poster_path', true);
    $image_path = ltrim((string) ($backdrop_path ?: $poster_path), '/');
    $image_size = $backdrop_path ? 'w1280' : 'w780';

    $session_token = bin2hex(random_bytes(16));
    set_transient('pzfilm_pf_sess_' . $session_token, [
        'post_id' => $post_id,
        'start' => time(),
        'attempts' => 0,
        'mode' => 'genre',
    ], 2 * HOUR_IN_SECONDS);

    wp_send_json_success([
        'mode' => 'genre',
        'genre' => ['slug' => $genre['slug'], 'name' => $genre['name']],
        'movie_ref' => $post_id,
        'session_token' => $session_token,
        'image_url' => $image_path ? "https://media.themoviedb.org/t/p/{$image_size}/{$image_path}" : '',
        'max_attempts' => PZFILM_DAILY_GUESS_MAX_ATTEMPTS,
        'hints' => pzfilm_build_daily_guess_hints($post_id),
        'options' => pzfilm_daily_guess_pick_options($post_id, 6),
    ]);
}

add_action('wp_ajax_pzfilm_daily_guess_verify', 'pzfilm_daily_guess_verify_handler');
add_action('wp_ajax_nopriv_pzfilm_daily_guess_verify', 'pzfilm_daily_guess_verify_handler');

function pzfilm_daily_guess_verify_handler() {
    check_ajax_referer('pzfilm_global_nonce', 'nonce');

    $session_token = isset($_POST['session_token']) ? sanitize_text_field(wp_unslash($_POST['session_token'])) : '';
    $guess_post_id = isset($_POST['guess_post_id']) ? absint($_POST['guess_post_id']) : 0;

    $session_key = 'pzfilm_pf_sess_' . $session_token;
    $session = $session_token ? get_transient($session_key) : false;

    if (empty($session) || empty($session['post_id'])) {
        wp_send_json_error(['message' => 'Sesija je istekla, pokreni igru ponovo.'], 400);
    }

    $answer_post_id = (int) $session['post_id'];
    $start_time = (int) $session['start'];
    // Broj pokusaja se racuna server-side (ne veruje se klijentu) - sprecava manipulaciju skora.
    $attempts_used = (int) ($session['attempts'] ?? 0) + 1;

    $is_correct = $guess_post_id && $guess_post_id === $answer_post_id;
    $attempts_exhausted = $attempts_used >= PZFILM_DAILY_GUESS_MAX_ATTEMPTS;
    $game_over = $is_correct || $attempts_exhausted;

    $response = [
        'correct' => $is_correct,
        'game_over' => $game_over,
        'attempt' => $attempts_used,
        'score' => 0,
    ];

    if ($is_correct) {
        $elapsed_minutes = (int) floor(max(0, time() - $start_time) / 60);
        $response['score'] = pzfilm_daily_guess_calculate_score($attempts_used, $elapsed_minutes);
    }

    // Otkrij odgovor SAMO kad je pogodjeno ili kad su pokusaji potroseni - ne ranije.
    if ($game_over) {
        $response['answer'] = [
            'post_id' => $answer_post_id,
            'title' => get_the_title($answer_post_id),
        ];
        delete_transient($session_key);
    } else {
        set_transient($session_key, [
            'post_id' => $answer_post_id,
            'start' => $start_time,
            'attempts' => $attempts_used,
        ], 2 * HOUR_IN_SECONDS);
    }

    wp_send_json_success($response);
}
