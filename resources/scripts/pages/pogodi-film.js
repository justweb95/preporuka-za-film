import {
  fetchGameLeaderboard,
  saveGameScore,
  isTopTenScore,
  renderSimpleLeaderboard,
} from '@scripts/helpers/game-leaderboard';

import { trackGame, mountShareButton } from '@scripts/partials/game-share.js';

const GAME_KEY = 'pogodi_film_dana';
// v4.2 (B2/B3): broj dana zagonetke (dan 1 = pokretanje igre) i lokalni niz uzastopnih dana.
const PF_EPOCH = '2026-08-13';
const PF_TZ = 'Europe/Belgrade'; // server bira film po datumu sajta (current_time)
const PF_STREAK_KEY = 'pzfilm_pf_streak';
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
let attemptLog = []; // 'miss' | 'hit' po pokušaju (za kvadratiće pri deljenju)
// v4.3 (1g): režim po žanru (?zanr=, vrednost potvrđuje server u data-zanr). Ne ulazi u dnevni niz.
const genrePicker = document.getElementById('pf-genre-picker');
const genreSlug = genrePicker?.dataset.zanr || '';
const genreName = genrePicker?.dataset.zanrName || '';
const isGenreMode = Boolean(genreSlug);
let currentMovieRef = 0;
const SEEN_KEY = `pzfilm_pf_seen_${genreSlug}`;

function readSeen() {
  try { return JSON.parse(localStorage.getItem(SEEN_KEY) || '[]').slice(-100); } catch (e) { return []; }
}
function addSeen(id) {
  if (!id) return;
  try {
    const list = readSeen().filter((x) => x !== id);
    list.push(id);
    localStorage.setItem(SEEN_KEY, JSON.stringify(list.slice(-100)));
  } catch (e) { /* storage nedostupan */ }
}
let countdownTimer = null;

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

// ---- v4.2 (B3): dan, niz uzastopnih dana, odbrojavanje ----------------------------------

/** Današnji datum u zoni sajta, YYYY-MM-DD. */
function siteDateKey(d = new Date()) {
  try {
    return new Intl.DateTimeFormat('en-CA', { timeZone: PF_TZ, year: 'numeric', month: '2-digit', day: '2-digit' }).format(d);
  } catch (e) {
    return todayKey();
  }
}

function dayDiff(a, b) {
  return Math.round((Date.parse(`${b}T00:00:00Z`) - Date.parse(`${a}T00:00:00Z`)) / 86400000);
}

function puzzleNumber() {
  return dayDiff(PF_EPOCH, siteDateKey()) + 1;
}

function readStreak() {
  try {
    const s = JSON.parse(localStorage.getItem(PF_STREAK_KEY) || 'null');
    if (s && typeof s.count === 'number' && s.last) {
      // Niz važi ako je poslednja igra bila danas ili juče.
      const gap = dayDiff(s.last, siteDateKey());
      return gap <= 1 ? s : { ...s, count: 0 };
    }
  } catch (e) { /* storage nedostupan */ }
  return { last: '', count: 0, best: 0 };
}

/** Upisuje današnju igru u niz (jednom dnevno). Vraća { count, best }. */
function updateStreak() {
  const today = siteDateKey();
  const s = readStreak();
  if (s.last !== today) {
    s.count = (s.last && dayDiff(s.last, today) === 1 ? s.count : 0) + 1;
    s.last = today;
    s.best = Math.max(s.best || 0, s.count);
    try {
      localStorage.setItem(PF_STREAK_KEY, JSON.stringify(s));
    } catch (e) { /* storage nedostupan - niz se ne čuva, igra radi */ }
  }
  return s;
}

/** Sekunde do ponoći po vremenu sajta. */
function secondsToNextPuzzle() {
  try {
    const parts = Object.fromEntries(
      new Intl.DateTimeFormat('en-GB', { timeZone: PF_TZ, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false })
        .formatToParts(new Date()).map((p) => [p.type, p.value])
    );
    const passed = (Number(parts.hour) % 24) * 3600 + Number(parts.minute) * 60 + Number(parts.second);
    return Math.max(0, 86400 - passed);
  } catch (e) {
    const now = new Date();
    const next = new Date(now); next.setHours(24, 0, 0, 0);
    return Math.max(0, Math.round((next - now) / 1000));
  }
}

function formatHMS(total) {
  const h = String(Math.floor(total / 3600)).padStart(2, '0');
  const m = String(Math.floor((total % 3600) / 60)).padStart(2, '0');
  const sec = String(total % 60).padStart(2, '0');
  return `${h}:${m}:${sec}`;
}

/** Odbrojavanje u elementu (jedan tajmer na stranici; tekst se menja samo na zahtev korisnika - ne dira reklame). */
function startCountdown(el) {
  if (!el) return;
  clearInterval(countdownTimer);
  const tick = () => {
    const left = secondsToNextPuzzle();
    el.textContent = left > 0 ? `Nova zagonetka za ${formatHMS(left)}` : 'Nova zagonetka je spremna - osveži stranicu.';
    if (left <= 0) clearInterval(countdownTimer);
  };
  tick();
  countdownTimer = setInterval(tick, 1000);
}

function streakText(s) {
  if (!s.count) return '';
  const d = s.count % 10 === 1 && s.count % 100 !== 11 ? 'dan' : 'dana';
  return `Niz: ${s.count} ${d} zaredom${s.best > s.count ? ` · rekord ${s.best}` : ''}`;
}

/** Panel posle igre (i na početnoj ako je danas već odigrano): niz, odbrojavanje, deljenje, druge igre. */
function renderAfterPanel(host, record) {
  if (!host) return;
  let panel = host.querySelector('.pf-after');
  if (!panel) {
    panel = document.createElement('div');
    panel.className = 'pf-after';
    panel.innerHTML = `
      <p class="pf-after-streak"></p>
      <p class="pf-after-countdown" aria-live="off"></p>
      <div class="pf-after-share"></div>
      <p class="pf-after-more">Dok čekaš: <a href="../filmski-kviz/">Filmski kviz</a> · <a href="../vise-manje/">Više ili manje</a> · <a href="../anketa/">Brza preporuka</a></p>`;
    host.appendChild(panel);
  }
  const s = readStreak();
  panel.querySelector('.pf-after-streak').textContent = streakText(s);
  startCountdown(panel.querySelector('.pf-after-countdown'));
  if (record && Array.isArray(record.log)) {
    mountShareButton(panel.querySelector('.pf-after-share'), () => ({ game: 'pogodi_film', text: shareText(record, s) }));
  }
}

/** Tekst za deljenje u stilu dnevnih zagonetki - bez naslova filma. */
function shareText(record, s) {
  const max = record.max || maxAttempts || 6;
  const squares = record.log.map((x) => (x === 'hit' ? '🟩' : '🟥')).join('')
    + '⬛'.repeat(Math.max(0, max - record.log.length));
  const result = record.won ? `${record.log.length}/${max}` : `X/${max}`;
  const streak = s && s.count ? `\nNiz: ${s.count} 🔥` : '';
  return `Pogodi film dana #${record.day || puzzleNumber()} 🎬 ${result}\n${squares}${streak}`;
}

if (homeSection && gameSection && startButton) {
  initGame();
}

async function initGame() {
  leaderboard = await fetchGameLeaderboard(GAME_KEY);
  renderSimpleLeaderboard(leaderboardList, leaderboard, { showMovie: true });

  const played = getPlayedTodayRecord();
  if (isGenreMode) {
    // Po žanru se igra bez ograničenja - dnevna brava ne važi.
    startButton.textContent = `Počni: ${genreName}`;
    startButton.dataset.label = startButton.textContent;
  } else if (played) {
    startButton.hidden = true;
    if (alreadyPlayedNotice) alreadyPlayedNotice.hidden = false;
    renderAfterPanel(alreadyPlayedNotice?.parentNode, played);
  }

  startButton.addEventListener('click', startGame);
  backHomeButton?.addEventListener('click', goHome);

  saveScoreBtn?.addEventListener('click', handleSaveScore);
  cancelScoreBtn?.addEventListener('click', () => { if (popup) popup.hidden = true; });
}

async function startGame() {
  const formData = new FormData();
  formData.append('action', isGenreMode ? 'pzfilm_genre_guess_start' : 'pzfilm_daily_guess_start');
  formData.append('nonce', pzfilm_globals.nonce);
  if (isGenreMode) {
    formData.append('zanr', genreSlug);
    formData.append('seen', readSeen().join(','));
  }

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
    currentMovieRef = Number(data.data.movie_ref || 0);
    maxAttempts = data.data.max_attempts || 6;
    hints = data.data.hints || [];
    revealedHints = 0;
    gameOver = false;
    currentScore = 0;
    currentBlurPx = BLUR_START_PX;
    lastAnswerTitle = '';
    attemptLog = [];
    gameSection.querySelector('.pf-after')?.remove();
    trackGame('game_start', 'pogodi_film', isGenreMode ? { mode: 'zanr', zanr: genreSlug } : { mode: 'dnevna', puzzle_day: puzzleNumber() });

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
    startButton.textContent = startButton.dataset.label || 'Počni igru';
  }
}

function renderOptions(options) {
  if (!optionsGrid) return;

  optionsGrid.innerHTML = options.map((movie) => `
    <button type="button" class="pf-option-btn" data-post-id="${movie.post_id}">
      ${movie.title}${movie.year ? `` : ''}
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

    attemptLog.push(correct ? 'hit' : 'miss');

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

  if (isGenreMode) {
    endGenreGame(won);
    return;
  }

  const record = { won, score: currentScore, title: lastAnswerTitle, log: attemptLog.slice(), max: maxAttempts, day: puzzleNumber() };
  markPlayedToday(record);
  updateStreak();
  trackGame('game_complete', 'pogodi_film', { score: currentScore, won, attempts: attemptLog.length, puzzle_day: record.day });
  renderAfterPanel(feedbackEl?.parentNode, record);

  if (won && isTopTenScore(currentScore, leaderboard)) {
    setTimeout(() => openPopup(), 800);
  }
}

/** v4.3 (1g): kraj zagonetke po žanru - bez dnevnog niza i bez liste najboljih; "Sledeća zagonetka". */
function endGenreGame(won) {
  addSeen(currentMovieRef);
  trackGame('game_complete', 'pogodi_film', { mode: 'zanr', zanr: genreSlug, score: currentScore, won, attempts: attemptLog.length });
  const host = feedbackEl?.parentNode;
  if (!host) return;
  let panel = host.querySelector('.pf-after');
  if (!panel) {
    panel = document.createElement('div');
    panel.className = 'pf-after pf-after--genre';
    panel.innerHTML = `
      <p class="pf-after-streak"></p>
      <div class="pf-after-share"><button type="button" class="pz-share-btn pf-next-btn">Sledeća zagonetka →</button></div>
      <p class="pf-after-more"><a class="pf-daily-link" href="${window.location.pathname}">Zagonetka dana</a> · <a href="../filmski-kviz/">Filmski kviz</a> · <a href="../vise-manje/">Više ili manje</a></p>`;
    host.appendChild(panel);
    panel.querySelector('.pf-next-btn').addEventListener('click', () => { panel.remove(); startGame(); });
  }
  panel.querySelector('.pf-after-streak').textContent = `Žanr: ${genreName}`;
  const log = attemptLog.slice();
  mountShareButton(panel.querySelector('.pf-after-share'), () => ({
    game: 'pogodi_film',
    text: `Pogodi film – ${genreName} 🎬 ${won ? `${log.length}/${maxAttempts}` : `X/${maxAttempts}`}\n${log.map((x) => (x === 'hit' ? '🟩' : '🟥')).join('')}${'⬛'.repeat(Math.max(0, maxAttempts - log.length))}`,
  }));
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
  if (played && !isGenreMode) {
    startButton.hidden = true;
    if (alreadyPlayedNotice) alreadyPlayedNotice.hidden = false;
    renderAfterPanel(alreadyPlayedNotice?.parentNode, played);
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
