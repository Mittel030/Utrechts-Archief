// Afspelen, pauzeren, spoelen en de tijd doorgeven.
// De video is de "klok" van de app: tijdens afspelen sturen we elke frame (requestAnimationFrame)
// de huidige tijd door, zodat de boot vloeiend beweegt (timeupdate komt maar ~4x per seconde).
import { t, onChange } from './i18n.js';

const video = document.getElementById('video');
const playBtn = document.getElementById('btn-play');
const listeners = [];
let rafId = null;

export function onTime(fn) {
  listeners.push(fn);
}

function emit() {
  for (const fn of listeners) fn(video.currentTime, video.duration || 0);
}

function loop() {
  emit();
  rafId = requestAnimationFrame(loop);
}

/** Knop toont het icoon en de tekst van wat er gebeurt als je erop tikt. */
function updateButton() {
  const playing = !video.paused;
  playBtn.dataset.state = playing ? 'playing' : 'paused';
  playBtn.setAttribute('aria-label', t(playing ? 'pause' : 'play'));
}

export function play() {
  return video.play();
}

export function pause() {
  video.pause();
}

export function toggle() {
  return video.paused ? play() : pause();
}

export function seek(seconds) {
  video.currentTime = Math.max(0, Math.min(seconds, video.duration || seconds));
  emit();
}

export function setMuted(muted) {
  video.muted = muted;
}

export const element = video;

export function init() {
  video.addEventListener('play', () => {
    updateButton();
    cancelAnimationFrame(rafId);
    loop();
  });
  video.addEventListener('pause', () => {
    updateButton();
    cancelAnimationFrame(rafId);
    emit();
  });
  video.addEventListener('seeked', emit);
  video.addEventListener('loadedmetadata', emit);
  playBtn.addEventListener('click', () => toggle()?.catch?.(() => {}));
  // Klik/tik op de video zelf: afspelen of pauzeren, net als de afspeelknop.
  video.addEventListener('click', () => toggle()?.catch?.(() => {}));
  onChange(updateButton);
}
