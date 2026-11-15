// v4.9 (3, 4): Pogodi film - tajmer od 15 s po pokušaju, bodovi sa servera, dnevna i nedeljna lista,
// „Niz“ po žanru (3 života, 3 pokušaja po zagonetki). Server meri vreme i računa bodove
// (pogodi-film-v49.php); klijent prikazuje tajmer i šalje izbor ili timeout=1.
// Stara verzija (v4.2-v4.8) je u git istoriji (release-v4.8, resources/scripts/pages/pogodi-film.js).

import { trackGame } from '@scripts/partials/game-share.js';
import { renderGamePanel, removeGamePanel } from '@scripts/partials/game-panel.js';

const PF_EPOCH = '2026-08-13';
const PF_TZ = 'Europe/Belgrade';
const PF_STREAK_KEY = 'pzfilm_pf_streak';
const NAME_KEY = 'pzfilm_player_name';
const BLUR_START_PX = 26;

// DOM — home
const homeSection = document.getElementById('pf_home');
const gameSection = document.getElementById('pf_game');
const startButton = document.querySelector('.pf-start-btn');
const alreadyPlayedNotice = document.getElementById('pf-already-played');
const leaderboardList = document.getElementById('pf-leaderboard-list');
const lbTabs = document.querySelectorAll('[data-pf-lb]');

// DOM — game
const backHomeButton = document.querySelector('.pf-back-home-btn');
const imageEl = document.getElementById('pf-image');
const attemptCurrentEl = document.getElementById('pf-attempt-current');
const attemptMaxEl = document.getElementById('pf-attempt-max');
const optionsGrid = document.getElementById('pf-options-grid');
const hintsList = document.getElementById('pf-hints-list');
const feedbackEl = document.getElementById('pf-feedback');
const timerEl = document.getElementById('pf-timer');
const timerText = document.getElementById('pf-timer-text');
const timerBar = document.getElementById('pf-timer-bar');
const runInfo = document.getElementById('pf-run-info');
const livesEl = document.getElementById('pf-lives');
const runScoreEl = document.getElementById('pf-run-score');

// DOM — popup
const popup = document.getElementById('pf-score-popup');
const popupText = document.getElementById('pf-score-popup-text');
const saveScoreBtn = document.getElementById('pf-save-score');
const cancelScoreBtn = document.getElementById('pf-cancel-score');
const playerNameInput = document.getElementById('pf-player-name');

// Režim po žanru (?zanr=, vrednost potvrđuje server u data-zanr)
const genrePicker = document.getElementById('pf-genre-picker');
const genreSlug = genrePicker?.dataset.zanr || '';
const genreName = genrePicker?.dataset.zanrName || '';
const isGenreMode = Boolean(genreSlug);

// Stanje
let token = '';           // session_token (dnevna) ili run_token (niz)
let maxAttempts = 6;
let attemptSeconds = 15;
let attempt = 1;
let hints = [];
let revealedHints = 0;
let busy = false;
let puzzleOver = false;
let attemptLog = [];
let currentBlurPx = BLUR_START_PX;
let timerId = null;
let timerLeft = 0;
let saveToken = '';
let lastResult = null;    // { won, score, time, title, log, max, day } ili niz
let countdownTimer = null;
let lbType = isGenreMode ? 'zanr' : 'daily';

/* ---------- datumi, niz dana, odbrojavanje ---------- */

function siteDateKey(d = new Date()) {
  try {
    return new Intl.DateTimeFormat('en-CA', { timeZone: PF_TZ, year: 'numeric', month: '2-digit', day: '2-digit' }).format(d);
  } catch (e) {
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  }
}
function localDayKey() {
  const n = new Date();
  return `${n.getFullYear()}-${String(n.getMonth() + 1).padStart(2, '0')}-${String(n.getDate()).padStart(2, '0')}`;
}
function dayDiff(a, b) {
  return Math.round((Date.parse(`${b}T00:00:00Z`) - Date.parse(`${a}T00:00:00Z`)) / 86400000);
}
function puzzleNumber() {
  return dayDiff(PF_EPOCH, siteDateKey()) + 1;
}
function getPlayedTodayRecord() {
  try { return JSON.parse(localStorage.getItem(`pzfilm_pf_played_${localDayKey()}`) || 'null'); } catch (e) { return null; }
}
function markPlayedToday(record) {
  try { localStorage.setItem(`pzfilm_pf_played_${localDayKey()}`, JSON.stringify(record)); } catch (e) { /* bez storage-a */ }
}
function readStreak() {
  try {
    const s = JSON.parse(localStorage.getItem(PF_STREAK_KEY) || 'null');
    if (s && typeof s.count === 'number' && s.last) {
      return dayDiff(s.last, siteDateKey()) <= 1 ? s : { ...s, count: 0 };
    }
  } catch (e) { /* bez storage-a */ }
  return { last: '', count: 0, best: 0 };
}
function updateStreak() {
  const today = siteDateKey();
  const s = readStreak();
  if (s.last !== today) {
    s.count = (s.last && dayDiff(s.last, today) === 1 ? s.count : 0) + 1;
    s.last = today;
    s.best = Math.max(s.best || 0, s.count);
    try { localStorage.setItem(PF_STREAK_KEY, JSON.stringify(s)); } catch (e) { /* bez storage-a */ }
  }
  return s;
}
function secondsToNextPuzzle() {
  try {
    const p = Object.fromEntries(new Intl.DateTimeFormat('en-GB', { timeZone: PF_TZ, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false })
      .formatToParts(new Date()).map((x) => [x.type, x.value]));
    return Math.max(0, 86400 - ((Number(p.hour) % 24) * 3600 + Number(p.minute) * 60 + Number(p.second)));
  } catch (e) {
    return 0;
  }
}
function hms(t) {
  return [Math.floor(t / 3600), Math.floor((t % 3600) / 60), t % 60].map((x) => String(x).padStart(2, '0')).join(':');
}
function startCountdown(el) {
  if (!el) return;
  clearInterval(countdownTimer);
  const tick = () => {
    const left = secondsToNextPuzzle();
    el.textContent = left > 0 ? `Nova zagonetka za ${hms(left)}` : 'Nova zagonetka je spremna, osveži stranicu.';
    if (left <= 0) clearInterval(countdownTimer);
  };
  tick();
  countdownTimer = setInterval(tick, 1000);
}
function fmtTime(s) {
  s = Math.max(0, Math.round(s || 0));
  return s >= 60 ? `${Math.floor(s / 60)} min ${s % 60} s` : `${s} s`;
}
// v4.10 (2): "za ukupno 41 sekundu", "iz drugog pokušaja"
function plural(n, one, few, many) {
  const m10 = n % 10; const m100 = n % 100;
  if (m10 === 1 && m100 !== 11) return one;
  if (m10 >= 2 && m10 <= 4 && (m100 < 12 || m100 > 14)) return few;
  return many;
}
function durationWords(s) {
  s = Math.max(0, Math.round(s || 0));
  const sec = (n) => `${n} ${plural(n, 'sekundu', 'sekunde', 'sekundi')}`;
  if (s < 60) return sec(s);
  const m = Math.floor(s / 60); const r = s % 60;
  return `${m} ${plural(m, 'minut', 'minuta', 'minuta')}${r ? ` i ${sec(r)}` : ''}`;
}
const ORDINAL = ['prvog', 'drugog', 'trećeg', 'četvrtog', 'petog', 'šestog'];

function squares(log, max) {
  return log.map((x) => (x === 'hit' ? '🟩' : '🟥')).join('') + '⬛'.repeat(Math.max(0, max - log.length));
}

/** v4.10.1 (2): panel posle igre ide u #pf-after-host (puna širina sadržaja, ispod kolona igre i reklama). */
function panelHost() {
  return document.getElementById('pf-after-host') || gameSection.querySelector('.pf-guess-holder');
}

/* ---------- AJAX ---------- */

async function post(action, data = {}) {
  const fd = new FormData();
  fd.append('action', action);
  fd.append('nonce', pzfilm_globals.nonce);
  Object.entries(data).forEach(([k, v]) => fd.append(k, v));
  const r = await fetch(pzfilm_globals.ajaxurl, { method: 'POST', credentials: 'include', body: fd });
  return r.json();
}

/* ---------- liste najboljih ---------- */

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}
function renderLeaderboard(rows) {
  if (!leaderboardList) return;
  // v4.10.1 (2): do 10 mesta; ispod liste poruka kad igrača ima manje ili nema nijednog
  const when = lbType === 'daily' ? 'danas' : 'ove nedelje';
  const note = document.getElementById('pf-lb-note');
  if (!rows || !rows.length) {
    leaderboardList.innerHTML = '';
    if (note) note.textContent = `Još nema igrača ${when}. Budi prvi.`;
    return;
  }
  if (note) note.textContent = rows.length < 10 ? `Još nema više igrača ${when}. Budi sledeći.` : '';
  leaderboardList.innerHTML = rows.slice(0, 10).map((r, i) => `
    <li>
      <span class="lb-rank">#${i + 1}</span>
      <span class="lb-name">${escapeHtml(r.player_name)}</span>
      <span class="lb-movie">${lbType === 'weekly' ? `${r.days} ${r.days === 1 ? 'dan' : 'dana'}, ` : ''}${fmtTime(r.time_s)}</span>
      <strong class="lb-score">${r.score}</strong>
    </li>`).join('');
}
async function loadLeaderboard(type = lbType) {
  lbType = type;
  lbTabs.forEach((b) => b.setAttribute('aria-pressed', b.dataset.pfLb === type ? 'true' : 'false'));
  try {
    const d = await post('pzfilm_pf_leaderboard', { type, zanr: genreSlug });
    renderLeaderboard(d?.data?.leaderboard || []);
  } catch (e) {
    renderLeaderboard([]);
  }
}

/* ---------- tajmer pokušaja ---------- */

function stopTimer() {
  clearInterval(timerId);
  timerId = null;
}
function startTimer() {
  stopTimer();
  timerLeft = attemptSeconds;
  const paint = () => {
    if (timerText) timerText.textContent = `${timerLeft} s`;
    if (timerBar) timerBar.style.transform = `scaleX(${Math.max(0, timerLeft / attemptSeconds)})`;
    timerEl?.classList.toggle('is-low', timerLeft <= 5);
  };
  paint();
  timerId = setInterval(() => {
    timerLeft -= 1;
    paint();
    if (timerLeft <= 0) {
      stopTimer();
      submitGuess(0, null, true);
    }
  }, 1000);
}

/* ---------- početak ---------- */

if (homeSection && gameSection && startButton) {
  initGame();
}

function initGame() {
  loadLeaderboard();
  lbTabs.forEach((b) => b.addEventListener('click', () => loadLeaderboard(b.dataset.pfLb)));

  const played = getPlayedTodayRecord();
  if (isGenreMode) {
    startButton.textContent = `Igraj niz ${genreName}`;
    startButton.dataset.label = startButton.textContent;
  } else if (played) {
    showPlayedToday(played);
  }

  startButton.addEventListener('click', isGenreMode ? startRun : startDaily);
  backHomeButton?.addEventListener('click', goHome);
  saveScoreBtn?.addEventListener('click', handleSaveScore);
  cancelScoreBtn?.addEventListener('click', () => { if (popup) popup.hidden = true; });
}

// v4.10.1 (2): posle ponovnog otvaranja nema panela ni naslova filma - samo poruka, niz dana i odbrojavanje.
// Ranije: afterDailyPanel(alreadyPlayedNotice?.parentNode, played);
function showPlayedToday() {
  startButton.hidden = true;
  if (!alreadyPlayedNotice) return;
  alreadyPlayedNotice.hidden = false;
  let meta = document.getElementById('pf-played-meta');
  if (!meta) {
    meta = document.createElement('p');
    meta.id = 'pf-played-meta';
    meta.className = 'pf-played-meta';
    meta.innerHTML = '<span class="pf-played-streak"></span><span class="pf-played-countdown" aria-live="off"></span>';
    alreadyPlayedNotice.insertAdjacentElement('afterend', meta);
  }
  const s = readStreak();
  meta.querySelector('.pf-played-streak').textContent = s.count ? `Niz od ${s.count} dana zaredom${s.best > s.count ? `. Rekord ${s.best}` : ''}` : '';
  startCountdown(meta.querySelector('.pf-played-countdown'));
}

function setLoading(on) {
  startButton.disabled = on;
  startButton.textContent = on ? 'Učitavam...' : (startButton.dataset.label || 'Počni igru');
}

function setupPuzzle(d) {
  maxAttempts = d.max_attempts || maxAttempts;
  attemptSeconds = d.attempt_seconds || 15;
  hints = d.hints || [];
  revealedHints = 0;
  attempt = 1;
  attemptLog = [];
  puzzleOver = false;
  busy = false;
  currentBlurPx = BLUR_START_PX;
  imageEl.style.backgroundImage = `url("${d.image_url}")`; // pozadina umesto <img> - bez "Sačuvaj sliku"
  imageEl.style.filter = `blur(${currentBlurPx}px)`;
  attemptCurrentEl.textContent = '1';
  attemptMaxEl.textContent = String(maxAttempts);
  hintsList.innerHTML = '';
  hintsList.hidden = false;
  feedbackEl.textContent = '';
  feedbackEl.className = 'pf-feedback';
  removeGamePanel(panelHost());
  renderOptions(d.options || []);
  homeSection.hidden = true;
  gameSection.hidden = false;
  document.body.classList.add('pz-game-started'); // v4.9 (1): okvir "Kako se igra" se sakriva
  startTimer();
}

async function startDaily() {
  setLoading(true);
  try {
    const data = await post('pzfilm_daily_guess_start');
    if (!data?.success || !data?.data?.image_url) {
      showFeedback('Igra trenutno nije dostupna, probaj kasnije.', false);
      return;
    }
    token = data.data.session_token;
    saveToken = '';
    trackGame('game_start', 'pogodi_film', { mode: 'dnevna', puzzle_day: puzzleNumber(), ranked: data.data.ranked ? 1 : 0 });
    if (runInfo) runInfo.hidden = true;
    setupPuzzle(data.data);
  } catch (e) {
    showFeedback('Došlo je do greške, probaj ponovo.', false);
  } finally {
    setLoading(false);
  }
}

async function startRun() {
  setLoading(true);
  try {
    const data = await post('pzfilm_pf_run_start', { zanr: genreSlug });
    if (!data?.success || !data?.data?.image_url) {
      showFeedback(data?.data?.message || 'Igra trenutno nije dostupna, probaj kasnije.', false);
      return;
    }
    token = data.data.run_token;
    saveToken = '';
    trackGame('game_start', 'pogodi_film', { mode: 'niz', zanr: genreSlug });
    paintRun(data.data.run);
    setupPuzzle(data.data);
  } catch (e) {
    showFeedback('Došlo je do greške, probaj ponovo.', false);
  } finally {
    setLoading(false);
  }
}

function paintRun(run) {
  if (!runInfo || !run) return;
  runInfo.hidden = false;
  if (livesEl) {
    livesEl.innerHTML = Array.from({ length: 3 }, (_, i) => `<svg class="pf-life${i < run.lives ? '' : ' is-lost'}" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.3C.9 8.2 3.1 4.5 6.7 4.5c2.1 0 3.6 1.2 4.3 2.4.7-1.2 2.2-2.4 4.3-2.4 3.6 0 5.8 3.7 4.3 7.2C19.5 16.4 12 21 12 21z" fill="currentColor"/></svg>`).join('');
    livesEl.setAttribute('aria-label', `Preostalo života ${run.lives}`);
  }
  if (runScoreEl) runScoreEl.textContent = `${run.score} poena, zagonetka ${run.puzzle}`;
}

function renderOptions(options) {
  optionsGrid.innerHTML = options.map((m) => `<button type="button" class="pf-option-btn" data-post-id="${m.post_id}">${escapeHtml(m.title)}</button>`).join('');
  optionsGrid.querySelectorAll('.pf-option-btn').forEach((btn) => {
    btn.addEventListener('click', () => submitGuess(Number(btn.dataset.postId), btn, false));
  });
}

/* ---------- pokušaj ---------- */

async function submitGuess(postId, buttonEl, isTimeout) {
  if (puzzleOver || busy || (buttonEl && buttonEl.disabled)) return;
  busy = true;
  stopTimer();
  const all = Array.from(optionsGrid.querySelectorAll('.pf-option-btn'));
  all.forEach((b) => { b.disabled = true; });
  buttonEl?.classList.add('is-checking');

  try {
    const data = isGenreMode
      ? await post('pzfilm_pf_run_verify', { run_token: token, guess_post_id: postId, timeout: isTimeout ? 1 : 0 })
      : await post('pzfilm_daily_guess_verify', { session_token: token, guess_post_id: postId, timeout: isTimeout ? 1 : 0 });
    buttonEl?.classList.remove('is-checking');
    if (!data?.success) {
      showFeedback(data?.data?.message || 'Došlo je do greške, probaj ponovo.', false);
      return;
    }
    const r = data.data;
    attemptLog.push(r.correct ? 'hit' : 'miss');
    if (r.correct) buttonEl?.classList.add('is-correct');
    else buttonEl?.classList.add('is-wrong');

    const over = isGenreMode ? r.puzzle_over : r.game_over;
    if (!over) {
      attempt = r.attempt + 1;
      attemptCurrentEl.textContent = String(attempt);
      revealNextHint();
      reduceBlur(r.attempt);
      showFeedback(r.timed_out ? 'Vreme je isteklo. Novi trag je otkriven.' : 'Netačno. Probaj ponovo.', false);
      all.forEach((b) => { if (!b.classList.contains('is-wrong')) b.disabled = false; });
      busy = false;
      startTimer();
      return;
    }

    puzzleOver = true;
    imageEl.style.filter = 'blur(0px)';
    if (!r.correct) all.find((b) => Number(b.dataset.postId) === r.answer?.post_id)?.classList.add('is-correct');
    if (isGenreMode) endRunPuzzle(r);
    else endDaily(r);
  } catch (e) {
    buttonEl?.classList.remove('is-checking');
    showFeedback('Došlo je do greške, probaj ponovo.', false);
    all.forEach((b) => { if (!b.classList.contains('is-wrong')) b.disabled = false; });
    busy = false;
  }
}

function revealNextHint() {
  if (revealedHints >= hints.length) return;
  const li = document.createElement('li');
  li.textContent = hints[revealedHints];
  revealedHints += 1;
  hintsList.appendChild(li);
}

function reduceBlur(used) {
  currentBlurPx = Math.max(0, BLUR_START_PX - (BLUR_START_PX / maxAttempts) * used);
  imageEl.style.filter = `blur(${currentBlurPx}px)`;
}

/* ---------- kraj: dnevna ---------- */

function endDaily(r) {
  const title = r.answer?.title || '';
  const won = Boolean(r.correct);
  showFeedback(won
    ? `Tačno. Film je bio „${title}“. Osvojio si ${r.score} poena za ${fmtTime(r.total_seconds)}.`
    : `Pokušaji su potrošeni. Film je bio „${title}“.`, won);
  const record = { won, score: r.score || 0, time: r.total_seconds || 0, title, log: attemptLog.slice(), max: maxAttempts, day: puzzleNumber() };
  // v4.10.1 (2): naslov filma se NE čuva u localStorage (posle ponovnog otvaranja nigde se ne prikazuje)
  const { title: _omit, ...stored } = record;
  markPlayedToday(stored);
  updateStreak();
  lastResult = record;
  trackGame('game_complete', 'pogodi_film', { score: record.score, won, attempts: attemptLog.length, seconds: record.time, puzzle_day: record.day, ranked: r.ranked ? 1 : 0 });
  afterDailyPanel(panelHost(), record); // v4.10.1 (2): preko cele širine, ispod obe kolone
  if (r.save_token) {
    saveToken = r.save_token;
    setTimeout(() => openPopup(`Osvojio si ${record.score} poena. Upiši ime za dnevnu i nedeljnu listu.`), 700);
  } else if (won && r.ranked === false) {
    showFeedback(`${feedbackEl.textContent} Ponovljena igra se ne upisuje na listu.`, true);
  }
}

function dailyShareText(record, s) {
  const result = record.won ? `${record.log.length}/${record.max}` : `X/${record.max}`;
  const pts = record.won ? `\n${record.score} poena za ${fmtTime(record.time)}` : '';
  const streak = s && s.count ? `\nNiz ${s.count} 🔥` : '';
  return `Pogodi film dana #${record.day || puzzleNumber()} 🎬 ${result}\n${squares(record.log, record.max)}${pts}${streak}`;
}

function afterDailyPanel(host, record) {
  const s = readStreak();
  const won = record && record.won;
  const panel = renderGamePanel(host, {
    heading: record ? (won ? `Tačno. Film je bio „${record.title}“.` : `Film je bio „${record.title}“.`) : '',
    sub: record ? (won ? `Pogodio si iz ${ORDINAL[record.log.length - 1] || record.log.length + '.'} pokušaja, za ukupno ${durationWords(record.time)}.` : 'Ovaj put nije uspelo, sutra je nova zagonetka.') : '',
    points: won ? record.score : null,
    pointsLabel: 'poena danas',
    streak: s.count ? `Niz od ${s.count} dana zaredom${s.best > s.count ? `. Rekord ${s.best}` : ''}` : '',
    countdown: true,
    share: record && Array.isArray(record.log) ? () => ({ game: 'pogodi_film', text: dailyShareText(record, s) }) : null,
    title: 'Dok čekaš sledeću zagonetku',
  });
  startCountdown(panel?.querySelector('.pz-gp-countdown'));
}

/* ---------- kraj: zagonetka u nizu ---------- */

function endRunPuzzle(r) {
  const title = r.answer?.title || '';
  paintRun(r.run);
  if (r.correct) showFeedback(`Tačno, „${title}“. Plus ${r.points} poena.`, true);
  else showFeedback(`${r.timed_out ? 'Vreme je isteklo' : 'Promašaj'}. Film je bio „${title}“. Izgubio si život.`, false);
  const host = panelHost();

  if (!r.run_over) {
    renderGamePanel(host, {
      heading: r.correct ? `Tačno. Film je bio „${title}“.` : `Film je bio „${title}“.`,
      sub: `Preostalo života ${r.run.lives}, zagonetka ${r.run.puzzle}.`,
      points: r.run.score,
      pointsLabel: 'poena u nizu',
      extra: { label: 'Sledeća zagonetka', onClick: nextRunPuzzle },
      title: 'Igraj još',
    });
    return;
  }
  endRun(r);
}

function endRun(r) {
  const run = r.run;
  lastResult = run;
  trackGame('game_complete', 'pogodi_film', { mode: 'niz', zanr: genreSlug, score: run.score, solved: run.solved });
  const host = panelHost();
  renderGamePanel(host, {
    heading: 'Kraj niza',
    sub: `${r.exhausted ? 'Odigrao si sve filmove ovog žanra. ' : ''}Pogođeno ${run.solved} ${plural(run.solved, 'film', 'filma', 'filmova')}${r.total_seconds ? `, za ukupno ${durationWords(r.total_seconds)}` : ''}.`,
    points: run.score,
    pointsLabel: 'poena u nizu',
    extra: { label: 'Novi niz', onClick: () => { removeGamePanel(host); startRun(); } },
    share: () => ({ game: 'pogodi_film', text: `Pogodi film, niz ${genreName} 🎬\n${run.score} poena, pogođeno ${run.solved}\nMožeš li bolje?` }),
    title: 'Igraj još',
  });
  if (r.save_token) {
    saveToken = r.save_token;
    setTimeout(() => openPopup(`Niz je završen sa ${run.score} poena. Upiši ime za nedeljnu listu žanra ${genreName}.`), 700);
  }
}

async function nextRunPuzzle() {
  try {
    const data = await post('pzfilm_pf_run_next', { run_token: token });
    if (!data?.success) {
      showFeedback(data?.data?.message || 'Došlo je do greške, probaj ponovo.', false);
      return;
    }
    if (data.data.run_over) {
      endRun(data.data);
      return;
    }
    paintRun(data.data.run);
    setupPuzzle(data.data);
  } catch (e) {
    showFeedback('Došlo je do greške, probaj ponovo.', false);
  }
}

/* ---------- ostalo ---------- */

function showFeedback(msg, ok) {
  feedbackEl.textContent = msg;
  feedbackEl.className = `pf-feedback ${ok ? 'is-correct' : 'is-wrong'}`;
}

function openPopup(text) {
  if (!popup) return;
  if (popupText && text) popupText.textContent = text;
  try { playerNameInput.value = localStorage.getItem(NAME_KEY) || ''; } catch (e) { playerNameInput.value = ''; }
  popup.hidden = false;
}

function goHome() {
  stopTimer();
  if (popup) popup.hidden = true;
  gameSection.hidden = true;
  homeSection.hidden = false;
  document.body.classList.remove('pz-game-started');
  loadLeaderboard();
  const played = getPlayedTodayRecord();
  if (played && !isGenreMode) showPlayedToday(played);
}

async function handleSaveScore() {
  const name = (playerNameInput.value || '').trim();
  if (name.length < 2) {
    playerNameInput.style.borderColor = '#EF8D53';
    return;
  }
  playerNameInput.style.borderColor = '';
  try { localStorage.setItem(NAME_KEY, name); } catch (e) { /* bez storage-a */ }
  saveScoreBtn.disabled = true;
  try {
    const d = await post('pzfilm_pf_save', { save_token: saveToken, player_name: name });
    if (d?.success) {
      saveToken = '';
      lbType = isGenreMode ? 'zanr' : 'daily';
      renderLeaderboard(isGenreMode ? d.data.weekly : d.data.daily);
    }
  } finally {
    saveScoreBtn.disabled = false;
    popup.hidden = true;
  }
}
