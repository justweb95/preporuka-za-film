@php
  $for_who_cache = get_post_meta($movie_id, 'pzfilm_for_who_cache', true);
  if (!is_array($for_who_cache)) {
    $for_who_cache = [];
  }

  $for_who_default_text = 'Trenutno nemamo podataka za ovaj film.';
  $for_text = $for_who_cache['for_text'] ?? $for_who_default_text;
  $not_text = $for_who_cache['not_text'] ?? $for_who_default_text;
  $for_bullets = $for_who_cache['for_bullets'] ?? [];
  $not_bullets = $for_who_cache['not_bullets'] ?? [];
@endphp

{{--
  "Za koga je / Za koga nije ovaj film" - JEDAN zajednicki vraper (jedna pozadinska povrsina, bez
  vidljivog "seka" izmedju dva bloka), sa zelenim orb-ovima koncentrisanim gore ("za koga je") i
  narandzastim dole ("za koga nije") - kontinuirani prelaz umesto dve odvojene isecene pozadine.
  Sadrzajno su i dalje DVA jasno odvojena bloka (svoj naslov, svoj tekst+checklist), samo dele istu
  povrsinu. Cik-cak layout: prvi blok tekst-levo/checklist-desno, drugi obrnuto.
  Bullet ikonice reciklirane iz pages/home/home-pros.blade.php (zeleno lice = dobro, crveno = lose).
  Sadrzaj se generise AI-jem i cuva u post meta 'pzfilm_for_who_cache' - isti "default tekst ->
  proveri -> generisi -> sacuvaj" princip kao refresh_movie_description.
--}}
<section class="sm-for-who-section" id="za-koga-je" data-for-who aria-label="Za koga je i za koga nije ovaj film">
  <div class="sm-for-who-orbs" aria-hidden="true">
    <span class="sm-for-who-orb sm-for-who-orb--green sm-for-who-orb--1"></span>
    <span class="sm-for-who-orb sm-for-who-orb--green sm-for-who-orb--2"></span>
    <span class="sm-for-who-orb sm-for-who-orb--orange sm-for-who-orb--3"></span>
    <span class="sm-for-who-orb sm-for-who-orb--orange sm-for-who-orb--4"></span>
  </div>

  <div class="sm-for-who-holder container">
    <article class="sm-for-who-block sm-for-who-block--yes">
      <h2>Za koga je ovaj film?</h2>

      <div class="sm-for-who-grid">
        <p class="sm-for-who-text" data-for-who-text="for">{{ $for_text }}</p>

        <ul class="sm-for-who-bullets" data-for-who-bullets="for">
          @foreach ($for_bullets as $bullet)
            <li>
              <svg class="sm-for-who-icon" width="28" height="29" viewBox="0 0 36 37" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="18" cy="18.1296" r="18" fill="url(#paint_forwho_yes_{{ $movie_id }}_{{ $loop->index }})"/>
                <path fill-rule="evenodd" clip-rule="evenodd" d="M8.48183 23.1963C8.16307 22.207 8 21.1724 8 20.1296L28 20.1296C28 21.1724 27.8369 22.207 27.5182 23.1963C27.4355 23.453 27.3423 23.7066 27.2388 23.9565C26.7362 25.1697 25.9997 26.2721 25.0711 27.2007C24.1425 28.1293 23.0401 28.8659 21.8268 29.3684C20.6136 29.871 19.3132 30.1296 18 30.1296C16.6868 30.1296 15.3864 29.871 14.1732 29.3684C12.9599 28.8659 11.8575 28.1293 10.9289 27.2007C10.0003 26.2721 9.26375 25.1697 8.7612 23.9565C8.65769 23.7066 8.56452 23.453 8.48183 23.1963Z" fill="white"/>
                <path d="M14 13.1296C14 14.2342 13.1046 15.1296 12 15.1296C10.8954 15.1296 10 14.2342 10 13.1296C10 12.0251 10.8954 11.1296 12 11.1296C13.1046 11.1296 14 12.0251 14 13.1296Z" fill="#06131E"/>
                <path d="M26 13.1296C26 14.2342 25.1046 15.1296 24 15.1296C22.8954 15.1296 22 14.2342 22 13.1296C22 12.0251 22.8954 11.1296 24 11.1296C25.1046 11.1296 26 12.0251 26 13.1296Z" fill="#06131E"/>
                <defs>
                  <radialGradient id="paint_forwho_yes_{{ $movie_id }}_{{ $loop->index }}" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(12.75 12.6296) rotate(51.789) scale(29.9082)">
                    <stop stop-color="#29DD95"/>
                    <stop offset="1" stop-color="#0DB571"/>
                  </radialGradient>
                </defs>
              </svg>
              <span>{{ $bullet }}</span>
            </li>
          @endforeach
        </ul>
      </div>
    </article>

    <article class="sm-for-who-block sm-for-who-block--no">
      <h2>Za koga NIJE ovaj film?</h2>

      <div class="sm-for-who-grid">
        <p class="sm-for-who-text" data-for-who-text="not">{{ $not_text }}</p>

        <ul class="sm-for-who-bullets" data-for-who-bullets="not">
          @foreach ($not_bullets as $bullet)
            <li>
              <svg class="sm-for-who-icon" width="28" height="29" viewBox="0 0 36 37" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="18" cy="18.1296" r="18" fill="url(#paint_forwho_no_{{ $movie_id }}_{{ $loop->index }})"/>
                <path fill-rule="evenodd" clip-rule="evenodd" d="M24.7186 28.1296C23.8519 25.1262 21.0825 22.9296 17.8 22.9296C14.5175 22.9296 11.7481 25.1262 10.8814 28.1296H8C8.92654 23.5651 12.9621 20.1296 17.8 20.1296C22.6379 20.1296 26.6734 23.5651 27.6 28.1296H24.7186Z" fill="#06131E"/>
                <path d="M14 14.1296C14 15.2342 13.1046 16.1296 12 16.1296C10.8954 16.1296 10 15.2342 10 14.1296C10 13.0251 10.8954 12.1296 12 12.1296C13.1046 12.1296 14 13.0251 14 14.1296Z" fill="#06131E"/>
                <path d="M26 14.1296C26 15.2342 25.1046 16.1296 24 16.1296C22.8954 16.1296 22 15.2342 22 14.1296C22 13.0251 22.8954 12.1296 24 12.1296C25.1046 12.1296 26 13.0251 26 14.1296Z" fill="#06131E"/>
                <defs>
                  <radialGradient id="paint_forwho_no_{{ $movie_id }}_{{ $loop->index }}" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(12.75 12.6296) rotate(51.789) scale(29.9082)">
                    <stop stop-color="#FF7C7C"/>
                    <stop offset="1" stop-color="#DB202C"/>
                  </radialGradient>
                </defs>
              </svg>
              <span>{{ $bullet }}</span>
            </li>
          @endforeach
        </ul>
      </div>
    </article>
  </div>
</section>
