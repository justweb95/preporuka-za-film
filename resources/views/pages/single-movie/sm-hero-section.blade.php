@php
  // Get the current post object
  $movie = get_post();
  $movie_id = $movie->ID;

  // Get the title of the movie (post title) and sanitize it
  // B2: pun naslov (ranije strtok(..., '&') je sekao naslove sa entitetima, npr. "Top Gan &#8211; Maverik" -> "Top Gan").
  $title = html_entity_decode(get_the_title($movie), ENT_QUOTES, 'UTF-8');
  // Get the 'genres' meta field
  $genres = get_post_meta($movie->ID, 'genres', true);
  // Poster Path
  $poster_path = get_post_meta($movie->ID, 'poster_path', true);
  // backdrop_path
  $backdrop_path = get_post_meta($movie->ID, 'backdrop_path', true);
  // Normalize TMDB paths (they usually start with "/") so we don't end up with double slashes and 301 redirects.
  $poster_path = ltrim((string) $poster_path, '/');
  $backdrop_path = ltrim((string) $backdrop_path, '/');

  // Build a safe inline background. If backdrop_path is missing, keep gradient only (no broken url()).
  // v4.5: pozadina je LCP element - na telefonu w780, na desktopu w1280 (CSS promenljive + media query u
  // pz-v3.css; inline stil ne može da ima media query). Preload sa istim veličinama je u app.blade.php.
  $backgroundImageUrl = '';
  if (!empty($backdrop_path)) {
    $backgroundImageUrl = "--pz-hero-sm:url('https://image.tmdb.org/t/p/w780/" . $backdrop_path . "');--pz-hero-lg:url('https://image.tmdb.org/t/p/w1280/" . $backdrop_path . "');";
  }
  // Movie Trailer
  $video_trailer = get_post_meta($movie->ID, 'video_trailer', true);
  $video_trailer_data = json_decode($video_trailer, true);
  $video_url = $video_trailer_data['key'];

  // Movie Count
  $vote_average = round(get_post_meta($movie->ID, 'vote_average', true), 1);

  // Runtime
  $runtime = get_post_meta($movie->ID, 'runtime', true);
  $hours = floor($runtime / 60);
  $minutes = $runtime % 60;
  $formatted_runtime = sprintf('%dh %02dm', $hours, $minutes);

  // Release date
  $release_date = get_post_meta($movie->ID, 'release_date', true);
  $release_year = date('Y', strtotime($release_date));
  
  // Get the content of the post (don't rely on global $post on staging).
  $raw_content = (string) get_post_field('post_content', $movie_id);
  $raw_content = apply_filters('the_content', $raw_content);
  $content = trim(wp_strip_all_tags($raw_content));
  if ($content === '') {
    $content = 'Opis filma trenutno nije dostupan';
  }

  // Release date
  $director = get_post_meta($movie->ID, 'director', true) ?: [];
  $cast = get_post_meta($movie->ID, 'cast', true) ?: [];
  $writing = get_post_meta($movie->ID, 'writing', true) ?: [];

  // Cached TMDB people (cast/crew with images + links)
  $people_cache = get_post_meta($movie->ID, 'tmdb_people_cache', true);
  if (!is_array($people_cache)) {
    $people_cache = [];
  }
  $cached_directors = $people_cache['directors'] ?? [];
  $cached_writers = $people_cache['writers'] ?? [];
  $cached_cast = $people_cache['cast'] ?? [];

  // Decode and trim the genres if it's a string
  if (is_string($genres)) {
      $genres = html_entity_decode(trim($genres, '"'));
  }

  // v4.15: do 3 žanra, glavni prvi (breadcrumb vodi na glavni, red sa žanrovima prikazuje sve).
  $genre_terms = pzfilm_movie_genre_terms($movie->ID);
  if (!$genre_terms) {
      $genre_terms = get_the_category($movie->ID);
  }
  $category_name = !empty($genre_terms) ? pzfilm_genre_term_name($genre_terms[0]) : '';
  $category_link = !empty($genre_terms) ? $genre_terms[0]->slug : '';
  $genre_names_all = implode(', ', array_map('pzfilm_genre_term_name', $genre_terms));

  $comments = get_comments(array(
      'post_id' => get_the_ID(),
      'status' => 'approve'
  ));

  $total_ratings = $total_comments = $average_rating = 0;
  $rating_counts = array_fill(1, 5, 0);

  foreach ($comments as $comment) {
      $rating = get_comment_meta($comment->comment_ID, 'rating', true);
      if ($rating >= 1 && $rating <= 5) {
          $total_ratings += $rating;
          $total_comments++;
          $rating_counts[$rating]++;
      }
  }

  $average_rating = $total_comments > 0 ? round($total_ratings / $total_comments, 1) : 0;

  // B2: originalni naslov, video (trejler ili drugi video), recenzija, podela sa linkovima.
  $pz_seo = pzfilm_movie_seo($movie_id);
  $pz_video = $pz_seo['video'];
  $video_url = $pz_video['key'] ?? $video_url;
  $pz_subtitle = array_values(array_filter([
    $pz_seo['show_original'] ? $pz_seo['original'] : '',
    $pz_seo['year'],
  ]));


@endphp

{{-- Hero Single Movie --}}
<section id="sm_hero_section" class="sm-hero-section" data-movie-id="{{ $movie_id }}" data-tmdb-movie-id="{{ get_post_meta($movie->ID, 'movie_id', true) }}" style="<?php echo $backgroundImageUrl; ?>">
  {{-- <h2>{{ $movie->ID }}</h2> --}}

  <div class="sm-hero-holder container">
    
    {{-- Hero navigation --}}
    <ul id="sm_navigation" class="sm-navigation">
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
      <li id="movie_category">
        <a href="{{ url('/category/' . $category_link) }}">{{ $category_name }}</a>
      </li>
      <li><svg width="11" height="12" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M3 1.5L8 7.00001L3 1.5ZM8 7.00001L3 12.5L8 7.00001Z" fill="#EDFEEC"/>
        <path d="M3 1.5L8 7.00001L3 12.5" stroke="#18BF7C" stroke-width="2"/>
      </svg></li>
      <li id="movie_name">{{ $title }}</li>
    </ul>

    {{-- v4.3 (2a): Brza preporuka - prvo pitanje, sa glavnim žanrom filma (v4.5: bez linka "nešto slično") --}}
    @include('components.brza-strip', ['izvor' => 'film_vrh', 'zanr' => pzfilm_movie_main_genre($movie_id), 'slicno' => (int) get_post_meta($movie_id, 'movie_id', true)]) {{-- v4.10: link "ili nađi nešto slično" --}}

    {{-- Share On Single Movie --}}
    <article class="share_on">
      {{-- v4.3: traka "Ne napuštaj sajt bez preporuke! … Probaj Besplatno" zamenjena trakom Brza preporuka (iznad) --}}
      
      <div class="share-link-header">
        <p class="share-on-text">Podeli na</p>
        <a class="share_link" href="https://api.whatsapp.com/send?text={{ urlencode($title . ' ' . get_permalink($movie_id)) }}" target="_blank">
          <svg xmlns="http://www.w3.org/2000/svg" x="0px" y="0px" width="100" height="100" viewBox="0,0,256,256">
            <g fill="none" fill-rule="none" stroke="none" stroke-width="1" stroke-linecap="butt" stroke-linejoin="miter" stroke-miterlimit="10" stroke-dasharray="" stroke-dashoffset="0" font-family="none" font-weight="none" font-size="none" text-anchor="none" style="mix-blend-mode: normal"><g transform="scale(5.33333,5.33333)"><path d="M4.868,43.303l2.694,-9.835c-1.662,-2.878 -2.536,-6.144 -2.535,-9.489c0.005,-10.465 8.521,-18.979 18.987,-18.979c5.079,0.002 9.845,1.979 13.43,5.566c3.584,3.588 5.558,8.356 5.556,13.428c-0.004,10.465 -8.522,18.98 -18.986,18.98c-0.001,0 0,0 0,0h-0.008c-3.177,-0.001 -6.3,-0.798 -9.073,-2.311z" fill="#ffffff" fill-rule="nonzero"></path><path d="M4.868,43.803c-0.132,0 -0.26,-0.052 -0.355,-0.148c-0.125,-0.127 -0.174,-0.312 -0.127,-0.483l2.639,-9.636c-1.636,-2.906 -2.499,-6.206 -2.497,-9.556c0.004,-10.742 8.745,-19.48 19.486,-19.48c5.21,0.002 10.105,2.031 13.784,5.713c3.679,3.683 5.704,8.577 5.702,13.781c-0.004,10.741 -8.746,19.48 -19.486,19.48c-3.189,-0.001 -6.344,-0.788 -9.144,-2.277l-9.875,2.589c-0.042,0.012 -0.084,0.017 -0.127,0.017z" fill="#ffffff" fill-rule="nonzero"></path><path d="M24.014,5c5.079,0.002 9.845,1.979 13.43,5.566c3.584,3.588 5.558,8.356 5.556,13.428c-0.004,10.465 -8.522,18.98 -18.986,18.98h-0.008c-3.177,-0.001 -6.3,-0.798 -9.073,-2.311l-10.065,2.64l2.694,-9.835c-1.662,-2.878 -2.536,-6.144 -2.535,-9.489c0.005,-10.465 8.521,-18.979 18.987,-18.979M24.014,42.974v0v0M24.014,42.974v0v0M24.014,4v0c-11.016,0 -19.982,8.962 -19.987,19.979c-0.001,3.367 0.849,6.685 2.461,9.622l-2.585,9.439c-0.094,0.345 0.002,0.713 0.254,0.967c0.19,0.192 0.447,0.297 0.711,0.297c0.085,0 0.17,-0.011 0.254,-0.033l9.687,-2.54c2.828,1.468 5.998,2.243 9.197,2.244c11.024,0 19.99,-8.963 19.995,-19.98c0.002,-5.339 -2.075,-10.359 -5.848,-14.135c-3.775,-3.777 -8.796,-5.858 -14.139,-5.86z" fill="#cfd8dc" fill-rule="nonzero"></path><path d="M35.176,12.832c-2.98,-2.982 -6.941,-4.625 -11.157,-4.626c-8.704,0 -15.783,7.076 -15.787,15.774c-0.001,2.981 0.833,5.883 2.413,8.396l0.376,0.597l-1.595,5.821l5.973,-1.566l0.577,0.342c2.422,1.438 5.2,2.198 8.032,2.199h0.006c8.698,0 15.777,-7.077 15.78,-15.776c0.001,-4.215 -1.638,-8.179 -4.618,-11.161z" fill="#18bf7c" fill-rule="nonzero"></path><path d="M19.268,16.045c-0.355,-0.79 -0.729,-0.806 -1.068,-0.82c-0.277,-0.012 -0.593,-0.011 -0.909,-0.011c-0.316,0 -0.83,0.119 -1.265,0.594c-0.435,0.475 -1.661,1.622 -1.661,3.956c0,2.334 1.7,4.59 1.937,4.906c0.237,0.316 3.282,5.259 8.104,7.161c4.007,1.58 4.823,1.266 5.693,1.187c0.87,-0.079 2.807,-1.147 3.202,-2.255c0.395,-1.108 0.395,-2.057 0.277,-2.255c-0.119,-0.198 -0.435,-0.316 -0.909,-0.554c-0.474,-0.238 -2.807,-1.385 -3.242,-1.543c-0.435,-0.158 -0.751,-0.237 -1.068,0.238c-0.316,0.474 -1.225,1.543 -1.502,1.859c-0.277,0.317 -0.554,0.357 -1.028,0.119c-0.474,-0.238 -2.002,-0.738 -3.815,-2.354c-1.41,-1.257 -2.362,-2.81 -2.639,-3.285c-0.277,-0.474 -0.03,-0.731 0.208,-0.968c0.213,-0.213 0.474,-0.554 0.712,-0.831c0.237,-0.277 0.316,-0.475 0.474,-0.791c0.158,-0.317 0.079,-0.594 -0.04,-0.831c-0.117,-0.238 -1.039,-2.584 -1.461,-3.522z" fill="#ffffff" fill-rule="evenodd"></path></g></g>
          </svg>
        </a>
        {{-- <a class="share_link" href="viber://forward?text={{ get_permalink($movie_id) }}" target="_blank">
          <svg xmlns="http://www.w3.org/2000/svg" x="0px" y="0px" width="100" height="100" viewBox="0 0 48 48">
            <path fill="#fff" d="M24,5C21.361,5,13.33,5,8.89,9.054C6.246,11.688,5,15.494,5,21v3c0,5.506,1.246,9.312,3.921,11.976 c1.332,1.215,3.148,2.186,5.368,2.857L15,39.047v5.328C15,45,15.181,45,15.241,45c0.123,0,0.32-0.039,0.694-0.371 c0.09-0.089,0.75-0.803,3.96-4.399l0.324-0.363l0.485,0.031C21.779,39.965,22.888,40,24,40c2.639,0,10.67,0,15.11-4.055 C41.753,33.311,43,29.505,43,24v-3c0-5.506-1.246-9.312-3.921-11.976C34.67,5,26.639,5,24,5z"></path><path fill="#7e57c2" d="M33.451 28.854c-1.111-.936-1.624-1.219-3.158-2.14C29.654 26.331 28.68 26 28.169 26c-.349 0-.767.267-1.023.523C26.49 27.179 26.275 28 25.125 28c-1.125 0-3.09-1.145-4.5-2.625C19.145 23.965 18 22 18 20.875c0-1.15.806-1.38 1.462-2.037C19.718 18.583 20 18.165 20 17.816c0-.511-.331-1.47-.714-2.109-.921-1.535-1.203-2.048-2.14-3.158-.317-.376-.678-.548-1.056-.549-.639-.001-1.478.316-2.046.739-.854.637-1.747 1.504-1.986 2.584-.032.147-.051.295-.057.443-.046 1.125.396 2.267.873 3.234 1.123 2.279 2.609 4.485 4.226 6.455.517.63 1.08 1.216 1.663 1.782.566.582 1.152 1.145 1.782 1.663 1.97 1.617 4.176 3.103 6.455 4.226.958.472 2.086.906 3.2.874.159-.005.318-.023.477-.058 1.08-.238 1.947-1.132 2.584-1.986.423-.568.74-1.406.739-2.046C33.999 29.532 33.827 29.171 33.451 28.854zM34 24c-.552 0-1-.448-1-1v-1c0-4.962-4.038-9-9-9-.552 0-1-.448-1-1s.448-1 1-1c6.065 0 11 4.935 11 11v1C35 23.552 34.552 24 34 24zM27.858 22c-.444 0-.85-.298-.967-.748-.274-1.051-1.094-1.872-2.141-2.142-.535-.139-.856-.684-.718-1.219.138-.534.682-.855 1.219-.718 1.748.453 3.118 1.822 3.575 3.574.139.535-.181 1.08-.715 1.22C28.026 21.989 27.941 22 27.858 22z"></path><path fill="#7e57c2" d="M31,23c-0.552,0-1-0.448-1-1c0-3.188-2.494-5.818-5.678-5.986c-0.552-0.029-0.975-0.5-0.946-1.051 c0.029-0.552,0.508-0.976,1.051-0.946C28.674,14.241,32,17.748,32,22C32,22.552,31.552,23,31,23z"></path><path fill="#7e57c2" d="M24,4C19.5,4,12.488,4.414,8.216,8.316C5.196,11.323,4,15.541,4,21c0,0.452-0.002,0.956,0.002,1.5 C3.998,23.043,4,23.547,4,23.999c0,5.459,1.196,9.677,4.216,12.684c1.626,1.485,3.654,2.462,5.784,3.106v4.586 C14,45.971,15.049,46,15.241,46h0.009c0.494-0.002,0.921-0.244,1.349-0.624c0.161-0.143,2.02-2.215,4.042-4.481 C21.845,40.972,22.989,41,23.999,41c0,0,0,0,0,0s0,0,0,0c4.5,0,11.511-0.415,15.784-4.317c3.019-3.006,4.216-7.225,4.216-12.684 c0-0.452,0.002-0.956-0.002-1.5c0.004-0.544,0.002-1.047,0.002-1.5c0-5.459-1.196-9.677-4.216-12.684C35.511,4.414,28.5,4,24,4z M41,23.651l0,0.348c0,4.906-1.045,8.249-3.286,10.512C33.832,38,26.437,38,23.999,38c-0.742,0-1.946-0.001-3.367-0.1 C20.237,38.344,16,43.083,16,43.083V37.22c-2.104-0.505-4.183-1.333-5.714-2.708C8.045,32.248,7,28.905,7,23.999l0-0.348 c0-0.351-0.001-0.73,0.002-1.173C6.999,22.078,6.999,21.7,7,21.348L7,21c0-4.906,1.045-8.249,3.286-10.512 C14.167,6.999,21.563,6.999,24,6.999c2.437,0,9.832,0,13.713,3.489c2.242,2.263,3.286,5.606,3.286,10.512l0,0.348 c0,0.351,0.001,0.73-0.002,1.173C41,22.922,41,23.3,41,23.651z"></path>
          </svg> 
        </a> --}}
        <a class="share_link" href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(get_permalink($movie_id)) }}" target="_blank">
          <svg width="8" height="16" viewBox="0 0 8 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M5.20039 9.0798H6.91468L7.60039 6.1998H5.20039V4.7598C5.20039 4.0182 5.20039 3.3198 6.57182 3.3198H7.60039V0.900605C7.37685 0.869645 6.53273 0.799805 5.6413 0.799805C3.77959 0.799805 2.45753 1.99284 2.45753 4.1838V6.1998H0.400391V9.0798H2.45753V15.1998H5.20039V9.0798Z" fill="#18BF7C"/>
          </svg>                  
        </a>
        {{-- <a class="share_link" href="https://www.instagram.com/?url={{ urlencode(get_permalink($movie_id)) }}" target="_blank">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M10.3038 7.9998C10.3038 8.45549 10.1687 8.90095 9.91551 9.27984C9.66234 9.65873 9.30251 9.95404 8.88151 10.1284C8.46051 10.3028 7.99725 10.3484 7.55032 10.2595C7.10338 10.1706 6.69285 9.9512 6.37063 9.62898C6.04841 9.30676 5.82898 8.89622 5.74007 8.44929C5.65117 8.00236 5.6968 7.5391 5.87119 7.1181C6.04557 6.6971 6.34088 6.33727 6.71977 6.0841C7.09866 5.83093 7.54412 5.6958 7.9998 5.6958C8.61028 5.6977 9.19521 5.94106 9.62688 6.37273C10.0586 6.8044 10.3019 7.38933 10.3038 7.9998ZM15.1998 4.8318V11.1678C15.1998 12.2372 14.775 13.2627 14.0189 14.0189C13.2627 14.775 12.2372 15.1998 11.1678 15.1998H4.8318C3.76245 15.1998 2.7369 14.775 1.98075 14.0189C1.2246 13.2627 0.799805 12.2372 0.799805 11.1678V4.8318C0.799805 3.76245 1.2246 2.7369 1.98075 1.98075C2.7369 1.2246 3.76245 0.799805 4.8318 0.799805H11.1678C12.2372 0.799805 13.2627 1.2246 14.0189 1.98075C14.775 2.7369 15.1998 3.76245 15.1998 4.8318ZM11.4558 7.9998C11.4558 7.31627 11.2531 6.64809 10.8734 6.07975C10.4936 5.51142 9.95386 5.06845 9.32236 4.80688C8.69086 4.5453 7.99597 4.47686 7.32557 4.61021C6.65517 4.74356 6.03937 5.07271 5.55604 5.55604C5.07271 6.03937 4.74356 6.65517 4.61021 7.32557C4.47686 7.99597 4.5453 8.69086 4.80688 9.32236C5.06845 9.95386 5.51142 10.4936 6.07975 10.8734C6.64809 11.2531 7.31627 11.4558 7.9998 11.4558C8.91639 11.4558 9.79544 11.0917 10.4436 10.4436C11.0917 9.79544 11.4558 8.91639 11.4558 7.9998ZM12.6078 4.2558C12.6078 4.08492 12.5571 3.91788 12.4622 3.77579C12.3673 3.63371 12.2323 3.52297 12.0744 3.45757C11.9166 3.39218 11.7428 3.37507 11.5752 3.40841C11.4076 3.44174 11.2537 3.52403 11.1329 3.64486C11.012 3.7657 10.9297 3.91965 10.8964 4.08725C10.8631 4.25485 10.8802 4.42857 10.9456 4.58644C11.011 4.74432 11.1217 4.87926 11.2638 4.97419C11.4059 5.06913 11.5729 5.1198 11.7438 5.1198C11.973 5.1198 12.1927 5.02878 12.3547 4.86674C12.5168 4.70471 12.6078 4.48495 12.6078 4.2558Z" fill="#18BF7C"/>
          </svg>            
        </a> --}}
      </div>
    </article>


    {{-- Hero Single Movie --}}
    <article class="sm-info" >
      <div class="sm-info-poster">
        <img src="{{ 'https://image.tmdb.org/t/p/w300_and_h450_bestv2/' . $poster_path }}" alt="{{ $title }}">
        <p class="copyrights">Poster: TMDB</p>
      </div>
      <div class="sm-info-content">
        {{-- Single Movie Title --}}
        <div class="sm-info-content-title-holder">
          <div class="sm-info-content-title-text">
            <h1 class="sm-info-content-title" id="sm-info-content-title">{{ $title }}</h1>
            @if(!empty($pz_subtitle))
              <p class="sm-info-content-subtitle"><span lang="{{ $pz_seo['show_original'] ? 'en' : 'sr' }}">{{ implode(' · ', $pz_subtitle) }}</span></p>
            @endif
            @if(!empty($pz_seo['review_id']))
              <a class="sm-review-link" href="{{ get_permalink($pz_seo['review_id']) }}">Pročitaj našu recenziju →</a>
            @endif
          </div>
          <div class="sm-info-imdb-rating-holder">
            <span>
              <svg class="star-gold" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M6.92439 0.707292C7.33541 -0.235765 8.66458 -0.235764 9.07559 0.707295L10.5194 4.02001C10.6856 4.40146 11.039 4.6667 11.4497 4.71823L14.9694 5.15988C15.947 5.28256 16.3492 6.48929 15.6429 7.1806L12.9628 9.8037C12.6802 10.0802 12.5543 10.481 12.6275 10.8708L13.3267 14.5951C13.5141 15.5931 12.4465 16.3487 11.5768 15.8335L8.59577 14.0675C8.22807 13.8497 7.77193 13.8497 7.40423 14.0675L4.4232 15.8335C3.55358 16.3487 2.48595 15.5931 2.67332 14.5951L3.37256 10.8708C3.44574 10.481 3.31982 10.0802 3.03725 9.8037L0.357138 7.1806C-0.349201 6.48929 0.0530059 5.28256 1.03065 5.15988L4.55031 4.71822C4.96095 4.6667 5.31436 4.40146 5.4806 4.02001L6.92439 0.707292Z" fill="#F6C700"/>
              </svg>
              <p id="imdb-rating">{{ $vote_average }}</p>
              <img src="@asset('./images/questionnaire/imdb-icon.webp')" alt="Imdb Icon">  
            </span>
            <span>
              <svg class="star-gold" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M6.92439 0.707292C7.33541 -0.235765 8.66458 -0.235764 9.07559 0.707295L10.5194 4.02001C10.6856 4.40146 11.039 4.6667 11.4497 4.71823L14.9694 5.15988C15.947 5.28256 16.3492 6.48929 15.6429 7.1806L12.9628 9.8037C12.6802 10.0802 12.5543 10.481 12.6275 10.8708L13.3267 14.5951C13.5141 15.5931 12.4465 16.3487 11.5768 15.8335L8.59577 14.0675C8.22807 13.8497 7.77193 13.8497 7.40423 14.0675L4.4232 15.8335C3.55358 16.3487 2.48595 15.5931 2.67332 14.5951L3.37256 10.8708C3.44574 10.481 3.31982 10.0802 3.03725 9.8037L0.357138 7.1806C-0.349201 6.48929 0.0530059 5.28256 1.03065 5.15988L4.55031 4.71822C4.96095 4.6667 5.31436 4.40146 5.4806 4.02001L6.92439 0.707292Z" fill="#F6C700"/>
              </svg>
              @if($average_rating > 0)
                <p id="imdb-rating">{{ $average_rating * 2 }}</p>
              @else 
                <p id="imdb-rating">- -</p>
              @endif
              <svg class="preporuka-svg" width="42" height="48" viewBox="0 0 42 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M21 42C32.598 42 42 32.598 42 21C42 9.40202 32.598 0 21 0C9.40202 0 0 9.40202 0 21V42L5.37209 47.3721V35.0277V21C5.37209 12.3689 12.3689 5.37209 21 5.37209C29.6311 5.37209 36.6279 12.3689 36.6279 21C36.6279 29.6311 29.6311 36.6279 21 36.6279C16.0595 36.6279 11.6545 34.3354 8.7907 30.7562V38.088C12.2312 40.5506 16.4463 42 21 42Z" fill="url(#paint0_linear_555_20)"/>
                <path fill-rule="evenodd" clip-rule="evenodd" d="M20.9993 33.2086C27.7424 33.2086 33.2086 27.7424 33.2086 20.9993C33.2086 14.2563 27.7424 8.79004 20.9993 8.79004C14.2563 8.79004 8.79004 14.2563 8.79004 20.9993C8.79004 27.7424 14.2563 33.2086 20.9993 33.2086ZM19.5471 13.07C20.2888 14.3548 19.8487 15.9975 18.5639 16.7392C17.2792 17.481 15.6365 17.0408 14.8947 15.7561C14.153 14.4714 14.5932 12.8286 15.8779 12.0869C17.1626 11.3451 18.8054 11.7853 19.5471 13.07ZM27.1169 26.1812C27.8586 27.4659 27.4184 29.1087 26.1337 29.8504C24.849 30.5922 23.2062 30.152 22.4645 28.8673C21.7228 27.5825 22.1629 25.9398 23.4477 25.198C24.7324 24.4563 26.3751 24.8965 27.1169 26.1812ZM23.4477 16.7392C22.163 15.9975 21.7228 14.3548 22.4645 13.07C23.2063 11.7853 24.849 11.3451 26.1338 12.0869C27.4185 12.8286 27.8586 14.4714 27.1169 15.7561C26.3752 17.0408 24.7324 17.481 23.4477 16.7392ZM14.8948 26.1812C14.153 27.4659 14.5932 29.1087 15.8779 29.8504C17.1627 30.5922 18.8054 30.152 19.5471 28.8673C20.2889 27.5825 19.8487 25.9398 18.564 25.198C17.2793 24.4563 15.6365 24.8965 14.8948 26.1812ZM25.8831 20.9997C25.8831 22.4831 27.0857 23.6857 28.5692 23.6857C30.0526 23.6857 31.2552 22.4831 31.2552 20.9997C31.2552 19.5162 30.0526 18.3136 28.5692 18.3136C27.0857 18.3136 25.8831 19.5162 25.8831 20.9997ZM13.4296 23.6857C11.9462 23.6857 10.7436 22.4831 10.7436 20.9997C10.7436 19.5162 11.9462 18.3136 13.4296 18.3136C14.9131 18.3136 16.1157 19.5162 16.1157 20.9997C16.1157 22.4831 14.9131 23.6857 13.4296 23.6857Z" fill="white"/>
                <defs>
                <linearGradient id="paint0_linear_555_20" x1="21" y1="0" x2="21" y2="47.3721" gradientUnits="userSpaceOnUse">
                <stop stop-color="#30C58A"/>
                <stop offset="1" stop-color="#4FC998"/>
                </linearGradient>
                </defs>
              </svg>                
            </span>
          </div>
        </div>

        {{-- Single Movie Info --}}
        <div class="sm-info-content-info">
          <span class="sm-info-genres-holder">
            <svg class="sm-info-genres-icon" width="18" height="19" viewBox="0 0 18 19" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M14.25 18.5H3.75C2.7558 18.4988 1.80267 18.1033 1.09966 17.4003C0.396661 16.6973 0.00119089 15.7442 0 14.75L0 4.25C0.00119089 3.2558 0.396661 2.30267 1.09966 1.59966C1.80267 0.89666 2.7558 0.50119 3.75 0.5H14.25C15.2442 0.50119 16.1973 0.89666 16.9003 1.59966C17.6033 2.30267 17.9988 3.2558 18 4.25V14.75C17.9988 15.7442 17.6033 16.6973 16.9003 17.4003C16.1973 18.1033 15.2442 18.4988 14.25 18.5ZM15 10.25H16.5V8.75H15V10.25ZM15 11.75V13.25H16.5V11.75H15ZM13.5 10.25H4.5V17H13.5V10.25ZM3 8.75H1.5V10.25H3V8.75ZM3 11.75H1.5V13.25H3V11.75ZM1.5 7.25H3V5.75H1.5V7.25ZM4.5 8.75H13.5V2H4.5V8.75ZM15 7.25H16.5V5.75H15V7.25ZM16.5 14.75H15V16.862C15.4372 16.7074 15.8159 16.4216 16.0844 16.0435C16.3529 15.6655 16.4981 15.2137 16.5 14.75ZM3 16.862V14.75H1.5C1.50192 15.2137 1.64706 15.6655 1.91557 16.0435C2.18407 16.4216 2.56282 16.7074 3 16.862ZM1.5 4.25H3V2.138C2.56282 2.29256 2.18407 2.57842 1.91557 2.95648C1.64706 3.33453 1.50192 3.7863 1.5 4.25ZM15 2.138V4.25H16.5C16.4981 3.7863 16.3529 3.33453 16.0844 2.95648C15.8159 2.57842 15.4372 2.29256 15 2.138Z" fill="#F57C36"/>
            </svg>
            <p class="sm-info-genres-text" id="sm-info-genres-text">{{ $genre_names_all }}</p>
          </span>

          <hr class="sm-info-hr">

          <span class="sm-info-duration-holder">
            <svg class="sm-info-duration-icon" width="18" height="19" viewBox="0 0 18 19" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M9.00004 18.5001C7.22 18.5001 5.47994 17.9722 3.99989 16.9833C2.51984 15.9944 1.36628 14.5887 0.685091 12.9442C0.00389959 11.2997 -0.174331 9.49006 0.172937 7.74422C0.520206 5.99838 1.37738 4.39473 2.63605 3.13605C3.89473 1.87738 5.49838 1.02021 7.24422 0.672937C8.99006 0.325669 10.7997 0.5039 12.4442 1.18509C14.0887 1.86628 15.4944 3.01984 16.4833 4.49989C17.4722 5.97994 18.0001 7.72 18.0001 9.50004C17.9975 11.8862 17.0485 14.1739 15.3612 15.8612C13.6739 17.5485 11.3862 18.4975 9.00004 18.5001ZM9.00004 2.00001C7.51667 2.00001 6.06662 2.43988 4.83325 3.26399C3.59987 4.08811 2.63858 5.25945 2.07092 6.6299C1.50326 8.00035 1.35473 9.50836 1.64412 10.9632C1.93351 12.4181 2.64782 13.7545 3.69672 14.8034C4.74562 15.8523 6.08199 16.5666 7.53686 16.856C8.99172 17.1453 10.4997 16.9968 11.8702 16.4292C13.2406 15.8615 14.412 14.9002 15.2361 13.6668C16.0602 12.4335 16.5001 10.9834 16.5001 9.50004C16.4979 7.51158 15.707 5.60519 14.301 4.19913C12.8949 2.79307 10.9885 2.00219 9.00004 2.00001Z" fill="#F57C36"/>
              <path d="M5.95982 12.1976L5.16406 10.9255L8.24957 8.99279V4.99902H9.74958V9.82379L5.95982 12.1976Z" fill="#F57C36"/>
            </svg>
            <p class="sm-info-duration-text" id="sm-info-duration-text">{{  $formatted_runtime }}</p>
          </span>

          <hr class="sm-info-hr">

          <span class="sm-info-year-holder">
            <svg class="sm-info-year-icon" width="18" height="19" viewBox="0 0 18 19" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path fill-rule="evenodd" clip-rule="evenodd" d="M4.4935 3.50715V4.25685H5.99155V3.50715H11.9845V4.25685H13.4826V3.50715C15.1372 3.50719 16.4786 4.84858 16.4786 6.50325V13.9935C16.4786 15.6482 15.1372 16.9896 13.4825 16.9896H4.49416C2.83946 16.9896 1.49805 15.6482 1.49805 13.9935V8.00202L16.478 8.00202V6.50397L1.49805 6.50397V6.50325C1.49805 4.84877 2.8391 3.5075 4.4935 3.50715ZM5.99155 2.00909H11.9845V0.511719H13.4826V2.00909C15.9646 2.00914 17.9766 4.02122 17.9766 6.50325V13.9935C17.9766 16.4756 15.9645 18.4877 13.4825 18.4877H4.49416C2.0121 18.4877 0 16.4756 0 13.9935V6.50325C0 4.02142 2.01175 2.00945 4.4935 2.00909V0.511719H5.99155V2.00909Z" fill="#F57C36"/>
            </svg>
              
            <p class="sm-info-year-text" id="sm-info-year-text">{{ $release_year }}</p>
          </span>
        </div>

	        {{-- Result Description --}}
	        <div class="sm-info-content-description">
	          <img class="sm-info-content-description-image" src="{{ 'https://image.tmdb.org/t/p/w300_and_h450_bestv2/' . $poster_path }}" alt="{{ $title }}" width="300" height="450" loading="eager" fetchpriority="high" decoding="async">
	          <p class="sm-info-content-description-text" id="sm-info-description-text">{{ $content }}</p>  
	        </div>

	        <hr>

        @php
          $cached_credits = array_values(array_merge($cached_directors ?: [], $cached_writers ?: []));
        @endphp

        <div class="sm-info-content-credits sm-people-section" data-people-section="credits">
          <div class="sm-credits-header">
            <h4>Režija i pisci</h4>
            <div class="sm-carousel-nav">
              <button type="button" class="sm-carousel-nav-btn" data-carousel-target="credits" data-carousel-scroll="prev" aria-label="Prethodni">
                <svg width="11" height="12" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M8 1.5L3 7.00001L8 12.5" stroke="#18BF7C" stroke-width="2"/>
                </svg>
              </button>
              <button type="button" class="sm-carousel-nav-btn" data-carousel-target="credits" data-carousel-scroll="next" aria-label="Sledeći">
                <svg width="11" height="12" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M8 1.5L3 7.00001L8 12.5" stroke="#18BF7C" stroke-width="2"/>
                </svg>
              </button>
            </div>
          </div>

          <div class="sm-people-carousel sm-people-carousel--credits" data-people-carousel="credits">
            @if(!empty($cached_credits))
              @foreach($cached_credits as $person)
                <a class='sm-person-card' href='{{ $person['permalink'] ?? '#' }}' @if(empty($person['permalink'])) aria-disabled='true' @endif data-person-id='{{ $person['tmdb_id'] ?? '' }}'>
                  <span class='sm-person-avatar'>
	                    @if(!empty($person['profile_url']))
	                      <img src='{{ str_replace('//media.themoviedb.org/', '//image.tmdb.org/', $person['profile_url']) }}' alt='{{ $person['name'] ?? '' }}' loading='lazy' decoding='async' width='138' height='175'>
	                    @else
	                      <span class='sm-person-initials'>{{ substr($person['name'] ?? '?', 0, 1) }}</span>
	                    @endif
                  </span>
                  <span class='sm-person-name'>{{ $person['name'] ?? '' }}</span>
                  <span class='sm-person-meta'>{{ $person['job'] ?? 'Writer' }}</span>
                </a>
              @endforeach
            @else
              <p class='sm-people-loader' data-sm-people-loader></p>
              @foreach(array_slice($director ?: [], 0, 6) as $dir)
                <div class='sm-person-card sm-person-card--skeleton' aria-hidden='true'>
                  <span class='sm-person-avatar'><span class='sm-person-initials'>{{ substr($dir, 0, 1) }}</span></span>
                  <span class='sm-person-name'>{{ $dir }}</span>
                  <span class='sm-person-meta'>Director</span>
                </div>
              @endforeach
              @foreach(array_slice($writing ?: [], 0, 6) as $writer)
                <div class='sm-person-card sm-person-card--skeleton' aria-hidden='true'>
                  <span class='sm-person-avatar'><span class='sm-person-initials'>{{ substr($writer, 0, 1) }}</span></span>
                  <span class='sm-person-name'>{{ $writer }}</span>
                  <span class='sm-person-meta'>Writer</span>
                </div>
              @endforeach
              @if(empty($director) && empty($writing))
                <div class='sm-person-card sm-person-card--skeleton' aria-hidden='true'>
                  <span class='sm-person-avatar'><span class='sm-person-initials'>?</span></span>
                  <span class='sm-person-name'>Nema dostupnih informacija</span>
                  <span class='sm-person-meta'>Writer</span>
                </div>
              @endif
            @endif
          </div>
        </div>



        <hr>

        {{-- sm-info CTA --}}
        <div class="sm-info-content-cta" id="sm-info-content-cta">
          @if($pz_video)
          <button type="button" onclick="openTrailerPopUp()" class="sm-info-cta-trailer">
            <svg width="21" height="24" viewBox="0 0 21 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path fill-rule="evenodd" clip-rule="evenodd" d="M2.5911 3.83643V20.1636C2.5911 21.6931 4.30383 22.6054 5.5825 21.7569L17.8861 13.5934C19.0285 12.8354 19.0285 11.1646 17.8861 10.4066L5.5825 2.24306C4.30383 1.39465 2.5911 2.30693 2.5911 3.83643ZM0.666992 3.83643V20.1636C0.666992 23.2226 4.09246 25.0471 6.6498 23.3503L18.9534 15.1867C21.2382 13.6708 21.2382 10.3292 18.9534 8.81325L6.6498 0.649686C4.09245 -1.04714 0.666992 0.777436 0.666992 3.83643Z" fill="white"/>
            </svg>              
            {{ $pz_video['is_trailer'] ? 'Trejler' : 'Video' }}
          </button>
          @endif


          <a href="#gde-gledati" class="sm-info-cta-where" data-watch-open data-watch-placement="film_hero" aria-haspopup="dialog">
            <svg class="preporuka-svg" width="28" height="24" viewBox="0 0 42 48" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path fill-rule="evenodd" clip-rule="evenodd" d="M21 42C32.598 42 42 32.598 42 21C42 9.40202 32.598 0 21 0C9.40202 0 0 9.40202 0 21V42L5.37209 47.3721V35.0277V21C5.37209 12.3689 12.3689 5.37209 21 5.37209C29.6311 5.37209 36.6279 12.3689 36.6279 21C36.6279 29.6311 29.6311 36.6279 21 36.6279C16.0595 36.6279 11.6545 34.3354 8.7907 30.7562V38.088C12.2312 40.5506 16.4463 42 21 42Z" fill="url(#paint0_linear_555_20)"/>
              <path fill-rule="evenodd" clip-rule="evenodd" d="M20.9993 33.2086C27.7424 33.2086 33.2086 27.7424 33.2086 20.9993C33.2086 14.2563 27.7424 8.79004 20.9993 8.79004C14.2563 8.79004 8.79004 14.2563 8.79004 20.9993C8.79004 27.7424 14.2563 33.2086 20.9993 33.2086ZM19.5471 13.07C20.2888 14.3548 19.8487 15.9975 18.5639 16.7392C17.2792 17.481 15.6365 17.0408 14.8947 15.7561C14.153 14.4714 14.5932 12.8286 15.8779 12.0869C17.1626 11.3451 18.8054 11.7853 19.5471 13.07ZM27.1169 26.1812C27.8586 27.4659 27.4184 29.1087 26.1337 29.8504C24.849 30.5922 23.2062 30.152 22.4645 28.8673C21.7228 27.5825 22.1629 25.9398 23.4477 25.198C24.7324 24.4563 26.3751 24.8965 27.1169 26.1812ZM23.4477 16.7392C22.163 15.9975 21.7228 14.3548 22.4645 13.07C23.2063 11.7853 24.849 11.3451 26.1338 12.0869C27.4185 12.8286 27.8586 14.4714 27.1169 15.7561C26.3752 17.0408 24.7324 17.481 23.4477 16.7392ZM14.8948 26.1812C14.153 27.4659 14.5932 29.1087 15.8779 29.8504C17.1627 30.5922 18.8054 30.152 19.5471 28.8673C20.2889 27.5825 19.8487 25.9398 18.564 25.198C17.2793 24.4563 15.6365 24.8965 14.8948 26.1812ZM25.8831 20.9997C25.8831 22.4831 27.0857 23.6857 28.5692 23.6857C30.0526 23.6857 31.2552 22.4831 31.2552 20.9997C31.2552 19.5162 30.0526 18.3136 28.5692 18.3136C27.0857 18.3136 25.8831 19.5162 25.8831 20.9997ZM13.4296 23.6857C11.9462 23.6857 10.7436 22.4831 10.7436 20.9997C10.7436 19.5162 11.9462 18.3136 13.4296 18.3136C14.9131 18.3136 16.1157 19.5162 16.1157 20.9997C16.1157 22.4831 14.9131 23.6857 13.4296 23.6857Z" fill="white"/>
              <defs>
              <linearGradient id="paint0_linear_555_20" x1="21" y1="0" x2="21" y2="47.3721" gradientUnits="userSpaceOnUse">
              <stop stop-color="#30C58A"/>
              <stop offset="1" stop-color="#4FC998"/>
              </linearGradient>
              </defs>
            </svg>                
            Gde gledati
          </a>
          <a href="#za-koga-je" class="sm-info-cta-forwho">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16Zm-1-5h2v2h-2v-2Zm1-10a4 4 0 0 0-4 4h2a2 2 0 1 1 3.2 1.6c-.9.7-2.2 1.6-2.2 3.4h2c0-1 .6-1.5 1.4-2.1A4 4 0 0 0 12 5Z" fill="white"/>
            </svg>
            Da li je za mene?
          </a>
        </div>

        {{-- v4.12 (5): kartica "Gde gledati" (sm-watch-card) se više ne ispisuje - "Gde gledati" se otvara samo kao prozor
             (dugme .sm-info-cta-where iznad, data-watch-open). Sadržaj prozora (sm-where-to-watch, <dialog>) ostaje u HTML-u.
             Ranije je Pavle karticu sakrio na live-u CSS-om (.sm-watch-card { display: none !important }). Stara kartica:
        { {-- v4.10 (7): kartica "Gde gledati" (otvara isti prozor). Sa ponudom u Srbiji: pločica sa TV ikonicom, tekst po
             podacima, do 3 logotipa koji se preklapaju, "i još N opcija" i "Sve zemlje i opcije". Bez ponude: prigušena
             kartica, red od pet zastavica i "Proveri zemlje". Stara traka je u komentaru ispod. --} }
        @php
          $pz_sum = pzfilm_watch_summary($pz_seo['watch']);
          $pz_rs_sum = $pz_sum['countries']['RS'];
          $pz_rs_logos = array_slice($pz_rs_sum['distinct'], 0, 3);
          $pz_rs_more = max(0, $pz_rs_sum['count'] - count($pz_rs_logos));
          if ($pz_rs_sum['flatrate']) {
            $pz_rs_text = 'U pretplati na ' . $pz_rs_sum['flatrate'] . ' ' . pzfilm_plural($pz_rs_sum['flatrate'], 'servis', 'servisa', 'servisa') . ' u Srbiji';
          } elseif ($pz_rs_sum['free']) {
            $pz_rs_text = 'Besplatno uz reklame u Srbiji';
          } else {
            $pz_rs_text = 'Za iznajmljivanje ili kupovinu u Srbiji';
          }
        @endphp
        <a href="#gde-gledati" class="sm-watch-card{{ $pz_rs_sum['count'] ? '' : ' is-empty' }}" data-watch-open aria-haspopup="dialog">
          <span class="sm-watch-card-top">
            <span class="sm-watch-card-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="12" rx="2"/><path d="M8 21h8M12 17v4"/></svg></span>
            <span class="sm-watch-card-text">
              <span class="sm-watch-card-title">Gde gledati</span>
              @if($pz_rs_sum['count'])
                <span class="sm-watch-card-sub">{!! pzfilm_flag('rs', 20, 15) !!}{{ $pz_rs_text }}</span>
              @else
                <span class="sm-watch-card-sub">U Srbiji trenutno nema ponude. Proveri region.</span>
              @endif
            </span>
            <span class="sm-watch-card-chev" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
          </span>
          <span class="sm-watch-card-bottom">
            @if($pz_rs_sum['count'])
              <span class="sm-watch-card-logos">
                @foreach($pz_rs_logos as $pz_p)
                  @if(!empty($pz_p['logo_path']))<img src="https://image.tmdb.org/t/p/w92{{ $pz_p['logo_path'] }}" alt="{{ $pz_p['name'] }}" width="32" height="32" loading="lazy" decoding="async">@else<span class="sm-watch-card-logo-fb" aria-hidden="true">{{ mb_substr($pz_p['name'], 0, 1) }}</span>@endif
                @endforeach
              </span>
              @if($pz_rs_more)<span class="sm-watch-card-more">i još {{ $pz_rs_more }} {{ pzfilm_plural($pz_rs_more, 'opcija', 'opcije', 'opcija') }}</span>@endif
              <span class="sm-watch-card-cta">Sve zemlje i opcije</span>
            @else
              <span class="sm-watch-card-flags">@foreach(array_keys(PZFILM_WATCH_COUNTRIES) as $pz_cc){!! pzfilm_flag($pz_cc) !!}@endforeach</span>
              <span class="sm-watch-card-cta">Proveri zemlje</span>
            @endif
          </span>
        </a>
        --}}
        {{-- v4.9 traka "Dostupno u Srbiji" (zamenjena u v4.10):
        { {-- Traka "Dostupno u Srbiji" - otvara isti popup kao dugme "Gde gledati" --} }
        @php
          $pz_rs = $pz_seo['watch']['providers']['RS'] ?? [];
          $pz_rs_list = [];
          foreach (['flatrate', 'free', 'ads', 'rent', 'buy'] as $pz_g) {
            foreach (($pz_rs[$pz_g] ?? []) as $pz_p) { $pz_rs_list[$pz_p['id'] ?: $pz_p['name']] ??= $pz_p + ['group' => $pz_g]; }
          }
          $pz_rs_list = array_values($pz_rs_list);
          $pz_other = 0;
          foreach (($pz_seo['watch']['providers'] ?? []) as $pz_cc => $pz_row) {
            if ($pz_cc !== 'RS' && array_intersect_key($pz_row, PZFILM_WATCH_GROUPS)) { $pz_other++; }
          }
        @endphp
        <a href="#gde-gledati" class="sm-watch-teaser{{ $pz_rs_list ? '' : ' is-empty' }}" data-watch-open aria-haspopup="dialog">
          @if($pz_rs_list)
            <span class="sm-watch-teaser-label">Dostupno u Srbiji</span>
            <span class="sm-watch-teaser-logos">
              @foreach(array_slice($pz_rs_list, 0, 4) as $pz_p)
                @if(!empty($pz_p['logo_path']))<img src="https://image.tmdb.org/t/p/w92{{ $pz_p['logo_path'] }}" alt="{{ $pz_p['name'] }}" title="{{ $pz_p['name'] }}" width="32" height="32" loading="lazy" decoding="async">@endif
              @endforeach
              @if(count($pz_rs_list) > 4)<span class="sm-watch-teaser-more">+{{ count($pz_rs_list) - 4 }}</span>@endif
            </span>
            <span class="sm-watch-teaser-text">{{ $pz_rs_list[0]['name'] }}@if(count($pz_rs_list) > 1) i još {{ count($pz_rs_list) - 1 }}@endif</span>
          @else
            <span class="sm-watch-teaser-label">Gde gledati</span>
            <span class="sm-watch-teaser-text">{{ $pz_other ? 'Nije dostupno u Srbiji – pogledaj region (' . $pz_other . ')' : 'Proveri legalnu dostupnost u regionu' }}</span>
          @endif
          <span class="sm-watch-teaser-cta">Sve opcije <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8.6 16.6 13.2 12 8.6 7.4 10 6l6 6-6 6-1.4-1.4Z"/></svg></span>
        </a>
        --}}
      </div>
    </article>

	    {{-- Donatino --}}
	    <div class="sm-info-donation">
	      <p class="donation-text">Ako si zadovoljan onime što pruža ovaj sajt možete nas počastiti kafom</p>
      <a href="https://www.paypal.com/ncp/payment/3B5JW7RMQFCWS" class="donation-link" id="donation-link">
        <svg class="donation-link-icon" aria-label="donation-link" xmlns="http://www.w3.org/2000/svg" width="62" height="21" viewBox="0 0 62 21" fill="none">
          <path fill-rule="evenodd" clip-rule="evenodd" d="M54.1545 3.75H52.4044V0.75H54.1545V3.75ZM50.6543 0.75H48.9042V3.75H50.6543V0.75ZM47.1542 0.75H45.4041V3.75H47.1542V0.75ZM41.0061 20.25H58.5069V18.75H41.001L41.0061 20.25ZM62.001 11.2501C61.9725 12.1578 61.5907 13.0186 60.9369 13.649C60.2831 14.2793 59.409 14.6296 58.5008 14.625H55.7453C55.1142 15.5604 54.4024 16.4388 53.6181 17.25H45.9002C43.4502 14.6689 41.7658 11.4578 41.035 7.975C40.9752 7.6173 40.9944 7.25085 41.0913 6.90136C41.1882 6.55188 41.3604 6.22785 41.5959 5.952C41.8462 5.65394 42.1588 5.41427 42.5116 5.24982C42.8644 5.08536 43.249 5.00009 43.6382 5H55.8757C56.2651 5.00036 56.6497 5.08593 57.0025 5.25069C57.3553 5.41545 57.6678 5.65542 57.918 5.95375C58.1534 6.22932 58.3256 6.55303 58.4227 6.90219C58.5197 7.25135 58.5392 7.61751 58.4798 7.975C58.4574 8.10331 58.4297 8.23163 58.4021 8.35994C58.392 8.40663 58.382 8.45331 58.3722 8.5H58.5008C60.6613 8.5 62.001 9.55437 62.001 11.2501ZM60.2509 11.2501C60.2509 10.5869 59.6637 10.25 58.5008 10.25H57.8997C57.598 11.1536 57.224 12.0315 56.7814 12.875H58.5008C58.9451 12.8797 59.3743 12.7138 59.6999 12.4115C60.0255 12.1092 60.2227 11.6935 60.2509 11.2501ZM20.7679 15.854C21.4079 16.238 22.1225 16.43 22.9119 16.43C23.8079 16.43 24.5972 16.1633 25.2799 15.63V16.318H27.4399V4.75L25.2479 5.118V8.526C24.9172 8.31267 24.5599 8.15267 24.1759 8.046C23.7919 7.92867 23.3919 7.87 22.9759 7.87C22.1652 7.87 21.4345 8.062 20.7839 8.446C20.1332 8.81933 19.6159 9.33133 19.2319 9.982C18.8585 10.622 18.6719 11.342 18.6719 12.142C18.6719 12.942 18.8585 13.6673 19.2319 14.318C19.6159 14.958 20.1279 15.47 20.7679 15.854ZM24.3679 14.366C24.0372 14.494 23.6692 14.558 23.2639 14.558C22.8052 14.558 22.3892 14.4513 22.0159 14.238C21.6532 14.0247 21.3652 13.7367 21.1519 13.374C20.9385 13.0113 20.8319 12.6007 20.8319 12.142C20.8319 11.6833 20.9385 11.2727 21.1519 10.91C21.3652 10.5367 21.6532 10.2487 22.0159 10.046C22.3892 9.83267 22.8052 9.726 23.2639 9.726C23.6585 9.726 24.0265 9.79533 24.3679 9.934C24.7092 10.0727 25.0025 10.2647 25.2479 10.51V13.758C25.0025 14.0247 24.7092 14.2273 24.3679 14.366ZM30.9576 15.9019C31.6403 16.2859 32.3976 16.4779 33.2296 16.4779C33.9016 16.4779 34.5043 16.3819 35.0376 16.1899C35.5816 15.9979 36.1096 15.6939 36.6216 15.2779L35.1816 13.9659C34.9576 14.1792 34.6856 14.3446 34.3656 14.4619C34.0563 14.5792 33.715 14.6379 33.3416 14.6379C32.9683 14.6379 32.6163 14.5632 32.2856 14.4139C31.9656 14.2646 31.6936 14.0566 31.4696 13.7899C31.2563 13.5232 31.1016 13.2246 31.0056 12.8939H37.1816V12.3179C37.1816 11.4646 37.0003 10.7019 36.6376 10.0299C36.2856 9.35789 35.8003 8.82456 35.1816 8.42989C34.563 8.03522 33.8536 7.83789 33.0536 7.83789C32.2536 7.83789 31.5283 8.02989 30.8776 8.41389C30.227 8.79789 29.7096 9.31522 29.3256 9.96589C28.9523 10.6166 28.7656 11.3472 28.7656 12.1579C28.7656 12.9686 28.963 13.6992 29.3576 14.3499C29.7523 15.0006 30.2856 15.5179 30.9576 15.9019ZM35.0216 11.3259H30.9736C31.059 10.9846 31.1923 10.6912 31.3736 10.4459C31.5656 10.1899 31.8003 9.99256 32.0776 9.85389C32.355 9.71522 32.6643 9.64589 33.0056 9.64589C33.3363 9.64589 33.635 9.72056 33.9016 9.86989C34.179 10.0086 34.4136 10.2059 34.6056 10.4619C34.8083 10.7072 34.947 10.9952 35.0216 11.3259ZM12.7125 16.3184L9.14453 7.98242H11.5285L13.8165 13.5344L16.0885 7.98242H18.4245L14.8405 16.3184H12.7125ZM2.192 15.9023C2.864 16.2863 3.616 16.4783 4.448 16.4783C5.29067 16.4783 6.048 16.2863 6.72 15.9023C7.392 15.5183 7.92 15.0009 8.304 14.3503C8.69867 13.6996 8.896 12.9689 8.896 12.1583C8.896 11.3476 8.69867 10.6169 8.304 9.96627C7.92 9.30493 7.38667 8.78227 6.704 8.39827C6.032 8.01427 5.28 7.82227 4.448 7.82227C3.616 7.82227 2.85867 8.01427 2.176 8.39827C1.504 8.78227 0.970667 9.30493 0.576 9.96627C0.192 10.6169 0 11.3476 0 12.1583C0 12.9689 0.197333 13.6996 0.592 14.3503C0.986667 15.0009 1.52 15.5183 2.192 15.9023ZM5.616 14.2543C5.27467 14.4676 4.88533 14.5743 4.448 14.5743C4.02133 14.5743 3.632 14.4676 3.28 14.2543C2.928 14.0409 2.65067 13.7529 2.448 13.3903C2.24533 13.0169 2.144 12.6063 2.144 12.1583C2.144 11.6996 2.24533 11.2889 2.448 10.9263C2.65067 10.5636 2.928 10.2756 3.28 10.0623C3.632 9.83827 4.02133 9.72626 4.448 9.72626C4.88533 9.72626 5.27467 9.83827 5.616 10.0623C5.968 10.2756 6.24533 10.5636 6.448 10.9263C6.66133 11.2889 6.768 11.6996 6.768 12.1583C6.768 12.6063 6.66133 13.0169 6.448 13.3903C6.24533 13.7529 5.968 14.0409 5.616 14.2543ZM37.001 18.75H0.000976562L0 20.25H37.001V18.75Z" fill="#F57C36"/>
        </svg>
	      </a>
	    </div>

	    {{-- Cast (Full Width) --}}
	    <div class="sm-cast-section sm-people-section" data-people-section="cast">
	      <div class="sm-cast-header">
	        <h3 class="sm-cast-title">Glumci</h3>
	        <div class="sm-cast-nav" aria-hidden="false">
	          <button type="button" class="sm-cast-nav-btn" data-carousel-target="cast" data-carousel-scroll="prev" aria-label="Prethodni glumci">
	            <svg width="11" height="12" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
	              <path d="M8 1.5L3 7.00001L8 12.5" stroke="#18BF7C" stroke-width="2"/>
	            </svg>
	          </button>
	          <button type="button" class="sm-cast-nav-btn" data-carousel-target="cast" data-carousel-scroll="next" aria-label="Sledeći glumci">
	            <svg width="11" height="12" viewBox="0 0 11 14" fill="none" xmlns="http://www.w3.org/2000/svg">
	              <path d="M3 1.5L8 7.00001L3 12.5" stroke="#18BF7C" stroke-width="2"/>
	            </svg>
	          </button>
	        </div>
	      </div>

	      <div class="sm-people-carousel sm-people-carousel--cast" data-people-carousel="cast">
	        @if(!empty($cached_cast))
	          @foreach($cached_cast as $person)
	            <a class='sm-person-card' href='{{ $person['permalink'] ?? '#' }}' @if(empty($person['permalink'])) aria-disabled='true' @endif data-person-id='{{ $person['tmdb_id'] ?? '' }}'>
	              <span class='sm-person-avatar'>
		                @if(!empty($person['profile_url']))
		                  <img src='{{ str_replace('//media.themoviedb.org/', '//image.tmdb.org/', $person['profile_url']) }}' alt='{{ $person['name'] ?? '' }}' loading='lazy' decoding='async' width='138' height='175'>
		                @else
		                  <span class='sm-person-initials'>{{ substr($person['name'] ?? '?', 0, 1) }}</span>
		                @endif
	              </span>
	              <span class='sm-person-name'>{{ $person['name'] ?? '' }}</span>
	              <span class='sm-person-meta'>{{ $person['character'] ?? 'Glumac' }}</span>
	            </a>
	          @endforeach
	        @else
	          <p class='sm-people-loader' data-sm-people-loader></p>
	          @php $pz_cast_links = pzfilm_person_links_by_names(array_slice($cast ?: [], 0, 16)); @endphp
	          @forelse(array_slice($cast, 0, 16) as $actor)
	            @if(!empty($pz_cast_links[$actor]))
	              <a class='sm-person-card sm-person-card--skeleton' href='{{ $pz_cast_links[$actor] }}'>
	                <span class='sm-person-avatar'><span class='sm-person-initials'>{{ mb_substr($actor, 0, 1) }}</span></span>
	                <span class='sm-person-name'>{{ $actor }}</span>
	                <span class='sm-person-meta'>Glumac</span>
	              </a>
	            @else
	            <div class='sm-person-card sm-person-card--skeleton'>
	              <span class='sm-person-avatar' aria-hidden='true'><span class='sm-person-initials'>{{ mb_substr($actor, 0, 1) }}</span></span>
	              <span class='sm-person-name'>{{ $actor }}</span>
	              <span class='sm-person-meta'>Glumac</span>
	            </div>
	            @endif
	          @empty
	            <div class='sm-person-card sm-person-card--skeleton' aria-hidden='true'>
	              <span class='sm-person-avatar'><span class='sm-person-initials'>?</span></span>
	              <span class='sm-person-name'>Nema dostupnih informacija</span>
	              <span class='sm-person-meta'>Glumac</span>
	            </div>
	          @endforelse
	        @endif
	      </div>
	    </div>
	  </div>
	</section>

{{-- Video Pop Up --}}
@include('pages.questions.video-popup', ['video_url' => $video_url])
@include('pages.single-movie.sm-where-to-watch')
