<?php
/**
 * READ-ONLY statistika pz_person stranica.
 * Pokretanje: wp eval-file wp-content/themes/preporuka-za-film/tools/pz-person-stats.php
 * Samo SELECT upiti, ništa se ne upisuje.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
global $wpdb;

// 1) Koliko naših filmova (tmdb_people_cache) pominje svakog glumca, po tmdb_person_id.
$onsite = [];
$offset = 0;
do {
    $rows = $wpdb->get_col($wpdb->prepare(
        "SELECT pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE p.post_type='movie' AND p.post_status='publish' AND pm.meta_key='tmdb_people_cache'
         LIMIT %d OFFSET %d", 500, $offset));
    foreach ($rows as $raw) {
        $c = maybe_unserialize($raw);
        if (!is_array($c)) continue;
        $seen = [];
        foreach (['cast', 'directors', 'writers'] as $k) {
            foreach ((array) ($c[$k] ?? []) as $p) {
                $id = (int) ($p['tmdb_id'] ?? 0);
                if ($id && !isset($seen[$id])) { $seen[$id] = 1; $onsite[$id] = ($onsite[$id] ?? 0) + 1; }
            }
        }
    }
    $offset += 500;
} while ($rows);

$movies_with_people = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID=pm.post_id WHERE p.post_type='movie' AND p.post_status='publish' AND pm.meta_key='tmdb_people_cache'");
$movies_total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='movie' AND post_status='publish'");

// 2) Glumci
$bio = ['prazna' => 0, '<50' => 0, '50-150' => 0, '>150' => 0];
$cred_cache = ['0-2' => 0, '3-9' => 0, '10+' => 0];
$cred_site = ['0-2' => 0, '3-9' => 0, '10+' => 0];
$img = ['ima' => 0, 'nema' => 0];
$lang = [];
$has_cache = 0; $nobio_le2 = 0; $nobio_le2_noimg = 0; $total = 0;
$created30 = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='pz_person' AND post_status='publish' AND post_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)");

$offset = 0;
do {
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT p.ID,
                MAX(CASE WHEN pm.meta_key='tmdb_person_id' THEN pm.meta_value END) tmdb_id,
                MAX(CASE WHEN pm.meta_key='profile_path' THEN pm.meta_value END) profile_path,
                MAX(CASE WHEN pm.meta_key='tmdb_person_cache' THEN pm.meta_value END) cache,
                MAX(CASE WHEN pm.meta_key='pz_bio_sr' THEN pm.meta_value END) bio_sr
         FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id=p.ID
              AND pm.meta_key IN ('tmdb_person_id','profile_path','tmdb_person_cache','pz_bio_sr')
         WHERE p.post_type='pz_person' AND p.post_status='publish'
         GROUP BY p.ID ORDER BY p.ID LIMIT %d OFFSET %d", 1000, $offset), ARRAY_A);
    foreach ($rows as $r) {
        $total++;
        $c = $r['cache'] ? maybe_unserialize($r['cache']) : null;
        if (is_array($c)) $has_cache++;
        // Biografija = srpski tekst (pz_bio_sr); ako ga nema, stara biografija iz keša (pre v3).
        $b = trim((string) $r['bio_sr']) !== '' ? trim((string) $r['bio_sr']) : (is_array($c) ? trim(wp_strip_all_tags((string) ($c['details']['biography'] ?? ''))) : '');
        if (trim((string) $r['bio_sr']) !== '') { $lang['pz_bio_sr (srpski)'] = ($lang['pz_bio_sr (srpski)'] ?? 0) + 1; }
        $w = $b === '' ? 0 : count(preg_split('/\s+/u', $b));
        $bio[$w === 0 ? 'prazna' : ($w < 50 ? '<50' : ($w <= 150 ? '50-150' : '>150'))]++;
        $l = is_array($c) ? (($c['details']['biography_language'] ?? '') ?: '(prazno)') : '(nema keša)';
        $lang[$l] = ($lang[$l] ?? 0) + 1;
        $n = is_array($c) ? count((array) ($c['movies'] ?? [])) : 0;
        $cred_cache[$n <= 2 ? '0-2' : ($n <= 9 ? '3-9' : '10+')]++;
        $s = $onsite[(int) $r['tmdb_id']] ?? 0;
        $cred_site[$s <= 2 ? '0-2' : ($s <= 9 ? '3-9' : '10+')]++;
        $pp = $r['profile_path'] ?: (is_array($c) ? ($c['details']['profile_path'] ?? '') : '');
        $img[$pp ? 'ima' : 'nema']++;
        if ($w === 0 && max($n, $s) <= 2) { $nobio_le2++; if (!$pp) $nobio_le2_noimg++; }
    }
    $offset += 1000;
} while ($rows);

echo "Objavljenih glumaca: $total (sa tmdb_person_cache: $has_cache)\n";
echo "Napravljeno u poslednjih 30 dana: $created30\n";
echo "Filmova sa tmdb_people_cache: $movies_with_people / $movies_total\n\n";
echo "Biografija (reči):\n"; print_r($bio);
echo "Jezik biografije u kešu:\n"; arsort($lang); print_r($lang);
echo "Krediti iz keša glumca (TMDb filmografija, max 60):\n"; print_r($cred_cache);
echo "Krediti na našem sajtu (pojavljivanja u našim filmovima):\n"; print_r($cred_site);
echo "Slika:\n"; print_r($img);
echo "Bez biografije i najviše 2 kredita: $nobio_le2 (od toga bez slike: $nobio_le2_noimg)\n";
