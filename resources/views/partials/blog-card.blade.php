{{--
  v4.5: kartica posta (isti izgled na /blog/, kod autora i u bloku "Naši blogovi o …" na kategoriji).
  Parametri: $blog_post (WP_Post), $lazy (bool, podrazumevano true), $title_tag ('h2' | 'h3'),
             $sizes (atribut sizes za srcset). Slika: wp_get_attachment_image -> width/height + srcset.
--}}
@php
  $pz_lazy = $lazy ?? true;
  $pz_tag = in_array($title_tag ?? 'h2', ['h2', 'h3'], true) ? ($title_tag ?? 'h2') : 'h2';
  $pz_cats = get_the_category($blog_post->ID);
  $pz_cat = !empty($pz_cats) ? $pz_cats[0] : null;
  $pz_thumb_id = get_post_thumbnail_id($blog_post->ID);
  $pz_read = max(1, (int) ceil(str_word_count(wp_strip_all_tags($blog_post->post_content)) / 200));
  $pz_excerpt = mb_substr(html_entity_decode(strip_tags($blog_post->post_content)), 0, 200) . '...';
  $pz_img_attr = [
    'class' => 'blog_thumbnail',
    'alt' => get_the_title($blog_post->ID),
    'loading' => $pz_lazy ? 'lazy' : 'eager',
    'decoding' => 'async',
    'sizes' => $sizes ?? '(max-width: 760px) 92vw, 600px',
  ];
  if (!$pz_lazy) { $pz_img_attr['fetchpriority'] = 'high'; }
@endphp
<article class="blog_post_item">
  <a class="blog_post_heading_img" href="{{ get_permalink($blog_post->ID) }}">
    @if($pz_thumb_id)
      {!! wp_get_attachment_image($pz_thumb_id, 'large', false, $pz_img_attr) !!}
    @else
      <img src="@asset('images/blog/default-blog.webp')" alt="" class="blog_thumbnail" width="600" height="320" loading="{{ $pz_lazy ? 'lazy' : 'eager' }}" decoding="async">
    @endif
    @if($pz_cat)<p class="blog_post_category {{ $pz_cat->slug }}">{{ $pz_cat->name }}</p>@endif
  </a>
  <div class="blog_post_content">
    <span class="date_read_time">
      <p class="date">{{ get_serbian_post_date($blog_post->ID) }}</p>
      <svg class="devider" width="12" height="1" viewBox="0 0 12 1" fill="none" aria-hidden="true"><path d="M0 0.5L12 0.500001" stroke="#F57C36"/></svg>
      <p class="read_time">{{ $pz_read }}/min čitanja</p>
    </span>
    <{{ $pz_tag }} class="blog_post_title">{{ get_the_title($blog_post->ID) }}</{{ $pz_tag }}>
    <p class="blog_post_text">{{ $pz_excerpt }}</p>
    <a class="btn_read_more" href="{{ get_permalink($blog_post->ID) }}">
      Pročitaj više
      <svg class="arrow-right" width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true"><path d="M-4.37114e-07 6L10.5 6M10.5 6L5.73333 11M10.5 6L5.73333 0.999999" stroke="white" stroke-width="2"/></svg>
    </a>
  </div>
</article>
