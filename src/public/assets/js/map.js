// Leaflet-kaart: route, markers per locatie en de bootpositie.
// Teksten uit de database gaan als DOM-element met textContent naar Leaflet, nooit als HTML-string.
/* global L */

let map;
let boat;
let boatImg;
let route = [];
let routeBounds = null;
let travelled = null;
let activeId = null;
const markers = new Map(); // location.id -> { marker, loc }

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

/** Vaarrichting in graden (0 = noord), voor het draaien van het boot-icoon. */
function headingAt(t) {
  const a = positionAt(Math.max(0, t - 1.5));
  const b = positionAt(t + 1.5);
  if (!a || !b || (a.lat === b.lat && a.lng === b.lng)) return null;
  const dy = b.lat - a.lat;
  const dx = (b.lng - a.lng) * Math.cos((a.lat * Math.PI) / 180);
  return (Math.atan2(dx, dy) * 180) / Math.PI;
}

function label(loc) {
  const el = document.createElement('span');
  el.textContent = loc.title; // nummer staat al op de marker zelf
  return el;
}

function markerIcon(loc) {
  const el = document.createElement('span');
  el.className = 'map-marker';
  el.dataset.type = loc.type;
  el.textContent = loc.code;
  const size = loc.type === 'brug' ? 30 : 22;
  return L.divIcon({ html: el, className: 'map-icon', iconSize: [size, size] });
}

function bindLabel(marker, loc, permanent) {
  marker.unbindTooltip().bindTooltip(label(loc), {
    direction: 'right',
    offset: [loc.type === 'brug' ? 18 : 14, 0],
    className: 'map-label',
    permanent,
  });
}

// Hele route in beeld. Wordt de route daarvoor te klein (lage kaart op een laag scherm),
// zoom dan in tot minimaal MIN_ZOOM rond de boot; de kaart volgt de boot toch al.
const MIN_ZOOM = 16;
function fitRoute() {
  const el = map.getContainer();
  const pad = Math.round(Math.min(30, el.clientWidth * 0.08, el.clientHeight * 0.08));
  map.fitBounds(routeBounds, { padding: [pad, pad], animate: false });
  if (map.getZoom() < MIN_ZOOM) map.setView(boat ? boat.getLatLng() : routeBounds.getCenter(), MIN_ZOOM, { animate: false });
}

export function init({ routePoints, locations, onSelect }) {
  route = routePoints;
  // Op een telefoon scrolt de pagina: met één vinger over de kaart moet je dan de pagina scrollen,
  // niet de kaart verslepen. Verschuiven/zoomen kan daar met twee vingers of de +/- knoppen.
  const pageScrolls = !matchMedia('(min-width: 64rem) and (min-height: 34rem)').matches;
  const touch = matchMedia('(pointer: coarse)').matches;
  map = L.map('map', { zoomControl: true, tap: true, zoomSnap: 0.25, dragging: !(pageScrolls && touch) }).setView([52.0904, 5.1205], 17);

  // OpenStreetMap; in CSS rustiger en warmer gemaakt (minder kleur, papiertint) zodat de route en punten opvallen
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 20,
    maxNativeZoom: 19,
    attribution: '&copy; OpenStreetMap',
  }).addTo(map);

  if (route.length) {
    const line = route.map((p) => [p.lat, p.lng]);
    // Hele route: witte rand + lichte lijn; afgelegd stuk: rood erover
    L.polyline(line, { color: '#ffffff', weight: 12, opacity: 1, lineCap: 'round', lineJoin: 'round', interactive: false }).addTo(map);
    L.polyline(line, { color: '#247065', weight: 6, opacity: 0.35, lineCap: 'round', lineJoin: 'round', interactive: false }).addTo(map);
    travelled = L.polyline([line[0]], { color: '#d72f19', weight: 6, lineCap: 'round', lineJoin: 'round', interactive: false }).addTo(map);
    routeBounds = L.latLngBounds(line);
    fitRoute();
  }

  for (const loc of locations) {
    if (loc.lat == null || loc.lng == null) continue;
    const marker = L.marker([loc.lat, loc.lng], {
      icon: markerIcon(loc),
      keyboard: true,
      title: `${loc.code}. ${loc.title}`,
      zIndexOffset: loc.type === 'brug' ? 100 : 0,
    })
      .on('click', () => onSelect(loc))
      .addTo(map);
    bindLabel(marker, loc, false);
    markers.set(loc.id, { marker, loc });
  }

  boatImg = document.createElement('img');
  boatImg.src = 'assets/img/boot.svg';
  boatImg.alt = '';
  boatImg.width = 34;
  boatImg.height = 34;
  boatImg.className = 'map-boat';
  boat = L.marker(route[0] ? [route[0].lat, route[0].lng] : map.getCenter(), {
    icon: L.divIcon({ html: boatImg, className: 'map-icon', iconSize: [34, 34] }),
    interactive: false,
    keyboard: false,
    zIndexOffset: 2000, // boven gewone punten, onder het actieve punt
  }).addTo(map);

  // Kaart opnieuw meten en de route weer passend maken als het scherm draait of de indeling verandert
  new ResizeObserver(() => {
    map.invalidateSize();
    if (routeBounds) fitRoute();
  }).observe(document.getElementById('map'));
}

/** Na een taalwissel: tooltips met de nieuwe titels. */
export function setLocations(locations) {
  for (const loc of locations) {
    const m = markers.get(loc.id);
    if (!m) continue;
    m.loc = loc;
    bindLabel(m.marker, loc, loc.id === activeId);
  }
}

export function update(t) {
  const pos = positionAt(t);
  if (!pos || !boat) return;
  boat.setLatLng([pos.lat, pos.lng]);
  if (travelled) {
    const done = route.filter((p) => p.t <= t).map((p) => [p.lat, p.lng]);
    done.push([pos.lat, pos.lng]);
    travelled.setLatLngs(done);
  }
  const heading = headingAt(t);
  if (heading !== null) boatImg.style.transform = `rotate(${heading}deg)`;
  if (!map.getBounds().pad(-0.2).contains(boat.getLatLng())) {
    map.panTo(boat.getLatLng(), { animate: true });
  }
}

export function setActive(locationId) {
  activeId = locationId;
  for (const [id, { marker, loc }] of markers) {
    const active = id === locationId;
    marker.getElement()?.querySelector('.map-marker')?.classList.toggle('is-active', active);
    marker.setZIndexOffset(active ? 3000 : loc.type === 'brug' ? 100 : 0);
    bindLabel(marker, loc, active);
  }
}
