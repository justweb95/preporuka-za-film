// Tačka 0 (bezbednost): browser više NE zove api.themoviedb.org i ne zna TMDB token.
// Svi podaci idu preko servera (AJAX `pzfilm_tmdb_movie`, keširano), a `save_movie` prima samo TMDB ID.

function ajaxConfig() {
  if (typeof pzfilm_globals !== 'undefined') {
    return { url: pzfilm_globals.ajaxurl, nonce: pzfilm_globals.nonce };
  }
  if (typeof movieAjax !== 'undefined') {
    return { url: movieAjax.ajax_url, nonce: movieAjax.nonce };
  }
  return { url: '/wp-admin/admin-ajax.php', nonce: '' };
}

async function postAjax(params) {
  const { url, nonce } = ajaxConfig();
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ nonce, ...params }),
  });
  return res.json();
}

async function tmdbCallHandler(movieParams, is_single = false) {
  // If `is_single` is true, movieParams is a single movie object
  // If false, movieParams is an array of multiple movie objects

  let movieToUse;

  if (is_single) {
    movieToUse = movieParams; // movieParams is already a single object
  } else {
    // Randomly pick one movie from the array
    const randomIndex = Math.floor(Math.random() * movieParams.length);
    movieToUse = movieParams[randomIndex];
  }

  try {
    const json = await postAjax({
      action: 'pzfilm_tmdb_movie',
      title: movieToUse.movie_title || '',
      year: movieToUse.movie_year || '',
    });

    if (!json || !json.success || !json.data || !json.data.id) {
      throw new Error('Movie not found on TMDB');
    }

    const single_movie_result = json.data;

    const response = await createMoviePost(single_movie_result.id);
    single_movie_result.url = response?.data?.post_url || '#';

    return single_movie_result;

  } catch (err) {
    console.error('tmdbCallHandler error:', err);
    return {
      title: movieToUse.movie_title || 'Naslov nedostupan',
      overview: 'Opis filma trenutno nije dostupan',
      url: '#',
      video_trailer: null,
      movie_watch_on: { buy: [] },
      genres: 'Nepoznato',
      single_movie_cast: [],
      single_movie_director: [],
      single_movie_writer: []
    };
  }
}


// Map all movies in the array
async function tmdbAllMoviesHandler(movieParams) {
  try {
    // Map all movies to promises
    const promises = movieParams.map((movie) => tmdbCallHandler(movie, true));

    // Wait for all TMDB calls to finish
    const movieResponse = await Promise.all(promises);

    return movieResponse;

  } catch (error) {
    // console.log('Error fetching all movies:', error);
    return movieParams.map(movie => ({
      id: 0,
      title: movie.movie_title || 'Naslov nedostupan',
      overview: 'Opis filma trenutno nije dostupan',
      url: '#',
      video_trailer: null,
      movie_watch_on: { buy: [] },
      genres: 'Nepoznato',
      single_movie_cast: [],
      single_movie_director: [],
      single_movie_writer: []
    }));
  }
}

async function tmdbSingleMovieHandler(movie_id) {
  const json = await postAjax({ action: 'pzfilm_tmdb_movie', tmdb_id: movie_id });
  return json && json.success ? json.data : null;
}

async function movieTrailer(movie_id) {
  const data = await tmdbSingleMovieHandler(movie_id);
  return { results: data && data.video_trailer ? [data.video_trailer] : [] };
}

async function movieWatchOn(movie_id) {
  const data = await tmdbSingleMovieHandler(movie_id);
  return { results: data ? { US: data.movie_watch_on } : {} };
}

function formatDate(date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}


const createMoviePost = async (tmdb_id) => {
  try {
    const data = await postAjax({ action: 'save_movie', tmdb_id });
    return data && data.success ? data : undefined;
  } catch (error) {
    return undefined;
  }
};

export { tmdbCallHandler, tmdbAllMoviesHandler, tmdbSingleMovieHandler, movieWatchOn, movieTrailer }