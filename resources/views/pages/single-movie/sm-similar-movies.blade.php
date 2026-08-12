{{--
  Slicni filmovi (TMDB /similar + /recommendations, filtrirano na filmove koji vec postoje na
  sajtu; fallback na istu kategoriju). Podaci se ucitavaju posle page load-a preko AJAX-a
  (akcija pzfilm_similar_movies), isti obrazac kao refresh_movie_description/refresh_movie_people
  u sm-hero-section.blade.php - ne blokira inicijalni render eksternim TMDB pozivom.

  Reciklira swiffy-slider carousel iz single-blog-related-posts.blade.php i movie-card partial
  (partials/single-movie-card.blade.php / app/Template/single-card-template.php) koji se vec
  koristi svuda drugde na sajtu (kategorije, profil, wheel-of-fortune...).
--}}
<section class="sm-similar-movies-section" data-similar-movies hidden aria-label="Slični filmovi">
  <div class="sm-similar-movies-holder container">
    <div class="sm-similar-movies-header">
      <div class="sm-similar-movies-header-text">
        <h2>Slični filmovi</h2>
        <p>Ako ti se dopao ovaj film, pogledaj i ove preporuke.</p>
      </div>
      <div class="sm-similar-movies-nav">
        <button type="button" class="sm-similar-movies-nav-btn sm-similar-movies-nav-prev" aria-label="Prethodni film">
          <svg width="9" height="16" viewBox="0 0 9 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M8 1L1 8L8 15" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </button>
        <button type="button" class="sm-similar-movies-nav-btn sm-similar-movies-nav-next" aria-label="Sledeći film">
          <svg width="9" height="16" viewBox="0 0 9 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M1 1L8 8L1 15" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </button>
      </div>
    </div>

    <section class="sm-similar-movies-carousel swiffy-slider slider-item-show5 slider-item-show2-sm slider-nav-touch">
      <ul class="slider-container" data-similar-movies-list>
        <li class="sm-similar-movies-loader" data-similar-movies-loader aria-hidden="true">Učitavanje sličnih filmova...</li>
      </ul>
      <button type="button" class="slider-nav sm-similar-movies-hidden-nav-prev" aria-label="Prethodni film"></button>
      <button type="button" class="slider-nav slider-nav-next sm-similar-movies-hidden-nav-next" aria-label="Sledeći film"></button>
    </section>
  </div>
</section>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.sm-similar-movies-section').forEach(function (section) {
      var headerPrev = section.querySelector('.sm-similar-movies-nav-prev');
      var headerNext = section.querySelector('.sm-similar-movies-nav-next');
      var sliderPrev = section.querySelector('.sm-similar-movies-hidden-nav-prev');
      var sliderNext = section.querySelector('.sm-similar-movies-hidden-nav-next');

      if (headerPrev && sliderPrev) {
        headerPrev.addEventListener('click', function () { sliderPrev.click(); });
      }
      if (headerNext && sliderNext) {
        headerNext.addEventListener('click', function () { sliderNext.click(); });
      }
    });
  });
</script>
