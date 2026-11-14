{{--
  B2: trejler (ili drugi video ako zvaničnog trejlera nema - tada se NE zove "trejler").
  Lazy prikaz: slika + dugme; YouTube iframe se ubacuje tek na klik (single-movie.js).
--}}
@php
  $pz_seo = pzfilm_movie_seo(get_the_ID());
  $pz_video = $pz_seo['video'];
@endphp

@if($pz_video)
  <section class="sm-trailer-section pz-reveal" aria-labelledby="sm-trailer-title">
    <div class="container sm-trailer-holder">
      <h2 id="sm-trailer-title">{{ $pz_video['is_trailer'] ? 'Trejler' : 'Video' }}: {{ $pz_seo['title'] }}</h2>
      <div class="sm-trailer-frame" data-trailer-facade data-embed="{{ $pz_video['embed'] }}?autoplay=1">
        <button type="button" class="sm-trailer-play" aria-label="Pusti {{ $pz_video['is_trailer'] ? 'trejler' : 'video' }}">
          <img src="{{ $pz_video['thumbnail'] }}" alt="{{ $pz_video['is_trailer'] ? 'Trejler' : 'Video' }} za film {{ $pz_seo['title'] }}" width="480" height="360" loading="lazy" decoding="async">
          <span class="sm-trailer-play-icon" aria-hidden="true">
            <svg width="68" height="48" viewBox="0 0 68 48"><path d="M66.5 7.7a8.5 8.5 0 0 0-6-6C55.3.3 34 .3 34 .3s-21.3 0-26.5 1.4a8.5 8.5 0 0 0-6 6C.1 13 .1 24 .1 24s0 11 1.4 16.3a8.5 8.5 0 0 0 6 6C12.7 47.7 34 47.7 34 47.7s21.3 0 26.5-1.4a8.5 8.5 0 0 0 6-6C67.9 35 67.9 24 67.9 24s0-11-1.4-16.3z" fill="#18BF7C"/><path d="M45 24 27 14v20z" fill="#fff"/></svg>
          </span>
        </button>
      </div>
      @if(!$pz_video['is_trailer'] && $pz_video['name'])
        <p class="sm-trailer-note">{{ $pz_video['name'] }}</p>
      @endif
    </div>
  </section>
@endif
