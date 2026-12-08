// Start de app: data ophalen, modules koppelen. De video is de klok (TO §7).
import * as api from './api.js';
import * as video from './video.js';
import * as map from './map.js';
import * as minimap from './minimap.js';
import * as infopanel from './infopanel.js';
import * as modal from './modal.js';
import * as sound from './sound.js';
import * as i18n from './i18n.js';
import * as idle from './idle.js';
import * as language from './language.js';

let locations = [];
let activeId = null;

/** Locatie is actief als start_time <= t < end_time. */
function locationAt(t) {
  // Valt t tussen of na de punten (bijv. de laatste seconden van de film), houd dan het laatst gepasseerde punt
  // in beeld in plaats van een leeg tekstvlak.
  return locations.find((l) => l.start_time <= t && t < l.end_time)
    ?? locations.filter((l) => l.start_time <= t).at(-1)
    ?? null;
}

function setActive(loc) {
  const id = loc?.id ?? null;
  if (id === activeId) return;
  activeId = id;
  infopanel.show(loc, { onImage: modal.showImage });
  map.setActive(id);
  minimap.setActive(id);
  if (loc) sound.play(loc.type === 'brug' ? 'bridge' : 'point');
}

function goTo(loc) {
  sound.play('tap');
  video.seek(loc.start_time);
  // Direct bijwerken, ook als de video (nog) niet geladen is en niet kan spoelen
  map.update(loc.start_time);
  setActive(loc);
}

function step(dir) {
  const t = video.element.currentTime;
  const idx = locations.findIndex((l) => l.id === activeId);
  const target = idx === -1
    ? (dir > 0 ? locations.find((l) => l.start_time > t) : [...locations].reverse().find((l) => l.start_time < t))
    : locations[idx + dir];
  if (target) goTo(target);
}

async function loadTexts(lang) {
  const [locs, settings] = await Promise.all([api.getLocations(lang), api.getSettings(lang)]);
  locations = locs;
  document.getElementById('intro-text').textContent = settings.intro_text ?? '';
  document.getElementById('colofon-text').textContent = settings.colofon_text ?? '';
  return settings;
}

async function switchLang(code) {
  await Promise.all([i18n.setLang(code), loadTexts(code)]);
  minimap.render({ locations, onSelect: goTo });
  map.setLocations(locations);
  activeId = null;
  setActive(locationAt(video.element.currentTime) ?? locations[0]);
}

async function start() {
  // Video eerst, zodat afspelen ook werkt als de API (nog) niet bereikbaar is
  video.init();

  const [settings, routePoints] = await Promise.all([loadTexts('nl'), api.getRoute(), i18n.setLang('nl')]);

  modal.init();
  sound.init(settings.sounds);
  sound.onMuteChange((m) => video.setMuted(m));
  map.init({ routePoints, locations, onSelect: goTo });
  minimap.init({ onScrub: video.seek });
  minimap.render({ locations, onSelect: goTo });

  video.onTime((t, dur) => {
    map.update(t);
    minimap.update(t, dur);
    setActive(locationAt(t));
  });

  document.getElementById('btn-prev').addEventListener('click', () => step(-1));
  document.getElementById('btn-next').addEventListener('click', () => step(1));
  document.getElementById('btn-colofon').addEventListener('click', () => modal.open('dlg-colofon'));
  language.init({ onChoose: switchLang });

  idle.init(settings.idle_timeout, {
    onStart: () => {
      document.querySelectorAll('dialog[open]').forEach((d) => d.close());
      // Volgende bezoeker begint weer in het Nederlands
      if (i18n.lang() !== 'nl') switchLang('nl').catch(console.error);
      video.setMuted(true);
      video.seek(0);
      video.play().catch(() => {});
    },
    onStop: () => {
      video.pause();
      video.setMuted(false);
    },
  });

  setActive(locationAt(video.element.currentTime) ?? locations[0]);
  modal.open('dlg-intro');
}

start().catch((err) => {
  console.error(err);
  document.getElementById('info-title').textContent = i18n.t('loadError');
});
