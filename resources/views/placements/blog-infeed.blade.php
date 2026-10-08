@php
  $ad_slot    = $ad_slot ?? 'blog-infeed';
  $slot_id    = function_exists('pzf_ad_slot') ? pzf_ad_slot($ad_slot) : '';
  $ads_on     = function_exists('pzf_ad_slot_active') ? pzf_ad_slot_active($ad_slot) : false;
  $layout_key = function_exists('pzf_ad_layout_key') ? pzf_ad_layout_key($ad_slot) : '';
@endphp

<article class="blog_post_item blog-ad-item ad-slot" data-ad-slot="{{ $ad_slot }}" data-ad-format="infeed">
  <div class="ad-slot-box">
    @if($ads_on)
      <ins class="adsbygoogle"
        style="display:block"
        data-ad-format="fluid"
        @if($layout_key) data-ad-layout-key="{{ $layout_key }}" @endif
        data-ad-client="{{ PZF_ADSENSE_CLIENT }}"
        data-ad-slot="{{ $slot_id }}"></ins>
    @endif

    @include('placements.lovac-creative', ['format' => 'infeed'])
  </div>

  @include('placements.advertise-link')
</article>
