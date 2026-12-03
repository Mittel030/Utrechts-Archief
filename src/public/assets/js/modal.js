// Pop-ups met <dialog>: showModal() regelt focus-trap en Escape.
// Extra: sluiten met tik buiten de pop-up en focus teruggeven.

const lastFocus = new WeakMap();

export function open(id) {
  const dlg = document.getElementById(id);
  if (dlg.open) return;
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
  const el = document.getElementById('dlg-image-img');
  el.src = img.src;
  el.alt = img.alt;
  document.getElementById('dlg-image-alt').textContent = img.alt ?? '';
  document.getElementById('dlg-image-caption').textContent = img.caption ?? '';
  open('dlg-image');
}
