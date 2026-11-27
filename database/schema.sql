SET NAMES utf8mb4;
-- Ontmoet de Oudegracht – databaseschema (zie TO hoofdstuk 4)
-- Importeren: phpMyAdmin (http://localhost:8081 of jouw poort) of
--   docker exec -i <mysql-container> mysql -uroot -proot < database/schema.sql

CREATE DATABASE IF NOT EXISTS oudegracht
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE oudegracht;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS images, locations, route_points, settings, sounds, login_attempts, users;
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
  title_en     VARCHAR(150) NULL,
  body_nl      TEXT NULL,
  body_en      TEXT NULL,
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
  alt_en      VARCHAR(255) NULL,
  caption_nl  VARCHAR(255) NULL,
  caption_en  VARCHAR(255) NULL,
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
  value_nl    TEXT NULL,
  value_en    TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE sounds (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  sound_key VARCHAR(50) NOT NULL UNIQUE,
  file_path VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE login_attempts (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  email        VARCHAR(255) NOT NULL,
  ip_address   VARCHAR(45)  NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_attempts (email, ip_address, attempted_at)
) ENGINE=InnoDB;
