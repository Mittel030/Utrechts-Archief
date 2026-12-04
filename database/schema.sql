SET NAMES utf8mb4;
-- Ontmoet de Oudegracht – databaseschema (zie TO hoofdstuk 4)
-- Importeren: phpMyAdmin (http://localhost:8081 of jouw poort) of
--   docker exec -i <mysql-container> mysql -uroot -proot < database/schema.sql

CREATE DATABASE IF NOT EXISTS oudegracht
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE oudegracht;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS translations, languages, images, locations, route_points, settings, sounds, login_attempts, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','editor') NOT NULL DEFAULT 'editor',
  last_login    DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE locations (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  code         VARCHAR(5)   NOT NULL,
  type         ENUM('brug','locatie') NOT NULL DEFAULT 'locatie',
  title_nl     VARCHAR(150) NOT NULL,
  body_nl      TEXT NULL,
  start_time   DECIMAL(7,2) NOT NULL DEFAULT 0,
  end_time     DECIMAL(7,2) NOT NULL DEFAULT 0,
  lat          DECIMAL(9,6) NULL,
  lng          DECIMAL(9,6) NULL,
  sort_order   INT NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  updated_by   INT NULL,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_locations_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE images (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  location_id INT NOT NULL,
  file_path   VARCHAR(255) NOT NULL,
  archive_url VARCHAR(255) NULL,
  alt_nl      VARCHAR(255) NOT NULL,
  caption_nl  VARCHAR(255) NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_images_location FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE route_points (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  time_sec DECIMAL(7,2) NOT NULL,
  lat      DECIMAL(9,6) NOT NULL,
  lng      DECIMAL(9,6) NOT NULL,
  INDEX idx_time (time_sec)
) ENGINE=InnoDB;

CREATE TABLE settings (
  setting_key VARCHAR(50) PRIMARY KEY,
  value       TEXT NULL                       -- Nederlands; vertalingen staan in `translations`
) ENGINE=InnoDB;

CREATE TABLE sounds (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  sound_key VARCHAR(50) NOT NULL UNIQUE,
  file_path VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Meertaligheid: Nederlands is de brontaal (kolommen *_nl / settings.value),
-- alle andere talen staan per tekst in `translations` (zie src/includes/i18n.php).
CREATE TABLE languages (
  code       VARCHAR(10) PRIMARY KEY,           -- ISO-code: nl, en, de, ...
  name       VARCHAR(50) NOT NULL,              -- naam in de taal zelf (voor de bezoeker): Deutsch
  name_nl    VARCHAR(50) NOT NULL,              -- naam in het Nederlands (voor het CMS): Duits
  is_active  TINYINT(1)  NOT NULL DEFAULT 0,    -- zichtbaar in de app
  sort_order INT         NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE translations (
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

CREATE TABLE login_attempts (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  email        VARCHAR(255) NOT NULL,
  ip_address   VARCHAR(45)  NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempts (email, ip_address, attempted_at)
) ENGINE=InnoDB;
