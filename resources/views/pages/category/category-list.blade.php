
@php
  $category = get_queried_object();
  $paged = (get_query_var('paged')) ? (int) get_query_var('paged') : 1;
  $posts_per_page = 22;

  $allowed_sorts = ['imdb-rating-desc', 'year-desc', 'year-asc'];
  $current_sort = isset($_GET['sort']) ? sanitize_text_field(wp_unslash($_GET['sort'])) : 'imdb-rating-desc';
  if (!in_array($current_sort, $allowed_sorts, true)) {
    $current_sort = 'imdb-rating-desc';
  }

  $all_movie_ids = get_posts([
    'category_name' => $category->slug,
    'post_type' => 'movie',
    // v4.15.2 (Pavle): kao TMDB/IMDb - film u svim svojim žanrovima (v4.15.1 je ovde imao samo glavni žanr: pzfilm_primary_genre_meta_query()).
    'posts_per_page' => -1,
    'fields' => 'ids',
    'no_found_rows' => true,
    'ignore_sticky_posts' => true,
  ]);

  $movie_sort_data = [];
  foreach ($all_movie_ids as $movie_id) {
    $release_raw = get_post_meta($movie_id, 'release_date', true);


    // v4 (C4): ponderisana ocena (kao IMDb Top 250), formula u pzfilm_movie_weighted_score() (brza-preporuka.php).
    $score = pzfilm_movie_weighted_score($movie_id); // v4.5: ista funkcija kao rezervni predlog ankete

    $release_timestamp = strtotime((string) $release_raw);
    $year_sort = $release_timestamp ? (int) date('Y', $release_timestamp) : 0;

    // v4.15.3: 1 = ovo je glavni žanr filma (ili film nema upisan glavni) - takvi idu prvi (Forest Gamp/Modern Times
    // su TMDB „Komedija, Drama, Ljubavni“ i bili su 1. i 2. u „Ljubavni“ samo zbog ocene).
    $pz_primary = (int) get_post_meta($movie_id, '_yoast_wpseo_primary_category', true);

    $movie_sort_data[] = [
      'id' => (int) $movie_id,
      'score' => $score,
      'year' => $year_sort,
      'primary' => (!$pz_primary || $pz_primary === (int) $category->term_id) ? 1 : 0,
    ];
  }

  usort($movie_sort_data, function ($a, $b) use ($current_sort) {
    // v4.15.3: film je u svim svojim žanrovima (kao TMDB), ali prvo oni kojima je ovo glavni žanr; sortiranje važi unutar grupe.
    if ($a['primary'] !== $b['primary']) {
      return $b['primary'] <=> $a['primary'];
    }
    switch ($current_sort) {
      case 'year-asc':
        if ($a['year'] !== $b['year']) {
          return $a['year'] <=> $b['year'];
        }
        return $b['score'] <=> $a['score'];

      case 'year-desc':
        if ($a['year'] !== $b['year']) {
          return $b['year'] <=> $a['year'];
        }
        return $b['score'] <=> $a['score'];

      case 'imdb-rating-desc':
      default:
        if ($a['score'] !== $b['score']) {
          return $b['score'] <=> $a['score'];
        }
        return $b['year'] <=> $a['year'];
    }
  });

  $sorted_ids = array_map(static function ($item) {
    return $item['id'];
  }, $movie_sort_data);

  $total_movies = count($sorted_ids);
  $max_pages = max(1, (int) ceil($total_movies / $posts_per_page));
  $paged = max(1, min($paged, $max_pages));

  $offset = ($paged - 1) * $posts_per_page;
  $current_page_ids = array_slice($sorted_ids, $offset, $posts_per_page);

  $movies = new WP_Query([
    'post_type' => 'movie',
    'post__in' => !empty($current_page_ids) ? $current_page_ids : [0],
    'orderby' => 'post__in',
    'posts_per_page' => $posts_per_page,
    'ignore_sticky_posts' => true,
  ]);

  $banner_index = 0;
  $movies_on_page = (int) $movies->post_count;
  $banner_positions = [];

  if ($movies_on_page >= 4) {
    $min_position = 2;
    $max_position = max($min_position, $movies_on_page - 1);
    $candidate_positions = range($min_position, $max_position);
    shuffle($candidate_positions);

    $ads_per_page = defined('PZF_CATEGORY_ADS_PER_PAGE') ? PZF_CATEGORY_ADS_PER_PAGE : 3;
    $banner_count = min($ads_per_page, count($candidate_positions));
    $banner_positions = array_slice($candidate_positions, 0, $banner_count);
    sort($banner_positions);
  }

  // v4.14 (kampanja): sponzor žanra - sva mesta za karticu prikazuju baner sponzora (ekskluzivno), bez AdSense-a.
  // Van perioda od–do iz podešavanja ili za drugu kategoriju: null, mesta su ista kao pre.
  $pz_gs = function_exists('pzfilm_genre_sponsor') ? pzfilm_genre_sponsor($category) : null;
  $pz_gs_slot = 0;
  // v4.14.3: nasumičan raspored banera na ovoj strani (bar dva različita kad ih je u podešavanju više)
  $pz_gs_plan = $pz_gs ? pzfilm_genre_sponsor_plan($pz_gs, count($banner_positions)) : [];

  $build_page_link = function ($page_number) use ($current_sort) {
    $url = get_pagenum_link($page_number);
    return add_query_arg('sort', $current_sort, $url);
  };
@endphp

<section class="category-list">
  <div class="category-list-holder container">
    @if($movies->have_posts())

    @while($movies->have_posts())
      @php
        $movies->the_post();
        $banner_index++;

        $poster_path = get_post_meta(get_the_ID(), 'poster_path', true);
        $release_date = get_post_meta(get_the_ID(), 'release_date', true);
        $release_year = date('Y', strtotime($release_date));
        $our_recommendations = get_post_meta(get_the_ID(), 'our_recommendations', true);
        $imdb_rating = get_post_meta(get_the_ID(), 'imdb_rating', true);
        $vote_average = get_post_meta(get_the_ID(), 'vote_average', true);
      @endphp

      {{-- Standardna kartica filma --}}
      @include('partials/single-movie-card', [
        'movie_index' => $banner_index,
        'poster_path' => $poster_path,
        'movie_ID' => get_the_ID(),
        'release_year' => $release_year,
        'our_recommendations' => $our_recommendations,
        'imdb_rating' => $imdb_rating,
        'vote_average' => $vote_average,
      ])

      {{-- Posle određenih pozicija ubaci baner --}}
      @if(in_array($banner_index, $banner_positions, true))
        {{-- @include('placements.category-vertical') (v4.14: sponzor žanra ima prednost dok traje kampanja) --}}
        @if($pz_gs)
          {{-- prvi red kartica na desktopu (do 5 u redu) je u prvom ekranu: bez lazy --}}
          {{-- v4.14: @include('placements.zanr-sponzor', ['gs' => $pz_gs, 'slot' => $pz_gs_slot++, 'eager' => $banner_index <= 4]) --}}
          @include('placements.zanr-sponzor', ['gs' => $pz_gs, 'slot' => $pz_gs_slot, 'index' => $pz_gs_plan[$pz_gs_slot++] ?? null, 'eager' => $banner_index <= 4])
        @else
          @include('placements.category-vertical')
        @endif
      @endif

    @endwhile

    @else
      <article>
        <h2>Nijedan film nije pronađen u ovoj kategoriji</h2>
      </article>
    @endif
  </div>

  <!-- Pagination Links -->
  <div class="pagination container">
    @if($max_pages > 1 && $movies->post_count > 0)
      <div class="pagination-links">
        @if($paged > 1)
          <span class="page-number back-button">
            <a href="{{ $build_page_link($paged - 1) }}">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="14" viewBox="0 0 18 14" fill="none">
                <path d="M17.5 7L2.5 7M2.5 7L8 12.5M2.5 7L8 1.5" stroke="white" stroke-width="2.4"/>
              </svg>
            </a>
          </span>
        @endif

          {{-- If there are less than 6 pages, show all of them --}}
          @if ($max_pages <= 5)
            @for ($i = 1; $i <= $max_pages; $i++)
              <span class="page-number {{ $i == $paged ? 'active-page' : '' }}">
                <a href="{{ $build_page_link($i) }}">{{ $i }}</a>
              </span>
            @endfor
          @else
          {{-- For more than 5 pages, show a dynamic range of pages --}}
          {{-- Display first pages or pages around the current page --}}
          @if ($paged <= 3)
            @for ($i = 1; $i <= 4; $i++)
              <span class="page-number {{ $i == $paged ? 'active-page' : '' }}">
                <a href="{{ $build_page_link($i) }}">{{ $i }}</a>
              </span>
            @endfor
          @elseif ($paged >= $max_pages - 2)
            {{-- Display last 4 pages when we're near the end --}}
            @for ($i = $max_pages - 3; $i <= $max_pages; $i++)
              <span class="page-number {{ $i == $paged ? 'active-page' : '' }}">
                <a href="{{ $build_page_link($i) }}">{{ $i }}</a>
              </span>
            @endfor
          @else
            {{-- Show 2 pages before and after the current page --}}
            @for ($i = $paged - 1; $i <= $paged + 2; $i++)
              <span class="page-number {{ $i == $paged ? 'active-page' : '' }}">
                <a href="{{ $build_page_link($i) }}">{{ $i }}</a>
              </span>
            @endfor
          @endif
          @endif

        @if($paged < $max_pages)
          <span class="page-number forward-button">
            <a href="{{ $build_page_link($paged + 1) }}">
              <svg xmlns="http://www.w3.org/2000/svg" width="18" height="14" viewBox="0 0 18 14" fill="none">
                <path d="M0.5 7L15.5 7M15.5 7L10 12.5M15.5 7L10 1.5" stroke="white" stroke-width="2.4"/>
              </svg>
            </a>
          </span>
        @endif
      </div>
    @endif
  </div>
</section>

