window.handleCategoryDropdown = handleCategoryDropdown;
window.handleCategorySortDropdown = handleCategorySortDropdown;
window.handleCategorySort = handleCategorySort;

const allowedSortValues = ['imdb-rating-desc', 'year-desc', 'year-asc'];

export function handleCategoryDropdown() {
  const categoryDropdownList = document.querySelector('.category-drop-down-list');
  const categorySVG = document.querySelector('.category-drop-down-holder svg');

  if (window.innerWidth > 550) return;

  if (!categoryDropdownList.style.display || categoryDropdownList.style.display === 'none') {
    categoryDropdownList.style.display = 'flex';
    categorySVG.style.transform = 'rotate(180deg)';
  } else {
    categoryDropdownList.style.display = 'none';
    categorySVG.style.transform = 'rotate(0deg)';
  }
}

// v4.2 (A): sortiranje i paginacija su OBIČNO učitavanje cele stranice (isti URL kao ranije:
// trenutna putanja + ?sort=...). Ranije se lista menjala preko fetch + pushState, pa se reklame
// na novoj strani nikad nisu pokretale. AdSense: osvežavanje samo na zahtev korisnika = novo učitavanje.
export function handleCategorySort() {
  const sortValue = arguments[0];
  if (!allowedSortValues.includes(sortValue)) return;

  const url = new URL(window.location.href);
  url.searchParams.set('sort', sortValue);

  updateSortUi(sortValue);
  setCategoryLoadingState(true);
  window.location.assign(url.toString());
}

export function handleCategorySortDropdown() {
  const sortDropdown = document.querySelector('.sort-drop-down');
  if (!sortDropdown) return;

  const holder = sortDropdown.querySelector('.sort-drop-down-holder');
  const isOpen = sortDropdown.classList.toggle('is-open');
  if (holder) {
    holder.setAttribute('aria-expanded', String(isOpen));
  }
}

function initCategorySortFilter() {
  const sortDropdown = document.querySelector('.sort-drop-down');
  if (!sortDropdown) return;

  const optionButtons = sortDropdown.querySelectorAll('.sort-option-btn');
  const holder = sortDropdown.querySelector('.sort-drop-down-holder');

  optionButtons.forEach((button) => {
    button.addEventListener('click', () => {
      const sortValue = button.dataset.sortValue;
      handleCategorySort(sortValue);
    });
  });

  document.addEventListener('click', (event) => {
    if (!sortDropdown.contains(event.target)) {
      sortDropdown.classList.remove('is-open');
      if (holder) {
        holder.setAttribute('aria-expanded', 'false');
      }
    }
  });

}

function setCategoryLoadingState(isLoading) {
  const categoryList = document.querySelector('.category-list');
  if (!categoryList) return;

  categoryList.classList.toggle('is-loading', isLoading);
}

function updateSortUi(sortValue) {
  const sortDropdown = document.querySelector('.sort-drop-down');
  if (!sortDropdown) return;

  const currentLabel = sortDropdown.querySelector('.js-sort-current');
  const currentOption = sortDropdown.querySelector(`.sort-option-btn[data-sort-value="${sortValue}"]`);

  if (currentLabel && currentOption) {
    currentLabel.textContent = currentOption.textContent.trim();
    currentLabel.dataset.currentSort = sortValue;
  }

  sortDropdown.querySelectorAll('.sort-drop-down-item').forEach((item) => {
    const optionBtn = item.querySelector('.sort-option-btn');
    item.classList.toggle('is-active', optionBtn && optionBtn.dataset.sortValue === sortValue);
  });

  sortDropdown.classList.remove('is-open');
  const holder = sortDropdown.querySelector('.sort-drop-down-holder');
  if (holder) {
    holder.setAttribute('aria-expanded', 'false');
  }
}

// Bez popstate/fetch zamene liste: nazad/napred u browseru je obična navigacija.
// Povratak iz bfcache-a: skini stanje "učitava se" koje je ostalo od klika na sortiranje.
window.addEventListener('pageshow', () => setCategoryLoadingState(false));

// v4.5: karusel "Naši blogovi o …" - strelice pomeraju za širinu jedne kartice (prevlačenje radi samo po sebi).
function initBlogCarousel() {
  document.querySelectorAll('[data-pz-carousel].is-carousel').forEach((root) => {
    const track = root.querySelector('[data-pz-carousel-track]');
    const prev = root.querySelector('[data-pz-carousel-prev]');
    const next = root.querySelector('[data-pz-carousel-next]');
    if (!track || !prev || !next) return;
    const step = () => (track.querySelector('.blog_post_item')?.getBoundingClientRect().width || track.clientWidth) + 36;
    const sync = () => {
      prev.disabled = track.scrollLeft <= 4;
      next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
    };
    prev.addEventListener('click', () => track.scrollBy({ left: -step() }));
    next.addEventListener('click', () => track.scrollBy({ left: step() }));
    track.addEventListener('scroll', sync, { passive: true });
    sync();
  });
}
initBlogCarousel();

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initCategorySortFilter);
} else {
  initCategorySortFilter();
}

/* ==================== STARI KOD (AJAX paginacija/sortiranje) – ISKLJUČEN ====================
// v4.2: isključeno zbog AdSense reklama (14.11.2026) - na novoj strani se reklamna mesta nisu
// pokretala jer stranica nije učitavana iznova. Za vraćanje: odkomentarisati blokove ispod, vratiti
// poziv loadCategoryList(...) u handleCategorySort() i obrisati window.location.assign(...).
*/

// --- stara handleCategorySort():
// export function handleCategorySort() {
//   const sortValue = arguments[0];
//   if (!allowedSortValues.includes(sortValue)) return;
//
//   const url = new URL(window.location.href);
//   url.searchParams.set('sort', sortValue);
//
//   updateSortUi(sortValue);
//   loadCategoryList(url.toString(), true);
// }

// --- stari listener za klik na paginaciju (bio je u initCategorySortFilter):
//   document.addEventListener('click', (event) => {
//     const paginationLink = event.target.closest('.category-list .pagination a');
//     if (!paginationLink) return;
//
//     event.preventDefault();
//     loadCategoryList(paginationLink.href, true, true);
//   });

// --- stara loadCategoryList() + popstate:
// async function loadCategoryList(url, pushHistory = false, scrollToTop = false) {
//   const currentList = document.querySelector('.category-list');
//   if (!currentList) {
//     window.location.href = url;
//     return;
//   }
//
//   try {
//     setCategoryLoadingState(true);
//
//     const response = await fetch(url, {
//       credentials: 'same-origin',
//       headers: {
//         'X-Requested-With': 'XMLHttpRequest',
//       },
//     });
//
//     if (!response.ok) {
//       throw new Error('Failed to load category list');
//     }
//
//     const html = await response.text();
//     const parser = new DOMParser();
//     const doc = parser.parseFromString(html, 'text/html');
//     const nextList = doc.querySelector('.category-list');
//
//     if (!nextList) {
//       throw new Error('Category list not found in response');
//     }
//
//     currentList.replaceWith(nextList);
//
//     if (pushHistory) {
//       window.history.pushState({}, '', url);
//     }
//
//     if (scrollToTop) {
//       window.scrollTo({
//         top: 0,
//         left: 0,
//         behavior: 'auto',
//       });
//     }
//   } catch (error) {
//     console.error('Category list update failed:', error);
//     window.location.href = url;
//   } finally {
//     setCategoryLoadingState(false);
//   }
// }
//
// window.addEventListener('popstate', () => {
//   loadCategoryList(window.location.href, false);
// });
// ==================== KRAJ STAROG KODA ====================
