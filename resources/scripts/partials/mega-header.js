const megaDropdowns = document.querySelectorAll('.main-nav-desktop .has-mega-dropdown .mega-drop-down');

const animatePreviewSwap = (imageElement, nextSrc) => {
  if (!imageElement || !nextSrc || imageElement.getAttribute('src') === nextSrc) {
    return;
  }

  imageElement.classList.remove('mega-fade-in');
  imageElement.classList.add('mega-fade-out');

  window.setTimeout(() => {
    imageElement.setAttribute('src', nextSrc);
    imageElement.classList.remove('mega-fade-out');
    imageElement.classList.add('mega-fade-in');
  }, 80);
};

const setActivePreview = (dropdown, itemLink) => {
  const previewImage = dropdown.querySelector('.mega-preview-image');
  const previewTitle = dropdown.querySelector('.mega-preview-title');
  const previewSubtitle = dropdown.querySelector('.mega-preview-subtitle');

  if (!previewImage || !previewTitle || !previewSubtitle) return;

  const nextImage = itemLink?.dataset.previewImage || dropdown.dataset.defaultImage || '';
  const nextTitle = itemLink?.dataset.previewTitle || dropdown.dataset.defaultTitle || '';
  const nextSubtitle = itemLink?.dataset.previewSubtitle || dropdown.dataset.defaultSubtitle || '';

  animatePreviewSwap(previewImage, nextImage);
  previewTitle.textContent = nextTitle;
  previewSubtitle.textContent = nextSubtitle;
};

megaDropdowns.forEach((dropdown) => {
  const optionLinks = dropdown.querySelectorAll('.mega-drop-down-options .drop-down-item a');
  if (!optionLinks.length) return;

  optionLinks.forEach((link) => {
    link.addEventListener('mouseenter', () => setActivePreview(dropdown, link));
    link.addEventListener('focus', () => setActivePreview(dropdown, link));
  });

  dropdown.addEventListener('mouseleave', () => setActivePreview(dropdown, null));
});
