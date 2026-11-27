// Afspelen, pauzeren, spoelen en de tijd doorgeven.
// De video is de "klok" van de app: tijdens afspelen sturen we elke frame (requestAnimationFrame)
// de huidige tijd door, zodat de boot vloeiend beweegt (timeupdate komt maar ~4x per seconde).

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
    playBtn.textContent = '❚❚';
    playBtn.setAttribute('aria-label', 'Pauzeren');
    cancelAnimationFrame(rafId);
    loop();
  });
  video.addEventListener('pause', () => {
    playBtn.textContent = '▶';
    playBtn.setAttribute('aria-label', 'Afspelen');
    cancelAnimationFrame(rafId);
    emit();
  });
  video.addEventListener('seeked', emit);
  video.addEventListener('loadedmetadata', emit);
  playBtn.addEventListener('click', toggle);
}
