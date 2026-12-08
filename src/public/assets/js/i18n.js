// Vaste knopteksten NL/EN (wens). Dynamische teksten komen uit de API met ?lang=.

const strings = {
  nl: {
    title: 'Ontmoet de Oudegracht',
    subtitle: 'Een boottocht uit 1929, van de Gaardbrug naar de Stadhuisbrug',
    lang: 'English', colofon: 'Colofon', close: 'Sluiten', start: 'Start', introTitle: 'Welkom!',
    play: 'Afspelen', pause: 'Pauzeren', prev: 'Vorig punt', next: 'Volgend punt', mute: 'Geluid aan/uit',
    legendBridge: 'Brug', legendPlace: 'Plek langs de gracht',
    film: 'Film', map: 'Kaart van de route', minimap: 'Punten langs de route',
    loadError: 'De app kon niet laden. Probeer het later opnieuw.',
  },
  en: {
    title: 'Meet the Oudegracht',
    subtitle: 'A boat trip from 1929, from the Gaardbrug to the Stadhuisbrug',
    lang: 'Nederlands', colofon: 'Credits', close: 'Close', start: 'Start', introTitle: 'Welcome!',
    play: 'Play', pause: 'Pause', prev: 'Previous point', next: 'Next point', mute: 'Sound on/off',
    legendBridge: 'Bridge', legendPlace: 'Place along the canal',
    film: 'Film', map: 'Map of the route', minimap: 'Points along the route',
    loadError: 'The app could not load. Please try again later.',
  },
};

let current = 'nl';
const listeners = [];

export const lang = () => current;
export const t = (key) => strings[current][key] ?? key;
export const onChange = (fn) => listeners.push(fn);

export function setLang(value) {
  current = value;
  document.documentElement.lang = value;
  for (const el of document.querySelectorAll('[data-i18n]')) el.textContent = t(el.dataset.i18n);
  for (const el of document.querySelectorAll('[data-i18n-label]')) el.setAttribute('aria-label', t(el.dataset.i18nLabel));
  // De taalknop toont de andere taal; zeg dat ook tegen schermlezers
  document.getElementById('btn-lang')?.setAttribute('lang', value === 'nl' ? 'en' : 'nl');
  listeners.forEach((fn) => fn(value));
}
