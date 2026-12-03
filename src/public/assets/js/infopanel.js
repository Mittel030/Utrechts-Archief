// Tekst en archiefbeelden van het actieve punt. Alleen textContent, nooit innerHTML (XSS).

const code = document.getElementById('info-code');
const title = document.getElementById('info-title');
const body = document.getElementById('info-body');
const images = document.getElementById('info-images');

export function show(location, { onImage }) {
  if (!location) {
    code.textContent = '';
    title.textContent = '';
    body.textContent = '';
    images.replaceChildren();
    return;
  }
  code.textContent = location.code;
  code.dataset.type = location.type;
  title.textContent = location.title;
  body.textContent = location.body ?? '';

  images.replaceChildren(
    ...location.images.map((img) => {
      const li = document.createElement('li');
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'block w-full overflow-hidden rounded-lg bg-hua-paper ring-1 ring-hua-line transition active:scale-95';
      const el = document.createElement('img');
      el.src = img.src;
      el.alt = img.alt;
      el.loading = 'lazy';
      el.className = 'aspect-[4/3] w-full object-cover';
      btn.append(el);
      btn.addEventListener('click', () => onImage(img));
      li.append(btn);
      return li;
    }),
  );
  images.closest('article').scrollTop = 0;
}
