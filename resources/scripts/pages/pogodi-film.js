import {
  fetchGameLeaderboard,
  saveGameScore,
  isTopTenScore,
  renderSimpleLeaderboard,
} from '@scripts/helpers/game-leaderboard';

const GAME_KEY = 'pogodi_film_dana';
const BLUR_START_PX = 26;

// DOM — home
const homeSection = document.getElementById('pf_home');
const gameSection = document.getElementById('pf_game');
const startButton = document.querySelector('.pf-start-btn');
const alreadyPlayedNotice = document.getElementById('pf-already-played');
const leaderboardList = document.getElementById('pf-leaderboard-list');

// DOM — game
const backHomeButton = document.querySelector('.pf-back-home-btn');
const imageEl = document.getElementById('pf-image');
const attemptCurrentEl = document.getElementById('pf-attempt-current');
const attemptMaxEl = document.getElementById('pf-attempt-max');
const optionsGrid = document.getElementById('pf-options-grid');
const hintsList = document.getElementById('pf-hints-list');
const feedbackEl = document.getElementById('pf-feedback');

// DOM — popup
const popup = document.getElementById('pf-score-popup');
const saveScoreBtn = document.getElementById('pf-save-score');
const cancelScoreBtn = document.getElementById('pf-cancel-score');
const playerNameInput = document.getElementById('pf-player-name');

// State
let leaderboard = [];
let maxAttempts = 6;
let hints = [];
let revealedHints = 0;
let gameOver = false;
let currentScore = 0;
let sessionToken = null;
let currentBlurPx = BLUR_START_PX;
let lastAnswerTitle = '';

function todayKey() {
  const now = new Date();
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
}

function getPlayedTodayRecord() {
  try {
    const raw = localStorage.getItem(`pzfilm_pf_played_${todayKey()}`);
    return raw ? JSON.parse(raw) : null;
  } catch (error) {
    return null;
  }
}

function markPlayedToday(record) {
  try {
    localStorage.setItem(`pzfilm_pf_played_${todayKey()}`, JSON.stringify(record));
  } catch (error) {
    // localStorage nedostupan (privatni mod i sl.) - nema anti-replay zastite, prihvatljivo.
  }
}

if (homeSection && gameSection && startButton) {
  initGame();
}

async function initGame() {
  leaderboard = await fetchGameLeaderboard(GAME_KEY);
  renderSimpleLeaderboard(leaderboardList, leaderboard, { showMovie: true });

  const played = getPlayedTodayRecord();
  if (played) {
    startButton.hidden = true;
    if (alreadyPlayedNotice) alreadyPlayedNotice.hidden = false;
  }

  startButton.addEventListener('click', startGame);
  backHomeButton?.addEventListener('click', goHome);

  saveScoreBtn?.addEventListener('click', handleSaveScore);
  cancelScoreBtn?.addEventListener('click', () => { if (popup) popup.hidden = true; });
}

async function startGame() {
  const formData = new FormData();
  formData.append('action', 'pzfilm_daily_guess_start');
  formData.append('nonce', pzfilm_globals.nonce);

  startButton.disabled = true;
  startButton.textContent = 'Učitavam...';

  try {
    const response = await fetch(pzfilm_globals.ajaxurl, {
      method: 'POST',
      credentials: 'include',
      body: formData,
    });
    const data = await response.json();

    if (!data?.success || !data?.data?.image_url) {
      showFeedback('Igra trenutno nije dostupna, probaj kasnije.', false);
      return;
    }

    sessionToken = data.data.session_token;
    maxAttempts = data.data.max_attempts || 6;
    hints = data.data.hints || [];
    revealedHints = 0;
    gameOver = false;
    currentScore = 0;
    currentBlurPx = BLUR_START_PX;
    lastAnswerTitle = '';

    // background-image umesto <img src> - sprecava "Sacuvaj sliku kao..." u desnom kliku (varanje).
    imageEl.style.backgroundImage = `url("${data.data.image_url}")`;
    imageEl.style.filter = `blur(${currentBlurPx}px)`;
    attemptCurrentEl.textContent = '1';
    attemptMaxEl.textContent = String(maxAttempts);
    hintsList.innerHTML = '';
    hintsList.hidden = false;
    feedbackEl.textContent = '';
    feedbackEl.className = 'pf-feedback';

    renderOptions(data.data.options || []);

    homeSection.hidden = true;
    gameSection.hidden = false;
  } catch (error) {
    console.error('pzfilm_daily_guess_start error:', error);
    showFeedback('Došlo je do greške, probaj ponovo.', false);
  } finally {
    startButton.disabled = false;
    startButton.textContent = 'Počni igru';
  }
}

function renderOptions(options) {
  if (!optionsGrid) return;

  optionsGrid.innerHTML = options.map((movie) => `
    <button type="button" class="pf-option-btn" data-post-id="${movie.post_id}">
      ${movie.title}${movie.year ? ` <span>(${movie.year})</span>` : ''}
    </button>
  `).join('');

  optionsGrid.querySelectorAll('.pf-option-btn').forEach((btn) => {
    btn.addEventListener('click', () => handleOptionClick(Number(btn.dataset.postId), btn));
  });
}

async function handleOptionClick(postId, buttonEl) {
  if (gameOver || buttonEl.disabled) return;

  const allButtons = Array.from(optionsGrid.querySelectorAll('.pf-option-btn'));
  allButtons.forEach((btn) => { btn.disabled = true; });
  buttonEl.classList.add('is-checking');

  const formData = new FormData();
  formData.append('action', 'pzfilm_daily_guess_verify');
  formData.append('session_token', sessionToken || '');
  formData.append('guess_post_id', postId);
  formData.append('nonce', pzfilm_globals.nonce);

  try {
    const response = await fetch(pzfilm_globals.ajaxurl, {
      method: 'POST',
      credentials: 'include',
      body: formData,
    });
    const data = await response.json();

    buttonEl.classList.remove('is-checking');

    if (!data?.success) {
      showFeedback('Došlo je do greške, probaj ponovo.', false);
      allButtons.forEach((btn) => { if (!btn.classList.contains('is-wrong')) btn.disabled = false; });
      return;
    }

    const { correct, game_over: isGameOver, attempt, score, answer } = data.data;

    if (correct) {
      buttonEl.classList.add('is-correct');
      currentScore = score || 0;
      endGame(true, answer);
      return;
    }

    buttonEl.classList.add('is-wrong');

    if (isGameOver) {
      const correctBtn = allButtons.find((btn) => Number(btn.dataset.postId) === answer?.post_id);
      correctBtn?.classList.add('is-correct');
      currentScore = 0;
      endGame(false, answer);
      return;
    }

    // Pogresan pokusaj, igra se nastavlja - otkrij sledeci trag i smanji zamucenje.
    attemptCurrentEl.textContent = String(attempt + 1);
    revealNextHint();
    reduceBlur(attempt);
    showFeedback('Netačno! Probaj ponovo.', false);

    allButtons.forEach((btn) => { if (!btn.classList.contains('is-wrong')) btn.disabled = false; });
  } catch (error) {
    console.error('pzfilm_daily_guess_verify error:', error);
    buttonEl.classList.remove('is-checking');
    allButtons.forEach((btn) => { if (!btn.classList.contains('is-wrong')) btn.disabled = false; });
  }
}

function revealNextHint() {
  if (revealedHints >= hints.length) return;
  const hint = hints[revealedHints];
  revealedHints += 1;

  const li = document.createElement('li');
  li.textContent = hint;
  hintsList.appendChild(li);
}

function reduceBlur(attemptsUsed) {
  const step = BLUR_START_PX / maxAttempts;
  currentBlurPx = Math.max(0, BLUR_START_PX - step * attemptsUsed);
  imageEl.style.filter = `blur(${currentBlurPx}px)`;
}

function endGame(won, answer) {
  gameOver = true;
  imageEl.style.filter = 'blur(0px)';
  currentBlurPx = 0;

  lastAnswerTitle = answer?.title || '';

  showFeedback(
    won
      ? `Tačno! Bravo! Film je bio "${lastAnswerTitle}". Osvojio/la si ${currentScore} poena.`
      : `Nažalost, pokušaji su potrošeni. Film je bio "${lastAnswerTitle}".`,
    won
  );

  markPlayedToday({ won, score: currentScore, title: lastAnswerTitle });

  if (won && isTopTenScore(currentScore, leaderboard)) {
    setTimeout(() => openPopup(), 800);
  }
}

function showFeedback(msg, correct) {
  feedbackEl.textContent = msg;
  feedbackEl.className = `pf-feedback ${correct ? 'is-correct' : 'is-wrong'}`;
}

function openPopup() {
  if (!popup) return;
  playerNameInput.value = '';
  popup.hidden = false;
}

function goHome() {
  if (popup) popup.hidden = true;
  gameSection.hidden = true;
  homeSection.hidden = false;

  const played = getPlayedTodayRecord();
  if (played) {
    startButton.hidden = true;
    if (alreadyPlayedNotice) alreadyPlayedNotice.hidden = false;
  }
}

async function handleSaveScore() {
  const name = (playerNameInput.value || '').trim();
  if (name.length < 2) {
    playerNameInput.style.borderColor = '#EF8D53';
    return;
  }
  playerNameInput.style.borderColor = '';

  const response = await saveGameScore(GAME_KEY, name, currentScore, { movieTitle: lastAnswerTitle });
  if (response.success) {
    leaderboard = response.data.leaderboard || [];
    renderSimpleLeaderboard(leaderboardList, leaderboard, { showMovie: true });
  }
  popup.hidden = true;
}
