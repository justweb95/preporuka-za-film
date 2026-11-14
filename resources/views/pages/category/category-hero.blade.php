@php
  // Get the currently queried category
  $category = get_queried_object();
  
  // Get the name and slug of the category
  $category_name = $category->name;
  $category_link = $category->slug;

  // Get all categories for the 'movie' post type
  $movie_categories = get_categories(array(
    'taxonomy' => 'category',
    'type' => 'movie',
  ));

  // Remove categories with slugs 'blog', 'recenzije', 'top-list', and 'vesti' from the list
  $movie_categories = array_filter($movie_categories, function($cat) {
    return !in_array($cat->slug, ['blog', 'recenzije', 'top-liste', 'vesti']);
  });
  // Re-index the array to avoid any gaps in the keys after filtering
  $movie_categories = array_values($movie_categories);

  $sort_options = [
    'imdb-rating-desc' => 'Najbolje Ocenjeni',
    'year-desc' => 'Najnoviji',
    'year-asc' => 'Stariji filmovi',
  ];

  $current_sort = isset($_GET['sort']) ? sanitize_text_field(wp_unslash($_GET['sort'])) : 'imdb-rating-desc';
  if (!array_key_exists($current_sort, $sort_options)) {
    $current_sort = 'imdb-rating-desc';
  }

  $current_sort_label = $sort_options[$current_sort];
@endphp


<section class="category_hero container">
    {{-- Category navigation --}}
    <ul id="category_hero_navigation" class="category_hero_navigation">
      <li><a href="{{ home_url() }}/">Početna</a></li>
      <li><svg width="11" height="12" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M3 1.5L8 7.00001L3 1.5ZM8 7.00001L3 12.5L8 7.00001Z" fill="#EDFEEC"/>
          <path d="M3 1.5L8 7.00001L3 12.5" stroke="#18BF7C" stroke-width="2"/>
        </svg></li>
      <li>Kategorije</li>
      <li><svg width="11" height="12" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M3 1.5L8 7.00001L3 1.5ZM8 7.00001L3 12.5L8 7.00001Z" fill="#EDFEEC"/>
        <path d="M3 1.5L8 7.00001L3 12.5" stroke="#18BF7C" stroke-width="2"/>
      </svg></li>
      <li>
        <a id="movie_category" href="{{ url('/category/' . $category_link) }}">{{ $category_name }} Filmovi</a>
      </li>
    </ul>
  
    {{-- Category Header --}}
    <div class="category-header">
      {{-- v4.4 (v4.1): gramatički ispravan H1, ključna reč žanra ostaje. Yoast title/opis se ne menjaju.
           Nova kategorija bez unosa: "Najbolji {naziv malim slovima} filmovi" kao ranije. --}}
      @php
        $pz_h1_map = [
          'akcioni' => 'Najbolji akcioni filmovi',
          'avanturisticki' => 'Najbolji avanturistički filmovi',
          'blog' => 'Blog o filmovima',
          'crtani' => 'Najbolji crtani filmovi',
          'dokumentarni' => 'Najbolji dokumentarni filmovi',
          'drama' => 'Najbolje drame',
          'fantastika' => 'Najbolji filmovi fantastike',
          'horor' => 'Najbolji horor filmovi',
          'istorijski' => 'Najbolji istorijski filmovi',
          'komedija' => 'Najbolje komedije',
          'krimi' => 'Najbolji krimi filmovi',
          'ljubavni' => 'Najbolji ljubavni filmovi',
          'misterija' => 'Najbolji filmovi misterije',
          'muzicki' => 'Najbolji muzički filmovi',
          'naucna-fantastika' => 'Najbolji filmovi naučne fantastike',
          'nepoznato' => 'Filmovi nepoznatog žanra',
          'porodicni' => 'Najbolji porodični filmovi',
          'ratni' => 'Najbolji ratni filmovi',
          'triler' => 'Najbolji trileri',
          'uncategorized' => 'Filmovi bez kategorije',
          'vestern' => 'Najbolji vesterni',
        ];
        $pz_h1 = $pz_h1_map[$category_link] ?? ('Najbolji ' . mb_strtolower($category_name) . ' filmovi');
      @endphp
      <h1>{{ $pz_h1 }}</h1>
      {{-- v4.3: umesto reda "Ne možeš se odlučiti? koristi nasu AI pretragu" - traka Brza preporuka (jedini poziv na kategoriji) --}}
    </div>

    @include('components.brza-strip', ['izvor' => 'kategorija_vrh', 'zanr' => $category->slug])

    <div class="category-top-controls">
      {{-- Category drop-down --}}
      <div class="category-drop-down">
        <span class="category-drop-down-holder" onclick="handleCategoryDropdown()">
          <p class="cat">Kategorija:</p>
          <p class="cat-net">{{ $category_name }}</p>
          <svg xmlns="http://www.w3.org/2000/svg" width="13" height="8" viewBox="0 0 13 8" fill="none">
            <path d="M12 1.5L6.49999 6.5L12 1.5ZM6.49999 6.5L1 1.5L6.49999 6.5Z" fill="#EDFEEC"/>
            <path d="M12 1.5L6.49999 6.5L1 1.5" stroke="white" stroke-width="2"/>
          </svg>
        </span>
        <ul class="category-drop-down-list">
          @foreach ($movie_categories as $movie_category)
            <li class="category-drop-down-item">
              <a href="{{ get_category_link($movie_category->term_id) }}">
                {{ $movie_category->name }}
                <svg width="8" height="13" viewBox="0 0 8 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M1 1L6 6.50001ZM6 6.50001L1 12Z" fill="#EDFEEC"/>
                  <path d="M1 1L6 6.50001L1 12" stroke="#18BF7C" stroke-width="2"/>
                </svg>
              </a>
            </li>
          @endforeach
        </ul>
      </div>

      {{-- Sortiranje filtri --}}
      <div class="category-filters">
        <div class="sort-drop-down">
          <button type="button" class="sort-drop-down-holder" onclick="handleCategorySortDropdown()" aria-expanded="false">
            <p class="cat">Sortiraj po:</p>
            <p class="cat-net js-sort-current" data-current-sort="{{ $current_sort }}">{{ $current_sort_label }}</p>
            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="8" viewBox="0 0 13 8" fill="none">
              <path d="M12 1.5L6.49999 6.5L12 1.5ZM6.49999 6.5L1 1.5L6.49999 6.5Z" fill="#EDFEEC"/>
              <path d="M12 1.5L6.49999 6.5L1 1.5" stroke="white" stroke-width="2"/>
            </svg>
          </button>

          <ul class="sort-drop-down-list">
            @foreach ($sort_options as $sort_value => $sort_label)
              <li class="sort-drop-down-item {{ $sort_value === $current_sort ? 'is-active' : '' }}">
                <button type="button" class="sort-option-btn" data-sort-value="{{ $sort_value }}">
                  {{ $sort_label }}
                  <svg width="8" height="13" viewBox="0 0 8 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M1 1L6 6.50001L1 12" stroke="#18BF7C" stroke-width="2"/>
                  </svg>
                </button>
              </li>
            @endforeach
          </ul>
        </div>
      </div>
    </div>
</section>
