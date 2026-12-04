// Vaste knopteksten en de lijst met talen komen uit de API (api/ui.php), zodat het CMS
// talen kan toevoegen zonder dat de code verandert. Dynamische teksten komen uit de API met ?lang=.
import { getUi } from './api.js';

// Alleen nodig als de API niet bereikbaar is
const fallback = { loadError: 'De app kon niet laden. Probeer het later opnieuw.' };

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
