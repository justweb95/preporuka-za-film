<?php
  $category = get_queried_object();

  $haveCategory = $category->name === '' ? false : true;

  // v4 (C1): poseban H1 po arhivi (ranije je svuda stajalo "Blog").
  $pz_blog_h1 = [
    'top-liste' => 'Top liste filmova',
    'recenzije' => 'Recenzije filmova',
    'vesti'     => 'Filmske vesti',
  ];
  $pz_h1 = ($category instanceof WP_Term && isset($pz_blog_h1[$category->slug]))
    ? $pz_blog_h1[$category->slug]
    : (($category instanceof WP_Term) ? $category->name : 'Top liste i recenzije filmova');

?>

<section class="blog_hero">
  <div class="blog_hero_holder container">
    <ul id="blog_hero_navigation" class="blog_hero_navigation">
      <li><a href="{{ home_url() }}/">Početna</a></li>
      <li><svg width="11" height="12" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M3 1.5L8 7.00001L3 1.5ZM8 7.00001L3 12.5L8 7.00001Z" fill="#EDFEEC"/>
          <path d="M3 1.5L8 7.00001L3 12.5" stroke="#18BF7C" stroke-width="2"/>
        </svg></li>
      @if ($haveCategory)
      <li><a href="{{ home_url() }}/blog">Blog</a></li>
      <li><svg width="11" height="12" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M3 1.5L8 7.00001L3 1.5ZM8 7.00001L3 12.5L8 7.00001Z" fill="#EDFEEC"/>
        <path d="M3 1.5L8 7.00001L3 12.5" stroke="#18BF7C" stroke-width="2"/>
      </svg></li>
      <li><a id="bh_name" href="{{ url('/category/blog/' . $category->slug) }}">{{ $category->name }}</a></li>
      @else 
        <li><a id="bh_name" href="{{ home_url() }}/blog">Blog</a></li>
      @endif
    </ul>
  
    {{-- Blog Header --}}
    <div class="blog_header">
      <h1>{{ $pz_h1 }}</h1>
      <h2>Pratite aktuelnosti iz sveta kinematografije</h2>
    </div>
    {{-- v4.5: Brza preporuka na /blog/ (jedini poziv na toj stranici; arhive kategorija bloga je nemaju) --}}
    @if(is_page('blog'))
      @include('components.brza-strip', ['izvor' => 'blog_arhiva'])
    @endif
  </div>
</section>