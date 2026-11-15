<?php
/**
 * v4.9 (3, 4): Pogodi film - tajmer po pokušaju, bodovanje na serveru, liste najboljih.
 *
 *  Dnevna zagonetka (jedna dnevno, isti film za sve):
 *   - 6 pokušaja, svaki traje 15 s. Isteklo vreme = promašaj (klijent šalje timeout=1, server proverava vreme).
 *   - Bodovi: 60 / 50 / 40 / 30 / 20 / 10 po pokušaju + preostale sekunde tog pokušaja (najviše 75).
 *   - Na listu ide samo PRVA igra dana po igraču (anonimni kolačić pz_pid); ponovno otvaranje se ne rangira.
 *   - Dnevna lista (bodovi, pa kraće ukupno vreme) i nedeljna (zbir dnevnih bodova, pon-ned).
 *
 *  „Niz“ po žanru:
 *   - 3 života; svaka zagonetka 3 pokušaja po 15 s; promašena zagonetka odnosi život.
 *   - Bodovi po zagonetki 30 / 20 / 10 + preostale sekunde. Rezultat je zbir do kraja niza.
 *   - U jednom nizu se film ne ponavlja. Nedeljna lista po žanru (najbolji niz igrača u nedelji).
 *
 *  Sve vreme se meri na serveru (time()), klijent samo šalje izbor. Rezultat za listu se upisuje preko
 *  jednokratnog tokena koji server napravi na kraju igre - klijent nikad ne šalje broj bodova.
 *
 *  Tabela: {prefix}pzfilm_pf_results (nova u v4.9, pravi se sama pri prvom učitavanju).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'PZFILM_PF_RUN_LIVES', 3 );
define( 'PZFILM_PF_RUN_ATTEMPTS', 3 );

/* ---------- Tabela rezultata ---------- */

function pzfilm_pf_results_table() {
    global $wpdb;
    return $wpdb->prefix . 'pzfilm_pf_results';
}

add_action(
    'init',
    static function () {
        if ( get_option( 'pzfilm_pf_results_version' ) === '1.0.0' ) {
            return;
        }
        global $wpdb;
        $table = pzfilm_pf_results_table();
        $sql   = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            game varchar(60) NOT NULL,
            period varchar(10) NOT NULL,
            player_id char(32) NOT NULL,
            player_name varchar(64) NOT NULL DEFAULT '',
            score int(11) NOT NULL DEFAULT 0,
            time_s int(11) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY game_period_player (game, period, player_id),
            KEY game_period_score (game, period, score)
        ) {$wpdb->get_charset_collate()};";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
        update_option( 'pzfilm_pf_results_version', '1.0.0' );
    }
);

/* ---------- Igrač (anonimni, kolačić) ---------- */

/** ID igrača iz kolačića pz_pid (32 hex); pravi novi ako ne postoji. */
function pzfilm_pf_player_id() {
    static $pid = null;
    if ( null !== $pid ) {
        return $pid;
    }
    $c = isset( $_COOKIE['pz_pid'] ) ? sanitize_key( wp_unslash( $_COOKIE['pz_pid'] ) ) : '';
    if ( ! preg_match( '/^[a-f0-9]{32}$/', $c ) ) {
        $c = bin2hex( random_bytes( 16 ) );
        if ( ! headers_sent() ) {
            setcookie(
                'pz_pid',
                $c,
                array(
                    'expires'  => time() + YEAR_IN_SECONDS,
                    'path'     => COOKIEPATH ? COOKIEPATH : '/',
                    'secure'   => is_ssl(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                )
            );
        }
        $_COOKIE['pz_pid'] = $c;
    }
    $pid = $c;
    return $pid;
}

/** Ponedeljak i nedelja tekuće nedelje (vreme sajta), Y-m-d. */
function pzfilm_pf_week_bounds() {
    $now = current_time( 'timestamp' );
    $dow = (int) gmdate( 'N', $now ); // 1 = ponedeljak
    $mon = gmdate( 'Y-m-d', $now - ( $dow - 1 ) * DAY_IN_SECONDS );
    $sun = gmdate( 'Y-m-d', $now + ( 7 - $dow ) * DAY_IN_SECONDS );
    return array( $mon, $sun );
}

/** Oznaka nedelje za listu po žanru: "2026-W46". */
function pzfilm_pf_week_key() {
    return gmdate( 'o-\WW', current_time( 'timestamp' ) );
}

function pzfilm_pf_seconds_to_midnight() {
    return max( HOUR_IN_SECONDS, strtotime( 'tomorrow', current_time( 'timestamp' ) ) - current_time( 'timestamp' ) );
}

/** Podaci zagonetke za klijenta (bez naslova filma). */
function pzfilm_pf_puzzle_payload( $post_id, $max_attempts ) {
    $backdrop = get_post_meta( $post_id, 'backdrop_path', true );
    $poster   = get_post_meta( $post_id, 'poster_path', true );
    $path     = ltrim( (string) ( $backdrop ? $backdrop : $poster ), '/' );
    $size     = $backdrop ? 'w1280' : 'w780';
    return array(
        'image_url'       => $path ? "https://image.tmdb.org/t/p/{$size}/{$path}" : '',
        'max_attempts'    => (int) $max_attempts,
        'attempt_seconds' => PZFILM_PF_ATTEMPT_SECONDS,
        'hints'           => pzfilm_build_daily_guess_hints( $post_id ),
        'options'         => pzfilm_daily_guess_pick_options( $post_id, 6 ),
    );
}

/**
 * Proverava jedan pokušaj (zajedničko za dnevnu i niz). Vraća [correct, timed_out, remaining].
 * Vreme pokušaja meri server od attempt_start; sporiji od 15 s (+ tolerancija) = promašaj.
 */
function pzfilm_pf_judge( $answer_id, $guess_id, $attempt_start, $client_timeout ) {
    $elapsed   = max( 0, time() - (int) $attempt_start );
    $timed_out = $client_timeout || $elapsed > PZFILM_PF_ATTEMPT_SECONDS + PZFILM_PF_GRACE_SECONDS;
    $remaining = $timed_out ? 0 : max( 0, PZFILM_PF_ATTEMPT_SECONDS - $elapsed );
    $correct   = ! $timed_out && $guess_id && (int) $guess_id === (int) $answer_id;
    return array( $correct, $timed_out, (int) $remaining );
}

/* ---------- Dnevna zagonetka ---------- */

add_action( 'wp_ajax_pzfilm_daily_guess_start', 'pzfilm_daily_guess_start_handler' );
add_action( 'wp_ajax_nopriv_pzfilm_daily_guess_start', 'pzfilm_daily_guess_start_handler' );

function pzfilm_daily_guess_start_handler() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );

    $post_id = pzfilm_get_daily_guess_post_id();
    if ( ! $post_id ) {
        wp_send_json_error( array( 'message' => 'Nema dostupnih filmova za igru.' ), 404 );
    }

    $pid = pzfilm_pf_player_id();
    $day = current_time( 'Y-m-d' );
    // Rangira se samo prva igra dana ovog igrača (ponovno otvaranje istog dana se ne upisuje).
    $started_key = 'pzfilm_pf_started_' . $day . '_' . $pid;
    $ranked      = ! get_transient( $started_key );
    if ( $ranked ) {
        set_transient( $started_key, 1, pzfilm_pf_seconds_to_midnight() );
    }

    $token = bin2hex( random_bytes( 16 ) );
    set_transient(
        'pzfilm_pf_sess_' . $token,
        array(
            'post_id'       => $post_id,
            'start'         => time(),
            'attempt_start' => time(),
            'attempts'      => 0,
            'mode'          => 'daily',
            'ranked'        => $ranked,
            'pid'           => $pid,
            'day'           => $day,
        ),
        2 * HOUR_IN_SECONDS
    );

    wp_send_json_success(
        array_merge(
            array(
                'date'          => $day,
                'session_token' => $token,
                'ranked'        => $ranked,
            ),
            pzfilm_pf_puzzle_payload( $post_id, PZFILM_DAILY_GUESS_MAX_ATTEMPTS )
        )
    );
}

add_action( 'wp_ajax_pzfilm_daily_guess_verify', 'pzfilm_daily_guess_verify_handler' );
add_action( 'wp_ajax_nopriv_pzfilm_daily_guess_verify', 'pzfilm_daily_guess_verify_handler' );

function pzfilm_daily_guess_verify_handler() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );

    $token   = isset( $_POST['session_token'] ) ? sanitize_key( wp_unslash( $_POST['session_token'] ) ) : '';
    $guess   = isset( $_POST['guess_post_id'] ) ? absint( $_POST['guess_post_id'] ) : 0;
    $timeout = ! empty( $_POST['timeout'] );
    $key     = 'pzfilm_pf_sess_' . $token;
    $sess    = $token ? get_transient( $key ) : false;

    if ( empty( $sess ) || empty( $sess['post_id'] ) ) {
        wp_send_json_error( array( 'message' => 'Sesija je istekla, pokreni igru ponovo.' ), 400 );
    }

    $answer   = (int) $sess['post_id'];
    $attempts = (int) $sess['attempts'] + 1;
    list( $correct, $timed_out, $remaining ) = pzfilm_pf_judge( $answer, $guess, $sess['attempt_start'] ?? $sess['start'], $timeout );

    $game_over = $correct || $attempts >= PZFILM_DAILY_GUESS_MAX_ATTEMPTS;
    $resp      = array(
        'correct'   => $correct,
        'timed_out' => $timed_out,
        'game_over' => $game_over,
        'attempt'   => $attempts,
        'remaining' => $remaining,
        'score'     => 0,
    );

    if ( $correct ) {
        $resp['score'] = pzfilm_daily_guess_calculate_score( $attempts, $remaining );
    }

    if ( $game_over ) {
        $total                 = max( 0, time() - (int) $sess['start'] );
        $resp['total_seconds'] = $total;
        $resp['ranked']        = ! empty( $sess['ranked'] );
        $resp['answer']        = array(
            'post_id' => $answer,
            'title'   => html_entity_decode( get_the_title( $answer ), ENT_QUOTES, 'UTF-8' ),
        );
        // Rezultat za listu: samo rangirana (prva) igra dana i samo pogodak. Token je jednokratan.
        if ( $correct && ! empty( $sess['ranked'] ) && ( $sess['mode'] ?? 'daily' ) === 'daily' ) {
            $save = bin2hex( random_bytes( 16 ) );
            set_transient(
                'pzfilm_pf_res_' . $save,
                array(
                    'game'   => 'pf_daily',
                    'period' => $sess['day'],
                    'pid'    => $sess['pid'],
                    'score'  => $resp['score'],
                    'time_s' => $total,
                ),
                2 * HOUR_IN_SECONDS
            );
            $resp['save_token'] = $save;
        }
        delete_transient( $key );
    } else {
        $sess['attempts']      = $attempts;
        $sess['attempt_start'] = time();
        set_transient( $key, $sess, 2 * HOUR_IN_SECONDS );
    }

    wp_send_json_success( $resp );
}

/* ---------- „Niz“ po žanru ---------- */

function pzfilm_pf_find_genre( $slug ) {
    foreach ( pzfilm_guess_genres() as $g ) {
        if ( $g['slug'] === $slug ) {
            return $g;
        }
    }
    return null;
}

/** Bira sledeći film niza (bez ponavljanja u nizu). Vraća 0 kad ih više nema. */
function pzfilm_pf_run_pick( &$run ) {
    $pool       = array_values( array_diff( pzfilm_guess_pool( $run['term_id'] ), $run['seen'] ) );
    if ( empty( $pool ) ) {
        return 0;
    }
    $post_id         = (int) $pool[ array_rand( $pool ) ];
    $run['seen'][]   = $post_id;
    $run['current']  = array(
        'post_id'       => $post_id,
        'attempts'      => 0,
        'attempt_start' => time(),
        'over'          => false,
    );
    $run['puzzles']++;
    return $post_id;
}

function pzfilm_pf_run_public( $run ) {
    return array(
        'lives'   => (int) $run['lives'],
        'score'   => (int) $run['score'],
        'solved'  => (int) $run['solved'],
        'puzzle'  => (int) $run['puzzles'],
        'genre'   => array( 'slug' => $run['slug'], 'name' => $run['name'] ),
    );
}

add_action( 'wp_ajax_pzfilm_pf_run_start', 'pzfilm_pf_run_start_handler' );
add_action( 'wp_ajax_nopriv_pzfilm_pf_run_start', 'pzfilm_pf_run_start_handler' );

function pzfilm_pf_run_start_handler() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );
    if ( function_exists( 'pzfilm_rate_limit_or_die' ) ) {
        pzfilm_rate_limit_or_die( 'genre_guess', 300 );
    }
    $genre = pzfilm_pf_find_genre( isset( $_POST['zanr'] ) ? sanitize_key( wp_unslash( $_POST['zanr'] ) ) : '' );
    if ( ! $genre ) {
        wp_send_json_error( array( 'message' => 'Nepoznat žanr.' ), 400 );
    }
    $run = array(
        'term_id' => (int) $genre['term_id'],
        'slug'    => $genre['slug'],
        'name'    => $genre['name'],
        'lives'   => PZFILM_PF_RUN_LIVES,
        'score'   => 0,
        'solved'  => 0,
        'puzzles' => 0,
        'seen'    => array(),
        'start'   => time(),
        'pid'     => pzfilm_pf_player_id(),
        'over'    => false,
    );
    $post_id = pzfilm_pf_run_pick( $run );
    if ( ! $post_id ) {
        wp_send_json_error( array( 'message' => 'Nema dovoljno filmova za ovaj žanr.' ), 404 );
    }
    $token = bin2hex( random_bytes( 16 ) );
    set_transient( 'pzfilm_pf_run_' . $token, $run, 3 * HOUR_IN_SECONDS );

    wp_send_json_success(
        array_merge(
            array( 'run_token' => $token, 'run' => pzfilm_pf_run_public( $run ) ),
            pzfilm_pf_puzzle_payload( $post_id, PZFILM_PF_RUN_ATTEMPTS )
        )
    );
}

add_action( 'wp_ajax_pzfilm_pf_run_verify', 'pzfilm_pf_run_verify_handler' );
add_action( 'wp_ajax_nopriv_pzfilm_pf_run_verify', 'pzfilm_pf_run_verify_handler' );

function pzfilm_pf_run_verify_handler() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );
    $token = isset( $_POST['run_token'] ) ? sanitize_key( wp_unslash( $_POST['run_token'] ) ) : '';
    $key   = 'pzfilm_pf_run_' . $token;
    $run   = $token ? get_transient( $key ) : false;
    if ( empty( $run ) || ! empty( $run['over'] ) || empty( $run['current'] ) || ! empty( $run['current']['over'] ) ) {
        wp_send_json_error( array( 'message' => 'Niz je završen ili je sesija istekla.' ), 400 );
    }
    $cur      = &$run['current'];
    $attempts = (int) $cur['attempts'] + 1;
    list( $correct, $timed_out, $remaining ) = pzfilm_pf_judge(
        $cur['post_id'],
        isset( $_POST['guess_post_id'] ) ? absint( $_POST['guess_post_id'] ) : 0,
        $cur['attempt_start'],
        ! empty( $_POST['timeout'] )
    );

    $puzzle_over = $correct || $attempts >= PZFILM_PF_RUN_ATTEMPTS;
    $points      = 0;
    $resp        = array(
        'correct'     => $correct,
        'timed_out'   => $timed_out,
        'attempt'     => $attempts,
        'remaining'   => $remaining,
        'puzzle_over' => $puzzle_over,
    );

    if ( $puzzle_over ) {
        $cur['over'] = true;
        if ( $correct ) {
            $points = ( 40 - $attempts * 10 ) + $remaining; // 30 / 20 / 10 + sekunde
            $run['score'] += $points;
            $run['solved']++;
        } else {
            $run['lives']--;
        }
        $resp['answer'] = array( 'post_id' => (int) $cur['post_id'], 'title' => html_entity_decode( get_the_title( $cur['post_id'] ), ENT_QUOTES, 'UTF-8' ) );
        if ( $run['lives'] <= 0 ) {
            $run['over']          = true;
            $resp['run_over']     = true;
            $resp['total_seconds'] = max( 0, time() - (int) $run['start'] );
            if ( $run['score'] > 0 ) {
                $save = bin2hex( random_bytes( 16 ) );
                set_transient(
                    'pzfilm_pf_res_' . $save,
                    array(
                        'game'   => 'pf_zanr_' . $run['slug'],
                        'period' => pzfilm_pf_week_key(),
                        'pid'    => $run['pid'],
                        'score'  => (int) $run['score'],
                        'time_s' => $resp['total_seconds'],
                        'best'   => true, // nedeljno: čuva se najbolji niz
                    ),
                    2 * HOUR_IN_SECONDS
                );
                $resp['save_token'] = $save;
            }
        }
    } else {
        $cur['attempts']      = $attempts;
        $cur['attempt_start'] = time();
    }
    unset( $cur );
    $resp['points'] = $points;
    $resp['run']    = pzfilm_pf_run_public( $run );
    set_transient( $key, $run, 3 * HOUR_IN_SECONDS );
    wp_send_json_success( $resp );
}

add_action( 'wp_ajax_pzfilm_pf_run_next', 'pzfilm_pf_run_next_handler' );
add_action( 'wp_ajax_nopriv_pzfilm_pf_run_next', 'pzfilm_pf_run_next_handler' );

function pzfilm_pf_run_next_handler() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );
    $token = isset( $_POST['run_token'] ) ? sanitize_key( wp_unslash( $_POST['run_token'] ) ) : '';
    $key   = 'pzfilm_pf_run_' . $token;
    $run   = $token ? get_transient( $key ) : false;
    if ( empty( $run ) || ! empty( $run['over'] ) || empty( $run['current']['over'] ) ) {
        wp_send_json_error( array( 'message' => 'Niz je završen ili je sesija istekla.' ), 400 );
    }
    $post_id = pzfilm_pf_run_pick( $run );
    if ( ! $post_id ) {
        // Svi filmovi žanra su odigrani - niz se završava sa osvojenim bodovima.
        $run['over'] = true;
        $resp        = array( 'run_over' => true, 'exhausted' => true, 'run' => pzfilm_pf_run_public( $run ), 'total_seconds' => max( 0, time() - (int) $run['start'] ) );
        if ( $run['score'] > 0 ) {
            $save = bin2hex( random_bytes( 16 ) );
            set_transient( 'pzfilm_pf_res_' . $save, array( 'game' => 'pf_zanr_' . $run['slug'], 'period' => pzfilm_pf_week_key(), 'pid' => $run['pid'], 'score' => (int) $run['score'], 'time_s' => $resp['total_seconds'], 'best' => true ), 2 * HOUR_IN_SECONDS );
            $resp['save_token'] = $save;
        }
        set_transient( $key, $run, HOUR_IN_SECONDS );
        wp_send_json_success( $resp );
    }
    set_transient( $key, $run, 3 * HOUR_IN_SECONDS );
    wp_send_json_success( array_merge( array( 'run' => pzfilm_pf_run_public( $run ) ), pzfilm_pf_puzzle_payload( $post_id, PZFILM_PF_RUN_ATTEMPTS ) ) );
}

/* ---------- Liste najboljih ---------- */

/**
 * @param string $type daily | weekly | zanr
 */
function pzfilm_pf_leaderboard( $type, $slug = '' ) {
    global $wpdb;
    $t = pzfilm_pf_results_table();
    if ( 'weekly' === $type ) {
        list( $mon, $sun ) = pzfilm_pf_week_bounds();
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT SUBSTRING_INDEX(GROUP_CONCAT(player_name ORDER BY created_at DESC SEPARATOR '\n'), '\n', 1) AS player_name,
                        SUM(score) AS score, SUM(time_s) AS time_s, COUNT(*) AS days
                 FROM {$t} WHERE game = 'pf_daily' AND period BETWEEN %s AND %s
                 GROUP BY player_id ORDER BY score DESC, time_s ASC LIMIT 10",
                $mon,
                $sun
            ),
            ARRAY_A
        );
    } else {
        $game   = 'zanr' === $type ? 'pf_zanr_' . sanitize_key( $slug ) : 'pf_daily';
        $period = 'zanr' === $type ? pzfilm_pf_week_key() : current_time( 'Y-m-d' );
        $rows   = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT player_name, score, time_s FROM {$t} WHERE game = %s AND period = %s ORDER BY score DESC, time_s ASC, id ASC LIMIT 10",
                $game,
                $period
            ),
            ARRAY_A
        );
    }
    return array_map(
        static function ( $r ) {
            return array(
                'player_name' => (string) $r['player_name'],
                'score'       => (int) $r['score'],
                'time_s'      => (int) $r['time_s'],
                'days'        => isset( $r['days'] ) ? (int) $r['days'] : null,
            );
        },
        $rows ? $rows : array()
    );
}

add_action( 'wp_ajax_pzfilm_pf_leaderboard', 'pzfilm_pf_leaderboard_handler' );
add_action( 'wp_ajax_nopriv_pzfilm_pf_leaderboard', 'pzfilm_pf_leaderboard_handler' );

function pzfilm_pf_leaderboard_handler() {
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );
    $type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'daily';
    if ( ! in_array( $type, array( 'daily', 'weekly', 'zanr' ), true ) ) {
        $type = 'daily';
    }
    $slug = isset( $_POST['zanr'] ) ? sanitize_key( wp_unslash( $_POST['zanr'] ) ) : '';
    wp_send_json_success( array( 'leaderboard' => pzfilm_pf_leaderboard( $type, $slug ) ) );
}

add_action( 'wp_ajax_pzfilm_pf_save', 'pzfilm_pf_save_handler' );
add_action( 'wp_ajax_nopriv_pzfilm_pf_save', 'pzfilm_pf_save_handler' );

/** Upis na listu preko jednokratnog tokena (bodovi i vreme su sa servera). Jedan red po igraču i periodu. */
function pzfilm_pf_save_handler() {
    global $wpdb;
    check_ajax_referer( 'pzfilm_global_nonce', 'nonce' );
    $token = isset( $_POST['save_token'] ) ? sanitize_key( wp_unslash( $_POST['save_token'] ) ) : '';
    // v4.10.1 (2): ime je javno - najviše 20 znakova, bez linkova i adresa (pzfilm_clean_player_name). Stari limit bio je 24.
    $name  = pzfilm_clean_player_name( isset( $_POST['player_name'] ) ? wp_unslash( $_POST['player_name'] ) : '' );
    $res   = $token ? get_transient( 'pzfilm_pf_res_' . $token ) : false;
    if ( empty( $res ) || mb_strlen( $name ) < 2 ) {
        wp_send_json_error( array( 'message' => 'Rezultat nije moguće upisati.' ), 400 );
    }
    if ( $res['pid'] !== pzfilm_pf_player_id() ) {
        wp_send_json_error( array( 'message' => 'Rezultat pripada drugom igraču.' ), 403 );
    }
    delete_transient( 'pzfilm_pf_res_' . $token );

    $t        = pzfilm_pf_results_table();
    $existing = $wpdb->get_row( $wpdb->prepare( "SELECT id, score FROM {$t} WHERE game = %s AND period = %s AND player_id = %s", $res['game'], $res['period'], $res['pid'] ), ARRAY_A );
    if ( $existing ) {
        // Dnevna: već upisano danas - ništa. Niz: menja se samo boljim rezultatom.
        if ( ! empty( $res['best'] ) && (int) $res['score'] > (int) $existing['score'] ) {
            $wpdb->update( $t, array( 'score' => (int) $res['score'], 'time_s' => (int) $res['time_s'], 'player_name' => $name, 'created_at' => current_time( 'mysql' ) ), array( 'id' => (int) $existing['id'] ) );
        }
    } else {
        $wpdb->insert(
            $t,
            array(
                'game'        => $res['game'],
                'period'      => $res['period'],
                'player_id'   => $res['pid'],
                'player_name' => $name,
                'score'       => (int) $res['score'],
                'time_s'      => (int) $res['time_s'],
                'created_at'  => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s', '%d', '%d', '%s' )
        );
    }
    $is_zanr = 0 === strpos( $res['game'], 'pf_zanr_' );
    wp_send_json_success(
        array(
            'daily'  => $is_zanr ? array() : pzfilm_pf_leaderboard( 'daily' ),
            'weekly' => $is_zanr ? pzfilm_pf_leaderboard( 'zanr', substr( $res['game'], 8 ) ) : pzfilm_pf_leaderboard( 'weekly' ),
        )
    );
}


/* ---------- v4.10.1 (2): imena na listama i brisanje upisa u adminu ---------- */

/**
 * Ime za javnu listu: bez HTML-a, linkova, e-mail adresa i domena; najviše 20 znakova.
 * Vraća '' ako posle čišćenja ostane manje od 2 znaka (upis se odbija).
 */
function pzfilm_clean_player_name( $raw ) {
    $name = sanitize_text_field( (string) $raw );
    $name = preg_replace( '~https?://\S*|www\.\S*|\S+@\S+~iu', '', $name );
    $name = preg_replace( '~\b[\p{L}\d-]+\.(com|net|org|rs|срб|io|me|co|info|biz|xyz|app|dev|ru|de|uk|ba|hr|eu|online|site|shop|link|ly|gg|tv)\b~iu', '', $name );
    $name = trim( preg_replace( '~[<>"\\/]+|\s{2,}~u', ' ', $name ) );
    $name = mb_substr( $name, 0, 20 );
    return mb_strlen( trim( $name ) ) >= 2 ? trim( $name ) : '';
}

add_action(
    'admin_menu',
    static function () {
        add_management_page( 'Liste najboljih (igre)', 'Liste najboljih (igre)', 'manage_options', 'pzfilm-game-boards', 'pzfilm_game_boards_admin_page' );
    }
);

/** Alati -> Liste najboljih (igre): poslednji upisi sa dugmetom za brisanje pojedinačnog upisa. */
function pzfilm_game_boards_admin_page() {
    global $wpdb;
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $tables = array(
        'pf'  => array( pzfilm_pf_results_table(), 'Pogodi film (dnevna, nedeljna, niz po žanru)' ),
        'gs'  => array( $wpdb->prefix . 'pzfilm_game_scores', 'Filmski kviz i Više ili manje' ),
    );
    if ( isset( $_POST['pz_del'], $_POST['pz_tbl'] ) && check_admin_referer( 'pzfilm_game_boards_del' ) ) {
        $key = sanitize_key( wp_unslash( $_POST['pz_tbl'] ) );
        if ( isset( $tables[ $key ] ) ) {
            $wpdb->delete( $tables[ $key ][0], array( 'id' => absint( $_POST['pz_del'] ) ), array( '%d' ) );
            echo '<div class="notice notice-success"><p>Upis je obrisan.</p></div>';
        }
    }
    echo '<div class="wrap"><h1>Liste najboljih (igre)</h1><p>Imena su javna. Ovde možeš da obrišeš pojedinačan upis (npr. neprikladno ime). Prikazano je poslednjih 200 upisa po tabeli.</p>';
    foreach ( $tables as $key => $t ) {
        $is_pf = 'pf' === $key;
        $rows  = $wpdb->get_results( 'SELECT * FROM ' . $t[0] . ' ORDER BY id DESC LIMIT 200', ARRAY_A ); // phpcs:ignore
        echo '<h2>' . esc_html( $t[1] ) . '</h2><table class="widefat striped"><thead><tr><th>Igra</th><th>Period</th><th>Ime</th><th>Bodovi</th><th>Vreme</th><th></th></tr></thead><tbody>';
        if ( ! $rows ) {
            echo '<tr><td colspan="6">Nema upisa.</td></tr>';
        }
        foreach ( (array) $rows as $r ) {
            echo '<tr><td>' . esc_html( $is_pf ? $r['game'] : $r['game_key'] ) . '</td><td>' . esc_html( $is_pf ? $r['period'] : $r['created_at'] ) . '</td><td>' . esc_html( $r['player_name'] ) . '</td><td>' . (int) $r['score'] . '</td><td>' . ( $is_pf ? (int) $r['time_s'] . ' s' : '' ) . '</td><td>';
            echo '<form method="post" onsubmit="return confirm(\'Obrisati ovaj upis?\');">';
            wp_nonce_field( 'pzfilm_game_boards_del' );
            echo '<input type="hidden" name="pz_tbl" value="' . esc_attr( $key ) . '"><input type="hidden" name="pz_del" value="' . (int) $r['id'] . '"><button class="button button-link-delete">Obriši</button></form></td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '</div>';
}
