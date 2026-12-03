SET NAMES utf8mb4;
-- Migratie: van vaste NL/EN-kolommen naar een talentabel + vertalingentabel.
-- Voor een database die al met de oude schema.sql is gemaakt. Eén keer uitvoeren:
--   docker exec -i docker-mysql_db-1 mysql -uroot -proot oudegracht < database/migrations/001-talen.sql
-- Nederlands blijft de brontekst in de gewone tabellen; alle andere talen staan in `translations`.
USE oudegracht;

CREATE TABLE IF NOT EXISTS languages (
  code       VARCHAR(10) PRIMARY KEY,           -- ISO-code: nl, en, de, ...
  name       VARCHAR(50) NOT NULL,              -- naam in de taal zelf (voor de bezoeker): Deutsch
  name_nl    VARCHAR(50) NOT NULL,              -- naam in het Nederlands (voor het CMS): Duits
  is_active  TINYINT(1)  NOT NULL DEFAULT 0,    -- zichtbaar in de app
  sort_order INT         NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS translations (
  entity      VARCHAR(20)  NOT NULL,            -- location | image | setting | ui
  entity_id   VARCHAR(50)  NOT NULL,            -- id van de rij, of de sleutel (setting/ui)
  field       VARCHAR(30)  NOT NULL,            -- title, body, alt, caption, value, text
  lang        VARCHAR(10)  NOT NULL,
  value       TEXT         NOT NULL,
  source_hash CHAR(64)     NOT NULL,            -- sha256 van de Nederlandse tekst bij het vertalen: anders = verouderd
  is_auto     TINYINT(1)   NOT NULL DEFAULT 0,  -- 1 = machinevertaling, nog niet nagekeken
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (entity, entity_id, field, lang),
  INDEX idx_lang (lang),
  CONSTRAINT fk_translations_lang FOREIGN KEY (lang) REFERENCES languages(code) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO languages (code, name, name_nl, is_active, sort_order) VALUES
  ('nl', 'Nederlands', 'Nederlands', 1, 0),
  ('en', 'English', 'Engels', 1, 10);

-- Bestaand Engels overzetten (als nagekeken vertaling)
INSERT IGNORE INTO translations (entity, entity_id, field, lang, value, source_hash, is_auto)
  SELECT 'location', id, 'title', 'en', title_en, SHA2(title_nl, 256), 0 FROM locations WHERE title_en IS NOT NULL AND title_en <> '';
INSERT IGNORE INTO translations (entity, entity_id, field, lang, value, source_hash, is_auto)
  SELECT 'location', id, 'body', 'en', body_en, SHA2(COALESCE(body_nl, ''), 256), 0 FROM locations WHERE body_en IS NOT NULL AND body_en <> '';
INSERT IGNORE INTO translations (entity, entity_id, field, lang, value, source_hash, is_auto)
  SELECT 'image', id, 'alt', 'en', alt_en, SHA2(alt_nl, 256), 0 FROM images WHERE alt_en IS NOT NULL AND alt_en <> '';
INSERT IGNORE INTO translations (entity, entity_id, field, lang, value, source_hash, is_auto)
  SELECT 'image', id, 'caption', 'en', caption_en, SHA2(COALESCE(caption_nl, ''), 256), 0 FROM images WHERE caption_en IS NOT NULL AND caption_en <> '';
INSERT IGNORE INTO translations (entity, entity_id, field, lang, value, source_hash, is_auto)
  SELECT 'setting', setting_key, 'value', 'en', value_en, SHA2(COALESCE(value_nl, ''), 256), 0
  FROM settings WHERE setting_key IN ('intro_text', 'colofon_text') AND value_en IS NOT NULL AND value_en <> '';

-- Vaste knopteksten (src/includes/ui_strings.php) in het Engels
INSERT IGNORE INTO translations (entity, entity_id, field, lang, value, source_hash, is_auto) VALUES
  ('ui', 'title', 'text', 'en', 'Meet the Oudegracht', '408e924823fd29c9989ee572723044e094694be797172ad71d7cb7463f1f286b', 0),
  ('ui', 'subtitle', 'text', 'en', 'A boat trip from 1929, from the Gaardbrug to the Stadhuisbrug', 'c98ec957b71a3730c07f78c8f234712cef6983f5fb0cf29d8ed4f8a65ab862c4', 0),
  ('ui', 'chooseLang', 'text', 'en', 'Choose your language', 'df4620428623ea270408dee0b2a462201a8da984841348441ec6f3751da16cde', 0),
  ('ui', 'colofon', 'text', 'en', 'Credits', 'a74774a71dc2136a72442adaf003b02ff0788f4fd541073fa9c2f94ebb4f4bca', 0),
  ('ui', 'close', 'text', 'en', 'Close', '5a468430f8781796cb0380c01990cef2903893bc452eb721a4f4a2141356b450', 0),
  ('ui', 'start', 'text', 'en', 'Start', 'e4bb9f1ece9af9264a3b9e3913bbdb2cf497457167b14ced5f85688bfde74644', 0),
  ('ui', 'introTitle', 'text', 'en', 'Welcome!', '180f703f75dd2c6e85656f77b45d4c7d4def062940c1d0081d3546936d243b47', 0),
  ('ui', 'play', 'text', 'en', 'Play', 'f16dd415315445c5593b1433d79a86565651b165025bcf2ba6d0db710135ac77', 0),
  ('ui', 'pause', 'text', 'en', 'Pause', 'e3755a905b64d67cac81c76f0b4dbe9d1b82d7aa298c26e18560f5b4fa8bb140', 0),
  ('ui', 'prev', 'text', 'en', 'Previous point', 'a9f5c6ce68b636521d03302dbdddd45483f107aecb66b296a3ffb5681c7f1686', 0),
  ('ui', 'next', 'text', 'en', 'Next point', '809dced0e06a2ad9abf5e309015876930ad9121de23167a9362371b5b8b1cfbb', 0),
  ('ui', 'mute', 'text', 'en', 'Sound on/off', '79a13c179ad6befabd9655c90ec979493d2cf5481ad8a301b8eb40be036c607f', 0),
  ('ui', 'legendBridge', 'text', 'en', 'Bridge', 'd97bf13b41a5186b40cab413ebf6de6fd9e72882af0c521913abdde9037e2b15', 0),
  ('ui', 'legendPlace', 'text', 'en', 'Place along the canal', '289151b4a1b898bff202b8ff5060050e9baec6eb7972b06628f987b2f3c080ba', 0),
  ('ui', 'film', 'text', 'en', 'Film', '113af97940c30181e3251e51d6d091d315c350bdfc3a3f2e0fb09d59ee6ed4e8', 0),
  ('ui', 'map', 'text', 'en', 'Map of the route', '253d9a2c17b96254112c878e4398ede4bbd27863dd299a65dcbcb31f3d2dc439', 0),
  ('ui', 'minimap', 'text', 'en', 'Points along the route', '0a3cba014269d8b0c5547d98ee84b846dbf2b3c72eaf8de1c9345d3d7f8793b0', 0),
  ('ui', 'loadError', 'text', 'en', 'The app could not load. Please try again later.', 'e364db806e7b1d23e41322aa58901c4c46e3dc00edd0368822fadea24e8e82ad', 0);

ALTER TABLE locations DROP COLUMN title_en, DROP COLUMN body_en;
ALTER TABLE images    DROP COLUMN alt_en,   DROP COLUMN caption_en;
ALTER TABLE settings  CHANGE value_nl value TEXT NULL, DROP COLUMN value_en;
