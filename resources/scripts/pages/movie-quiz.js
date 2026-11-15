import { trackGame, mountShareButton } from '@scripts/partials/game-share.js';
import { renderGamePanel, removeGamePanel } from '@scripts/partials/game-panel.js';
import {
  fetchGameLeaderboard,
  saveGameScore,
  isTopTenScore,
  renderSimpleLeaderboard,
} from '@scripts/helpers/game-leaderboard';
import { MOVIE_DATA as MOVIE_DATA_OLD, MOVIE_DATA_V49 } from '@scripts/data/movie-quiz';

// v4.9 (6): novi filmovi su na vrhu liste i imaju oznaku NOVO 30 dana od dodavanja (polje added).
const NEW_DAYS = 30;
function isNewMovie(m) {
  if (!m.added) return false;
  const days = (Date.now() - Date.parse(`${m.added}T00:00:00`)) / 86400000;
  return days >= 0 && days < NEW_DAYS;
}
const MOVIE_DATA = [...MOVIE_DATA_V49.filter(isNewMovie), ...MOVIE_DATA_OLD, ...MOVIE_DATA_V49.filter((m) => !isNewMovie(m))];

// v4.2 (B5): kviz po žanru preko ?zanr=<slug kategorije> (bez novog indeksiranog URL-a; canonical
// ostaje /filmski-kviz/). Žanr je polje "genre" u data/movie-quiz.js.
const QUIZ_GENRES = {
  horor: { genre: 'Horor', label: 'horor' }, // v4.9 (6)
  drama: { genre: 'Drama', label: 'drama' }, // v4.9 (6)
  komedija: { genre: 'Komedija', label: 'komedija' },
  akcioni: { genre: 'Akcija', label: 'akcioni filmovi' },
  triler: { genre: 'Triler', label: 'trileri' },
  'naucna-fantastika': { genre: 'Sci-fi', label: 'naučna fantastika' },
};

const GAME_KEY = 'movie_quiz';
const QUESTIONS_PER_GAME = 10;
const TOTAL_POOL_PER_MOVIE = 30;
const QUESTION_TIME_LIMIT = 15;

const homeSection = document.getElementById('movie_quiz_home');
const cardsSection = document.getElementById('movie_quiz_cards_section');
const gameSection = document.getElementById('movie_quiz_game');
const cardsContainer = document.getElementById('movie-quiz-cards');

const questionTitle = document.getElementById('movie-quiz-selected-title');
const questionText = document.getElementById('movie-quiz-question-text');
const optionsContainer = document.getElementById('movie-quiz-options');
const feedbackElement = document.getElementById('movie-quiz-feedback');
const scoreElement = document.getElementById('movie-quiz-score');
const correctElement = document.getElementById('movie-quiz-correct');
const timeBonusElement = document.getElementById('movie-quiz-time-bonus');
const questionIndexElement = document.getElementById('movie-quiz-question-index');
const restartButton = document.getElementById('movie-quiz-restart');
const playAgainButton = document.getElementById('movie-quiz-play-again');
const endActions = document.getElementById('movie-quiz-end-actions');
const timerElement = document.getElementById('movie-quiz-timer');
const timeLeftElement = document.getElementById('movie-quiz-time-left');
const sideImageElement = document.getElementById('movie-quiz-side-image');

const leaderboardHome = document.getElementById('movie-quiz-leaderboard');

const popup = document.getElementById('movie-quiz-score-popup');
const playerNameInput = document.getElementById('movie-quiz-player-name');
const saveScoreButton = document.getElementById('movie-quiz-save-score');
const cancelScoreButton = document.getElementById('movie-quiz-cancel-score');

let leaderboard = [];
let selectedMovie = null;
let questions = [];
let currentQuestionIndex = 0;
let score = 0;
let correctAnswers = 0;
let timeBonus = 0;
let timeLeft = QUESTION_TIME_LIMIT;
let timerId = null;
let isGameOver = false;

if (homeSection && cardsContainer) {
  initializeQuiz();
}

async function initializeQuiz() {
  renderMovieCards();

  leaderboard = await fetchGameLeaderboard(GAME_KEY);
  renderSimpleLeaderboard(leaderboardHome, leaderboard, { showMovie: true });

  restartButton?.addEventListener('click', goToHome);
  playAgainButton?.addEventListener('click', restartCurrentQuiz);
  saveScoreButton?.addEventListener('click', handleSaveScore);
  cancelScoreButton?.addEventListener('click', closePopup);
}

function quizMovies() {
  let slug = '';
  try {
    slug = new URLSearchParams(window.location.search).get('zanr') || '';
  } catch (e) {
    slug = '';
  }
  const conf = QUIZ_GENRES[slug];
  const list = conf ? MOVIE_DATA.filter((m) => m.genre === conf.genre) : [];
  if (!conf || !list.length) {
    return { movies: MOVIE_DATA, label: '' };
  }
  return { movies: list, label: conf.label };
}

function renderGenreNote(label) {
  if (!label || !cardsContainer) return;
  const note = document.createElement('p');
  note.className = 'movie-quiz-genre-note';
  note.innerHTML = `Kviz <strong>${label}</strong> <a href="${window.location.pathname}">Prikaži sve filmove</a>`;
  cardsContainer.parentNode.insertBefore(note, cardsContainer);
}

function renderMovieCards() {
  const { movies: visibleMovies, label } = quizMovies();
  // v4.3: izbor žanra je sada na stranici (server), pa se napomena više ne ispisuje.
  cardsContainer.innerHTML = visibleMovies.map((movie) => `
    <article class="movie-quiz-card" data-movie-id="${movie.id}">
      ${isNewMovie(movie) ? '<span class="movie-quiz-new" aria-label="Novo u kvizu">NOVO</span>' : ''}
      <img src="${movie.poster}" alt="${movie.title} poster" loading="lazy" decoding="async">
      <h3>${movie.title}</h3>
      <p>${movie.year} • ${movie.genre}</p>
      <button type="button">Pokreni kviz</button>
    </article>
  `).join('');

  cardsContainer.querySelectorAll('.movie-quiz-card button').forEach((button) => {
    button.addEventListener('click', (event) => {
      const card = event.currentTarget.closest('.movie-quiz-card');
      const movieId = card?.dataset.movieId;
      if (!movieId) {
        return;
      }

      const movie = MOVIE_DATA.find((entry) => entry.id === movieId);
      if (movie) {
        startQuiz(movie);
      }
    });
  });
}

function startQuiz(movie) {
  selectedMovie = movie;
  trackGame('game_start', 'filmski_kviz', { quiz_movie: movie.title });
  questions = buildMovieQuestionPool(movie, MOVIE_DATA).slice(0, TOTAL_POOL_PER_MOVIE);
  questions = shuffleArray(questions).slice(0, QUESTIONS_PER_GAME);

  currentQuestionIndex = 0;
  score = 0;
  correctAnswers = 0;
  timeBonus = 0;
  isGameOver = false;

  updateScoreUI();
  questionIndexElement.textContent = '1';
  feedbackElement.textContent = '';
  questionTitle.textContent = movie.title;
  if (endActions) {
    endActions.hidden = true;
  }
  if (sideImageElement) {
    sideImageElement.src = movie.poster;
    sideImageElement.alt = `${movie.title} poster`;
  }

  document.body.classList.add('pz-game-started'); // v4.9 (1): okvir "Kako se igra" se sakriva
  removeGamePanel(gameSection);
  homeSection.hidden = true;
  if (cardsSection) {
    cardsSection.hidden = true;
  }
  gameSection.hidden = false;

  renderQuestion();
}

function buildMovieQuestionPool(movie, allMovies) {
  // v4.9 (6): novi filmovi imaju samo pitanja iz proverljivih podataka (bez zemlje i opisa).
  if (movie.facts) {
    return factQuestions(movie, allMovies);
  }
  const customQuestions = normalizeCustomQuestions(movie.questions || []);
  const generatedQuestions = createQuestionPool(movie, allMovies);
  const mergedQuestions = [...customQuestions, ...generatedQuestions];

  const seen = new Set();
  return mergedQuestions.filter((entry) => {
    if (!entry?.question || seen.has(entry.question)) {
      return false;
    }

    seen.add(entry.question);
    return true;
  });
}

function renderQuestion() {
  if (isGameOver) {
    return;
  }

  const question = questions[currentQuestionIndex];
  if (!question) {
    finishQuiz('completed');
    return;
  }

  feedbackElement.textContent = '';
  questionIndexElement.textContent = String(currentQuestionIndex + 1);
  questionText.textContent = question.question;

  optionsContainer.innerHTML = question.options
    .map((option, index) => `<button type="button" class="movie-quiz-option" data-index="${index}">${option}</button>`)
    .join('');

  optionsContainer.querySelectorAll('.movie-quiz-option').forEach((button) => {
    button.addEventListener('click', () => handleOptionClick(Number(button.dataset.index)));
  });

  startQuestionTimer();
}

function handleOptionClick(index) {
  if (isGameOver) {
    return;
  }

  const question = questions[currentQuestionIndex];
  const optionButtons = optionsContainer.querySelectorAll('.movie-quiz-option');

  clearQuestionTimer();

  optionButtons.forEach((button, buttonIndex) => {
    button.disabled = true;

    if (buttonIndex === question.correctIndex) {
      button.classList.add('is-correct');
    } else if (buttonIndex === index) {
      button.classList.add('is-wrong');
    }
  });

  if (index === question.correctIndex) {
    const earnedTimeBonus = Math.max(0, timeLeft);
    correctAnswers += 1;
    timeBonus += earnedTimeBonus;
    score = correctAnswers + timeBonus;
    updateScoreUI();

    feedbackElement.textContent = `Tacno! +${earnedTimeBonus} bonus sekundi.`;
  } else {
    feedbackElement.textContent = `Netacno. Tacan odgovor je: ${question.options[question.correctIndex]}`;
  }

  setTimeout(() => {
    goToNextQuestion();
  }, 700);
}

function goToNextQuestion() {
  if (isGameOver) {
    return;
  }

  currentQuestionIndex += 1;

  if (currentQuestionIndex >= questions.length) {
    finishQuiz('completed');
    return;
  }

  renderQuestion();
}

function finishQuiz(reason) {
  clearQuestionTimer();
  isGameOver = true;

  if (reason === 'completed') {
    questionText.textContent = `Bravo! Zavrsio si svih ${questions.length} pitanja.`;
    feedbackElement.textContent = `Ukupno: ${score} poena (${correctAnswers} tacnih + ${timeBonus} bonus sekundi).`;
  } else if (reason === 'timeout') {
    questionText.textContent = 'Vreme je isteklo. Game over.';
    feedbackElement.textContent = `Ukupno: ${score} poena (${correctAnswers} tacnih + ${timeBonus} bonus sekundi).`;
    setTimerState('timeout');
  }

  optionsContainer.innerHTML = '';
  if (endActions) {
    endActions.hidden = false;
  }

  // v4.2 (B2, B6): merenje i deljenje rezultata.
  trackGame('game_complete', 'filmski_kviz', { score, quiz_movie: selectedMovie?.title || '', correct_answers: correctAnswers });
  // v4.9 (2): zajednički panel posle igre (ranije samo dugme "Podeli rezultat" u endActions):
  // mountShareButton(endActions, () => ({ game: 'filmski_kviz', text: ... }));
  renderGamePanel(gameSection.querySelector('.movie-quiz-left-panel') || gameSection, {
    heading: reason === 'completed' ? 'Kviz je završen' : 'Vreme je isteklo',
    sub: `Tačnih odgovora ${correctAnswers} od ${questions.length}, bonus ${timeBonus} s.`,
    points: score,
    pointsLabel: 'poena',
    title: 'Igraj još',
    share: () => ({
      game: 'filmski_kviz',
      text: `Filmski kviz "${selectedMovie?.title || ''}" 🎬 ${score} poena (${correctAnswers}/${questions.length} tačnih) na Preporuka za film. Možeš li bolje?`,
    }),
  });

  if (isTopTenScore(score, leaderboard)) {
    openPopup();
  }
}

function goToHome() {
  clearQuestionTimer();
  isGameOver = false;
  closePopup();
  document.body.classList.remove('pz-game-started'); // v4.9 (1): novi početni ekran - okvir se vraća
  homeSection.hidden = false;
  if (cardsSection) {
    cardsSection.hidden = false;
  }
  gameSection.hidden = true;
}

function restartCurrentQuiz() {
  if (!selectedMovie) {
    goToHome();
    return;
  }

  closePopup();
  startQuiz(selectedMovie);
}

function openPopup() {
  if (!popup) {
    return;
  }

  playerNameInput.value = '';
  popup.hidden = false;
}

function closePopup() {
  if (!popup) {
    return;
  }

  popup.hidden = true;
}

async function handleSaveScore() {
  const playerName = (playerNameInput.value || '').trim();

  if (playerName.length < 2) {
    feedbackElement.textContent = 'Ime mora imati bar 2 karaktera.';
    return;
  }

  const response = await saveGameScore(GAME_KEY, playerName, score, {
    movieTitle: selectedMovie?.title || '',
  });

  if (!response.success) {
    feedbackElement.textContent = response.data?.message || 'Neuspesno cuvanje rezultata.';
    closePopup();
    return;
  }

  leaderboard = response.data.leaderboard || [];
  renderSimpleLeaderboard(leaderboardHome, leaderboard, { showMovie: true });
  feedbackElement.textContent = 'Rezultat je sacuvan!';
  closePopup();
}

function updateScoreUI() {
  scoreElement.textContent = String(score);
  if (correctElement) {
    correctElement.textContent = String(correctAnswers);
  }
  if (timeBonusElement) {
    timeBonusElement.textContent = String(timeBonus);
  }
}

function startQuestionTimer() {
  clearQuestionTimer();
  timeLeft = QUESTION_TIME_LIMIT;
  renderTimeLeft();

  timerId = window.setInterval(() => {
    timeLeft -= 1;

    if (timeLeft <= 0) {
      timeLeft = 0;
      renderTimeLeft();
      clearQuestionTimer();
      handleTimeout();
      return;
    }

    renderTimeLeft();
  }, 1000);
}

function handleTimeout() {
  if (isGameOver) {
    return;
  }

  const optionButtons = optionsContainer.querySelectorAll('.movie-quiz-option');
  optionButtons.forEach((button) => {
    button.disabled = true;
  });

  feedbackElement.textContent = 'Vreme je isteklo!';
  finishQuiz('timeout');
}

function clearQuestionTimer() {
  if (!timerId) {
    return;
  }

  window.clearInterval(timerId);
  timerId = null;
}

function renderTimeLeft() {
  if (!timeLeftElement) {
    return;
  }

  timeLeftElement.textContent = String(timeLeft);

  if (timeLeft <= 5) {
    setTimerState('warning');
  } else {
    setTimerState('normal');
  }
}

function setTimerState(state) {
  if (!timerElement || !timeLeftElement) {
    return;
  }

  timerElement.classList.remove('is-warning', 'is-timeout');
  if (state === 'warning') {
    timerElement.classList.add('is-warning');
  }
  if (state === 'timeout') {
    timerElement.classList.add('is-timeout');
    timeLeftElement.textContent = 'X';
  }
}

function createQuestionPool(movie, allMovies) {
  const others = allMovies.filter((entry) => entry.id !== movie.id);
  const countries = uniqueValues(allMovies.map((entry) => entry.country));
  const directors = uniqueValues(allMovies.map((entry) => entry.director));
  const genres = uniqueValues(allMovies.map((entry) => entry.genre));
  const leads = uniqueValues(allMovies.map((entry) => entry.lead));

  const decade = `${Math.floor(movie.year / 10) * 10}-e`;

  const templates = [
    buildQuestion(`Koje godine je izasao film "${movie.title}"?`, String(movie.year), allMovies.map((entry) => String(entry.year))),
    buildQuestion(`Ko je reziser filma "${movie.title}"?`, movie.director, directors),
    buildQuestion(`Koji zanr najbolje opisuje "${movie.title}"?`, movie.genre, genres),
    buildQuestion(`U kojoj zemlji je dominantno produciran film "${movie.title}"?`, movie.country, countries),
    buildQuestion(`Ko je jedno od zastitnih glumackih imena filma "${movie.title}"?`, movie.lead, leads),
    buildQuestion(`Film "${movie.title}" je premijerno prikazan koje decenije?`, decade, ['1970-e', '1980-e', '1990-e', '2000-e', '2010-e', '2020-e']),
    buildQuestion(`Koja tvrdnja je tacna za "${movie.title}"?`, `Film je iz godine ${movie.year}.`, [
      `Film je iz godine ${movie.year - 6}.`,
      `Film je iz godine ${movie.year + 5}.`,
      'Film je TV serija.',
    ]),
    buildQuestion(`Koji je tacan naslov filma?`, movie.title, others.map((entry) => entry.title)),
    buildQuestion(`Koji opis najvise odgovara filmu "${movie.title}"?`, movie.quote, others.map((entry) => entry.quote)),
    buildQuestion(`Sta vazi za film "${movie.title}"?`, `Zanr filma je ${movie.genre}.`, [
      `Zanr filma je ${pickDifferent(genres, movie.genre)}.`,
      `Zanr filma je ${pickDifferent(genres, movie.genre)}.`,
      `Film je snimljen pre 1960.`,
    ]),
    buildQuestion(`Reziser "${movie.title}" je povezan i sa kojim od sledecih filmova iz liste?`,
      pickMovieByDirector(allMovies, movie.director, movie.id)?.title || movie.title,
      others.map((entry) => entry.title)
    ),
    buildQuestion(`Izaberi tacnu kombinaciju za "${movie.title}".`, `${movie.year} / ${movie.genre}`, [
      `${movie.year - 3} / ${movie.genre}`,
      `${movie.year} / ${pickDifferent(genres, movie.genre)}`,
      `${movie.year + 2} / ${pickDifferent(genres, movie.genre)}`,
    ]),
    buildQuestion(`Koji glumac je najvise vezan za "${movie.title}" u ovoj listi?`, movie.lead, leads),
    buildQuestion(`Za "${movie.title}" tacno je:`, `Reziser je ${movie.director}.`, [
      `Reziser je ${pickDifferent(directors, movie.director)}.`,
      `Reziser je ${pickDifferent(directors, movie.director)}.`,
      'Reziser nije poznat.',
    ]),
    buildQuestion(`U kom periodu je nastao film "${movie.title}"?`, `${Math.floor(movie.year / 10) * 10}-e`, ['1970-e', '1980-e', '1990-e', '2000-e', '2010-e', '2020-e']),
    buildQuestion(`Koji od navoda je netacan za "${movie.title}"?`, `Film nije iz ${movie.year + 1}.`, [
      `Film je iz ${movie.year}.`,
      `Jedan od glavnih zanrova je ${movie.genre}.`,
      `Film je povezan sa zemljom ${movie.country}.`,
    ]),
    buildQuestion(`Koja od sledecih drzava NIJE zemlja porekla filma "${movie.title}"?`, pickDifferent(countries, movie.country), [movie.country, movie.country, movie.country]),
    buildQuestion(`Koji je tacan par za "${movie.title}"?`, `${movie.director} / ${movie.lead}`, [
      `${pickDifferent(directors, movie.director)} / ${movie.lead}`,
      `${movie.director} / ${pickDifferent(leads, movie.lead)}`,
      `${pickDifferent(directors, movie.director)} / ${pickDifferent(leads, movie.lead)}`,
    ]),
    buildQuestion(`Film "${movie.title}" pripada kom zanru?`, movie.genre, genres),
    buildQuestion(`Koji naslov iz liste je iz iste godine kao "${movie.title}"?`,
      pickMovieByYear(allMovies, movie.year, movie.id)?.title || movie.title,
      others.map((entry) => entry.title)
    ),
    buildQuestion(`Koji navod je tacan o naslovu "${movie.title}"?`, 'To je dugometrazni film.', [
      'To je muzicki album.',
      'To je mini serija od 2 epizode.',
      'To je knjiga bez ekranizacije.',
    ]),
    buildQuestion(`Ako trazis film "${movie.title}", koji podatak sigurno pomaze?`, `Godina ${movie.year}`, [
      `Godina ${movie.year - 8}`,
      `Godina ${movie.year + 9}`,
      'Godina 1955',
    ]),
    buildQuestion(`Koja rec najbolje opisuje ton filma "${movie.title}"?`, movie.genre, ['Romansa', 'Vestern', 'Biografski', 'Animacija', 'Horor']),
    buildQuestion(`Ko je povezan sa filmom "${movie.title}"?`, movie.director, directors),
    buildQuestion(`Koja kombinacija je tacna za film "${movie.title}"?`, `${movie.country} / ${movie.year}`, [
      `${pickDifferent(countries, movie.country)} / ${movie.year}`,
      `${movie.country} / ${movie.year + 7}`,
      `${pickDifferent(countries, movie.country)} / ${movie.year - 4}`,
    ]),
    buildQuestion(`Koja recenica je tacna?`, `"${movie.title}" je film iz ${movie.year}.`, [
      `"${movie.title}" je film iz ${movie.year + 12}.`,
      `"${movie.title}" je animirani kratki metar iz 1930.`,
      `"${movie.title}" nije film vec serija.`,
    ]),
    buildQuestion(`Izaberi ispravan odgovor za "${movie.title}".`, movie.lead, leads),
    buildQuestion(`Kako glasi tacan naslov?`, movie.title, others.map((entry) => `${entry.title} 2`)),
    buildQuestion(`Koji je tacan podatak o filmu "${movie.title}"?`, `Reziser: ${movie.director}`, [
      `Reziser: ${pickDifferent(directors, movie.director)}`,
      `Reziser: ${pickDifferent(directors, movie.director)}`,
      'Reziser: Nepoznat',
    ]),
    buildQuestion(`Za film "${movie.title}" tacno je sledece:`, `Glavni zanr je ${movie.genre}.`, [
      `Glavni zanr je ${pickDifferent(genres, movie.genre)}.`,
      `Glavni zanr je ${pickDifferent(genres, movie.genre)}.`,
      'Glavni zanr je Sport.',
    ]),
  ];

  return templates.slice(0, TOTAL_POOL_PER_MOVIE);
}

function buildQuestion(question, correctAnswer, distractorPool) {
  const distractors = pickUnique(distractorPool.filter((value) => value !== correctAnswer), 3);
  const options = shuffleArray([correctAnswer, ...distractors]);
  const correctIndex = options.indexOf(correctAnswer);

  return {
    question,
    options,
    correctIndex,
  };
}

function normalizeCustomQuestions(questions) {
  return questions
    .map((entry) => {
      const question = (entry?.question || '').trim();
      const correctAnswer = (entry?.correctAnswer || '').trim();
      const rawOptions = Array.isArray(entry?.options) ? entry.options : [];
      const filteredOptions = rawOptions
        .map((option) => String(option).trim())
        .filter(Boolean)
        .filter((option, index, array) => array.indexOf(option) === index);

      if (!question || !correctAnswer) {
        return null;
      }

      const options = shuffleArray([
        correctAnswer,
        ...filteredOptions.filter((option) => option !== correctAnswer),
      ]).slice(0, 4);

      while (options.length < 4) {
        options.push('N/A');
      }

      const correctIndex = options.indexOf(correctAnswer);
      if (correctIndex === -1) {
        return null;
      }

      return {
        question,
        options,
        correctIndex,
      };
    })
    .filter(Boolean);
}

function pickUnique(array, count) {
  const copy = [...array];
  const result = [];

  while (copy.length && result.length < count) {
    const index = Math.floor(Math.random() * copy.length);
    result.push(copy.splice(index, 1)[0]);
  }

  while (result.length < count) {
    result.push('N/A');
  }

  return result;
}

function pickDifferent(array, currentValue) {
  const filtered = array.filter((entry) => entry !== currentValue);
  return filtered[Math.floor(Math.random() * filtered.length)] || currentValue;
}

function pickMovieByDirector(allMovies, director, excludeId) {
  return allMovies.find((entry) => entry.director === director && entry.id !== excludeId);
}

function pickMovieByYear(allMovies, year, excludeId) {
  return allMovies.find((entry) => entry.year === year && entry.id !== excludeId);
}

function uniqueValues(array) {
  return [...new Set(array)];
}

function shuffleArray(array) {
  const copy = [...array];

  for (let index = copy.length - 1; index > 0; index -= 1) {
    const randomIndex = Math.floor(Math.random() * (index + 1));
    [copy[index], copy[randomIndex]] = [copy[randomIndex], copy[index]];
  }

  return copy;
}

/**
 * v4.9 (6): pitanja iz podataka iz naše baze (TMDb) za nove filmove - godina, režiser, glumci, originalni naslov,
 * trajanje, žanr sa sajta, budžet. Pogrešni odgovori su vrednosti drugih filmova iz kviza (ili ± godine/minuti).
 */
function factQuestions(movie, allMovies) {
  const f = movie.facts;
  const others = allMovies.filter((m) => m.id !== movie.id);
  const otherCast = uniqueValues(others.flatMap((m) => (m.facts ? m.facts.cast : [m.lead])).filter((n) => n && !f.cast.includes(n)));
  const directors = uniqueValues(others.map((m) => m.director).filter((d) => d && d !== movie.director));
  const originals = uniqueValues(others.map((m) => m.facts?.original).filter((o) => o && o !== f.original));
  const genres = uniqueValues(['Horor', 'Drama', 'Komedija', 'Akcija', 'Triler', 'Crtani', 'Porodični', 'Misterija', 'Naučna fantastika']);
  const y = movie.year;
  const mil = (b) => (b < 10000000 ? `${(b / 1000000).toFixed(1).replace('.', ',')} miliona dolara` : `${Math.round(b / 1000000)} miliona dolara`);
  const list = [
    buildQuestion(`Ko je režirao film "${movie.title}"?`, movie.director, directors),
    buildQuestion(`Koje godine je izašao film "${movie.title}"?`, String(y), [String(y - 2), String(y - 1), String(y + 1), String(y + 3)]),
    buildQuestion(`Koji od ovih glumaca igra u filmu "${movie.title}"?`, f.cast[0], otherCast),
    buildQuestion(`Ko od ovih glumaca takođe igra u filmu "${movie.title}"?`, f.cast[1], otherCast),
    buildQuestion(`Koji od ovih glumaca NE igra u filmu "${movie.title}"?`, otherCast[0] || 'Tom Hanks', f.cast.slice(0, 3)),
    buildQuestion(`Kako glasi originalni naslov filma "${movie.title}"?`, f.original, originals),
    buildQuestion(`Koliko traje film "${movie.title}"?`, `${f.runtime} minuta`, [`${f.runtime - 21} minuta`, `${f.runtime + 17} minuta`, `${f.runtime + 34} minuta`]),
    buildQuestion(`U kom žanru je film "${movie.title}" na našem sajtu?`, movie.genre, genres),
    buildQuestion(`Koji par glumaca igra u filmu "${movie.title}"?`, `${f.cast[0]} i ${f.cast[2] || f.cast[1]}`, [
      `${f.cast[0]} i ${otherCast[1] || otherCast[0]}`,
      `${otherCast[2] || otherCast[0]} i ${f.cast[1]}`,
      `${otherCast[3] || otherCast[1]} i ${otherCast[4] || otherCast[2]}`,
    ]),
    buildQuestion(`Koje decenije je izašao film "${movie.title}"?`, `${Math.floor(y / 10) * 10}-e`, ['1970-e', '1980-e', '1990-e', '2000-e', '2010-e', '2020-e']),
    buildQuestion(`Ko režira film "${movie.title}" u kom igra ${f.cast[0]}?`, movie.director, directors),
  ];
  if (f.budget > 0) {
    list.push(buildQuestion(`Koliki je bio budžet filma "${movie.title}"?`, mil(f.budget), [mil(f.budget * 0.5), mil(f.budget * 2), mil(f.budget * 3.5)]));
  }
  return list;
}
