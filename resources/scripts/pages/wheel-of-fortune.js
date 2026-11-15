import confetti from 'canvas-confetti';
import { poplateResult } from '@scripts/helpers/recommendation-results-helper.js';
import { wheelOfFortune } from "./wheel-of-fortune-spin-game";
import { clearSelectedMovies } from '@scripts/helpers/session-storage';
import { scrolToTop } from '@scripts/helpers/scrool-to-top-helper';
import { populateMovieHandlerWof } from '@scripts/partials/wof-custom-add';
import { showToast } from "@scripts/helpers/toastify-helper";
import { askGenre } from '@scripts/partials/genre-step.js';

const wof = wheelOfFortune('.wof-wheel-imgs-holder');
const startBtn = document.querySelector('.wof-start-game');
const wheelOfFortuneHome = document.getElementById('wheel_of_fortune_home');
const wheelOfFortuneResults = document.getElementById('game_results');

const wofAddWithAIButton = document.querySelector('.wof-add-with-ai');
const getEmptySlotsCount = () =>
  document.querySelectorAll('.wof-slice.empty-slice').length;

wofAddWithAIButton.addEventListener('click', async () => {
  wofAddWithAIButton.disabled = true;
  wofAddWithAIButton.textContent = "Dodavanje filmova...";

  const emptySlots = getEmptySlotsCount();

  if (emptySlots === 0) {
    showToast('Nema više slobodnih mesta za filmove!', 150);
    wofAddWithAIButton.disabled = false;
    wofAddWithAIButton.innerHTML = `
    <svg class="advance-question-icon" width="22" height="22" viewBox="0 0 32 33" fill="none" xmlns="http://www.w3.org/2000/svg">
      <g clip-path="url(#paint0_angular_926_4210_clip_path)" data-figma-skip-parse="true"><g transform="matrix(-9.7204e-10 0.0223683 -0.0191999 -4.32657e-10 6.42177 18.6403)"><foreignObject x="-1332.2" y="-1332.2" width="2664.41" height="2664.41"><div xmlns="http://www.w3.org/1999/xhtml" style="background:conic-gradient(from 90deg,rgba(79, 201, 152, 1) 0deg,rgba(0, 212, 220, 1) 217.469deg,rgba(123, 113, 241, 1) 360deg);height:100%;width:100%;opacity:1"></div></foreignObject></g></g><path fill-rule="evenodd" clip-rule="evenodd" d="M16 28.7095C22.6128 28.7095 27.9734 23.2078 27.9734 16.4211C27.9734 9.63431 22.6128 4.13256 16 4.13256C9.38735 4.13256 4.02669 9.63431 4.02669 16.4211C4.02669 16.4575 4.02684 16.4939 4.02715 16.5302L4.02669 32.8421H0.000111985L0.000102811 16.5302C-0.000127955 16.4939 0.000101854 16.4575 0.000101854 16.4211C0.000101854 7.35196 7.16352 0 16 0C24.8366 0 32 7.35196 32 16.4211C32 25.4902 24.8366 32.8421 16 32.8421C12.3871 32.8421 9.05383 31.6131 6.37553 29.5401V23.7323C8.55703 26.7522 12.0558 28.7095 16 28.7095Z" data-figma-gradient-fill="{&#34;type&#34;:&#34;GRADIENT_ANGULAR&#34;,&#34;stops&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.30980393290519714,&#34;g&#34;:0.78823530673980713,&#34;b&#34;:0.59607845544815063,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.0,&#34;g&#34;:0.83505058288574219,&#34;b&#34;:0.86384558677673340,&#34;a&#34;:1.0},&#34;position&#34;:0.60408169031143188},{&#34;color&#34;:{&#34;r&#34;:0.48599916696548462,&#34;g&#34;:0.44604611396789551,&#34;b&#34;:0.94545900821685791,&#34;a&#34;:1.0},&#34;position&#34;:1.0}],&#34;stopsVar&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.30980393290519714,&#34;g&#34;:0.78823530673980713,&#34;b&#34;:0.59607845544815063,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.0,&#34;g&#34;:0.83505058288574219,&#34;b&#34;:0.86384558677673340,&#34;a&#34;:1.0},&#34;position&#34;:0.60408169031143188},{&#34;color&#34;:{&#34;r&#34;:0.48599916696548462,&#34;g&#34;:0.44604611396789551,&#34;b&#34;:0.94545900821685791,&#34;a&#34;:1.0},&#34;position&#34;:1.0}],&#34;transform&#34;:{&#34;m00&#34;:-1.9440794858383015e-06,&#34;m01&#34;:-38.399879455566406,&#34;m02&#34;:25.621709823608398,&#34;m10&#34;:44.736629486083984,&#34;m11&#34;:-8.6531338183704065e-07,&#34;m12&#34;:-3.7280509471893311},&#34;opacity&#34;:1.0,&#34;blendMode&#34;:&#34;NORMAL&#34;,&#34;visible&#34;:true}"/>
      <path d="M15.9268 6.7373C21.2347 6.73747 25.5381 11.0406 25.5381 16.3486C25.538 21.6565 21.2346 25.9598 15.9268 25.96C10.6189 25.9598 6.31553 21.6565 6.31543 16.3486C6.31543 11.0407 10.6188 6.7375 15.9268 6.7373ZM14.7695 14.7695L10 16L14.7695 17.2305L16 22L17.2305 17.2305L22 16L17.2305 14.7695L16 10L14.7695 14.7695Z" fill="#EDFEEC"/>
      <defs>
      <clipPath id="paint0_angular_926_4210_clip_path"><path fill-rule="evenodd" clip-rule="evenodd" d="M16 28.7095C22.6128 28.7095 27.9734 23.2078 27.9734 16.4211C27.9734 9.63431 22.6128 4.13256 16 4.13256C9.38735 4.13256 4.02669 9.63431 4.02669 16.4211C4.02669 16.4575 4.02684 16.4939 4.02715 16.5302L4.02669 32.8421H0.000111985L0.000102811 16.5302C-0.000127955 16.4939 0.000101854 16.4575 0.000101854 16.4211C0.000101854 7.35196 7.16352 0 16 0C24.8366 0 32 7.35196 32 16.4211C32 25.4902 24.8366 32.8421 16 32.8421C12.3871 32.8421 9.05383 31.6131 6.37553 29.5401V23.7323C8.55703 26.7522 12.0558 28.7095 16 28.7095Z"/></clipPath></defs>
    </svg>
    AI nasumični izbor`;
    return;
  }

  // v4.9 (5): pre izbora korak sa žanrom ("Svejedno" = kao ranije). Stari poziv: getSixMoviesForGame() bez žanra.
  await askGenre(async (slug, name) => {
    const sixMovies = await getSixMoviesForGame(slug);
    if (!sixMovies?.success) {
      return sixMovies?.data?.message === 'not_enough'
        ? `Za žanr ${name} nema dovoljno filmova. Izaberi drugi žanr ili Svejedno.`
        : 'Došlo je do greške, probaj ponovo.';
    }
    if (Array.isArray(sixMovies.data.movies)) {
      sixMovies.data.movies
        .slice(0, emptySlots) // ✅ only fill empty slots
        .forEach(movie => {
          populateMovieHandlerWof(
            movie.title,
            movie.id,
            movie.release_year,
            `https://image.tmdb.org/t/p/w200${movie.poster}`
          );
        });
    }
    return true;
  });

  wofAddWithAIButton.disabled = false;
    wofAddWithAIButton.innerHTML = `
    <svg class="advance-question-icon" width="22" height="22" viewBox="0 0 32 33" fill="none" xmlns="http://www.w3.org/2000/svg">
      <g clip-path="url(#paint0_angular_926_4210_clip_path)" data-figma-skip-parse="true"><g transform="matrix(-9.7204e-10 0.0223683 -0.0191999 -4.32657e-10 6.42177 18.6403)"><foreignObject x="-1332.2" y="-1332.2" width="2664.41" height="2664.41"><div xmlns="http://www.w3.org/1999/xhtml" style="background:conic-gradient(from 90deg,rgba(79, 201, 152, 1) 0deg,rgba(0, 212, 220, 1) 217.469deg,rgba(123, 113, 241, 1) 360deg);height:100%;width:100%;opacity:1"></div></foreignObject></g></g><path fill-rule="evenodd" clip-rule="evenodd" d="M16 28.7095C22.6128 28.7095 27.9734 23.2078 27.9734 16.4211C27.9734 9.63431 22.6128 4.13256 16 4.13256C9.38735 4.13256 4.02669 9.63431 4.02669 16.4211C4.02669 16.4575 4.02684 16.4939 4.02715 16.5302L4.02669 32.8421H0.000111985L0.000102811 16.5302C-0.000127955 16.4939 0.000101854 16.4575 0.000101854 16.4211C0.000101854 7.35196 7.16352 0 16 0C24.8366 0 32 7.35196 32 16.4211C32 25.4902 24.8366 32.8421 16 32.8421C12.3871 32.8421 9.05383 31.6131 6.37553 29.5401V23.7323C8.55703 26.7522 12.0558 28.7095 16 28.7095Z" data-figma-gradient-fill="{&#34;type&#34;:&#34;GRADIENT_ANGULAR&#34;,&#34;stops&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.30980393290519714,&#34;g&#34;:0.78823530673980713,&#34;b&#34;:0.59607845544815063,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.0,&#34;g&#34;:0.83505058288574219,&#34;b&#34;:0.86384558677673340,&#34;a&#34;:1.0},&#34;position&#34;:0.60408169031143188},{&#34;color&#34;:{&#34;r&#34;:0.48599916696548462,&#34;g&#34;:0.44604611396789551,&#34;b&#34;:0.94545900821685791,&#34;a&#34;:1.0},&#34;position&#34;:1.0}],&#34;stopsVar&#34;:[{&#34;color&#34;:{&#34;r&#34;:0.30980393290519714,&#34;g&#34;:0.78823530673980713,&#34;b&#34;:0.59607845544815063,&#34;a&#34;:1.0},&#34;position&#34;:0.0},{&#34;color&#34;:{&#34;r&#34;:0.0,&#34;g&#34;:0.83505058288574219,&#34;b&#34;:0.86384558677673340,&#34;a&#34;:1.0},&#34;position&#34;:0.60408169031143188},{&#34;color&#34;:{&#34;r&#34;:0.48599916696548462,&#34;g&#34;:0.44604611396789551,&#34;b&#34;:0.94545900821685791,&#34;a&#34;:1.0},&#34;position&#34;:1.0}],&#34;transform&#34;:{&#34;m00&#34;:-1.9440794858383015e-06,&#34;m01&#34;:-38.399879455566406,&#34;m02&#34;:25.621709823608398,&#34;m10&#34;:44.736629486083984,&#34;m11&#34;:-8.6531338183704065e-07,&#34;m12&#34;:-3.7280509471893311},&#34;opacity&#34;:1.0,&#34;blendMode&#34;:&#34;NORMAL&#34;,&#34;visible&#34;:true}"/>
      <path d="M15.9268 6.7373C21.2347 6.73747 25.5381 11.0406 25.5381 16.3486C25.538 21.6565 21.2346 25.9598 15.9268 25.96C10.6189 25.9598 6.31553 21.6565 6.31543 16.3486C6.31543 11.0407 10.6188 6.7375 15.9268 6.7373ZM14.7695 14.7695L10 16L14.7695 17.2305L16 22L17.2305 17.2305L22 16L17.2305 14.7695L16 10L14.7695 14.7695Z" fill="#EDFEEC"/>
      <defs>
      <clipPath id="paint0_angular_926_4210_clip_path"><path fill-rule="evenodd" clip-rule="evenodd" d="M16 28.7095C22.6128 28.7095 27.9734 23.2078 27.9734 16.4211C27.9734 9.63431 22.6128 4.13256 16 4.13256C9.38735 4.13256 4.02669 9.63431 4.02669 16.4211C4.02669 16.4575 4.02684 16.4939 4.02715 16.5302L4.02669 32.8421H0.000111985L0.000102811 16.5302C-0.000127955 16.4939 0.000101854 16.4575 0.000101854 16.4211C0.000101854 7.35196 7.16352 0 16 0C24.8366 0 32 7.35196 32 16.4211C32 25.4902 24.8366 32.8421 16 32.8421C12.3871 32.8421 9.05383 31.6131 6.37553 29.5401V23.7323C8.55703 26.7522 12.0558 28.7095 16 28.7095Z"/></clipPath></defs>
    </svg>
    AI nasumični izbor`;
});


startBtn.addEventListener('click', async () => {  
  document.body.classList.add('pz-game-started'); // v4.9 (1): okvir "Kako se igra" se sakriva kad se točak zavrti
  const winnerEl = await wof.spin();
  if (!winnerEl) return;

  await gameEnd(winnerEl.dataset.wheelMovieId);
});


async function gameEnd(movie_id) {
  const chosenMovie = await getMovieForGame(movie_id);
  const isPopulated = await poplateResult(chosenMovie);

  if(isPopulated) {
    confetti({particleCount: 100,  spread: 70,  origin: { x: 0.7, y: 0.5 }});
    confetti({particleCount: 100,  spread: 70,  origin: { x: 0.3, y: 0.6 }});
    
    scrolToTop();
    
    wheelOfFortuneHome.hidden = true;
    wheelOfFortuneResults.hidden = false;
    clearSelectedMovies('wof');
  }
}


// Backend Related Function
async function getSixMoviesForGame(zanr = '') {  
  const response = await fetch(pzfilm_globals.ajaxurl, {
    method: "POST",
    credentials: 'same-origin',
    body: new URLSearchParams({
      action: 'get_six_movies',
      zanr, // v4.9 (5)
    })
  });  

  const data = await response.json();  
  return data;
}

async function getMovieForGame(movie_id) {
  const response = await fetch(pzfilm_globals.ajaxurl, {
    method: 'POST',
    body: new URLSearchParams({
      action: 'get_movie_for_result',
      movie_id: movie_id
    }),
    credentials: 'same-origin'
  });
  
  const data = await response.json();

  if (!data.success) {
    console.error('Movie data not found:', data);
    return;
  }

  return data.data
}