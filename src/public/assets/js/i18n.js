// Vaste knopteksten en de lijst met talen komen uit de API (api/ui.php), zodat het CMS
// talen kan toevoegen zonder dat de code verandert. Dynamische teksten komen uit de API met ?lang=.
import { getUi } from './api.js';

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
let strings = {};
let available = [{ code: 'nl', name: 'Nederlands' }];
const listeners = [];

export const lang = () => current;
export const languages = () => available;
export const t = (key) => strings[key] ?? fallback[key] ?? key;
export const onChange = (fn) => listeners.push(fn);

/** Taal laden en alle vaste teksten in de pagina vervangen. */
export async function setLang(code) {
  const data = await getUi(code);
  current = data.lang;
  strings = data.strings;
  available = data.languages;

  document.documentElement.lang = current;
  document.documentElement.dir = data.dir;
  for (const el of document.querySelectorAll('[data-i18n]')) el.textContent = t(el.dataset.i18n);
  for (const el of document.querySelectorAll('[data-i18n-label]')) el.setAttribute('aria-label', t(el.dataset.i18nLabel));
  listeners.forEach((fn) => fn(current));
}
