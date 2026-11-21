@php
  $home_categories = [
      [
          'name' => 'Akcioni',
          'slug' => 'akcioni',
          'glow' => '#ff3b13', // v4.13: boja sjaja na hover (izračunata iz slike, pzfilm_image_glow_color; prazno = zelena)
          'image' => 'images/home/akcioni.webp',
      ],
      [
          'name' => 'Avanturistički',
          'slug' => 'avanturisticki',
          'glow' => '', // v4.13: boja sjaja na hover (izračunata iz slike, pzfilm_image_glow_color; prazno = zelena)
          'image' => 'images/home/avant.webp',
      ],
      [
          'name' => 'Triler',
          'slug' => 'triler',
          'glow' => '#f20d16', // v4.13: boja sjaja na hover (izračunata iz slike, pzfilm_image_glow_color; prazno = zelena)
          'image' => 'images/home/triler.webp',
      ],
      [
          'name' => 'Naučna fantastika',
          'slug' => 'naucna-fantastika',
          'glow' => '#fe6001', // v4.13: boja sjaja na hover (izračunata iz slike, pzfilm_image_glow_color; prazno = zelena)
          'image' => 'images/home/naucna.webp',
      ],
      [
          'name' => 'Horor',
          'slug' => 'horor',
          'glow' => '#cc8a33', // v4.13: boja sjaja na hover (izračunata iz slike, pzfilm_image_glow_color; prazno = zelena)
          'image' => 'images/home/horor.webp',
      ],
      [
          'name' => 'Drama',
          'slug' => 'drama',
          'glow' => '#e2a04c', // v4.13: boja sjaja na hover (izračunata iz slike, pzfilm_image_glow_color; prazno = zelena)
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

    <div class="home-category-subhero-grid pzfx-group">
      @foreach ($home_categories as $category_card)
        @php
          $category_term = get_category_by_slug($category_card['slug']);
          $category_link = $category_term
            ? get_category_link($category_term->term_id)
            : home_url('/category/' . $category_card['slug'] . '/');
        @endphp

        {{-- v4.13: hover efekat kao kartice "Filmske premijere" (pz-card-fx.css)
        <a class="home-category-subhero-card" href="{ { esc_url($category_link) } }" aria-label="{ { esc_attr(pzfilm_genre_plural($category_card['slug'], $category_card['name'])) } }">
          <img src="@asset($category_card['image'])" alt="{ { esc_attr(pzfilm_genre_plural($category_card['slug'], $category_card['name'])) } }" loading="lazy" decoding="async">
          <span>{ { $category_card['name'] } }</span>
        </a>
        --}}
        <a class="home-category-subhero-card pzfx pzfx-link" href="{{ esc_url($category_link) }}" aria-label="{{ esc_attr(pzfilm_genre_plural($category_card['slug'], $category_card['name'])) }}"@if ($category_card['glow']) style="--pzfx-glow: {{ $category_card['glow'] }}"@endif>
          <span class="pzfx-poster home-category-subhero-media">
            <img src="@asset($category_card['image'])" alt="{{ esc_attr(pzfilm_genre_plural($category_card['slug'], $category_card['name'])) }}" loading="lazy" decoding="async">
            <span class="home-category-subhero-shade" aria-hidden="true"></span>
            <span class="home-category-subhero-name">{{ $category_card['name'] }}</span>
            <span class="pzfx-cta" aria-hidden="true">Pogledaj filmove <span class="pzfx-cta-arrow">→</span></span>
          </span>
        </a>
      @endforeach
    </div>
  </div>
</section>
