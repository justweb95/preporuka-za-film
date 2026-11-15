// v4.9 (5): korak sa žanrom pre "AI nasumični izbor" (Točak sreće) i "Iznenadi me" (Ili-Ili).
// askGenre(onPick) -> Promise<bool> (true = izabrano, false = zatvoreno). Otvara prozor sa čipovima (server ih renderuje u <template id="pz-genre-step-tpl">).
// onPick(slug, name) vraća Promise<true | string>: true = gotovo (prozor se zatvara), string = poruka
// (npr. nema dovoljno filmova) - prozor ostaje otvoren i nudi "Svejedno". Esc ili ✕ zatvara bez izbora.

export function askGenre(onPick) {
  return new Promise((resolve) => openStep(onPick, resolve));
}

function openStep(onPick, resolve) {
  const tpl = document.getElementById('pz-genre-step-tpl');
  if (!tpl) { Promise.resolve(onPick('', '')).then((r) => resolve(r === true)); return; }
  const opener = document.activeElement;
  const node = tpl.content.firstElementChild.cloneNode(true);
  document.body.appendChild(node);
  const msg = node.querySelector('.pz-genre-step-msg');
  const chips = Array.from(node.querySelectorAll('[data-zanr]'));
  const close = (picked = false) => {
    node.remove();
    resolve(picked);
    document.removeEventListener('keydown', onKey);
    opener?.focus?.();
  };
  const onKey = (e) => {
    if (e.key === 'Escape') close(false);
    if (e.key === 'Tab') {
      // fokus ostaje u prozoru
      const f = [node.querySelector('.pz-genre-step-close'), ...chips];
      const i = f.indexOf(document.activeElement);
      if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
    }
  };
  document.addEventListener('keydown', onKey);
  node.querySelector('.pz-genre-step-close').addEventListener('click', () => close(false));
  node.addEventListener('click', (e) => { if (e.target === node) close(false); });
  chips.forEach((chip) => {
    chip.addEventListener('click', async () => {
      chips.forEach((c) => { c.disabled = true; c.setAttribute('aria-pressed', c === chip ? 'true' : 'false'); });
      msg.textContent = 'Biram filmove...';
      let res;
      try {
        res = await onPick(chip.dataset.zanr, chip.textContent.trim());
      } catch (e) {
        res = 'Došlo je do greške, probaj ponovo.';
      }
      if (res === true) {
        close(true);
        return;
      }
      msg.textContent = typeof res === 'string' ? res : '';
      chips.forEach((c) => { c.disabled = false; c.setAttribute('aria-pressed', 'false'); });
      node.querySelector('.pz-genre-step-any')?.focus();
    });
  });
  chips[0]?.focus();
}
