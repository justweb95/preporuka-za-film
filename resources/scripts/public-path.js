/* global __webpack_public_path__:writable */
// Dinamički JS chunk-ovi (stranice, igre) se učitavaju sa putanje teme koju šalje WordPress
// (pzfilm_globals.theme_uri), a ne sa fiksne /wp-content/... putanje iz bud.config.js.
// Na live-u je rezultat isti; lokalno (sajt u /preporuka-za-film/) chunk-ovi više ne daju 404.
if (typeof window !== 'undefined' && window.pzfilm_globals && window.pzfilm_globals.theme_uri) {
  // eslint-disable-next-line no-undef, camelcase
  __webpack_public_path__ = `${window.pzfilm_globals.theme_uri.replace(/\/$/, '')}/public/`;
}
