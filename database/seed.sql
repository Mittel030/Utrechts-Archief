SET NAMES utf8mb4;
-- Startdata. LET OP: tijden en coördinaten zijn PLACEHOLDERS.
-- Vervang ze met de echte waarden uit Bronmateriaal_en_info.pdf (of via het CMS).
USE oudegracht;

INSERT INTO locations (code, type, title_nl, title_en, body_nl, body_en, start_time, end_time, lat, lng, sort_order, is_published) VALUES
('1',  'brug',    'Gaardbrug',              'Gaardbrug',             'TODO: tekst uit bronmateriaal.', 'TODO: text from source material.',   0,  20, 52.086400, 5.123300, 10, 1),
('1a', 'locatie', 'Middeleeuwse werven',    'Medieval wharves',      'TODO: tekst uit bronmateriaal.', 'TODO: text from source material.',  20,  40, 52.087300, 5.122600, 20, 1),
('1b', 'locatie', 'Café De Postillon',      'Café De Postillon',     'TODO: tekst uit bronmateriaal.', 'TODO: text from source material.',  40,  60, 52.088000, 5.122000, 30, 1),
('2',  'brug',    'Maartensbrug',           'Maartensbrug',          'TODO: tekst uit bronmateriaal.', 'TODO: text from source material.',  60,  90, 52.089100, 5.121300, 40, 1),
('5',  'brug',    'Stadhuisbrug',           'Stadhuisbrug',          'TODO: tekst uit bronmateriaal.', 'TODO: text from source material.',  90, 120, 52.091400, 5.119100, 90, 1);
-- TODO: overige punten (3, 4, 2a, ...) toevoegen uit het bronmateriaal.

-- Ruwe route (placeholder): ongeveer 1 punt per 10 s; later via CMS > Route verfijnen (2–5 s).
INSERT INTO route_points (time_sec, lat, lng) VALUES
(  0, 52.086400, 5.123300),
( 20, 52.087300, 5.122600),
( 40, 52.088000, 5.122000),
( 60, 52.089100, 5.121300),
( 90, 52.090300, 5.120200),
(120, 52.091400, 5.119100);

INSERT INTO settings (setting_key, value_nl, value_en) VALUES
('intro_text',   'Vaar mee over de Oudegracht in 1929! Tik op afspelen, of tik op een punt op de kaart.', 'Sail along the Oudegracht in 1929! Tap play, or tap a point on the map.'),
('colofon_text', 'Deze app is gemaakt voor Het Utrechts Archief door Mittel en Bas (Grafisch Lyceum Utrecht).', 'This app was made for Het Utrechts Archief by Mittel and Bas (Grafisch Lyceum Utrecht).'),
('idle_timeout', '60', '60');

INSERT INTO sounds (sound_key, file_path, is_active) VALUES
('tap', NULL, 1), ('point', NULL, 1), ('bridge', NULL, 1);

-- Geen standaard-gebruiker met wachtwoord in Git: maak een admin aan met tools/create-admin.php
