@php
  $current_post_id = get_the_ID();
  $category_ids = wp_get_post_categories($current_post_id);

  $related_query_args = [
      'post_type' => 'post',
      'posts_per_page' => 8,
      'post__not_in' => [$current_post_id],
      'ignore_sticky_posts' => true,
  ];

  if (!empty($category_ids)) {
      $related_query_args['category__in'] = $category_ids;
  }

  $related_posts = get_posts($related_query_args);
@endphp

@if (!empty($related_posts))
  <section class="single-blog-related container" data-pz-bg="svemir" aria-label="Jos zanimljivih tekstova">
    <div class="single-blog-related-header">
      <div class="single-blog-related-header-text">
        <h2>Jos zanimljivih tekstova</h2>
        <p>Ako vam se dopao ovaj clanak, pogledajte i ove preporuke.</p>
      </div>
      <div class="single-blog-related-nav">
        <button type="button" class="single-blog-related-nav-btn single-blog-related-nav-prev" aria-label="Prethodni tekst">
          <svg width="9" height="16" viewBox="0 0 9 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M8 1L1 8L8 15" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </button>
        <button type="button" class="single-blog-related-nav-btn single-blog-related-nav-next" aria-label="Sledeci tekst">
          <svg width="9" height="16" viewBox="0 0 9 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M1 1L8 8L1 15" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </button>
      </div>
    </div>

    <section class="single-blog-related-carousel swiffy-slider slider-item-show3 slider-item-show1-sm slider-nav-touch">
      <ul class="slider-container">
        @foreach ($related_posts as $related_post)
        @php
          $related_id = $related_post->ID;
          $related_title = get_the_title($related_id);
          $related_link = get_permalink($related_id);
          $related_thumbnail = get_the_post_thumbnail_url($related_id, 'large');

          $related_categories = get_the_category($related_id);
          $related_category_name = !empty($related_categories) ? $related_categories[0]->name : 'Blog';
          $related_category_slug = !empty($related_categories) ? $related_categories[0]->slug : '';

          $related_date = get_serbian_post_date($related_id);
          $related_read_time = ceil(str_word_count($related_post->post_content) / 200);
          $related_excerpt = mb_substr(html_entity_decode(strip_tags($related_post->post_content)), 0, 200) . '...';
        @endphp

          <li>
            <article class="blog_post_item">
              <a class="blog_post_heading_img" href="{{ esc_url($related_link) }}">
                @if (!empty($related_thumbnail))
                  <img src="{{ esc_url($related_thumbnail) }}" alt="{{ esc_attr($related_title) }}" class="blog_thumbnail" loading="lazy" decoding="async">
                @else
                  <img src="@asset('images/blog/default-blog.webp')" alt="{{ esc_attr($related_title) }}" class="blog_thumbnail" loading="lazy" decoding="async">
                @endif
                <p class="blog_post_category {{ $related_category_slug }}">{{ $related_category_name }}</p>
              </a>
              <div class="blog_post_content">
                <span class="date_read_time">
                  <p class="date">{{ $related_date }}</p>
                  <svg class="devider" width="12" height="1" viewBox="0 0 12 1" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M0 0.5L12 0.500001" stroke="#F57C36"/>
                  </svg>
                  <p class="read_time">{{ $related_read_time }}/min čitanja</p>
                </span>
                <h3 class="blog_post_title">{{ $related_title }}</h3>
                <p class="blog_post_text">{{ $related_excerpt }}</p>
                <a class="btn_read_more" href="{{ esc_url($related_link) }}">
                  Pročitaj više
                  <svg class="arrow-right" width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M-4.37114e-07 6L10.5 6M10.5 6L5.73333 11M10.5 6L5.73333 0.999999" stroke="white" stroke-width="2"/>
                  </svg>
                </a>
              </div>
            </article>
          </li>
        @endforeach
      </ul>
      <button type="button" class="slider-nav single-blog-related-hidden-nav-prev" aria-label="Prethodni tekst"></button>
      <button type="button" class="slider-nav slider-nav-next single-blog-related-hidden-nav-next" aria-label="Sledeci tekst"></button>
    </section>
  </section>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('.single-blog-related').forEach(function (section) {
        const headerPrev = section.querySelector('.single-blog-related-nav-prev');
        const headerNext = section.querySelector('.single-blog-related-nav-next');
        const sliderPrev = section.querySelector('.single-blog-related-hidden-nav-prev');
        const sliderNext = section.querySelector('.single-blog-related-hidden-nav-next');

        if (headerPrev && sliderPrev) {
          headerPrev.addEventListener('click', function () {
            sliderPrev.click();
          });
        }

        if (headerNext && sliderNext) {
          headerNext.addEventListener('click', function () {
            sliderNext.click();
          });
        }
      });
    });
  </script>
@endif
