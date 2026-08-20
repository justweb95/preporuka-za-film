<?php
/**
 * Google AdSense — konfiguracija reklamnih mesta.
 *
 * Popuni PZF_ADSENSE_CLIENT i slot ID-jeve iz AdSense naloga
 * (Ads → By ad unit → Display ads). Dok je client prazan,
 * na sajtu se prikazuje "Postanite partner" fallback.
 */

// ca-pub-XXXXXXXXXXXXXXXX  (iz ads.txt / AdSense naloga)
if (! defined('PZF_ADSENSE_CLIENT')) {
    define('PZF_ADSENSE_CLIENT', 'ca-pub-4649682436059989');
}

/**
 * Mapa: interni kljuc mesta => AdSense data-ad-slot ID.
 * Kljucevi se koriste u @include('placements....', ['ad_slot' => 'kljuc']).
 */
function pzf_ad_slots() {
    return [
        'anketa-sidebar'        => '9023173962', // 300x600, anketa (2x)
        'pogodi-film-sidebar'   => '4046284651', // 300x600, Pogodi film (2x)
        'game-result-sidebar'   => '7546545967', // 300x600, Hot or Not + Wheel rezultat (2x)
        'blog-sidebar'          => '7326948914', // 300x600, single blog (1x)
        'single-movie-sidebar'  => '2313616762', // 300x600, single movie / komentari (1x)
        'quiz-bottom'           => '9625914395', // horizontal, Movie Quiz
        'higherlower-bottom'    => '5514495171', // horizontal, Higher/Lower
        'footer-horizontal'     => '7734248227', // horizontal, footer — GLOBALNO (svaka strana)
        'category-vertical'     => '4233881717', // display u kartici grida, kategorije
        'blog-infeed'           => '7382789232', // IN-FEED (native), lista blog postova
        'mobile-inline'         => '3251972533', // responsive inline u sadrzaju, ispod 1280px
        'mobile-footer'         => '4206066758', // responsive inline u footeru — GLOBALNO, ispod 1280px
    ];
}

/**
 * Vrati AdSense slot ID za dati kljuc (prazan string ako nije podesen).
 */
function pzf_ad_slot($key) {
    $slots = pzf_ad_slots();

    return isset($slots[$key]) ? $slots[$key] : '';
}

/**
 * In-feed unit-i uz slot ID traze i data-ad-layout-key, koji AdSense
 * generise kad napravis unit. Display unit-i ga NEMAJU.
 */
function pzf_ad_layout_keys() {
    return [
        'blog-infeed' => '-4h+ca-17-fs+yr',
    ];
}

function pzf_ad_layout_key($key) {
    $keys = pzf_ad_layout_keys();

    return isset($keys[$key]) ? $keys[$key] : '';
}

/**
 * Koliko reklamnih kartica ubaciti u grid kategorija po stranici.
 *
 * Grid ima 20 filmova po strani. Pozicije se biraju nasumicno, nikad prva
 * ni poslednja. Podigni broj za vise inventara, spusti ako lista pocne da
 * deluje prenatrpano — AdSense nema tvrd limit po strani, ali previse
 * oglasa u odnosu na sadrzaj obara eCPM i moze da povuce upozorenje.
 */
if (! defined('PZF_CATEGORY_ADS_PER_PAGE')) {
    define('PZF_CATEGORY_ADS_PER_PAGE', 3);
}

/**
 * Da li je AdSense uopste aktivan (ima publisher ID).
 */
function pzf_ads_enabled() {
    return PZF_ADSENSE_CLIENT !== '';
}

/**
 * Da li konkretno mesto ima podesen slot ID.
 */
function pzf_ad_slot_active($key) {
    return pzf_ads_enabled() && pzf_ad_slot($key) !== '';
}

/**
 * AdSense loader u <head>. Ucitava se jednom po strani.
 *
 * Napomena: push({}) po pojedinacnom slotu NE ide ovde niti inline uz <ins>.
 * Vecina reklamnih mesta je unutar sekcija koje startuju kao `hidden`
 * (igre i ekran rezultata), pa bi push na load pogodio element sirine 0 i
 * slot bi trajno ostao prazan. Push radi resources/scripts/partials/ad-fallback.js
 * tek kad slot stvarno dobije dimenzije.
 */
add_action('wp_head', function () {
    if (! pzf_ads_enabled()) {
        return;
    }

    printf(
        '<script async src="%s" crossorigin="anonymous"></script>' . "\n",
        esc_url('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . PZF_ADSENSE_CLIENT)
    );
}, 20);
