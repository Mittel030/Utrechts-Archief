// CMS > Locatie bewerken: tijd uit de video overnemen en de plek op de kaart kiezen (TO §7/§8).
/* global L */

const video = document.getElementById('cms-video');

// 'Gebruik huidige tijd' zet het moment van de (gepauzeerde) video in het veld
for (const btn of document.querySelectorAll('[data-use-time]')) {
  btn.addEventListener('click', () => {
    const input = document.getElementById(btn.dataset.useTime);
    input.value = video.currentTime.toFixed(2);
    input.dispatchEvent(new Event('input'));
    input.focus();
  });
}

// 'Bekijk' spoelt de video naar de tijd in het veld
for (const btn of document.querySelectorAll('[data-seek]')) {
  btn.addEventListener('click', () => {
    const value = parseFloat(document.getElementById(btn.dataset.seek).value);
    if (!Number.isNaN(value)) {
      video.currentTime = value;
      video.pause();
    }
  });
}

// Kaart: klik of sleep de punaise; de velden lopen mee en andersom
window.addEventListener('DOMContentLoaded', () => {
  const el = document.getElementById('cms-map');
  if (!el || typeof L === 'undefined') return;

  const data = JSON.parse(el.dataset.map);
  const lat = document.getElementById('lat');
  const lng = document.getElementById('lng');

  const map = L.map(el).setView([52.0904, 5.1205], 17);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap',
  }).addTo(map);

  if (data.route.length) {
    L.polyline(data.route, { color: '#247065', weight: 4, dashArray: '2 8', lineCap: 'round' }).addTo(map);
    map.fitBounds(data.route, { padding: [30, 30] });
  }

  for (const o of data.others) {
    const label = document.createElement('span');
    label.className = 'map-marker opacity-50';
    label.dataset.type = o.type;
    label.textContent = o.code;
    L.marker([o.lat, o.lng], {
      icon: L.divIcon({ html: label, className: 'map-icon', iconSize: [26, 26] }),
      interactive: false,
      keyboard: false,
    }).addTo(map);
  }

  let marker = null;
  function place(latlng, { pan = false } = {}) {
    if (!marker) {
      marker = L.marker(latlng, { draggable: true, autoPan: true, title: 'Plek van dit punt' }).addTo(map);
      marker.on('dragend', () => fill(marker.getLatLng()));
    } else {
      marker.setLatLng(latlng);
    }
    if (pan) map.panTo(latlng);
  }
  function fill(latlng) {
    lat.value = latlng.lat.toFixed(6);
    lng.value = latlng.lng.toFixed(6);
  }

  if (lat.value && lng.value) place([parseFloat(lat.value), parseFloat(lng.value)], { pan: true });

  map.on('click', (e) => {
    place(e.latlng);
    fill(e.latlng);
  });

  for (const input of [lat, lng]) {
    input.addEventListener('change', () => {
      const a = parseFloat(lat.value);
      const b = parseFloat(lng.value);
      if (!Number.isNaN(a) && !Number.isNaN(b)) place([a, b], { pan: true });
    });
  }
});
