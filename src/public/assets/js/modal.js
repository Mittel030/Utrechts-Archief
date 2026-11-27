// Pop-ups met <dialog>: showModal() regelt focus-trap en Escape.
// Extra: sluiten met tik buiten de pop-up en focus teruggeven.

const lastFocus = new WeakMap();

export function open(id) {
  const dlg = document.getElementById(id);
  lastFocus.set(dlg, document.activeElement);
  dlg.showModal();
  dlg.querySelector('[data-close]')?.focus();
}

export function close(id) {
  document.getElementById(id).close();
}

export function init() {
  for (const dlg of document.querySelectorAll('dialog')) {
    dlg.addEventListener('click', (e) => {
      // Tik op de backdrop = buiten de inhoud
      if (e.target === dlg) dlg.close();
    });
    for (const btn of dlg.querySelectorAll('[data-close]')) {
      btn.addEventListener('click', () => dlg.close());
    }
    dlg.addEventListener('close', () => lastFocus.get(dlg)?.focus?.());
  }
}

export function showImage(img) {
  document.getElementById('dlg-image-img').src = img.src;
  document.getElementById('dlg-image-img').alt = img.alt;
  document.getElementById('dlg-image-caption').textContent = img.caption ?? '';
  open('dlg-image');
}
