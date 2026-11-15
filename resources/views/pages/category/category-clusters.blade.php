{{--
  v4.2 (C2) / v4.5: "Naši blogovi o {žanr}" na kategoriji žanra. Do 8 postova koji su u ovoj kategoriji ili
  pominju njene filmove (pzfilm_category_cluster_posts). Samo prva strana; bez postova se ne prikazuje.
  Kartice = partials.blog-card (iste kao na /blog/). 4 ili više postova -> strelice (v4.8; 3 u redu na desktopu, 2 tablet, 1 telefon uz prevlačenje) (CSS scroll-snap + strelice,
  par linija JS-a u category-page.js). Svi postovi su u HTML-u kao obični linkovi; slike lazy + srcset.
--}}
@php
  $pz_term = get_queried_object();
  $pz_paged = max(1, (int) get_query_var('paged'));
  $pz_cluster = ($pz_term instanceof WP_Term && $pz_paged === 1 && function_exists('pzfilm_category_cluster_posts'))
    ? pzfilm_category_cluster_posts($pz_term->term_id, 8)
    : [];
  $pz_locative = [
    'akcioni' => 'akcionim filmovima', 'avanturisticki' => 'avanturističkim filmovima', 'crtani' => 'crtanim filmovima',
    'dokumentarni' => 'dokumentarnim filmovima', 'drama' => 'dramama', 'fantastika' => 'filmovima fantastike',
    'horor' => 'horor filmovima', 'istorijski' => 'istorijskim filmovima', 'komedija' => 'komedijama',
    'krimi' => 'krimi filmovima', 'ljubavni' => 'ljubavnim filmovima', 'misterija' => 'filmovima misterije',
    'muzicki' => 'muzičkim filmovima', 'naucna-fantastika' => 'filmovima naučne fantastike',
    'porodicni' => 'porodičnim filmovima', 'ratni' => 'ratnim filmovima', 'triler' => 'trilerima', 'vestern' => 'vesternima',
  ];
  $pz_title = 'Naši blogovi o ' . ($pz_term instanceof WP_Term ? ($pz_locative[$pz_term->slug] ?? 'filmovima') : 'filmovima');
  $pz_is_carousel = count($pz_cluster) >= 4; // v4.8: strelice tek od 4 posta (desktop prikazuje 3 u redu)
@endphp

@if(!empty($pz_cluster))
  <section class="blog_list pz-cat-blogs{{ $pz_is_carousel ? ' is-carousel' : '' }}" aria-labelledby="pz-cat-blogs-title" data-pz-carousel>
    <div class="container pz-cat-blogs-head">
      <h2 id="pz-cat-blogs-title">{{ $pz_title }}</h2>
      @if($pz_is_carousel)
        <div class="pz-carousel-nav">
          <button type="button" class="pz-carousel-btn" data-pz-carousel-prev aria-label="Prethodni blogovi">
            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </button>
          <button type="button" class="pz-carousel-btn" data-pz-carousel-next aria-label="Sledeći blogovi">
            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
          </button>
        </div>
      @endif
    </div>
    <div class="blog_list_holder container pz-cat-blogs-track" data-pz-carousel-track>
      @foreach($pz_cluster as $pid)
        @include('partials.blog-card', ['blog_post' => get_post($pid), 'lazy' => true, 'title_tag' => 'h3', 'sizes' => '(max-width: 760px) 85vw, (max-width: 1100px) 45vw, 400px'])
      @endforeach
    </div>
  </section>
@endif
