-- ============================================================
-- database/reset_demo.sql
-- Puts the database "bcrs" back to a known DEMO state.
--
-- First time: import schema.sql, then import this file.
-- Before a demo: import only this file.
--
-- If you turned on the optional triggers at the end of schema.sql, drop them first
-- (DROP TRIGGER trg_reviews_no_update; DROP TRIGGER trg_reviews_no_delete;),
-- because this file deletes from request_reviews.
--
-- WARNING: it deletes EVERY account, request, review and release in bcrs.
-- The tables themselves are not changed. Proof files in uploads/ are not touched (the demo has none).
-- All dates are counted back from the moment you run it, so the
-- "this month" numbers are never empty. All people are fictional.
-- ============================================================

USE bcrs;
SET NAMES utf8mb4;
SET time_zone = '+08:00';

SET @now = NOW();
SET @month_start = CAST(DATE_FORMAT(@now, '%Y-%m-01') AS DATETIME);
SET @last_month  = @month_start - INTERVAL 230 HOUR; -- 10:00 AM, inside the previous month

-- Empty all tables. Child tables go first, so no foreign key is ever broken.
-- (TRUNCATE would fail here: phpMyAdmin keeps foreign key checks switched on.)
DELETE FROM activity_logs;
DELETE FROM releases;
DELETE FROM request_reviews;
DELETE FROM certificate_requests;
DELETE FROM residents;
DELETE FROM users;
DELETE FROM certificate_types;

-- Start the ID numbers at 1 again
ALTER TABLE activity_logs        AUTO_INCREMENT = 1;
ALTER TABLE releases             AUTO_INCREMENT = 1;
ALTER TABLE request_reviews      AUTO_INCREMENT = 1;
ALTER TABLE certificate_requests AUTO_INCREMENT = 1;
ALTER TABLE residents            AUTO_INCREMENT = 1;
ALTER TABLE users                AUTO_INCREMENT = 1;
ALTER TABLE certificate_types    AUTO_INCREMENT = 1;

INSERT INTO certificate_types (type_id, type_name, fee) VALUES
  (1, 'Barangay Clearance',       50.00),
  (2, 'Certificate of Residency', 50.00),
  (3, 'Certificate of Indigency',  0.00);

-- Passwords: Clerk@123, Captain@123 and Resident@123 (both residents)
INSERT INTO users (user_id, full_name, email, password_hash, role) VALUES
  (1, 'Barangay Clerk',  'clerk@bucandala4.test',    '$2y$10$NxfP2bQ6kquEAEhWFWG0gexUbQHeVMtq5ggBxBPXgEBVMp6mTO0Ba', 'clerk'),
  (2, 'Sample Captain',  'captain@bucandala4.test',  '$2y$10$29g/KPysM1L72FleGuSeLONuQnQDRFrtghpWw5RJ2HoaIGjyEZnEm', 'captain'),
  (3, 'Juan Dela Cruz',  'resident@bucandala4.test', '$2y$10$iNjoO.2B.5odCWc6hXCtseJVluihp1qzd9jbjSeFk2aqslJl5hKfC', 'resident'),
  (4, 'Maria Santos',    'maria@bucandala4.test',    '$2y$10$iNjoO.2B.5odCWc6hXCtseJVluihp1qzd9jbjSeFk2aqslJl5hKfC', 'resident');

INSERT INTO residents (resident_id, user_id, birthdate, civil_status, address, contact_no) VALUES
  (1, 3, '2000-01-15', 'Single',  'Blk 1 Lot 2, Bucandala IV, Imus City, Cavite', '09171234567'),
  (2, 4, '1992-08-03', 'Married', 'Blk 7 Lot 12, Bucandala IV, Imus City, Cavite', '09189876543');

-- Requests, oldest first. The request numbers are filled in below.
INSERT INTO certificate_requests
  (request_id, request_no, resident_id, type_id, purpose, status, requested_at, added_by) VALUES
  ( 1, 'TMP-1',  1, 1, 'Pre-employment requirement',              'Released',     @last_month - INTERVAL 3 DAY, 3),
  ( 2, 'TMP-2',  1, 3, 'Medical assistance application',          'Rejected',     @now - INTERVAL 168 HOUR, 3),
  ( 3, 'TMP-3',  2, 2, 'School enrollment requirement',           'Released',     @now - INTERVAL 144 HOUR, 4),
  ( 4, 'TMP-4',  2, 1, 'Loan',                                    'Rejected',     @now - INTERVAL 132 HOUR, 4),
  ( 5, 'TMP-5',  1, 2, 'Postal ID application',                   'Cancelled',    @now - INTERVAL 120 HOUR, 3),
  ( 6, 'TMP-6',  1, 1, 'Bank account opening',                    'Released',     @now - INTERVAL 108 HOUR, 3),
  ( 7, 'TMP-7',  2, 3, 'Scholarship application',                 'Approved',     @now - INTERVAL 96 HOUR, 4),
  ( 8, 'TMP-8',  1, 1, 'Business permit application',             'Approved',     @now - INTERVAL 72 HOUR, 3),
  ( 9, 'TMP-9',  2, 1, 'Local employment requirement',            'For Approval', @now - INTERVAL 60 HOUR, 4),
  (10, 'TMP-10', 1, 3, 'Financial assistance for hospital bills', 'For Approval', @now - INTERVAL 48 HOUR, 3),
  (11, 'TMP-11', 2, 2, 'Passport application',                    'Pending',      @now - INTERVAL 24 HOUR, 4),
  (12, 'TMP-12', 1, 1, 'Police clearance requirement',            'Pending',      @now - INTERVAL 5 HOUR, 3),
  (13, 'TMP-13', 2, 3, 'Burial assistance application',           'Pending',      @now - INTERVAL 1 HOUR, 4);

-- BRG-<year>-<id with 5 digits>, the same format the system uses
UPDATE certificate_requests
SET request_no = CONCAT('BRG-', YEAR(requested_at), '-', LPAD(request_id, 5, '0'));

-- Decisions that explain each status (user 1 = clerk, user 2 = captain)
INSERT INTO request_reviews (request_id, reviewer_id, stage, decision, remarks, decided_at) VALUES
  ( 1, 1, 'clerk',   'forward', NULL, @last_month - INTERVAL 2 DAY),
  ( 1, 2, 'captain', 'approve', NULL, @last_month - INTERVAL 1 DAY),
  ( 2, 1, 'clerk',   'forward', NULL, @now - INTERVAL 160 HOUR),
  ( 2, 2, 'captain', 'reject',  'Please bring proof of income to the barangay hall, then send a new request.', @now - INTERVAL 150 HOUR),
  ( 3, 1, 'clerk',   'forward', NULL, @now - INTERVAL 120 HOUR),
  ( 3, 2, 'captain', 'approve', NULL, @now - INTERVAL 96 HOUR),
  ( 4, 1, 'clerk',   'reject',  'Please name the office or company that needs the certificate.', @now - INTERVAL 126 HOUR),
  ( 6, 1, 'clerk',   'forward', NULL, @now - INTERVAL 96 HOUR),
  ( 6, 2, 'captain', 'approve', NULL, @now - INTERVAL 72 HOUR),
  ( 7, 1, 'clerk',   'forward', NULL, @now - INTERVAL 70 HOUR),
  ( 7, 2, 'captain', 'approve', NULL, @now - INTERVAL 26 HOUR),
  ( 8, 1, 'clerk',   'forward', NULL, @now - INTERVAL 50 HOUR),
  ( 8, 2, 'captain', 'approve', NULL, @now - INTERVAL 20 HOUR),
  ( 9, 1, 'clerk',   'forward', NULL, @now - INTERVAL 23 HOUR),
  (10, 1, 'clerk',   'forward', NULL, @now - INTERVAL 18 HOUR);

-- One release last month, two this month (never before the 1st of this month)
INSERT INTO releases (request_id, released_by, or_number, amount_paid, claimed_by, released_at) VALUES
  (1, 1, 'OR-100101', 50.00, 'Juan Dela Cruz', @last_month),
  (3, 1, 'OR-100102', 50.00, 'Maria Santos',   GREATEST(@month_start, @now - INTERVAL 3 HOUR)),
  (6, 1, 'OR-100103', 50.00, 'Juan Dela Cruz', GREATEST(@month_start, @now - INTERVAL 2 HOUR));


-- ---------------------------------------------------------------------------
-- Activity log for the demo records, made from the dates above, so the Activity
-- page is not empty. (The program writes these rows itself from now on.)
-- ---------------------------------------------------------------------------
INSERT INTO activity_logs (user_id, user_name, user_role, action, target, target_id, details, logged_at)
SELECT u.user_id, u.full_name, u.role, 'insert', 'certificate_requests', cr.request_id,
       CONCAT('Submitted ', cr.request_no, ': ', ct.type_name, ' (', cr.purpose, ')'), cr.requested_at
FROM certificate_requests cr
JOIN users u ON u.user_id = cr.added_by
JOIN certificate_types ct ON ct.type_id = cr.type_id;

INSERT INTO activity_logs (user_id, user_name, user_role, action, target, target_id, details, logged_at)
SELECT u.user_id, u.full_name, u.role, 'insert', 'request_reviews', rv.review_id,
       CONCAT(CASE rv.decision WHEN 'forward' THEN 'Forwarded ' WHEN 'approve' THEN 'Approved ' ELSE 'Rejected ' END,
              cr.request_no, IF(rv.remarks IS NULL, '', CONCAT(': ', rv.remarks))), rv.decided_at
FROM request_reviews rv
JOIN certificate_requests cr ON cr.request_id = rv.request_id
JOIN users u ON u.user_id = rv.reviewer_id;

INSERT INTO activity_logs (user_id, user_name, user_role, action, target, target_id, details, logged_at)
SELECT u.user_id, u.full_name, u.role, 'insert', 'releases', rl.release_id,
       CONCAT('Released ', cr.request_no, ' (receipt ', rl.or_number, ', claimed by ', rl.claimed_by, ')'), rl.released_at
FROM releases rl
JOIN certificate_requests cr ON cr.request_id = rl.request_id
JOIN users u ON u.user_id = rl.released_by;

INSERT INTO activity_logs (user_id, user_name, user_role, action, target, target_id, details, logged_at)
SELECT u.user_id, u.full_name, u.role, 'update', 'certificate_requests', cr.request_id,
       CONCAT('Cancelled ', cr.request_no), cr.requested_at + INTERVAL 2 HOUR
FROM certificate_requests cr
JOIN users u ON u.user_id = cr.added_by
WHERE cr.status = 'Cancelled';
