// fetch-functies naar de PHP-API
async function getJson(url) {
  const res = await fetch(url);
  if (!res.ok) throw new Error(`API-fout ${res.status} bij ${url}`);
  return res.json();
}

export const getLocations = (lang = 'nl') => getJson(`api/locations.php?lang=${lang}`);
export const getRoute = () => getJson('api/route.php');
export const getSettings = (lang = 'nl') => getJson(`api/settings.php?lang=${lang}`);
