// Voortgangsbalk onderin met een punt per locatie. Tikken springt, slepen spoelt mee.

const bar = document.getElementById('minimap');
const progress = document.getElementById('minimap-progress');
const list = document.getElementById('minimap-points');
const buttons = new Map(); // location.id -> button
let duration = 0;          // lengte van de video
let fallback = 0;          // eindtijd van het laatste punt, zolang de video nog geen duur heeft

const length = () => duration || fallback;

function placePoints() {
  const len = length();
  if (!len) return;
  for (const btn of buttons.values()) {
    btn.style.left = `${Math.min(100, (btn.dataset.start / len) * 100)}%`;
  }
}

/** Eenmalig: slepen met vinger/muis (Pointer Events). */
export function init({ onScrub }) {
  let dragging = false;
  const scrubTo = (e) => {
    if (!duration) return; // zonder video valt er niets te spoelen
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
  fallback = Math.max(0, ...locations.map((l) => l.end_time));
  list.replaceChildren();
  buttons.clear();
  for (const loc of locations) {
    const li = document.createElement('li');
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'minimap-point';
    btn.textContent = loc.code;
    btn.dataset.type = loc.type;
    btn.dataset.start = loc.start_time;
    btn.setAttribute('aria-label', `${loc.code}. ${loc.title}`);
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
  const len = length();
  if (len) progress.style.width = `${Math.min(100, (t / len) * 100)}%`;
}

export function setActive(locationId) {
  for (const [id, btn] of buttons) {
    btn.setAttribute('aria-current', String(id === locationId));
  }
}
