{{--
  B2: "Ovaj film je na našim listama" - blog postovi u kojima se film pominje (indeks
  pz_mentioned_movies, vidi movie-page.php). Ako nema nijednog, sekcija se ne prikazuje.
--}}
@php
  $pz_list_posts = pzfilm_posts_mentioning_movies([get_the_ID()], 6);
@endphp

@if(!empty($pz_list_posts))
  <section class="sm-lists-section pz-reveal" aria-labelledby="sm-lists-title">
    <div class="container sm-lists-holder">
      <h2 id="sm-lists-title">Ovaj film je na našim listama</h2>
      <ul class="sm-lists-grid">
        @foreach($pz_list_posts as $pid)
          @php $cat = pzfilm_post_type_category($pid); @endphp
          <li>
            <a class="sm-lists-card" href="{{ get_permalink($pid) }}">
              @if(has_post_thumbnail($pid))
                {!! get_the_post_thumbnail($pid, 'medium', ['loading' => 'lazy', 'decoding' => 'async', 'alt' => '']) !!}
              @endif
              <span class="sm-lists-meta">{{ $cat ? $cat->name : 'Blog' }}</span>
              <span class="sm-lists-title">{{ pzfilm_plain_title($pid) }}</span>
            </a>
          </li>
        @endforeach
      </ul>
    </div>
  </section>
@endif
