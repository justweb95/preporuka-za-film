@php
  $ad_slot    = $ad_slot ?? 'blog-infeed';
  $slot_id    = function_exists('pzf_ad_slot') ? pzf_ad_slot($ad_slot) : '';
  $ads_on     = function_exists('pzf_ad_slot_active') ? pzf_ad_slot_active($ad_slot) : false;
  $layout_key = function_exists('pzf_ad_layout_key') ? pzf_ad_layout_key($ad_slot) : '';
@endphp

<article class="blog_post_item blog-ad-item ad-slot" data-ad-slot="{{ $ad_slot }}" data-ad-format="infeed">
  @if($ads_on)
    <ins class="adsbygoogle"
      style="display:block"
      data-ad-format="fluid"
      @if($layout_key) data-ad-layout-key="{{ $layout_key }}" @endif
      data-ad-client="{{ PZF_ADSENSE_CLIENT }}"
      data-ad-slot="{{ $slot_id }}"></ins>
  @endif

  <div class="blog-ad-fallback ad-slot-fallback">
    <p class="blog-ad-heading">Vaša reklama!</p>
    <p class="blog-ad-text">Promovišite svoj proizvod ili uslugu tamo gde to zaista ima efekta. Javite nam se i obezbedite svoj prostor na vreme.</p>
    <a class="blog-ad-cta" href="{{ home_url() }}/kontakt">
      Postanite partner
      <svg class="arrow-right" width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M-4.37114e-07 6L10.5 6M10.5 6L5.73333 11M10.5 6L5.73333 0.999999" stroke="white" stroke-width="2"/>
      </svg>
    </a>
  </div>
</article>
