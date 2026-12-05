-- ============================================================
-- Barangay Certificate Request and Issuance System
-- Barangay Bucandala IV, Imus City, Cavite
-- Database: bcrs   (MySQL 5.7+/8.0 or MariaDB 10.4+, as in XAMPP)
-- Import: phpMyAdmin > Import, or run the file in the SQL tab.
-- Matches the six tables of the data model (3NF).
-- ============================================================

DROP DATABASE IF EXISTS bcrs;
CREATE DATABASE bcrs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bcrs;

-- 1) users: every account (resident, clerk or captain)
CREATE TABLE users (
  user_id        INT AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(100) NOT NULL,
  email          VARCHAR(100) NOT NULL,
  password_hash  VARCHAR(255) NOT NULL,
  role           VARCHAR(20)  NOT NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_users_email UNIQUE (email),
  CONSTRAINT ck_users_role CHECK (role IN ('resident','clerk','captain'))
) ENGINE=InnoDB;

-- 2) residents: extra details of resident accounts (1 user : 0..1 resident)
CREATE TABLE residents (
  resident_id   INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT          NOT NULL,
  birthdate     DATE         NOT NULL,
  civil_status  VARCHAR(20)  NOT NULL,
  address       VARCHAR(150) NOT NULL,
  contact_no    VARCHAR(20)  NOT NULL,
  CONSTRAINT uq_residents_user UNIQUE (user_id),
  CONSTRAINT fk_residents_user FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- 3) certificate_types: the three certificates and their fees
CREATE TABLE certificate_types (
  type_id    INT AUTO_INCREMENT PRIMARY KEY,
  type_name  VARCHAR(50)   NOT NULL,
  fee        DECIMAL(8,2)  NOT NULL DEFAULT 0.00,
  CONSTRAINT uq_types_name UNIQUE (type_name),
  CONSTRAINT ck_types_fee CHECK (fee >= 0)
) ENGINE=InnoDB;

-- 4) certificate_requests: one row per request
CREATE TABLE certificate_requests (
  request_id    INT AUTO_INCREMENT PRIMARY KEY,
  request_no    VARCHAR(20)  NOT NULL,
  resident_id   INT          NOT NULL,
  type_id       INT          NOT NULL,
  purpose       VARCHAR(200) NOT NULL,
  status        VARCHAR(20)  NOT NULL DEFAULT 'Pending',
  requested_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_requests_no UNIQUE (request_no),
  CONSTRAINT fk_requests_resident FOREIGN KEY (resident_id) REFERENCES residents(resident_id),
  CONSTRAINT fk_requests_type FOREIGN KEY (type_id) REFERENCES certificate_types(type_id),
  CONSTRAINT ck_requests_status CHECK (status IN
    ('Pending','For Approval','Approved','Rejected','Released','Cancelled')),
  INDEX idx_requests_queue (status, requested_at),
  INDEX idx_requests_dup (resident_id, type_id, status)
) ENGINE=InnoDB;

-- 5) request_reviews: one row per decision (never updated or deleted)
CREATE TABLE request_reviews (
  review_id    INT AUTO_INCREMENT PRIMARY KEY,
  request_id   INT          NOT NULL,
  reviewer_id  INT          NOT NULL,
  stage        VARCHAR(10)  NOT NULL,
  decision     VARCHAR(10)  NOT NULL,
  remarks      VARCHAR(200) NULL,
  decided_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reviews_request FOREIGN KEY (request_id) REFERENCES certificate_requests(request_id),
  CONSTRAINT fk_reviews_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(user_id),
  CONSTRAINT ck_reviews_stage CHECK (stage IN ('clerk','captain')),
  CONSTRAINT ck_reviews_decision CHECK (decision IN ('forward','approve','reject'))
) ENGINE=InnoDB;

-- 6) releases: at most one row per request (UNIQUE request_id)
CREATE TABLE releases (
  release_id   INT AUTO_INCREMENT PRIMARY KEY,
  request_id   INT           NOT NULL,
  released_by  INT           NOT NULL,
  or_number    VARCHAR(20)   NOT NULL,
  amount_paid  DECIMAL(8,2)  NOT NULL,
  claimed_by   VARCHAR(100)  NOT NULL,
  released_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_releases_request UNIQUE (request_id),
  CONSTRAINT fk_releases_request FOREIGN KEY (request_id) REFERENCES certificate_requests(request_id),
  CONSTRAINT fk_releases_staff FOREIGN KEY (released_by) REFERENCES users(user_id),
  CONSTRAINT ck_releases_amount CHECK (amount_paid >= 0)
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Fees are ASSUMED. Replace them with the barangay's real fees before the exam.
INSERT INTO certificate_types (type_name, fee) VALUES
  ('Barangay Clearance',        50.00),
  ('Certificate of Residency',  50.00),
  ('Certificate of Indigency',   0.00);

-- Staff accounts are created in advance (not through registration).
-- Demo logins (change them):
--   clerk@bucandala4.test     / Clerk@123
--   captain@bucandala4.test   / Captain@123
--   resident@bucandala4.test  / Resident@123   (demo resident for testing)
-- To make your own hash:  php -r "echo password_hash('YourPassword', PASSWORD_DEFAULT);"
INSERT INTO users (full_name, email, password_hash, role) VALUES
  ('Barangay Clerk',  'clerk@bucandala4.test',    '$2y$10$NxfP2bQ6kquEAEhWFWG0gexUbQHeVMtq5ggBxBPXgEBVMp6mTO0Ba', 'clerk'),
  ('Sample Captain', 'captain@bucandala4.test',  '$2y$10$29g/KPysM1L72FleGuSeLONuQnQDRFrtghpWw5RJ2HoaIGjyEZnEm', 'captain'),
  ('Juan Dela Cruz',  'resident@bucandala4.test', '$2y$10$iNjoO.2B.5odCWc6hXCtseJVluihp1qzd9jbjSeFk2aqslJl5hKfC', 'resident');

INSERT INTO residents (user_id, birthdate, civil_status, address, contact_no)
SELECT user_id, '2000-01-15', 'Single', 'Blk 1 Lot 2, Bucandala IV, Imus City, Cavite', '09171234567'
FROM users WHERE email = 'resident@bucandala4.test';

-- ============================================================
-- OPTIONAL HARDENING: make saved decisions truly uneditable.
-- NOTE: if you turn these triggers on, drop them again before running reset_demo.sql,
-- because that file deletes from request_reviews:
--   DROP TRIGGER trg_reviews_no_update;  DROP TRIGGER trg_reviews_no_delete;
-- In phpMyAdmin's SQL tab, set the Delimiter box to $$ before running.
-- ============================================================
-- DELIMITER $$
-- CREATE TRIGGER trg_reviews_no_update BEFORE UPDATE ON request_reviews
-- FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reviews cannot be edited'; END$$
-- CREATE TRIGGER trg_reviews_no_delete BEFORE DELETE ON request_reviews
-- FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reviews cannot be deleted'; END$$
-- DELIMITER ;
