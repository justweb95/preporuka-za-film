@php
  // Getting post
  $post = get_post();
  // Getting post featured img
  $base = "background-image: linear-gradient(180deg, #06131E 0%, rgba(6,19,30,0.7) 50%, rgba(6,19,30,0.7) 100%), url('";
  $backgroundImageUrl = $base . get_the_post_thumbnail_url($post->ID) . "')";
  // Categories
  $pz_type_cat = pzfilm_post_type_category($post->ID); // v4.8: prava vrsta teksta (Top liste, Recenzije, Vesti)
  $category_name = $pz_type_cat ? $pz_type_cat->name : 'Blog';
  // Post Name
  $post_name = $post->post_title;
@endphp

<section class="single_blog_hero" style="{{ $backgroundImageUrl }}">
    <div class="single_blog_hero_holder container_blog">
      {{-- Hero navigation --}}
      <ul id="sb_navigation" class="sb_navigation">
        <li><a href="{{ home_url() }}/">Početna</a></li>
        <li><svg width="11" height="12" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M3 1.5L8 7.00001L3 1.5ZM8 7.00001L3 12.5L8 7.00001Z" fill="#EDFEEC"/>
            <path d="M3 1.5L8 7.00001L3 12.5" stroke="#18BF7C" stroke-width="2"/>
          </svg></li>
        <li><a href="{{ home_url() }}/blog">Blog</a></li>
        <li><svg width="11" height="12" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M3 1.5L8 7.00001L3 1.5ZM8 7.00001L3 12.5L8 7.00001Z" fill="#EDFEEC"/>
          <path d="M3 1.5L8 7.00001L3 12.5" stroke="#18BF7C" stroke-width="2"/>
        </svg></li>
        <li id="sb_name">{{ $post_name }}</li>
      </ul>
      {{-- Badge --}}
      <span class="sb_badge {{ $pz_type_cat ? $pz_type_cat->slug : 'blog' }}">{{ $category_name }}</span>
      {{-- Post name --}}
      <h1>{{ $post_name }}</h1>
    </div>
</section>