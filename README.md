# Ontmoet de Oudegracht

Interactieve webapp + CMS voor de tentoonstelling *Ontmoet de Oudegracht* van Het Utrechts Archief (module 6.1, GLU).
Film uit 1929 (Gaardbrug → Stadhuisbrug) met een meelopende kaart, info per punt en een eigen CMS.
Het volledige ontwerp staat in het Technisch Ontwerp (`docs/`).

**Team:** Mittel & Bas · **Opdrachtgever:** Ellen Blom (HUA) · **Eindpresentatie:** ma 7 december 2026, HUA

## Stack
HTML · Tailwind CSS v4 (standalone CLI, geen Node) · vanilla JS (ES-modules) · Leaflet 1.9 · PHP 8.2+ (geen framework) · MySQL via PDO

## Lokaal draaien (school-Docker in `C:\Docker`)
1. Zet Docker aan: `docker compose up -d` in `C:\Docker` (vanuit PowerShell).
2. Database: importeer `database/schema.sql` en daarna `database/seed.sql` in phpMyAdmin.
3. Config: kopieer `src/includes/config.example.php` naar `src/includes/config.php` (host `mysql_db`, user/pass `root`).
4. Video: zet `oudegracht-1929.mp4` in `src/public/assets/video/` (staat niet in Git, te groot).
5. CSS bouwen: download de [Tailwind standalone CLI](https://github.com/tailwindlabs/tailwindcss/releases/latest) (`tailwindcss-windows-x64.exe`, hernoem naar `tailwindcss.exe`, zet in de repo-root) en draai
   `./tailwindcss.exe -i src/public/assets/css/input.css -o src/public/assets/css/output.css --watch`
   en commit `output.css`.
6. CMS-account aanmaken:
   `docker exec -it fpm php /var/www/html/Utrechts-Archief/tools/create-admin.php "Naam" jij@voorbeeld.nl admin`
7. Open
   - webapp: http://localhost/Utrechts-Archief/src/public/
   - CMS: http://localhost/Utrechts-Archief/src/public/cms/

## Mappen
```
database/        schema.sql, seed.sql
docs/            debriefing, TO, planning, offerte, testrapport
tools/           create-admin.php
src/includes/    config, db, auth, csrf, helpers (buiten de webroot)
src/public/      webroot
  index.html     de webapp (1 pagina)
  assets/js/     main + modules (api, video, map, minimap, infopanel, modal, sound, i18n, idle)
  api/           locations.php, route.php, settings.php (alleen JSON, alleen lezen)
  cms/           login, dashboard, locatie bewerken, ...
  uploads/       via het CMS (PHP uitvoeren geblokkeerd)
```

## Status van de basis
| Onderdeel | Status |
|---|---|
| Database (7 tabellen) + seed | ✅ basis, **seed-tijden/coördinaten zijn placeholders** |
| API: locations, route, settings | ✅ |
| Webapp: video ↔ kaart ↔ infopaneel ↔ minimap synchroon | ✅ basis |
| Intro, colofon, beeld-pop-up, geluid, taal, demomodus | ✅ basis |
| CMS: login (rate-limit, CSRF, sessie-timeout), dashboard, locatie bewerken | ✅ basis |
| CMS: video + "Gebruik huidige tijd", positie via kaart | ⬜ |
| CMS: beelden uploaden (finfo, 5 MB, random naam), sorteren | ⬜ |
| CMS: route, instellingen, geluiden, gebruikers (admin) | ⬜ |
| Huisstijl HUA (kleuren/font/logo in `@theme`), boot-icoon | ⬜ |
| Echte content uit bronmateriaal | ⬜ |
| Testplan T01–T22, testrapport | ⬜ |

## Afspraken
- Elke dag committen en pushen; werk op een eigen branch (`feature/...`) en merge via een pull request.
- Taken op het GitHub Projects-bord.
- PHP: altijd prepared statements, uitvoer via `e()`, elke CMS-pagina begint met `requireLogin()`, elk formulier `csrf_field()` + `csrf_check()`.
- JS: data uit de database altijd met `textContent`, nooit `innerHTML`.
