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

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initCategorySortFilter);
} else {
  initCategorySortFilter();
}