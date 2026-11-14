{{--
  v4 (C3): stranica autora /author/<ime>/. H1 = prikazano ime, biografija iz WP polja
  "Biographical Info" (sekcija se ne prikazuje ako je prazno), lista postova autora iz GLAVNOG upita
  (paginacija se poklapa sa canonical-om koji ispisuje Yoast). Kartice imaju iste klase kao blog lista.
--}}
@php
  global $wp_query;
  $pz_author = get_queried_object();
  $pz_name = $pz_author instanceof WP_User ? $pz_author->display_name : '';
  $pz_bio = $pz_author instanceof WP_User ? trim((string) get_the_author_meta('description', $pz_author->ID)) : '';
  $pz_count = $pz_author instanceof WP_User ? (int) count_user_posts($pz_author->ID, 'post', true) : 0;
  $paged = max(1, (int) get_query_var('paged'));
  $max_pages = (int) $wp_query->max_num_pages;
@endphp

<section class="blog_hero pz-author-hero">
  <div class="blog_hero_holder container">
    <ul id="blog_hero_navigation" class="blog_hero_navigation">
      <li><a href="{{ home_url() }}/">Početna</a></li>
      <li><svg width="11" height="12" viewBox="0 0 11 14" fill="none" aria-hidden="true"><path d="M3 1.5L8 7.00001L3 12.5" stroke="#18BF7C" stroke-width="2"/></svg></li>
      <li><a href="{{ home_url() }}/blog">Blog</a></li>
      <li><svg width="11" height="12" viewBox="0 0 11 14" fill="none" aria-hidden="true"><path d="M3 1.5L8 7.00001L3 12.5" stroke="#18BF7C" stroke-width="2"/></svg></li>
      <li><a id="bh_name" href="{{ get_author_posts_url($pz_author->ID) }}">{{ $pz_name }}</a></li>
    </ul>

    <div class="blog_header pz-author-header">
      <span class="pz-author-avatar" aria-hidden="true">{!! get_avatar($pz_author->ID, 96, '', '', ['class' => 'pz-author-avatar-img']) !!}</span>
      <div>
        <h1>{{ $pz_name }}</h1>
        <h2>Autor na Preporuka za film · {{ $pz_count }} {{ ($pz_count % 10 === 1 && $pz_count % 100 !== 11) ? 'tekst' : (($pz_count % 10 >= 2 && $pz_count % 10 <= 4 && ($pz_count % 100 < 12 || $pz_count % 100 > 14)) ? 'teksta' : 'tekstova') }}</h2>
      </div>
    </div>
    @if($pz_bio !== '')
      <div class="pz-author-bio">{!! wpautop(esc_html($pz_bio)) !!}</div>
    @endif
  </div>
</section>

<section class="blog_list">
  <div class="blog_list_holder container">
    @if(have_posts())
      @foreach($wp_query->posts as $blog_post)
        @php
          $thumbnail_url = get_the_post_thumbnail_url($blog_post->ID);
          $categories = get_the_category($blog_post->ID);
          $category_name = !empty($categories) ? $categories[0]->name : 'Blog';
          $post_date = get_serbian_post_date($blog_post->ID);
          $read_time = max(1, (int) ceil(str_word_count($blog_post->post_content) / 200));
          $excerpt = mb_substr(html_entity_decode(strip_tags($blog_post->post_content)), 0, 200) . '...';
        @endphp
        <article class="blog_post_item">
          <a class="blog_post_heading_img" href="{{ get_permalink($blog_post->ID) }}">
            @if ($thumbnail_url)
              <img src="{{ $thumbnail_url }}" alt="{{ get_the_title($blog_post->ID) }}" class="blog_thumbnail" loading="lazy" decoding="async">
            @else
              <img src="@asset('images/blog/default-blog.webp')" alt="" class="blog_thumbnail" loading="lazy" decoding="async">
            @endif
            <p class="blog_post_category {{ $categories[0]->slug ?? '' }}">{{ $category_name }}</p>
          </a>
          <div class="blog_post_content">
            <span class="date_read_time">
              <p class="date">{{ $post_date }}</p>
              <svg class="devider" width="12" height="1" viewBox="0 0 12 1" fill="none" aria-hidden="true"><path d="M0 0.5L12 0.500001" stroke="#F57C36"/></svg>
              <p class="read_time">{{ $read_time }}/min čitanja</p>
            </span>
            <h2 class="blog_post_title">{{ get_the_title($blog_post->ID) }}</h2>
            <p class="blog_post_text">{{ $excerpt }}</p>
            <a class="btn_read_more" href="{{ get_permalink($blog_post->ID) }}">
              Pročitaj više
              <svg class="arrow-right" width="12" height="12" viewBox="0 0 12 12" fill="none" aria-hidden="true"><path d="M-4.37114e-07 6L10.5 6M10.5 6L5.73333 11M10.5 6L5.73333 0.999999" stroke="white" stroke-width="2"/></svg>
            </a>
          </div>
        </article>
      @endforeach
    @else
      <article><p>Ovaj autor još nema objavljenih tekstova.</p></article>
    @endif
  </div>

  @if($max_pages > 1)
    <nav class="pagination container" aria-label="Strane">
      <div class="pagination-links">
        @if($paged > 1)
          <span class="page-number back-button"><a href="{{ get_pagenum_link($paged - 1) }}" rel="prev">‹</a></span>
        @endif
        @for($i = 1; $i <= $max_pages; $i++)
          <span class="page-number {{ $i === $paged ? 'active-page' : '' }}"><a href="{{ get_pagenum_link($i) }}">{{ $i }}</a></span>
        @endfor
        @if($paged < $max_pages)
          <span class="page-number forward-button"><a href="{{ get_pagenum_link($paged + 1) }}" rel="next">›</a></span>
        @endif
      </div>
    </nav>
  @endif
</section>
