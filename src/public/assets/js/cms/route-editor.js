// CMS > Route: routepunten zetten door de film te pauzeren en op de kaart te klikken.
/* global L */

const video = document.getElementById('route-video');
const timeLabel = document.getElementById('route-time');
const form = document.getElementById('route-add');

const fmt = (t) => t.toFixed(2).replace('.', ',');

// Na opslaan komen we terug op hetzelfde moment in de film (?t=...)
const startAt = parseFloat(new URLSearchParams(location.search).get('t'));
if (!Number.isNaN(startAt)) {
  video.addEventListener('loadedmetadata', () => { video.currentTime = startAt; }, { once: true });
}

// Echte lengte van de film invullen bij 'Tijden aanpassen'
video.addEventListener('loadedmetadata', () => {
  const to = document.getElementById('to');
  if (to && !to.value && video.duration) to.value = video.duration.toFixed(2);
});

for (const btn of document.querySelectorAll('[data-seek]')) {
  btn.addEventListener('click', () => {
    video.pause();
    video.currentTime = parseFloat(btn.dataset.seek);
    video.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });
}

window.addEventListener('DOMContentLoaded', () => {
  const el = document.getElementById('route-map');
  if (!el || typeof L === 'undefined') return;
  const { points, locations } = JSON.parse(el.dataset.route);

  const map = L.map(el).setView([52.0904, 5.1205], 17);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap',
  }).addTo(map);

  const line = points.map((p) => [p.lat, p.lng]);
  if (line.length) {
    L.polyline(line, { color: '#247065', weight: 4 }).addTo(map);
    map.fitBounds(line, { padding: [30, 30] });
  }

  for (const loc of locations) {
    const label = document.createElement('span');
    label.className = 'map-marker opacity-60';
    label.dataset.type = loc.type;
    label.textContent = loc.code;
    const tip = document.createElement('span');
    tip.textContent = `${loc.code}. ${loc.title}`;
    L.marker([loc.lat, loc.lng], {
      icon: L.divIcon({ html: label, className: 'map-icon', iconSize: [26, 26] }),
      keyboard: false,
    }).bindTooltip(tip).addTo(map);
  }

  for (const p of points) {
    const tip = document.createElement('span');
    tip.textContent = `${fmt(p.t)} s`;
    L.circleMarker([p.lat, p.lng], { radius: 6, color: '#fff', weight: 2, fillColor: '#247065', fillOpacity: 1 })
      .bindTooltip(tip)
      .on('click', (e) => {
        L.DomEvent.stopPropagation(e);
        video.pause();
        video.currentTime = p.t;
      })
      .addTo(map);
  }

  // Boot volgens de huidige route, zodat je ziet waar het nog niet klopt
  const img = document.createElement('img');
  img.src = '../assets/img/boot.svg';
  img.alt = '';
  img.width = 32;
  img.height = 32;
  const boat = L.marker(line[0] ?? map.getCenter(), {
    icon: L.divIcon({ html: img, className: 'map-icon', iconSize: [32, 32] }),
    interactive: false,
    keyboard: false,
    zIndexOffset: 1000,
  }).addTo(map);

  function positionAt(t) {
    if (!points.length) return null;
    if (t <= points[0].t) return points[0];
    for (let i = 1; i < points.length; i++) {
      const a = points[i - 1];
      const b = points[i];
      if (t < b.t) {
        const f = (t - a.t) / (b.t - a.t);
        return { lat: a.lat + (b.lat - a.lat) * f, lng: a.lng + (b.lng - a.lng) * f };
      }
    }
    return points[points.length - 1];
  }

  function tick() {
    timeLabel.textContent = fmt(video.currentTime);
    const pos = positionAt(video.currentTime);
    if (pos) boat.setLatLng([pos.lat, pos.lng]);
  }
  for (const evt of ['timeupdate', 'seeked', 'loadedmetadata']) video.addEventListener(evt, tick);
  tick();

  // Klik op de kaart = routepunt op het huidige moment
  map.on('click', (e) => {
    video.pause();
    form.time_sec.value = video.currentTime.toFixed(2);
    form.lat.value = e.latlng.lat.toFixed(6);
    form.lng.value = e.latlng.lng.toFixed(6);
    form.submit();
  });
});
