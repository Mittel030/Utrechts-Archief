// fetch-functies naar de PHP-API
async function getJson(url) {
  const res = await fetch(url);
  if (!res.ok) throw new Error(`API-fout ${res.status} bij ${url}`);
  return res.json();
}

const q = (lang) => `lang=${encodeURIComponent(lang)}`;
export const getLocations = (lang = 'nl') => getJson(`api/locations.php?${q(lang)}`);
export const getRoute = () => getJson('api/route.php');
export const getSettings = (lang = 'nl') => getJson(`api/settings.php?${q(lang)}`);
export const getUi = (lang = 'nl') => getJson(`api/ui.php?${q(lang)}`);
