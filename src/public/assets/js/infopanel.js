// Tekst en archiefbeelden van het actieve punt. Alleen textContent, nooit innerHTML (XSS).

const title = document.getElementById('info-title');
const body = document.getElementById('info-body');
const images = document.getElementById('info-images');

export function show(location, { onImage }) {
  if (!location) {
    title.textContent = '';
    body.textContent = '';
    images.replaceChildren();
    return;
  }
  title.textContent = `${location.code}. ${location.title}`;
  body.textContent = location.body ?? '';

  images.replaceChildren(
    ...location.images.map((img) => {
      const li = document.createElement('li');
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'block w-full';
      const el = document.createElement('img');
      el.src = img.src;
      el.alt = img.alt;
      el.loading = 'lazy';
      el.className = 'aspect-square w-full object-cover sepia';
      btn.append(el);
      btn.addEventListener('click', () => onImage(img));
      li.append(btn);
      return li;
    }),
  );
}
