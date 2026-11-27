// Leaflet-kaart: route, markers per locatie en de bootpositie.
/* global L */

let map;
let boat;
let route = [];
const markers = new Map(); // location.id -> marker

/** Bootpositie op tijd t: lineair tussen de twee routepunten rond t (TO §7). */
export function positionAt(t) {
  if (route.length === 0) return null;
  if (t <= route[0].t) return route[0];
  const last = route[route.length - 1];
  if (t >= last.t) return last;

  // Binair zoeken naar het segment [a, b] met a.t <= t < b.t
  let lo = 0;
  let hi = route.length - 1;
  while (hi - lo > 1) {
    const mid = (lo + hi) >> 1;
    if (route[mid].t <= t) lo = mid; else hi = mid;
  }
  const a = route[lo];
  const b = route[hi];
  const f = (t - a.t) / (b.t - a.t);
  return { lat: a.lat + (b.lat - a.lat) * f, lng: a.lng + (b.lng - a.lng) * f };
}

export function init({ routePoints, locations, onSelect }) {
  route = routePoints;
  map = L.map('map', { zoomControl: true, tap: true }).setView([52.0895, 5.1212], 16);

  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap',
  }).addTo(map);

  if (route.length) {
    L.polyline(route.map((p) => [p.lat, p.lng]), { color: '#a0785a', weight: 5 }).addTo(map);
  }

  for (const loc of locations) {
    if (loc.lat == null || loc.lng == null) continue;
    const marker = L.circleMarker([loc.lat, loc.lng], {
      radius: loc.type === 'brug' ? 12 : 9,
      color: '#1d1d1b',
      fillColor: '#ffffff',
      fillOpacity: 1,
      weight: 3,
    })
      .bindTooltip(`${loc.code}. ${loc.title}`)
      .on('click', () => onSelect(loc))
      .addTo(map);
    markers.set(loc.id, marker);
  }

  // TODO: eigen boot-icoon (L.icon met een svg in assets/img/)
  boat = L.circleMarker(route[0] ? [route[0].lat, route[0].lng] : map.getCenter(), {
    radius: 10, color: '#c8102e', fillColor: '#c8102e', fillOpacity: 1,
  }).addTo(map);
}

export function update(t) {
  const pos = positionAt(t);
  if (!pos || !boat) return;
  boat.setLatLng([pos.lat, pos.lng]);
  if (!map.getBounds().pad(-0.2).contains(boat.getLatLng())) {
    map.panTo(boat.getLatLng(), { animate: true });
  }
}

export function setActive(locationId) {
  for (const [id, marker] of markers) {
    marker.setStyle({ fillColor: id === locationId ? '#c8102e' : '#ffffff' });
  }
}
