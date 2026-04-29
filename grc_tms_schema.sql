-- ════════════════════════════════════════════════════════════════
--  GRC Teacher Load Management System — Database Schema v2.0
--  School  : Global Reciprocal Colleges
--  Build   : Simplified CSV-Import + One-Click Auto-Assign
--  Engine  : MySQL 5.7+ / MariaDB 10.3+
-- ════════════════════════════════════════════════════════════════

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ── Create & use database ──────────────────────────────────────
CREATE DATABASE IF NOT EXISTS `grc_tms`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `grc_tms`;

-- ════════════════════════════════════════════════════════════════
--  TABLE: users
--  System login accounts
-- ════════════════════════════════════════════════════════════════
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`            INT           NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(50)   NOT NULL,
  `password_hash` VARCHAR(255)  NOT NULL,
  `full_name`     VARCHAR(100)  NOT NULL,
  `role`          ENUM('admin','program_chair','viewer')
                                NOT NULL DEFAULT 'program_chair',
  `created_at`    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════
--  TABLE: teachers
--  Imported from CSV. One row per faculty member.
-- ════════════════════════════════════════════════════════════════
DROP TABLE IF EXISTS `teachers`;
CREATE TABLE `teachers` (
  `id`          INT           NOT NULL AUTO_INCREMENT,
  `employee_id` VARCHAR(20)   NOT NULL  COMMENT 'e.g. GRC-001',
  `full_name`   VARCHAR(100)  NOT NULL,
  `email`       VARCHAR(100)  DEFAULT NULL,
  `department`  VARCHAR(100)  DEFAULT NULL,
  `position`    VARCHAR(50)   NOT NULL DEFAULT 'Instructor',
  `max_units`   INT           NOT NULL DEFAULT 21
                              COMMENT 'Maximum teaching units per semester',
  `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employee_id` (`employee_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════
--  TABLE: teacher_expertise
--  Subject areas each teacher is qualified to handle.
--  Populated from the `expertise` column in the teachers CSV
--  (pipe-separated list, e.g. "Computer Science|Mathematics").
-- ════════════════════════════════════════════════════════════════
DROP TABLE IF EXISTS `teacher_expertise`;
CREATE TABLE `teacher_expertise` (
  `id`           INT          NOT NULL AUTO_INCREMENT,
  `teacher_id`   INT          NOT NULL,
  `subject_area` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_te_teacher` (`teacher_id`),
  KEY `idx_te_area`    (`subject_area`),
  CONSTRAINT `fk_te_teacher`
    FOREIGN KEY (`teacher_id`)
    REFERENCES `teachers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════
--  TABLE: teacher_availability
--  Days and time windows when a teacher is free to teach.
--  Populated from `available_days`, `time_start`, `time_end`
--  columns in the teachers CSV.
-- ════════════════════════════════════════════════════════════════
DROP TABLE IF EXISTS `teacher_availability`;
CREATE TABLE `teacher_availability` (
  `id`          INT  NOT NULL AUTO_INCREMENT,
  `teacher_id`  INT  NOT NULL,
  `day_of_week` ENUM('Monday','Tuesday','Wednesday','Thursday',
                     'Friday','Saturday','Sunday') NOT NULL,
  `time_start`  TIME NOT NULL COMMENT 'e.g. 07:00:00',
  `time_end`    TIME NOT NULL COMMENT 'e.g. 20:00:00',
  PRIMARY KEY (`id`),
  KEY `idx_ta_teacher` (`teacher_id`),
  KEY `idx_ta_day`     (`day_of_week`),
  CONSTRAINT `fk_ta_teacher`
    FOREIGN KEY (`teacher_id`)
    REFERENCES `teachers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════
--  TABLE: subjects
--  Master subject catalog.
--  Imported from the subjects CSV.
-- ════════════════════════════════════════════════════════════════
DROP TABLE IF EXISTS `subjects`;
CREATE TABLE `subjects` (
  `id`            INT          NOT NULL AUTO_INCREMENT,
  `subject_code`  VARCHAR(20)  NOT NULL  COMMENT 'e.g. CS101',
  `subject_name`  VARCHAR(150) NOT NULL,
  `units`         INT          NOT NULL DEFAULT 3,
  `subject_area`  VARCHAR(100) NOT NULL
                               COMMENT 'Must match teacher expertise for priority matching',
  `year_level`    VARCHAR(20)  NOT NULL DEFAULT '1st Year',
  `semester`      ENUM('1st Semester','2nd Semester','Summer')
                               NOT NULL DEFAULT '1st Semester',
  `prerequisites` VARCHAR(255) NOT NULL DEFAULT 'None',
  `description`   TEXT         DEFAULT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subject_code` (`subject_code`),
  KEY `idx_sub_area`     (`subject_area`),
  KEY `idx_sub_semester` (`semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════
--  TABLE: schedules
--  A specific class section — subject + section + time + room.
--  Imported from the subjects CSV (one row per section).
-- ════════════════════════════════════════════════════════════════
DROP TABLE IF EXISTS `schedules`;
CREATE TABLE `schedules` (
  `id`            INT         NOT NULL AUTO_INCREMENT,
  `subject_id`    INT         NOT NULL,
  `section`       VARCHAR(20) NOT NULL COMMENT 'e.g. CS1A, IT2B',
  `days`          VARCHAR(50) NOT NULL COMMENT 'e.g. MWF, TTh, Sat',
  `time_start`    TIME        NOT NULL,
  `time_end`      TIME        NOT NULL,
  `room`          VARCHAR(50) DEFAULT NULL,
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2024-2025',
  `semester`      ENUM('1st Semester','2nd Semester','Summer')
                              NOT NULL DEFAULT '1st Semester',
  `status`        ENUM('open','assigned','closed')
                              NOT NULL DEFAULT 'open',
  `created_at`    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sc_subject`  (`subject_id`),
  KEY `idx_sc_semester` (`semester`, `academic_year`),
  CONSTRAINT `fk_sc_subject`
    FOREIGN KEY (`subject_id`)
    REFERENCES `subjects` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ════════════════════════════════════════════════════════════════
--  TABLE: assignments
--  Links a teacher to a schedule section.
--  Created by the auto-assign algorithm or manual override.
--  Stores full audit trail: rationale, who assigned, when.
-- ════════════════════════════════════════════════════════════════
DROP TABLE IF EXISTS `assignments`;
CREATE TABLE `assignments` (
  `id`                 INT  NOT NULL AUTO_INCREMENT,
  `schedule_id`        INT  NOT NULL,
  `teacher_id`         INT  NOT NULL,
  `rationale`          ENUM('expertise_match',
                            'availability_only',
                            'manual_override')
                            NOT NULL DEFAULT 'expertise_match'
                            COMMENT 'How this assignment was determined',
  `rationale_detail`   TEXT DEFAULT NULL
                            COMMENT 'Algorithm explanation text',
  `override_reason`    TEXT DEFAULT NULL
                            COMMENT 'Required when is_manual_override = 1',
  `is_manual_override` TINYINT(1) NOT NULL DEFAULT 0,
  `assigned_by`        INT  NOT NULL COMMENT 'users.id',
  `status`             ENUM('active','cancelled')
                            NOT NULL DEFAULT 'active',
  `created_at`         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                            ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_asgn_schedule` (`schedule_id`),
  KEY `idx_asgn_teacher`  (`teacher_id`),
  KEY `idx_asgn_status`   (`status`),
  CONSTRAINT `fk_asgn_schedule`
    FOREIGN KEY (`schedule_id`)
    REFERENCES `schedules` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_asgn_teacher`
    FOREIGN KEY (`teacher_id`)
    REFERENCES `teachers` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_asgn_user`
    FOREIGN KEY (`assigned_by`)
    REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ════════════════════════════════════════════════════════════════
--  DEFAULT SEED DATA
-- ════════════════════════════════════════════════════════════════

-- Admin user  (password = admin123, hashed with PASSWORD_BCRYPT)
INSERT INTO `users` (`username`, `password_hash`, `full_name`, `role`) VALUES
('admin',
 '$2y$10$TKh8H1.PfunNaFeAqNvXY.V7yMT4TtCimbnS9FRH0kxlmNxJFMO0a',
 'Administrator', 'admin'),
('program_chair',
 '$2y$10$TKh8H1.PfunNaFeAqNvXY.V7yMT4TtCimbnS9FRH0kxlmNxJFMO0a',
 'Program Chair', 'program_chair');
-- NOTE: The hash above may not match on all systems.
--       Run install.php to properly generate PHP bcrypt hashes.
--       Default password for both accounts: admin123


-- ════════════════════════════════════════════════════════════════
--  USEFUL VIEWS
-- ════════════════════════════════════════════════════════════════

-- Live teacher load summary
CREATE OR REPLACE VIEW `v_teacher_load` AS
SELECT
  t.id              AS teacher_id,
  t.employee_id,
  t.full_name,
  t.department,
  t.max_units,
  sc.semester,
  sc.academic_year,
  COUNT(a.id)                       AS sections_count,
  COALESCE(SUM(sub.units), 0)       AS total_units,
  t.max_units - COALESCE(SUM(sub.units), 0) AS remaining_units,
  CASE
    WHEN COALESCE(SUM(sub.units), 0) > 27 THEN 'OVERLOAD'
    WHEN COALESCE(SUM(sub.units), 0) > 21 THEN 'OVER_POLICY'
    WHEN COALESCE(SUM(sub.units), 0) >= 15 THEN 'FULL'
    ELSE 'NORMAL'
  END AS load_status
FROM `teachers` t
LEFT JOIN `assignments` a   ON a.teacher_id = t.id AND a.status = 'active'
LEFT JOIN `schedules`   sc  ON sc.id         = a.schedule_id
LEFT JOIN `subjects`    sub ON sub.id        = sc.subject_id
WHERE t.status = 'active'
GROUP BY t.id, t.employee_id, t.full_name, t.department,
         t.max_units, sc.semester, sc.academic_year;

-- Full assignment report view
CREATE OR REPLACE VIEW `v_assignment_report` AS
SELECT
  a.id              AS assignment_id,
  t.employee_id,
  t.full_name       AS teacher_name,
  t.department,
  t.position,
  t.max_units,
  sub.subject_code,
  sub.subject_name,
  sub.units,
  sub.subject_area,
  sc.section,
  sc.days,
  sc.time_start,
  sc.time_end,
  sc.room,
  sc.semester,
  sc.academic_year,
  a.rationale,
  a.rationale_detail,
  a.is_manual_override,
  a.override_reason,
  u.full_name       AS assigned_by_name,
  a.created_at      AS assigned_at,
  a.status          AS assignment_status
FROM `assignments` a
JOIN `teachers`  t   ON a.teacher_id   = t.id
JOIN `schedules` sc  ON a.schedule_id  = sc.id
JOIN `subjects`  sub ON sc.subject_id  = sub.id
JOIN `users`     u   ON a.assigned_by  = u.id;

-- All unassigned sections
CREATE OR REPLACE VIEW `v_unassigned` AS
SELECT
  sc.id,
  sc.section,
  sc.days,
  sc.time_start,
  sc.time_end,
  sc.room,
  sc.semester,
  sc.academic_year,
  sub.subject_code,
  sub.subject_name,
  sub.units,
  sub.subject_area
FROM `schedules` sc
JOIN `subjects` sub ON sc.subject_id = sub.id
WHERE NOT EXISTS (
  SELECT 1 FROM `assignments` a
  WHERE a.schedule_id = sc.id AND a.status = 'active'
);

-- Expertise match quality per assignment
CREATE OR REPLACE VIEW `v_match_quality` AS
SELECT
  sc.semester,
  sc.academic_year,
  COUNT(*) AS total_assignments,
  SUM(a.rationale = 'expertise_match')   AS expertise_matches,
  SUM(a.rationale = 'availability_only') AS availability_only,
  SUM(a.rationale = 'manual_override')   AS manual_overrides,
  ROUND(SUM(a.rationale = 'expertise_match') / COUNT(*) * 100, 1) AS expertise_pct
FROM `assignments` a
JOIN `schedules` sc ON a.schedule_id = sc.id
WHERE a.status = 'active'
GROUP BY sc.semester, sc.academic_year;


SET FOREIGN_KEY_CHECKS = 1;

-- ════════════════════════════════════════════════════════════════
--  QUICK REFERENCE
--
--  Algorithm flow (functions.php → runAutoAssign):
--  ┌─────────────────────────────────────────────────────────────┐
--  │  For each unassigned schedule section:                      │
--  │  1. Cancel old auto-assignments (keep manual overrides)     │
--  │  2. Score every active teacher:                             │
--  │     +50 pts  expertise area matches subject_area            │
--  │     +30 pts  load headroom factor (lighter = higher score)  │
--  │  3. Filter: teacher available on all schedule days & times  │
--  │  4. Filter: adding units won't exceed max_units             │
--  │  5. Filter: no existing booking conflict for that slot      │
--  │  6. Assign highest-scoring teacher → record rationale       │
--  │  7. If no match found → flag as UNASSIGNED                  │
--  └─────────────────────────────────────────────────────────────┘
--
--  CSV Import order:
--  1. teachers.csv  → teachers + teacher_expertise + teacher_availability
--  2. subjects.csv  → subjects + schedules
--  3. Click Auto-Assign → assignments table populated
--
--  Policy constants (config.php):
--  POLICY_MAX_UNITS = 21   (regular max load)
--  POLICY_OVERLOAD  = 27   (overload threshold — flagged in report)
-- ════════════════════════════════════════════════════════════════
