@php
  $home_categories = [
      [
          'name' => 'Akcioni',
          'slug' => 'akcioni',
          'image' => 'images/home/akcioni.webp',
      ],
      [
          'name' => 'Avanturistički',
          'slug' => 'avanturisticki',
          'image' => 'images/home/avant.webp',
      ],
      [
          'name' => 'Triler',
          'slug' => 'triler',
          'image' => 'images/home/triler.webp',
      ],
      [
          'name' => 'Naučna fantastika',
          'slug' => 'naucna-fantastika',
          'image' => 'images/home/naucna.webp',
      ],
      [
          'name' => 'Horor',
          'slug' => 'horor',
          'image' => 'images/home/horor.webp',
      ],
      [
          'name' => 'Drama',
          'slug' => 'drama',
          'image' => 'images/home/drama.webp',
      ],
  ];
@endphp

<section class="home-category-subhero" aria-label="Istrazite kategorije filmova">
  <div class="container home-category-subhero-holder">
    <div class="home-category-subhero-header">
      <h2>Najgledanije kategorije filmova</h2>
      <p>Istražite najzastupljenije žanrove i pronađite filmove koji vas zanimaju.</p>
    </div>

    <div class="home-category-subhero-grid">
      @foreach ($home_categories as $category_card)
        @php
          $category_term = get_category_by_slug($category_card['slug']);
          $category_link = $category_term
            ? get_category_link($category_term->term_id)
            : home_url('/category/' . $category_card['slug'] . '/');
        @endphp

        <a class="home-category-subhero-card" href="{{ esc_url($category_link) }}" aria-label="{{ esc_attr(pzfilm_genre_plural($category_card['slug'], $category_card['name'])) }}">
          <img src="@asset($category_card['image'])" alt="{{ esc_attr(pzfilm_genre_plural($category_card['slug'], $category_card['name'])) }}" loading="lazy" decoding="async">
          <span>{{ $category_card['name'] }}</span>
        </a>
      @endforeach
    </div>
  </div>
</section>
