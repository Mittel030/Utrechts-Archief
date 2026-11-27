// Voortgangsbalk onderin met een punt per locatie. Tikken springt, slepen spoelt mee.

const bar = document.getElementById('minimap');
const progress = document.getElementById('minimap-progress');
const list = document.getElementById('minimap-points');
const buttons = new Map(); // location.id -> button
let duration = 0;

function placePoints() {
  if (!duration) return;
  for (const btn of buttons.values()) {
    btn.style.left = `${(btn.dataset.start / duration) * 100}%`;
  }
}

/** Eenmalig: slepen met vinger/muis (Pointer Events). */
export function init({ onScrub }) {
  let dragging = false;
  const scrubTo = (e) => {
    if (!duration) return;
    const rect = bar.getBoundingClientRect();
    const f = Math.min(1, Math.max(0, (e.clientX - rect.left) / rect.width));
    onScrub(f * duration);
  };
  bar.addEventListener('pointerdown', (e) => {
    if (e.target.closest('button')) return;
    dragging = true;
    bar.setPointerCapture(e.pointerId);
    scrubTo(e);
  });
  bar.addEventListener('pointermove', (e) => dragging && scrubTo(e));
  bar.addEventListener('pointerup', () => { dragging = false; });
  bar.addEventListener('pointercancel', () => { dragging = false; });
}

/** Punten (opnieuw) tekenen, bijv. na een taalwissel. */
export function render({ locations, onSelect }) {
  list.replaceChildren();
  buttons.clear();
  for (const loc of locations) {
    const li = document.createElement('li');
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'minimap-point';
    btn.setAttribute('aria-label', `${loc.code}. ${loc.title}`);
    btn.dataset.start = loc.start_time;
    btn.addEventListener('click', () => onSelect(loc));
    li.append(btn);
    list.append(li);
    buttons.set(loc.id, btn);
  }
  placePoints();
}

export function update(t, dur) {
  if (dur && dur !== duration) {
    duration = dur;
    placePoints();
  }
  if (duration) progress.style.width = `${(t / duration) * 100}%`;
}

export function setActive(locationId) {
  for (const [id, btn] of buttons) {
    btn.setAttribute('aria-current', String(id === locationId));
  }
}
