// Taalkeuze. Twee talen: de knop wisselt meteen (één tik). Meer talen: de knop opent een lijst.
// Elke taal staat er in zijn eigen naam en met het juiste lang-attribuut, zodat schermlezers hem goed uitspreken.
import * as i18n from './i18n.js';
import * as modal from './modal.js';

const btn = document.getElementById('btn-lang');
const label = document.getElementById('btn-lang-label');
const list = document.getElementById('lang-list');
let onSelect = () => {};

function others() {
  return i18n.languages().filter((l) => l.code !== i18n.lang());
}

function render() {
  const langs = i18n.languages();
  btn.hidden = langs.length < 2;
  if (langs.length === 2) {
    // Knop toont de andere taal, net als een gewone NL/EN-knop
    const other = others()[0];
    // Naam van de andere taal in die taal zelf ("English"), zoals op hetutrechtsarchief.nl
    label.textContent = other.name;
    label.lang = other.code;
    btn.setAttribute('aria-label', other.name);
    btn.removeAttribute('aria-haspopup');
  } else {
    label.textContent = i18n.lang().toUpperCase();
    label.removeAttribute('lang');
    btn.setAttribute('aria-label', i18n.t('chooseLang'));
    btn.setAttribute('aria-haspopup', 'dialog');
  }

  list.replaceChildren(...langs.map((l) => {
    const li = document.createElement('li');
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'btn btn-lg w-full justify-start';
    b.lang = l.code;
    b.textContent = l.name;
    b.setAttribute('aria-pressed', String(l.code === i18n.lang()));
    b.addEventListener('click', () => {
      modal.close('dlg-lang');
      if (l.code !== i18n.lang()) onSelect(l.code);
    });
    li.append(b);
    return li;
  }));
}

export function init({ onChoose }) {
  onSelect = onChoose;
  btn.addEventListener('click', () => {
    if (i18n.languages().length === 2) onSelect(others()[0].code);
    else modal.open('dlg-lang');
  });
  i18n.onChange(render);
  render();
}
