import { initPzEnhance } from '@scripts/partials/pz-enhance.js';

const FILMOGRAPHY_LOADING_TEXT = 'Ucitavanje filmografije....';

function renderMovieCard(container, movie) {
  const hasLink = Boolean(movie?.permalink);
  const el = document.createElement(hasLink ? 'a' : 'div');
  el.className = hasLink
    ? 'pz-person-movie-card'
    : 'pz-person-movie-card pz-person-movie-card--disabled';

  if (hasLink) {
    el.href = movie.permalink;
  } else {
    el.setAttribute('aria-disabled', 'true');
  }

  const posterWrap = document.createElement('div');
  posterWrap.className = 'pz-person-movie-poster';
  posterWrap.setAttribute('aria-hidden', 'true');

  if (movie?.poster_url) {
    const img = document.createElement('img');
    img.src = movie.poster_url;
    img.alt = movie?.title || '';
    img.loading = 'lazy';
    img.decoding = 'async';
    img.width = 300;
    img.height = 450;
    posterWrap.appendChild(img);
  }

  const body = document.createElement('div');
  body.className = 'pz-person-movie-body';

  const title = document.createElement('h3');
  title.className = 'pz-person-movie-title';
  title.textContent = movie?.title || '';

  const meta = document.createElement('div');
  meta.className = 'pz-person-movie-meta';

  if (movie?.year) {
    meta.textContent = String(movie.year);
  } else {
    const muted = document.createElement('span');
    muted.className = 'pz-person-movie-meta-muted';
    muted.textContent = 'Bez godine';
    meta.appendChild(muted);
  }

  body.appendChild(title);
  body.appendChild(meta);

  if (movie?.role) {
    const role = document.createElement('div');
    role.className = 'pz-person-movie-role';
    role.textContent = movie.role;
    body.appendChild(role);
  }

  el.appendChild(posterWrap);
  el.appendChild(body);

  container.appendChild(el);
}

async function fetchFilmography(personId) {
  const formData = new FormData();
  formData.append('action', 'pzfilm_person_filmography');
  formData.append('person_id', String(personId));
  formData.append('nonce', pzfilm_globals?.nonce || '');

  const res = await fetch(pzfilm_globals.ajaxurl, {
    method: 'POST',
    credentials: 'include',
    body: formData,
  });

  const data = await res.json();
  if (!data?.success || !data?.data) {
    return null;
  }

  return data.data;
}

function initLazyFilmography() {
  const section = document.querySelector('[data-person-filmography-section]');
  const grid = document.querySelector('[data-person-filmography]');
  if (!section || !grid) return;

  const personId = section.dataset.personId;
  if (!personId || typeof pzfilm_globals === 'undefined') return;
  // B3: filmografija je već renderovana na serveru - AJAX samo kao rezerva kad keša još nema.
  if (section.dataset.serverRendered) return;

  let started = false;

  const start = async () => {
    if (started) return;
    started = true;

    grid.innerHTML = '';
    const loader = document.createElement('p');
    loader.className = 'pz-person-bio';
    loader.textContent = FILMOGRAPHY_LOADING_TEXT;
    grid.appendChild(loader);

    try {
      const payload = await fetchFilmography(personId);
      grid.innerHTML = '';

      const movies = payload?.movies;
      if (!Array.isArray(movies) || movies.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'pz-person-bio';
        empty.textContent = 'Nema dostupnih informacija.';
        grid.appendChild(empty);
        return;
      }

      movies.forEach((m) => renderMovieCard(grid, m));
    } catch (e) {
      grid.innerHTML = '';
      const err = document.createElement('p');
      err.className = 'pz-person-bio';
      err.textContent = 'Filmografija trenutno nije dostupna.';
      grid.appendChild(err);
    }
  };

  if (!('IntersectionObserver' in window)) {
    start();
    return;
  }

  const io = new IntersectionObserver(
    (entries) => {
      if (entries.some((e) => e.isIntersecting)) {
        io.disconnect();
        start();
      }
    },
    { root: null, rootMargin: '200px 0px', threshold: 0.01 }
  );

  io.observe(section);
}

// B3: "Koji glumac ti je draži?" - isti obrazac i ista tabela glasova kao glasanje za filmove.
const VOTER_TOKEN_KEY = 'pzfilm_voter_token';
function voterToken() {
  try {
    let t = localStorage.getItem(VOTER_TOKEN_KEY);
    if (!t) {
      t = (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : `${Date.now()}-${Math.random().toString(36).slice(2)}`;
      localStorage.setItem(VOTER_TOKEN_KEY, t);
    }
    return t;
  } catch (e) {
    return '';
  }
}

function initPersonVersus() {
  const section = document.querySelector('[data-person-versus]');
  if (!section || typeof pzfilm_globals === 'undefined') return;
  const a = Number(section.dataset.a);
  const b = Number(section.dataset.b);
  const cards = Array.from(section.querySelectorAll('.sm-versus-card-inner'));
  let voted = false;

  const render = (stats) => {
    cards.forEach((inner) => {
      const id = Number(inner.dataset.voteId);
      const pct = stats.movie_a_id === id ? stats.movie_a_percent : stats.movie_b_percent;
      inner.classList.add('sm-versus-card-inner--voted');
      inner.classList.toggle('sm-versus-card-inner--winner', id === stats.winner_id);
      inner.querySelector('[data-versus-percent]').hidden = false;
      inner.querySelector('[data-versus-percent-bar]').style.width = `${pct}%`;
      inner.querySelector('[data-versus-percent-text]').textContent = `${pct}%`;
      inner.querySelector('[data-versus-choose-btn]')?.remove();
      // v4.12 (4): oznaka "Tvoj izbor" (winner_id je glas ovog posetioca), druga kartica prigušena.
      const mine = inner.querySelector('[data-pzv-mine]');
      if (mine) mine.hidden = id !== stats.winner_id;
      inner.closest('.pzv-card')?.classList.toggle('is-other', id !== stats.winner_id);
      // v4.12.1: izabrana kartica (zelena ivica i sjaj), druga prigušena (.pz-duel--voted .pz-actor).
      inner.closest('.pz-actor')?.classList.toggle('is-chosen', id === stats.winner_id);
    });
    // v4.12 (4): "Glasalo je N posetilaca" - samo broj koji vraća server (total).
    const totalEl = section.querySelector('[data-pzv-total]');
    const n = Number(stats.total) || 0;
    if (totalEl && n > 0) {
      const m10 = n % 10;
      const m100 = n % 100;
      let text = `Glasalo je ${n} posetilaca`;
      if (m10 === 1 && m100 !== 11) text = `Glasao je ${n} posetilac`;
      else if (m10 >= 2 && m10 <= 4 && (m100 < 12 || m100 > 14)) text = `Glasala su ${n} posetioca`;
      // v4.12.1: red ispod kartica je "Glasalo je N posetilaca." + link ka filmografiji (data-pzv-foot).
      const foot = section.querySelector('[data-pzv-foot]');
      totalEl.textContent = foot ? `${text}.` : text;
      if (foot) foot.hidden = false;
      else totalEl.hidden = false;
    }
    section.classList.add('is-voted', 'pz-duel--voted');
  };

  cards.forEach((inner) => {
    inner.addEventListener('click', async (event) => {
      if (voted) return; // posle glasanja kartica je običan link ka glumcu
      event.preventDefault();
      voted = true;
      const body = new FormData();
      body.append('action', 'pzfilm_person_versus_vote');
      body.append('a', String(a));
      body.append('b', String(b));
      body.append('winner', inner.dataset.voteId);
      body.append('voter_token', voterToken());
      body.append('nonce', pzfilm_globals.nonce);
      try {
        const res = await fetch(pzfilm_globals.ajaxurl, { method: 'POST', credentials: 'include', body });
        const data = await res.json();
        if (data?.success) render(data.data);
      } catch (e) {
        voted = false;
      }
    });
  });
}

// Cik-cak levo/desno samo za vidljive redove (posle filtera i "prikaži još").
function restripeTimeline(list) {
  let n = 0;
  list.querySelectorAll('.pzp-tl-row').forEach((row) => {
    if (row.offsetParent === null) return;
    row.classList.toggle('is-left', n % 2 === 0);
    row.classList.toggle('is-right', n % 2 === 1);
    n += 1;
  });
}

// Filmografija: "Svi" / "Na našem sajtu".
function initFilmographyFilter() {
  const list = document.querySelector('[data-pzp-timeline]');
  const buttons = Array.from(document.querySelectorAll('[data-pzp-filter]'));
  if (!list || !buttons.length) return;
  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const site = btn.dataset.pzpFilter === 'site';
      list.classList.toggle('is-filter-site', site);
      restripeTimeline(list);
      buttons.forEach((b) => {
        const on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
    });
  });
}

// Navigacija kroz stranicu: označava sekciju koja je trenutno na ekranu.
function initSectionNav() {
  const links = Array.from(document.querySelectorAll('[data-pzp-nav-link]'));
  if (!links.length || !('IntersectionObserver' in window)) return;
  const byId = new Map(links.map((a) => [a.getAttribute('href').slice(1), a]));
  const visible = new Set();
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => (e.isIntersecting ? visible.add(e.target.id) : visible.delete(e.target.id)));
    const current = links.map((a) => a.getAttribute('href').slice(1)).find((id) => visible.has(id));
    links.forEach((a) => a.classList.toggle('is-active', a === byId.get(current)));
  }, { rootMargin: '-90px 0px -55% 0px' });
  byId.forEach((_, id) => {
    const el = document.getElementById(id);
    if (el) io.observe(el);
  });
}

initLazyFilmography();
initPersonVersus();
initFilmographyFilter();
document.querySelector('[data-show-more]')?.addEventListener('click', () => {
  const list = document.querySelector('[data-pzp-timeline]');
  if (list) restripeTimeline(list);
});
initSectionNav();
initPzEnhance();
