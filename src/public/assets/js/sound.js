// Korte geluidseffecten (tap, point, bridge) + dempknop. Geen muziek (wens HUA).
// Browsers staan geluid pas toe na de eerste aanraking; play() faalt daarvoor stil.
// Het icoon op de knop wisselt via CSS op aria-pressed.

const btn = document.getElementById('btn-sound');
const sounds = {};
let muted = false;
const listeners = [];

export function init(urls = {}) {
  for (const [key, url] of Object.entries(urls)) {
    if (url) sounds[key] = new Audio(url);
  }
  btn?.addEventListener('click', () => setMuted(!muted));
}

export function onMuteChange(fn) {
  listeners.push(fn);
}

export const isMuted = () => muted;

export function setMuted(value) {
  muted = value;
  btn?.setAttribute('aria-pressed', String(muted));
  listeners.forEach((fn) => fn(muted));
}

export function play(key) {
  const a = sounds[key];
  if (muted || !a) return;
  a.currentTime = 0;
  a.play().catch(() => {});
}
