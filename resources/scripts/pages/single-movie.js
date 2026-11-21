import Toastify from 'toastify-js';
import 'toastify-js/src/toastify.css'; // Importing CSS for Toastify

import { getLoggedInUserInfo } from '@scripts/profile/profile-main.js';
import { scrolToTop } from '@scripts/helpers/scrool-to-top-helper';
import { cyrillicFormat } from '@scripts/partials/textFormatingControler';
import { getFavorites, getWatched } from '@scripts/partials/single-movie-card.js';
import { initPzEnhance } from '@scripts/partials/pz-enhance.js';

// Toster
function showToast(message) {
  Toastify({
    text: message,
    duration: 3000,
    gravity: 'top',
    position: 'right',
    stopOnFocus: true,
    style: {
      background: 'linear-gradient(90deg, #172938 70%, #172938 100%)',
      fontFamily: 'Red Hat Display',
      fontSize: '16px',
    },
  }).showToast();
}
// Needs refactoring
// Bulshit code that remove not-valid class from inputs
// let form_comment = document.querySelector('form#commentform');
// form_comment.addEventListener('click', (e) => {
//   if (
//     (e.target.tagName === 'INPUT' && e.target.type !== 'submit') ||
//     e.target.tagName === 'TEXTAREA'
//   ) {
//     e.target.classList.remove('input-not-valid');
//   }
// });

// form_comment.addEventListener('input', (e) => {
//   if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') {
//     e.target.classList.remove('input-not-valid');
//   }
// });

// let form_labels = document.querySelectorAll('form#commentform label');
// form_labels.forEach((label) => {
//   label.addEventListener('click', () => {
//     form_labels.forEach((l) => l.classList.remove('input-not-valid'));
//   });
// });
// Needs refactoring
// Bulshit code that remove not-valid class from inputs

// Handle Form Submit Click;
let form_submit_button = document.querySelector('#submit');
form_submit_button.addEventListener('click', handleFormSubmit);

const FALLBACK_MOVIE_DESCRIPTION = 'Opis filma trenutno nije dostupan';
const FALLBACK_MOVIE_DESCRIPTION_ALT = 'Trenutno nema opis za ovaj film';
const MOVIE_REFRESH_LOADING_TEXT = 'Osvežavam podatke';
const FOR_WHO_DEFAULT_TEXT = 'Trenutno nemamo podataka za ovaj film.';

const LOADING_DOTS_STATES = ['.', '..', '...'];
function appendAnimatedDots(parentEl) {
  const dots = document.createElement('span');
  dots.className = 'sm-loading-dots';
  dots.setAttribute('aria-hidden', 'true');

  let idx = 0;
  dots.textContent = LOADING_DOTS_STATES[idx];

  parentEl.appendChild(document.createTextNode(' '));
  parentEl.appendChild(dots);

  const intervalId = window.setInterval(() => {
    if (!dots.isConnected) {
      window.clearInterval(intervalId);
      return;
    }
    idx = (idx + 1) % LOADING_DOTS_STATES.length;
    dots.textContent = LOADING_DOTS_STATES[idx];
  }, 450);

  return dots;
}

function setElementLoadingText(el, text) {
  el.textContent = text;
  appendAnimatedDots(el);
}

loadMissingMovieDescription();
loadForWhoSections();
loadMoviePeopleCarousels();
initPeopleCarouselNav();
initPeopleCardGlow();
loadSimilarMovies();
loadVersusWidget();
initPzEnhance();
openTrailerFromHash();

// v4.13: link "Pogledaj trejler" sa naslovne (Filmske premijere) vodi na /single-movie/<film>/#trejler.
function openTrailerFromHash() {
  if (window.location.hash !== '#trejler') return;
  if (!document.querySelector('.sm-info-cta-trailer') || !document.querySelector('#trailer-modal')) return;
  // window.openTrailerPopUp se dodeljuje niže u ovom modulu - poziv posle izvršavanja modula.
  setTimeout(() => { if (typeof window.openTrailerPopUp === 'function') window.openTrailerPopUp(); }, 0);
}

async function handleFormSubmit(e) {
  // Prevent defult behavior
  e.preventDefault();

  // Collect data from form
  let comment_data = await handleCollectingData();

  // Validate form
  if (!validateFormHandler(comment_data)) {
    showToast('Popunite sva polja unutar forme!');
    return;
  }

  // Handle Comment Post
  handleCommentPost(comment_data);
}

// Valdiate Email Regex
function validateEmail(email) {
  const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return re.test(email);
}

// Validate Form Handler for Comment Form Adding class input-not-valid
function validateFormHandler(comment_data) {
  let isValid = true;

  // Comment
  if (comment_data.form_comment.value.trim() === '') {
    comment_data.form_comment.classList.add('input-not-valid');
    isValid = false;
  } else {
    comment_data.form_comment.classList.remove('input-not-valid');
  }

  // Author
  if (comment_data.form_author.value.trim() === '') {
    comment_data.form_author.classList.add('input-not-valid');
    isValid = false;
  } else {
    comment_data.form_author.classList.remove('input-not-valid');
  }

  // Email
  if (comment_data.form_email.value.trim() === '') {
    comment_data.form_email.classList.add('input-not-valid');
    isValid = false;
  } else if (!validateEmail(comment_data.form_email.value.trim())) {
    comment_data.form_email.classList.add('input-not-valid');
    isValid = false;
  } else {
    comment_data.form_email.classList.remove('input-not-valid');
  }

  // Stars
  if (comment_data.selected_stars_rating === null) {
    Array.from(comment_data.form_stars_ratin_label).forEach(label =>
      label.classList.add('input-not-valid')
    );
    isValid = false;
  } else {
    Array.from(comment_data.form_stars_ratin_label).forEach(label =>
      label.classList.remove('input-not-valid')
    );
  }

  return isValid;
}

// Collecting data from form and returning it as object
async function handleCollectingData() {
  let form_comment = document.querySelector('#comment');
  let form_author = document.querySelector('#author');
  let form_email = document.querySelector('#email');

  // If author/email inputs DO NOT exist in DOM
  if (!form_author && !form_email) {
    const user_data = await getLoggedInUserInfo();

    // Create virtual inputs so validation logic still works
    const authorInput = document.createElement('input');
    authorInput.value = user_data.username || '';
    form_author = authorInput;

    const emailInput = document.createElement('input');
    emailInput.value = user_data.email || '';
    form_email = emailInput;
  }

  // Stars
  const form_stars_rating = document.querySelectorAll(
    '.stars-container input[type="radio"]'
  );
  const form_stars_ratin_label = document.querySelectorAll(
    '.stars-container label'
  );

  let selected_stars_rating = null;
  form_stars_rating.forEach(input => {
    if (input.checked) selected_stars_rating = input.value;
  });

  // Movie ID
  const movie_id =
    document.querySelector('#sm_hero_section')?.dataset.movieId;

  return {
    form_author,
    form_comment,
    form_email,
    selected_stars_rating,
    movie_id,
    form_stars_rating,
    form_stars_ratin_label,
  };
}




function handleCommentPost(comment_data) {
  // Construct the action URL dynamically based on current location
  let actionUrl = ``;
  if (PRODUCTION) {
    actionUrl = `${window.location.origin}/wp-comments-post.php`;
  } else {
    actionUrl = `${window.location.origin}/preporuka-za-film/wp-comments-post.php`;
  }

  // Prepare data to be sent
  const data = new FormData();
  data.append('comment', comment_data.form_comment.value);
  data.append('author', comment_data.form_author.value);
  data.append('email', comment_data.form_email.value);
  data.append('rating', comment_data.selected_stars_rating);
  data.append('submit', 'Pošalji');
  data.append('comment_post_ID', comment_data.movie_id);
  data.append('comment_parent', 0);

  fetch(actionUrl, {
    method: 'POST',
    body: data,
    headers: {
      'X-Requested-With': 'XMLHttpRequest',
    },
  })
    .then((response) => {
      return response;
    })
    .then((data) => {
      if (data) {
        // Handle success response with toast message and clear form inputs
        showToast('Vaš komentar je uspešno poslat!');
        comment_data.form_comment.value = '';
        comment_data.form_author.value = '';
        comment_data.form_email.value = '';
        Array.from(comment_data.form_stars_rating).forEach((input) => {
          input.checked = false;
        });
        return;
      } else {
        return;
      }
    })
    .catch((error) => {
      // Handle error response with toast message
      // console.log('Error:', error);
    });
}


window.openTrailerPopUp = function () {
  const trailerModal = document.querySelector('#trailer-modal');
  if (!trailerModal) return;
  const iframe = document.getElementById('youtube-player');
  // B2: lazy - src se postavlja tek pri otvaranju.
  if (iframe && iframe.dataset.src && !iframe.getAttribute('src')) {
    iframe.setAttribute('src', iframe.dataset.src);
  }
  scrolToTop();

  trailerModal.showModal();

  const closeModalBtn = document.getElementById('closeModalBtn');
  closeModalBtn.onclick = function() {
      trailerModal.close();
      stopVideo();
  };

  trailerModal.addEventListener('click', function(event) {
      if (event.target === trailerModal) {
          trailerModal.close();
          stopVideo();
      }
  });
}

// Zaustavlja video: uklanja src (sledeće otvaranje ga ponovo postavlja iz data-src).
function stopVideo() {
  const iframe = document.getElementById('youtube-player');
  if (iframe) iframe.removeAttribute('src');
}

async function loadMissingMovieDescription() {
  const heroSection = document.querySelector('#sm_hero_section');
  const descriptionElement = document.querySelector('#sm-info-description-text');

  if (!heroSection || !descriptionElement) {
    return;
  }

  const currentDescription = descriptionElement.textContent.trim();
  const postId = heroSection.dataset.movieId;
  const tmdbMovieId = heroSection.dataset.tmdbMovieId;

  if (
    (currentDescription !== FALLBACK_MOVIE_DESCRIPTION && currentDescription !== FALLBACK_MOVIE_DESCRIPTION_ALT) ||
    !postId ||
    !tmdbMovieId
  ) {
    return;
  }

  descriptionElement.dataset.loading = 'true';
  setElementLoadingText(descriptionElement, MOVIE_REFRESH_LOADING_TEXT);

  const formData = new FormData();
  formData.append('action', 'refresh_movie_description');
  formData.append('post_id', postId);
  formData.append('tmdb_movie_id', tmdbMovieId);
  formData.append('nonce', pzfilm_globals.nonce);

  try {
    const response = await fetch(pzfilm_globals.ajaxurl, {
      method: 'POST',
      credentials: 'include',
      body: formData,
    });

    const data = await response.json();

    if (!data?.success || !data?.data?.overview) {
      descriptionElement.textContent = FALLBACK_MOVIE_DESCRIPTION;
      return;
    }

    descriptionElement.textContent = cyrillicFormat(data.data.overview.trim());
  } catch (error) {
    descriptionElement.textContent = FALLBACK_MOVIE_DESCRIPTION;
    console.error('refresh_movie_description error:', error);
  } finally {
    delete descriptionElement.dataset.loading;
  }
}

// Iste ikonice kao pages/home/home-pros.blade.php (zeleno lice = dobro, crveno = lose) - moraju
// biti ovde kao string jer se bullet-i mogu prvi put renderovati AJAX-om, kada u DOM-u jos ne
// postoji nijedan <li> iz kog bi se ikonica mogla "pozajmiti".
const FOR_WHO_ICON_YES = `
  <svg class="sm-for-who-icon" width="28" height="29" viewBox="0 0 36 37" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="18" cy="18.1296" r="18" fill="#0DB571"/>
    <path fill-rule="evenodd" clip-rule="evenodd" d="M8.48183 23.1963C8.16307 22.207 8 21.1724 8 20.1296L28 20.1296C28 21.1724 27.8369 22.207 27.5182 23.1963C27.4355 23.453 27.3423 23.7066 27.2388 23.9565C26.7362 25.1697 25.9997 26.2721 25.0711 27.2007C24.1425 28.1293 23.0401 28.8659 21.8268 29.3684C20.6136 29.871 19.3132 30.1296 18 30.1296C16.6868 30.1296 15.3864 29.871 14.1732 29.3684C12.9599 28.8659 11.8575 28.1293 10.9289 27.2007C10.0003 26.2721 9.26375 25.1697 8.7612 23.9565C8.65769 23.7066 8.56452 23.453 8.48183 23.1963Z" fill="white"/>
    <path d="M14 13.1296C14 14.2342 13.1046 15.1296 12 15.1296C10.8954 15.1296 10 14.2342 10 13.1296C10 12.0251 10.8954 11.1296 12 11.1296C13.1046 11.1296 14 12.0251 14 13.1296Z" fill="#06131E"/>
    <path d="M26 13.1296C26 14.2342 25.1046 15.1296 24 15.1296C22.8954 15.1296 22 14.2342 22 13.1296C22 12.0251 22.8954 11.1296 24 11.1296C25.1046 11.1296 26 12.0251 26 13.1296Z" fill="#06131E"/>
  </svg>
`;
const FOR_WHO_ICON_NO = `
  <svg class="sm-for-who-icon" width="28" height="29" viewBox="0 0 36 37" fill="none" xmlns="http://www.w3.org/2000/svg">
    <circle cx="18" cy="18.1296" r="18" fill="#DB202C"/>
    <path fill-rule="evenodd" clip-rule="evenodd" d="M24.7186 28.1296C23.8519 25.1262 21.0825 22.9296 17.8 22.9296C14.5175 22.9296 11.7481 25.1262 10.8814 28.1296H8C8.92654 23.5651 12.9621 20.1296 17.8 20.1296C22.6379 20.1296 26.6734 23.5651 27.6 28.1296H24.7186Z" fill="#06131E"/>
    <path d="M14 14.1296C14 15.2342 13.1046 16.1296 12 16.1296C10.8954 16.1296 10 15.2342 10 14.1296C10 13.0251 10.8954 12.1296 12 12.1296C13.1046 12.1296 14 13.0251 14 14.1296Z" fill="#06131E"/>
    <path d="M26 14.1296C26 15.2342 25.1046 16.1296 24 16.1296C22.8954 16.1296 22 15.2342 22 14.1296C22 13.0251 22.8954 12.1296 24 12.1296C25.1046 12.1296 26 13.0251 26 14.1296Z" fill="#06131E"/>
  </svg>
`;

function renderForWhoBullets(listEl, bullets, iconTemplate) {
  if (!listEl || !bullets || !bullets.length) return;
  listEl.innerHTML = bullets.map((bullet) => `
    <li>
      ${iconTemplate}
      <span>${bullet}</span>
    </li>
  `).join('');
}

async function loadForWhoSections() {
  // "Za koga je" i "Za koga nije" su dve ODVOJENE <section> - ne trazimo ih kroz zajednicki
  // roditelj, nego direktno po data-atributu svaki posebno.
  const heroSection = document.querySelector('#sm_hero_section');
  const forTextEl = document.querySelector('[data-for-who-text="for"]');
  const notTextEl = document.querySelector('[data-for-who-text="not"]');

  if (!heroSection || !forTextEl || !notTextEl || typeof pzfilm_globals === 'undefined') {
    return;
  }

  const postId = heroSection.dataset.movieId;
  const currentText = forTextEl.textContent.trim();

  // Ako tekst vec nije default recenica, sadrzaj je vec u bazi i renderovan server-side - ne
  // treba nista da se pozove (isti princip kao loadMissingMovieDescription).
  if (currentText !== FOR_WHO_DEFAULT_TEXT || !postId) {
    return;
  }

  setElementLoadingText(forTextEl, 'Pripremam preporuku');
  setElementLoadingText(notTextEl, 'Pripremam preporuku');

  const formData = new FormData();
  formData.append('action', 'pzfilm_for_who');
  formData.append('post_id', postId);
  formData.append('nonce', pzfilm_globals.nonce);

  try {
    const response = await fetch(pzfilm_globals.ajaxurl, {
      method: 'POST',
      credentials: 'include',
      body: formData,
    });
    const data = await response.json();

    if (!data?.success || !data?.data?.ready) {
      forTextEl.textContent = FOR_WHO_DEFAULT_TEXT;
      notTextEl.textContent = FOR_WHO_DEFAULT_TEXT;
      return;
    }

    const payload = data.data;
    forTextEl.textContent = cyrillicFormat(payload.for_text.trim());
    notTextEl.textContent = cyrillicFormat(payload.not_text.trim());

    renderForWhoBullets(document.querySelector('[data-for-who-bullets="for"]'), payload.for_bullets, FOR_WHO_ICON_YES);
    renderForWhoBullets(document.querySelector('[data-for-who-bullets="not"]'), payload.not_bullets, FOR_WHO_ICON_NO);
  } catch (error) {
    forTextEl.textContent = FOR_WHO_DEFAULT_TEXT;
    notTextEl.textContent = FOR_WHO_DEFAULT_TEXT;
    console.error('pzfilm_for_who error:', error);
  }
}

async function loadSimilarMovies() {
  const heroSection = document.querySelector('#sm_hero_section');
  const section = document.querySelector('[data-similar-movies]');
  const list = document.querySelector('[data-similar-movies-list]');

  if (!heroSection || !section || !list || typeof pzfilm_globals === 'undefined') {
    return;
  }

  const postId = heroSection.dataset.movieId;
  const tmdbMovieId = heroSection.dataset.tmdbMovieId;

  if (!postId) {
    return;
  }

  const formData = new FormData();
  formData.append('action', 'pzfilm_similar_movies');
  formData.append('post_id', postId);
  formData.append('tmdb_movie_id', tmdbMovieId || '');
  formData.append('nonce', pzfilm_globals.nonce);

  try {
    const response = await fetch(pzfilm_globals.ajaxurl, {
      method: 'POST',
      credentials: 'include',
      body: formData,
    });

    const data = await response.json();

    if (!data?.success || !data?.data?.html || !data.data.count) {
      // Nema slicnih filmova (mali katalog / TMDB nedostupan) - sakrij celu sekciju, prazna
      // kutija ne donosi nista.
      section.remove();
      return;
    }

    list.innerHTML = data.data.html;
    section.hidden = false;

    // Isti mehanizam kao za sve ostale kartice na sajtu - oboji like/watched dugmice na osnovu
    // korisnikovih vec sacuvanih izbora.
    getFavorites();
    getWatched();

    if (window.swiffyslider) {
      window.swiffyslider.init(); // re-inicijalizuj slider posle ubacivanja novih slajdova
    }
  } catch (error) {
    console.error('pzfilm_similar_movies error:', error);
    section.remove();
  }
}

// Gost glasac: opaque UUID token cuvan u localStorage, isti princip kao 'favorit' kljuc za
// omiljene filmove gostiju (partials/single-movie-card.js). Ne identifikuje osobu, samo sprecava
// duplo glasanje za isti par filmova sa istog uredjaja/browsera.
const VERSUS_VOTER_TOKEN_KEY = 'pzfilm_voter_token';
function getOrCreateVoterToken() {
  try {
    let token = localStorage.getItem(VERSUS_VOTER_TOKEN_KEY);
    if (!token) {
      token = (window.crypto && crypto.randomUUID)
        ? crypto.randomUUID()
        : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
      localStorage.setItem(VERSUS_VOTER_TOKEN_KEY, token);
    }
    return token;
  } catch (error) {
    // localStorage blokiran (privatni mod i sl.) - server pada nazad na IP+UA hash.
    return '';
  }
}

function versusCardHTML(movie) {
  const poster = movie.poster_url || '';
  return `
    <a class="sm-versus-card-inner" href="${movie.permalink}" data-vote-id="${movie.post_id}">
      <img class="sm-versus-card-poster" src="${poster}" alt="${movie.title} Poster" loading="lazy"
        onerror="this.onerror=null; this.style.visibility='hidden';">
      <h3 class="sm-versus-card-title">${movie.title}</h3>
      <p class="sm-versus-card-year">${movie.release_year || ''}</p>
      <span class="sm-versus-card-percent" data-versus-percent hidden>
        <span class="sm-versus-card-percent-bar" data-versus-percent-bar></span>
        <span class="sm-versus-card-percent-text" data-versus-percent-text></span>
      </span>
      <span class="sm-versus-choose-btn" data-versus-choose-btn>Izaberi ovaj film</span>
    </a>
  `;
}

async function loadVersusWidget() {
  const heroSection = document.querySelector('#sm_hero_section');
  const section = document.querySelector('[data-versus-widget]');

  if (!heroSection || !section || typeof pzfilm_globals === 'undefined') {
    return;
  }

  const postId = heroSection.dataset.movieId;
  const tmdbMovieId = heroSection.dataset.tmdbMovieId;

  if (!postId) {
    return;
  }

  const currentCard = section.querySelector('[data-versus-card="current"]');
  const opponentCard = section.querySelector('[data-versus-card="opponent"]');
  const cta = section.querySelector('[data-versus-cta]');
  const ctaLink = section.querySelector('[data-versus-cta-link]');

  const renderVoted = (current, opponent, winnerId, stats) => {
    [
      [currentCard, current, stats.movie_a_id === current.post_id ? stats.movie_a_percent : stats.movie_b_percent],
      [opponentCard, opponent, stats.movie_a_id === opponent.post_id ? stats.movie_a_percent : stats.movie_b_percent],
    ].forEach(([cardEl, movie, percent]) => {
      const inner = cardEl.querySelector('.sm-versus-card-inner');
      if (!inner) return;
      inner.classList.add('sm-versus-card-inner--voted');
      inner.classList.toggle('sm-versus-card-inner--winner', movie.post_id === winnerId);
      inner.querySelector('[data-versus-percent]').hidden = false;
      inner.querySelector('[data-versus-percent-bar]').style.width = `${percent}%`;
      inner.querySelector('[data-versus-percent-text]').textContent = `${percent}%`;
      const chooseBtn = inner.querySelector('[data-versus-choose-btn]');
      if (chooseBtn) chooseBtn.remove();
    });

    const winnerMovie = winnerId === current.post_id ? current : opponent;
    if (cta && ctaLink) {
      ctaLink.href = winnerMovie.permalink;
      cta.hidden = false;
    }
  };

  const castVote = async (current, opponent, winnerId) => {
    const formData = new FormData();
    formData.append('action', 'pzfilm_versus_vote');
    formData.append('movie_id', current.post_id);
    formData.append('opponent_id', opponent.post_id);
    formData.append('winner_id', winnerId);
    formData.append('voter_token', getOrCreateVoterToken());
    formData.append('nonce', pzfilm_globals.nonce);

    try {
      const response = await fetch(pzfilm_globals.ajaxurl, {
        method: 'POST',
        credentials: 'include',
        body: formData,
      });
      const data = await response.json();
      if (data?.success) {
        renderVoted(current, opponent, data.data.winner_id, data.data);
      }
    } catch (error) {
      console.error('pzfilm_versus_vote error:', error);
    }
  };

  const formData = new FormData();
  formData.append('action', 'pzfilm_versus_matchup');
  formData.append('post_id', postId);
  formData.append('tmdb_movie_id', tmdbMovieId || '');
  formData.append('nonce', pzfilm_globals.nonce);

  try {
    const response = await fetch(pzfilm_globals.ajaxurl, {
      method: 'POST',
      credentials: 'include',
      body: formData,
    });
    const data = await response.json();

    if (!data?.success || !data?.data?.available) {
      section.remove();
      return;
    }

    const { current, opponent, has_voted: hasVoted, winner_id: winnerId, stats } = data.data;

    currentCard.innerHTML = versusCardHTML(current);
    opponentCard.innerHTML = versusCardHTML(opponent);
    section.hidden = false;

    if (hasVoted && stats) {
      renderVoted(current, opponent, winnerId, stats);
      return;
    }

    [currentCard, opponentCard].forEach((cardEl) => {
      const inner = cardEl.querySelector('.sm-versus-card-inner');
      inner.addEventListener('click', (event) => {
        event.preventDefault();
        const chosenId = Number(inner.dataset.voteId);
        castVote(current, opponent, chosenId);
      });
    });
  } catch (error) {
    console.error('pzfilm_versus_matchup error:', error);
    section.remove();
  }
}

async function loadMoviePeopleCarousels() {
  const heroSection = document.querySelector('#sm_hero_section');
  if (!heroSection || typeof pzfilm_globals === 'undefined') {
    return;
  }

  const postId = heroSection.dataset.movieId;   
  const tmdbMovieId = heroSection.dataset.tmdbMovieId;

  if (!postId || !tmdbMovieId) {
    return;
  }

  const carousels = Array.from(
    document.querySelectorAll('[data-people-carousel]')
  );

  if (!carousels.length) {
    return;
  }

  const hasRealCards = (carousel) =>
    carousel.querySelector('.sm-person-card:not(.sm-person-card--skeleton):not(.sm-person-card--loading)');

  const shouldFetch = carousels.some((carousel) => !hasRealCards(carousel));

  if (!shouldFetch) {
    return;
  }

  carousels.forEach((carousel) => ensurePeopleLoader(carousel));
  const setLoaderText = (text) => {
    carousels.forEach((carousel) => {
      ensurePeopleLoader(carousel);
      const loader = carousel.querySelector('[data-sm-people-loader]');
      if (loader) loader.textContent = text;
      Array.from(
        carousel.querySelectorAll('.sm-person-card--skeleton, .sm-person-card--loading')
      ).forEach((el) => el.remove());
    });
  };

  const formData = new FormData();
  formData.append('action', 'refresh_movie_people');
  formData.append('post_id', postId);
  formData.append('tmdb_movie_id', tmdbMovieId);
  formData.append('nonce', pzfilm_globals.nonce);

  try {
    const response = await fetch(pzfilm_globals.ajaxurl, {
      method: 'POST',
      credentials: 'include',
      body: formData,
    });

    const data = await response.json();

    if (!data?.success || !data?.data) {
      setLoaderText('Nema dostupnih informacija');
      return;
    }

    const payload = data.data;

    renderPeopleCarousel(
      'credits',
      []
        .concat(payload.directors || [])
        .concat(payload.writers || [])
    );
    renderPeopleCarousel('cast', payload.cast || []);
  } catch (error) {
    setLoaderText('Nema dostupnih informacija');
    console.error('refresh_movie_people error:', error);
  }
}

function ensurePeopleLoader(carousel) {
  if (carousel.querySelector('[data-sm-people-loader]')) {
    return;
  }

  // Loader text
  const loader = document.createElement('p');
  loader.className = 'sm-people-loader';
  loader.dataset.smPeopleLoader = 'true';
  setElementLoadingText(loader, MOVIE_REFRESH_LOADING_TEXT);
  carousel.prepend(loader);

  const role = carousel.dataset.peopleCarousel;

  // Skeleton cards for writers/directors (not cast)
  if (role === 'credits') {
    for (let i = 0; i < 3; i++) {
      const skeleton = document.createElement('div');
      skeleton.className = 'sm-person-card sm-person-card--skeleton sm-person-card--skeleton-green';
      skeleton.innerHTML = `
        <span class="sm-person-avatar skeleton-avatar"></span>
        <span class="sm-person-name skeleton-block"></span>
        <span class="sm-person-meta skeleton-block"></span>
      `;
      carousel.appendChild(skeleton);
    }
  }

  if (role === 'cast') {
    for (let i = 0; i < 6; i++) {
      const loadingCard = document.createElement('div');
      loadingCard.className = 'sm-person-card sm-person-card--loading';
      loadingCard.setAttribute('aria-hidden', 'true');
      loadingCard.innerHTML = '<span class="sm-card-spinner" aria-hidden="true"></span>';
      carousel.appendChild(loadingCard);
    }
  }

}

function renderPeopleCarousel(role, people) {
  const carousel = document.querySelector('[data-people-carousel=\"' + role + '\"]');
  if (!carousel) {
    return;
  }

  if (!Array.isArray(people) || people.length === 0) {
    const loader = carousel.querySelector('[data-sm-people-loader]');
    if (loader) {
      loader.textContent = 'Nema dostupnih informacija';
    }
    Array.from(
      carousel.querySelectorAll('.sm-person-card--skeleton, .sm-person-card--loading')
    ).forEach((el) => el.remove());
    return;
  }

  // Remove loader and skeletons
  Array.from(
    carousel.querySelectorAll('[data-sm-people-loader], .sm-person-card--skeleton, .sm-person-card--loading')
  ).forEach((el) => el.remove());

  carousel.innerHTML = '';

  people.forEach((person) => {
    carousel.appendChild(createPersonCard(person, role));
  });

  // After (re)render, try to tint glow based on the new images.
  initPeopleCardGlow(carousel);
}

function createPersonCard(person, role) {
  const isLink = Boolean(person?.permalink);
  const el = document.createElement(isLink ? 'a' : 'div');

  el.className = 'sm-person-card';
  if (isLink) {
    el.href = person.permalink;
  } else {
    el.setAttribute('aria-disabled', 'true');
  }

  if (person?.tmdb_id) {
    el.dataset.personId = String(person.tmdb_id);
  }

  const avatar = document.createElement('span');
  avatar.className = 'sm-person-avatar';

  if (person?.profile_url) {
    const img = document.createElement('img');
    img.src = person.profile_url;
    img.alt = person?.name || '';
    img.loading = 'lazy';
    img.decoding = 'async';
    img.width = 138;
    img.height = 175;
    img.addEventListener(
      'error',
      () => {
        // If the cached URL is bad, fall back to initials instead of broken image icon.
        avatar.innerHTML = '';
        const initials = document.createElement('span');
        initials.className = 'sm-person-initials';
        initials.textContent = (person?.name || '?').trim().slice(0, 1) || '?';
        avatar.appendChild(initials);
      },
      { once: true }
    );
    avatar.appendChild(img);
  } else {
    const initials = document.createElement('span');
    initials.className = 'sm-person-initials';
    initials.textContent = (person?.name || '?').trim().slice(0, 1) || '?';
    avatar.appendChild(initials);
  }

  const name = document.createElement('span');
  name.className = 'sm-person-name';
  name.textContent = person?.name || '';

  const meta = document.createElement('span');
  meta.className = 'sm-person-meta';

  if (role === 'cast') {
    meta.textContent = person?.character || 'Glumac';
  } else {
    meta.textContent = person?.job || (role === 'writers' ? 'Writer' : 'Director');
  }

  el.appendChild(avatar);
  el.appendChild(name);
  el.appendChild(meta);

  return el;
}

function initPeopleCardGlow(root = document) {
  const cards = Array.from(root.querySelectorAll('.sm-person-card'));
  if (!cards.length) return;

  cards.forEach((card) => {
    if (card.dataset.smGlowApplied === 'true') return;

    const img = card.querySelector('.sm-person-avatar img');
    if (!img) return;

    const apply = () => {
      try {
        const color = extractDominantColorFromImage(img);
        if (color) {
          card.style.setProperty(
            '--sm-person-glow',
            `rgba(${color.r}, ${color.g}, ${color.b}, 0.55)`
          );
        }
      } catch (e) {
        // CORS or decoding failures: keep CSS fallback glow.
      } finally {
        card.dataset.smGlowApplied = 'true';
      }
    };

    if (img.complete && img.naturalWidth > 0) {
      apply();
    } else {
      img.addEventListener('load', apply, { once: true });
      img.addEventListener('error', () => {
        card.dataset.smGlowApplied = 'true';
      }, { once: true });
    }
  });
}

function extractDominantColorFromImage(img) {
  // Best-effort: requires image pixels to be readable (CORS).
  const canvas = document.createElement('canvas');
  const size = 16;
  canvas.width = size;
  canvas.height = size;
  const ctx = canvas.getContext('2d', { willReadFrequently: true });
  if (!ctx) return null;

  ctx.drawImage(img, 0, 0, size, size);
  const { data } = ctx.getImageData(0, 0, size, size);

  let r = 0;
  let g = 0;
  let b = 0;
  let count = 0;

  for (let i = 0; i < data.length; i += 4) {
    const a = data[i + 3];
    if (a < 32) continue;

    const pr = data[i];
    const pg = data[i + 1];
    const pb = data[i + 2];

    // Skip near-black pixels (common in posters) so glow doesn't turn muddy.
    const lum = 0.2126 * pr + 0.7152 * pg + 0.0722 * pb;
    if (lum < 22) continue;

    r += pr;
    g += pg;
    b += pb;
    count += 1;
  }

  if (!count) return null;

  return {
    r: Math.round(r / count),
    g: Math.round(g / count),
    b: Math.round(b / count),
  };
}

function initPeopleCarouselNav() {
  const buttons = Array.from(document.querySelectorAll('[data-carousel-target][data-carousel-scroll]'));
  if (!buttons.length) {
    return;
  }

  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.carouselTarget;
      const dir = btn.dataset.carouselScroll;
      if (!target || !dir) return;

      const carousel = document.querySelector(`[data-people-carousel="${target}"]`);
      if (!carousel) return;

      const amount = Math.max(260, Math.floor(carousel.clientWidth * 0.85));
      const left = dir === 'prev' ? -amount : amount;
      carousel.scrollBy({ left, behavior: 'smooth' });
    });
  });
}
