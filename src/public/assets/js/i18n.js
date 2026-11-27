// Vaste knopteksten NL/EN (wens). Dynamische teksten komen uit de API met ?lang=.

const strings = {
  nl: {
    title: 'Ontmoet de Oudegracht', lang: 'EN', colofon: 'Colofon', close: 'Sluiten',
    start: 'Start', introTitle: 'Welkom!', play: 'Afspelen', prev: 'Vorig punt',
    next: 'Volgend punt', mute: 'Geluid aan/uit',
  },
  en: {
    title: 'Meet the Oudegracht', lang: 'NL', colofon: 'Credits', close: 'Close',
    start: 'Start', introTitle: 'Welcome!', play: 'Play', prev: 'Previous point',
    next: 'Next point', mute: 'Sound on/off',
  },
};

let current = 'nl';

export const lang = () => current;
export const t = (key) => strings[current][key] ?? key;

export function setLang(value) {
  current = value;
  document.documentElement.lang = value;
  for (const el of document.querySelectorAll('[data-i18n]')) el.textContent = t(el.dataset.i18n);
  for (const el of document.querySelectorAll('[data-i18n-label]')) el.setAttribute('aria-label', t(el.dataset.i18nLabel));
}
