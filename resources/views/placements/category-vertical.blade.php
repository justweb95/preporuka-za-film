@php
  $ad_slot = $ad_slot ?? 'category-vertical';
  $slot_id = function_exists('pzf_ad_slot') ? pzf_ad_slot($ad_slot) : '';
  $ads_on  = function_exists('pzf_ad_slot_active') ? pzf_ad_slot_active($ad_slot) : false;
@endphp

<article class="movie-banner-block ad-slot" data-ad-slot="{{ $ad_slot }}" data-ad-format="card">
  <div class="ad-slot-box">
    @if($ads_on)
      <ins class="adsbygoogle"
        style="display:block"
        data-ad-client="{{ PZF_ADSENSE_CLIENT }}"
        data-ad-slot="{{ $slot_id }}"
        data-ad-format="auto"
        data-full-width-responsive="false"></ins>
    @endif

    <div class="ad-placeholder ad-slot-fallback">
      <img src="@asset('images/partials/preporuka-za-film-logo.svg')" alt="Logo">
      <p class="ad-text">Oglasite se na našem portalu mesto za vašu reklamu.</p>
    </div>
  </div>

  <a class="ad-btn" href="{{ home_url() }}/kontakt">
    Postani partner
    <span class="ad-btn-tip">Kontaktirajte nas i zauzmite ovo mesto</span>
  </a>
</article>
