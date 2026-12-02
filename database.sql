-- ============================================================
-- Civic Issue Reporting & Tracking System  |  database.sql
-- MySQL 5.7+ / 8.x  |  Import via phpMyAdmin or: mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS civic_tracker
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE civic_tracker;

-- Clean re-import (children first because of foreign keys)
DROP TABLE IF EXISTS upvotes;
DROP TABLE IF EXISTS issues;
DROP TABLE IF EXISTS users;

-- ------------------------------------------------------------
-- users
-- ------------------------------------------------------------
CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(150) NOT NULL,
  password    VARCHAR(255) NOT NULL,              -- password_hash() output
  role        ENUM('citizen','admin') NOT NULL DEFAULT 'citizen',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- issues
-- ------------------------------------------------------------
CREATE TABLE issues (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id          INT UNSIGNED NOT NULL,
  title            VARCHAR(150) NOT NULL,
  category         ENUM('Pothole','Garbage','Streetlight','Water Leakage','Other') NOT NULL,
  description      TEXT NOT NULL,
  image_path       VARCHAR(255) DEFAULT NULL,      -- e.g. uploads/issue_ab12cd.jpg
  latitude         DECIMAL(10,7) NOT NULL,
  longitude        DECIMAL(10,7) NOT NULL,
  status           ENUM('Pending','In Progress','Resolved') NOT NULL DEFAULT 'Pending',
  admin_note       TEXT DEFAULT NULL,              -- resolution note
  resolved_image   VARCHAR(255) DEFAULT NULL,      -- "After" photo
  upvote_count     INT UNSIGNED NOT NULL DEFAULT 0, -- denormalized for fast sorting
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_issues_status (status),
  KEY idx_issues_category (category),
  KEY idx_issues_created (created_at),
  CONSTRAINT fk_issues_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- upvotes  (UNIQUE pair = one upvote per user per issue)
-- ------------------------------------------------------------
CREATE TABLE upvotes (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  issue_id    INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_upvote_user_issue (user_id, issue_id),
  CONSTRAINT fk_upvotes_user
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_upvotes_issue
    FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Default admin account
--   email:    admin@civic.local
--   password: Admin@123      (change after first login!)
-- ------------------------------------------------------------
INSERT INTO users (name, email, password, role) VALUES
('Site Admin', 'admin@civic.local',
 '$2y$10$XedbROzkHYCBPv1pNldFN.u2PcfjIJ/4bH4cpJ.EWBz5SjjtkOVi2',
 'admin');
