import { 
  collectProgressItems,
  handleProgressNumber,
  handleProgressCheckbox,
  removeProgressBar,
  removeadvertisementBanner,
  addAdvertisementBanner

} from '@scripts/partials/question-progress';
import { 
  tmdbCallHandler,
  movieTrailer,
 
} from '@scripts/partials/tmdbControler';

import {
  callPerplexity,
  buildPromt

} from '@scripts/partials/openAiControler'

import { poplateResult } from '@scripts/helpers/recommendation-results-helper';
import { trackGame, mountShareButton } from '@scripts/partials/game-share.js';
import { scrolToTop } from '@scripts/helpers/scrool-to-top-helper.js';
import { getLoggedInUsername } from '@scripts/profile/profile-main.js';

import Toastify from 'toastify-js';
import 'toastify-js/src/toastify.css'; // Importing CSS for Toastify

// Spam Counter
let spamCounter = 0
let newRecomendationButton = document.getElementById ('new-recomendation');
let startOverButton = document.getElementById('start-over');

collectProgressItems();
// Here is all questions components
const allQuestionsCompontents = document.querySelectorAll('.qa');
let currentQuestionIndex = 0;
let allAnswers = [];


// Toster
function showToast(message, duration) {
  Toastify({
    text: message,
    duration: 3000,
    gravity: 'top', 
    position: 'right', 
    stopOnFocus: true,
    style: {
      background: "linear-gradient(90deg, #172938 70%, #172938 100%)",
      fontFamily: "Red Hat Display",
      fontSize: "16px",
    }
  }).showToast();
}


// Here is the function to show the next question
let pzAnketaStarted = false; // v4.2 (B6): game_start jednom, pri prelasku na 2. pitanje

// v4.3: parametri iz poziva (traka "Prvo pitanje" i ostala mesta). Prihvata se samo ono što postoji u
// pitanjima ankete (p1 = id odgovora 1. pitanja, zanr = kategorija sa parom u 3. pitanju, slicno = film
// koji postoji na sajtu - server ga potvrđuje u #pz-anketa-ctx). Nepoznate vrednosti se tiho ignorišu.
const pzCtxEl = document.getElementById('pz-anketa-ctx');
const pzCtx = (() => {
  const out = { izvor: '', p1: [], zanrValue: '', similar: '' };
  if (!pzCtxEl) return out;
  let params;
  try { params = new URLSearchParams(window.location.search); } catch (e) { return out; }
  let genreMap = {};
  let allowed = [];
  try { genreMap = JSON.parse(pzCtxEl.dataset.genreMap || '{}'); allowed = JSON.parse(pzCtxEl.dataset.izvori || '[]'); } catch (e) { /* prazno */ }
  const izvor = params.get('izvor') || '';
  if (allowed.includes(izvor)) out.izvor = izvor;
  const form0 = document.getElementById('form-holder-0');
  (params.get('p1') || '').split(',').map((x) => x.trim()).filter(Boolean).forEach((id) => {
    const input = form0 && form0.querySelector(`input[id="${CSS.escape(id)}"]`);
    if (input) out.p1.push(id);
  });
  const zanr = params.get('zanr') || '';
  if (genreMap[zanr]) out.zanrValue = genreMap[zanr];
  out.similar = pzCtxEl.dataset.slicno || '';
  return out;
})();

/* ---------- v4.5 (5): rezervni predlog kad AI nije dostupan ---------- */
function pzWithTimeout(promise, ms) {
  let t;
  return Promise.race([
    promise,
    new Promise((_, reject) => { t = setTimeout(() => reject(new Error('pz-timeout')), ms); }),
  ]).finally(() => clearTimeout(t));
}

function pzEscape(str) {
  return String(str || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

async function pzShowFallback(reason) {
  const box = document.getElementById('pz-anketa-fallback');
  if (!box) return;
  document.querySelectorAll('.qa').forEach((q) => { if (!q.closest('.advance-recommendation-result')) q.style.setProperty('display', 'none', 'important'); });
  box.hidden = false;
  const genres = Array.isArray(allAnswers[2]) ? allAnswers[2] : [];
  try { if (typeof window.gtag === 'function') window.gtag('event', 'anketa_fallback', { game_name: 'anketa', reason, zanr: genres.join(','), ...pzGaParams() }); } catch (e) { /* bez merenja */ }
  const grid = document.getElementById('pz-fb-grid');
  const text = document.getElementById('pz-fb-text');
  grid.innerHTML = '';
  try {
    const body = new URLSearchParams({ action: 'pzfilm_anketa_fallback', nonce: pzfilm_globals.nonce, zanr: genres.join(',') });
    const res = await fetch(pzfilm_globals.ajaxurl, { method: 'POST', credentials: 'same-origin', body });
    const data = await res.json();
    const movies = data?.data?.movies || [];
    if (data?.data?.genre) text.textContent = `Dok se oslobodi, evo najbolje ocenjenih filmova iz žanra ${data.data.genre}.`;
    grid.innerHTML = movies.map((m) => `
      <li><a class="pz-fb-card" href="${pzEscape(m.url)}">
        ${m.poster ? `<img src="${pzEscape(m.poster)}" alt="" width="185" height="278" loading="lazy" decoding="async">` : '<span class="pz-fb-noimg"></span>'}
        <span class="pz-fb-title">${pzEscape(m.title)}</span>
        <span class="pz-fb-meta">${pzEscape(m.year)}${m.rating ? ` ★ ${pzEscape(String(m.rating).replace('.', ','))}` : ''}</span>
      </a></li>`).join('');
  } catch (e) {
    text.textContent = 'Pokušaj ponovo za par minuta.';
  }
}

document.getElementById('pz-fb-retry')?.addEventListener('click', () => {
  const box = document.getElementById('pz-anketa-fallback');
  if (box) box.hidden = true;
  changeQuestionHandler(6); // isti odgovori, novi AI pokušaj
});

function pzGaParams(extra = {}) {
  return { izvor: pzCtx.izvor || 'direktno', p1: pzCtx.p1.join(',') || '', ...extra };
}

async function changeQuestionHandler(currentQuestionIndex) {
  if (!pzAnketaStarted && currentQuestionIndex >= 2 && currentQuestionIndex <= 6) {
    pzAnketaStarted = true;
    trackGame('game_start', 'anketa', pzGaParams());
  }
  handleProgressNumber(currentQuestionIndex);
  handleProgressCheckbox(currentQuestionIndex);
  const pzLabel = document.getElementById('pz-progress-label');
  if (pzLabel) {
    pzLabel.hidden = currentQuestionIndex > 5;
    pzLabel.textContent = `Pitanje ${Math.min(currentQuestionIndex + 1, 6)} od 6`;
  }


// Filter out those whose parent has 'advance-recommendation-result'
const filteredQuestions = Array.from(allQuestionsCompontents).filter(q => 
  !q.closest('.advance-recommendation-result')
);

// Hide only the filtered ones
filteredQuestions.forEach(singleQuestion => {
  singleQuestion.style.setProperty('display', 'none', 'important');
});

// Show the current question
if (allQuestionsCompontents[currentQuestionIndex]) {
  allQuestionsCompontents[currentQuestionIndex].style.setProperty('display', 'block', 'important');
}


  if(currentQuestionIndex === 0) {
    // spamCounter = 0
    disableBackButton();
  }

  if(currentQuestionIndex === 6) {
    removeProgressBar();
    removeadvertisementBanner();

    // Call ai
    const createdPropmt = buildPromt(allAnswers, pzCtx.similar);
    // v4.5 (5): limit AI poziva (429), greška ili 20 s bez odgovora -> poruka + predlog iz baze (bez AI).
    let recommendation;
    try {
      recommendation = await pzWithTimeout(callPerplexity(createdPropmt), 20000);
    } catch (err) {
      pzShowFallback(err && err.message === 'pz-timeout' ? 'timeout' : 'greska');
      return;
    }

    let recommendation_movie_array;
    let isOkay = false;

    try {
      recommendation_movie_array = JSON.parse(recommendation.choices[0].message.content);
      isOkay = Array.isArray(recommendation_movie_array) && recommendation_movie_array.length > 0;
      isOkay = true;
    } catch (error) {
      isOkay = false;
    }

    if (isOkay) {
      try {
        const tmdbResult = await tmdbCallHandler(recommendation_movie_array);
        await poplateResult(tmdbResult);

        // v4.2 (B2, B6): merenje + deljenje preporuke.
        const pzTitle = (document.querySelector('#result-content-title')?.textContent || '').trim();
        trackGame('game_complete', 'anketa', pzGaParams({ recommended: pzTitle }));
        mountShareButton(document.querySelector('#results'), () => ({
          game: 'anketa',
          text: `Brza preporuka mi je za 6 pitanja izabrala film: ${pzTitle}. Probaj i ti:`,
        }), 'Podeli preporuku');
        
        setTimeout(() => {
          currentQuestionIndex = 7;
          changeQuestionHandler(currentQuestionIndex);
          addAdvertisementBanner();
        }, 300)

        const username = await getLoggedInUsername();
        if (username) {
          // Wrap single ID in an array
          saveMovieRecommendation([tmdbResult.id], username);
        }

        else {
          showToast('Za čuvanje preporuka, prijavite se ili registrujte nalog!', 4000);
        }

        // You can directly change the question after tmdbResult is populated
        // currentQuestionIndex = 7;
        // changeQuestionHandler(currentQuestionIndex);
      } catch (error) {
        // Handle any errors that may have occurred during tmdbCallHandler
        console.error('Error fetching TMDB data:', error);
        showToast('Oops doslo je do greske.', 'warning');
        showToast('Probaj ponovo.', 'warning');
        currentQuestionIndex = 0;
        changeQuestionHandler(currentQuestionIndex);
      }
    } else {
      showToast('Oops doslo je do greske.', 'warning');
      showToast('Probaj ponovo.', 'warning');
      currentQuestionIndex = 0;
      changeQuestionHandler(currentQuestionIndex);
    }

    // if(isOkay) {
    //   const tmdbResult = await tmdbCallHandler(recommendation_movie_array);  


    //   console.log(tmdbResult);
    //   poplateResult(tmdbResult);
  
    //   setTimeout(() => {
    //     currentQuestionIndex = 7;
    //     changeQuestionHandler(currentQuestionIndex);
    //   }, 3000)
    // }
    // else {
    //   showToast('Oops doslo je do greske.', 'warning')
    //   showToast('Probaj ponovo.', 'warning')
    //   currentQuestionIndex = 0;
    //   changeQuestionHandler(currentQuestionIndex);
    // }
  }
}

// Here is the function to show the next question
window.nextQuestion = function() {
  if (currentQuestionIndex === 6) {
    currentQuestionIndex = 0;
  }
  if(inputVerification()) {
    showToast('Izaberite polje.', 'warning')
    return
  };
  
  allAnswers.push(inputValue());

  if(currentQuestionIndex < 6) {
    currentQuestionIndex++;
    changeQuestionHandler(currentQuestionIndex);
  }
}

// Here is the function to show the previous question
window.backQuestion = function(event) {
  allAnswers.pop();

  if(currentQuestionIndex > 0) {
    currentQuestionIndex--;
    changeQuestionHandler(currentQuestionIndex);
  }
}

window.newRecomendation = function() {
  if (spamCounter === 1) {
    showToast('Popuni anketu ponovo za bolje rezultate.', 'warning');
    startOverButton.style.display = 'inline';
  } else if (spamCounter > 2) {
    changeQuestionHandler(6);
    newRecomendationButton.style.pointerEvents = 'none';
    newRecomendationButton.style.opacity = '0.6';
    newRecomendationButton.disabled = true;
    return;
  }

  spamCounter++;
  changeQuestionHandler(6);
}

window.openTrailerPopUp = function () {
  const trailerModal = document.querySelector('#trailer-modal');
  
  scrolToTop();

  // Show the modal
  trailerModal.showModal();

  // Close button functionality
  const closeModalBtn = document.getElementById('closeModalBtn');

  closeModalBtn.onclick = function() {
      trailerModal.close();
      stopVideo();
  };

  // Close modal when clicking outside of it
  trailerModal.addEventListener('click', function(event) {
      if (event.target === trailerModal) {
          trailerModal.close();
          stopVideo();
      }
  });
}

// Function to stop the YouTube video
function stopVideo() {
  const iframe = document.getElementById('youtube-player');
  const src = iframe.src;
  iframe.src = '';
  iframe.src = src;
}

function disableBackButton() {
  const backButton = document.querySelector('.back-btn');
  if(!backButton) return;
  backButton.style.pointerEvents = 'none';
  backButton.style.opacity = '0.6';
  backButton.disabled = true;
}

function inputVerification() {
  let input_filds = document.getElementById(`form-holder-${currentQuestionIndex}`).querySelectorAll('input');

  return Array.from(input_filds).every(input => {
    if (!input.checked) {
      return true;
    }
    return false;
  })
}

function inputValue() {
  let input_filds = document.getElementById(`form-holder-${currentQuestionIndex}`).querySelectorAll('input');
  let input_value = [];

  Array.from(input_filds).forEach(input => {
    if (input.checked) {      
      input_value.push(input.value)
    }
  })
  
  return input_value;
}

export async function saveMovieRecommendation(movie_ids, username) {
  const formData = new URLSearchParams();
  formData.append('action', 'save_movie_recommendation');
  formData.append('username', username);

  movie_ids.forEach(id => formData.append('movie_ids[]', id)); // ✅ send as array

  const response = await fetch(pzfilm_globals.ajaxurl, {
    method: 'POST',
    credentials: 'same-origin',
    body: formData
  });

  const res = await response.json();
  if (res.success) {
    showToast('Preporuka je sačuvana!', 2000);
  } else {
    // console.error(res.data?.message || 'Greška prilikom čuvanja preporuke');
    showToast('Prijavite se kako biste sačuvali preporuku.');
  }
}


function extractPureJSON(response) {
  const cleaned = response.replace(/```json/g, '').replace(/```/g, '');

  const jsonStart = cleaned.indexOf('{');
  const jsonEnd = cleaned.lastIndexOf('}') + 1;
  return cleaned.slice(jsonStart, jsonEnd);
}


// v4.3: unapred popunjeni odgovori iz poziva. Žanr se označava u 3. pitanju; sa p1 anketa kreće od
// 2. pitanja (prvi odgovor upisan, "Nazad" vraća na 1. pitanje).
(function pzApplyContext() {
  if (pzCtx.zanrValue) {
    const g = document.querySelector(`#form-holder-2 input[value="${CSS.escape(pzCtx.zanrValue)}"]`);
    if (g) g.checked = true;
  }
  if (pzCtx.p1.length) {
    const form0 = document.getElementById('form-holder-0');
    const values = [];
    pzCtx.p1.forEach((id) => {
      const input = form0.querySelector(`input[id="${CSS.escape(id)}"]`);
      if (input) { input.checked = true; values.push(input.value); }
    });
    if (values.length) {
      allAnswers.push(values);
      currentQuestionIndex = 1;
      pzAnketaStarted = true;
      trackGame('game_start', 'anketa', pzGaParams());
      const back = document.querySelector('#second-question .back-btn, .qa:nth-of-type(2) .back-btn');
      if (back) { back.disabled = false; back.style.pointerEvents = ''; back.style.opacity = ''; }
    }
  }
})();

// v4.3 (GA4): klik na preporučeni film.
document.addEventListener('click', (e) => {
  const link = e.target.closest('#results .result-cta-read-more, #results a[href*="/single-movie/"]');
  if (!link) return;
  const slide = link.closest('.slide, li, .result-data-holder');
  const title = ((slide && slide.querySelector('.result-content-title')) || document.getElementById('result-content-title'))?.textContent.trim() || '';
  try { if (typeof window.gtag === 'function') window.gtag('event', 'anketa_result_click', { game_name: 'anketa', ...pzGaParams({ movie: title }) }); } catch (err) { /* bez merenja */ }
});

changeQuestionHandler(currentQuestionIndex);
