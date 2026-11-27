// Demomodus: na idle_timeout seconden zonder aanraking speelt de video zonder geluid vanaf het begin.
// Elke aanraking stopt de demomodus.

let timer = null;
let active = false;
let timeoutMs = 60_000;
let handlers = {};

function reset() {
  if (active) {
    active = false;
    handlers.onStop?.();
  }
  clearTimeout(timer);
  timer = setTimeout(start, timeoutMs);
}

function start() {
  active = true;
  handlers.onStart?.();
}

export const isActive = () => active;

export function init(seconds, { onStart, onStop }) {
  timeoutMs = Math.max(10, seconds) * 1000;
  handlers = { onStart, onStop };
  for (const evt of ['pointerdown', 'keydown']) {
    window.addEventListener(evt, reset, { capture: true, passive: true });
  }
  reset();
}
