# Ontmoet de Oudegracht

Interactieve webapp + CMS voor de tentoonstelling *Ontmoet de Oudegracht* van Het Utrechts Archief (module 6.1, GLU).
Film uit 1929 (Gaardbrug → Stadhuisbrug) met een meelopende kaart, info per punt en een eigen CMS.
Het volledige ontwerp staat in het Technisch Ontwerp (`docs/`).

**Team:** Mittel & Bas · **Opdrachtgever:** Ellen Blom (HUA) · **Eindpresentatie:** wo 9 december 2026, HUA

## Projectdocumenten
- 📄 [Technisch Ontwerp – Ontmoet de Oudegracht (.docx)](docs/Technisch%20Ontwerp%20%E2%80%93%20Ontmoet%20de%20Oudegracht.docx)
- 📋 [Trello-bord (planning & taken)](https://trello.com/b/iu7RP8ZY/ontmoet-de-oudegracht) · ook in [docs/planning-trello.md](docs/planning-trello.md)
- 🎬 [Demonstratievideo – webapp en CMS (2:42)](docs/Demonstratievideo%20-%20Ontmoet%20de%20Oudegracht.webm) · open het bestand en klik op *View raw* / *Download* om af te spelen

## Stack
HTML · Tailwind CSS v4 (standalone CLI, geen Node) · vanilla JS (ES-modules) · Leaflet 1.9 · PHP 8.2+ (geen framework) · MySQL via PDO

## Lokaal draaien (school-Docker in `C:\Docker`)
1. Zet Docker aan: `docker compose up -d` in `C:\Docker` (vanuit PowerShell).
2. Database: importeer `database/schema.sql` en daarna `database/seed.sql` in phpMyAdmin.
   Kopieer de archiefbeelden uit de seed naar uploads (PowerShell, vanuit de repo-root):
   `Copy-Item database/seed-images/*.jpg src/public/uploads/`
   **Had je de database al van vóór de talen-update?** Draai dan eenmalig `database/migrations/001-talen.sql`
   (zet Engels om naar de nieuwe vertalingentabel), of importeer schema + seed opnieuw.
3. Config: kopieer `src/includes/config.example.php` naar `src/includes/config.php` (host `mysql_db`, user/pass `root`).
4. Video: zet `oudegracht-1929.mp4` in `src/public/assets/video/` (staat niet in Git, te groot).
5. CSS bouwen: download de [Tailwind standalone CLI](https://github.com/tailwindlabs/tailwindcss/releases/latest) (`tailwindcss-windows-x64.exe`, hernoem naar `tailwindcss.exe`, zet in de repo-root) en draai
   `./tailwindcss.exe -i src/public/assets/css/input.css -o src/public/assets/css/output.css --minify --watch`
   en commit `output.css`.
6. CMS-account aanmaken:
   `docker exec -it fpm php /var/www/html/Utrechts-Archief/tools/create-admin.php "Naam" jij@voorbeeld.nl admin`
7. Open
   - webapp: http://localhost/Utrechts-Archief/src/public/
   - CMS: http://localhost/Utrechts-Archief/src/public/cms/

## Mappen
```
database/        schema.sql, seed.sql, migrations/
docs/            debriefing, TO, planning, offerte, testrapport
tools/           create-admin.php
src/includes/    config, db, auth, csrf, helpers, i18n, translator (buiten de webroot)
src/public/      webroot
  index.html     de webapp (1 pagina)
  assets/js/     main + modules (api, video, map, minimap, infopanel, modal, sound, i18n, language, idle)
  api/           locations.php, route.php, settings.php, ui.php (alleen JSON, alleen lezen)
  cms/           login, dashboard, locatie bewerken, ...
  uploads/       via het CMS (PHP uitvoeren geblokkeerd)
```

## Status
| Onderdeel | Status |
|---|---|
| Database (9 tabellen) + seed met echte content (8 punten, 22 archiefbeelden, NL/EN) | ✅ |
| API: locations, route, settings | ✅ |
| Webapp: video ↔ kaart ↔ infopaneel ↔ minimap synchroon | ✅ |
| Intro, colofon, beeld-pop-up, geluid, taal, demomodus | ✅ |
| Huisstijl HUA (kleuren/lettertype van hetutrechtsarchief.nl, logo, boot-icoon) | ✅ |
| CMS: login (rate-limit, CSRF, sessie-timeout), dashboard met ontbrekende onderdelen | ✅ |
| CMS: locatie bewerken met video + "Gebruik huidige tijd" en positie via de kaart | ✅ |
| CMS: beelden uploaden (finfo, 5 MB, random naam), bewerken, volgorde, verwijderen | ✅ |
| CMS: route uitzetten op de kaart, alle tijden omrekenen naar de videolengte | ✅ |
| CMS: teksten/instellingen, geluiden, gebruikers (admin) | ✅ |
| Meer talen: talen toevoegen in het CMS, automatisch vertalen (DeepL/LibreTranslate), nakijken | ✅ |
| **Tijden in de seed zijn verdeeld over 180 s** – met de echte video bijstellen (zie hieronder) | ⬜ |
| Geluidseffecten (mp3/ogg) uploaden via CMS > Geluiden | ⬜ |
| Ondertiteling `oudegracht-1929.nl.vtt` | ⬜ |
| Testplan T01–T22 doorlopen, testrapport | ⬜ |

### Tijden goedzetten met de echte video
1. Zet `oudegracht-1929.mp4` in `src/public/assets/video/`.
2. CMS > **Route** > *Tijden aanpassen aan de film*: de echte lengte staat al ingevuld zodra de video geladen is. Klik **Tijden omrekenen**.
3. Loop daarna per locatie langs (CMS > Locaties > Bewerken) en zet start/eind precies met **Gebruik huidige tijd**.
4. Verfijn waar nodig de route: pauzeer de film en klik op de kaart waar de boot vaart.

### Talen en automatisch vertalen
Nederlands is de brontaal. Elke andere taal is een vertaling, per tekst opgeslagen in de tabel `translations`.
Ontbreekt een vertaling, dan toont de app de Nederlandse tekst.

- **Taal toevoegen:** CMS > **Talen** > kies een taal. Hij staat eerst *uit*; zet hem aan als alles is nagekeken.
- **Nakijken:** CMS > Talen > **Vertalingen**: links het Nederlands, rechts de vertaling. Labels:
  *Ontbreekt*, *Automatisch, niet nagekeken*, *Verouderd* (het Nederlands is daarna aangepast), *Nagekeken*.
- **Bij het opslaan van Nederlandse tekst** worden ontbrekende en automatische vertalingen meteen bijgewerkt.
  Met de hand nagekeken vertalingen worden nooit overschreven; die krijgen het label *Verouderd*.
- **In de app:** bij twee talen wisselt de taalknop direct; bij drie of meer opent hij een lijst.
  De demomodus zet de app terug naar het Nederlands voor de volgende bezoeker.
- **Nieuwe knoptekst** in de app? Voeg hem toe in `src/includes/ui_strings.php` (Nederlands) en gebruik `data-i18n="sleutel"`.

**Vertaaldienst instellen** in `src/includes/config.php` bij `translator`:
| provider | wat | nodig |
|---|---|---|
| `deepl` | beste kwaliteit; gratis tot 500.000 tekens/maand | account op deepl.com/pro-api → API-sleutel in `deepl_key` |
| `libretranslate` | open source, zelf te draaien (Docker-image `libretranslate/libretranslate`) | url in `libretranslate_url` |
| `demo` | alleen om te testen: zet `[DE]` voor de Nederlandse tekst | niets |
| leeg | automatisch vertalen uit, alles met de hand | niets |

Let op: met DeepL of LibreTranslate-in-de-cloud gaan de Nederlandse teksten naar die dienst. Het zijn openbare
teksten voor de app, maar overleg met HUA welke dienst ze willen gebruiken.

### Bronnen content
Teksten: *Bronmateriaal_en_info.pdf* (HUA). Beelden: miniaturen van hetutrechtsarchief.nl (link per beeld in de database).
Coördinaten: OpenStreetMap (bruggen exact, tussenliggende plekken geschat).
Lettertype: Akzidenz-Grotesk Next (HUA) is betaald; zonder licentie valt de app terug op Helvetica/Arial.

## Afspraken
- Elke dag committen en pushen; werk op een eigen branch (`feature/...`) en merge via een pull request.
- Taken op het GitHub Projects-bord.
- PHP: altijd prepared statements, uitvoer via `e()`, elke CMS-pagina begint met `requireLogin()`, elk formulier `csrf_field()` + `csrf_check()`.
- JS: data uit de database altijd met `textContent`, nooit `innerHTML`.
