-- ============================================================================
-- Autism Early Screening Support System (AESS) Database Schema & Seed Data
-- Matches SECP2523 Database Proposal Global Conceptual ERD & Data Dictionary
-- (Section 3.1 & Section 3.2, pp. 45-74) character-for-character.
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

CREATE DATABASE IF NOT EXISTS `aess_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `aess_db`;

-- Drop legacy/old tables & views cleanly before recreating
SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW IF EXISTS `activity_requests`, `daily_routine`, `reward`, `routine`, `routine_activity`;
DROP TABLE IF EXISTS
  `Therapy_Appointment`, `Therapy_Progress`, `Therapist_Assignment`, `Therapist`,
  `oku_applications`, `password_reset_tokens`, `email_verifications`, `Report`, `migrations`,
  `Reward`, `Activity_Request`, `Activity_Progress`, `Routine_Activity`, `Daily_Routine`,
  `Recommendation_Note`, `Notification`, `Screening_Result`, `Screening_Answer`,
  `Screening`, `Screening_Question`, `Child`, `NGO_Administrator`, `Parent`, `User`,
  `activities`, `administrators`, `appointments`, `cache`, `cache_locks`,
  `change_requests`, `children`, `failed_jobs`, `job_batches`, `jobs`, `parents`,
  `progress_summaries`, `question_responses`, `recommendation_notes`, `reports`,
  `rewards`, `risk_categories`, `routines`, `screening_questions`, `screening_records`,
  `sessions`, `system_notifications`, `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- SECTION A: 15 CORE DATA DICTIONARY TABLES (PDF Section 3.2, pp. 51-74)
-- ============================================================================

-- 1. User (PDF pp. 59-60)
CREATE TABLE `User` (
  `UserID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `Upassword` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`UserID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Parent (PDF pp. 60-61 & Global ERD p. 45)
CREATE TABLE `Parent` (
  `Pemail` VARCHAR(255) NOT NULL,
  `UserID` INT UNSIGNED NOT NULL,
  `Pname` VARCHAR(100) NOT NULL,
  `Pemailverified` DATETIME DEFAULT NULL,
  `Paddress` VARCHAR(255) DEFAULT NULL,
  `Poccupation` VARCHAR(100) DEFAULT NULL,
  `PMyKad` CHAR(12) DEFAULT NULL,
  PRIMARY KEY (`Pemail`),
  UNIQUE KEY `parent_userid_unique` (`UserID`),
  CONSTRAINT `fk_parent_user` FOREIGN KEY (`UserID`) REFERENCES `User` (`UserID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. NGO_Administrator (PDF p. 61 & Global ERD p. 45)
CREATE TABLE `NGO_Administrator` (
  `Ausername` VARCHAR(50) NOT NULL,
  `UserID` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`Ausername`),
  UNIQUE KEY `ngo_administrator_userid_unique` (`UserID`),
  CONSTRAINT `fk_ngo_admin_user` FOREIGN KEY (`UserID`) REFERENCES `User` (`UserID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Child (PDF pp. 61-63 & Global ERD p. 45)
CREATE TABLE `Child` (
  `ChildID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `Pemail` VARCHAR(255) NOT NULL,
  `Cname` VARCHAR(100) NOT NULL,
  `Cdateofbirth` DATE NOT NULL,
  `Cgender` VARCHAR(20) NOT NULL,
  `Cnotes` TEXT DEFAULT NULL,
  `Cphoto` VARCHAR(255) DEFAULT NULL,
  `CMykad` CHAR(12) DEFAULT NULL,
  `Crace` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`ChildID`),
  UNIQUE KEY `child_cmykad_unique` (`CMykad`),
  KEY `idx_child_pemail` (`Pemail`),
  CONSTRAINT `fk_child_parent` FOREIGN KEY (`Pemail`) REFERENCES `Parent` (`Pemail`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Screening (PDF pp. 63-64 & Global ERD p. 45)
CREATE TABLE `Screening` (
  `ScreeningID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ChildID` INT UNSIGNED NOT NULL,
  `SscreeningDate` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Sstatus` VARCHAR(20) NOT NULL DEFAULT 'Pending',
  PRIMARY KEY (`ScreeningID`),
  KEY `idx_screening_child_date` (`ChildID`, `SscreeningDate`),
  CONSTRAINT `fk_screening_child` FOREIGN KEY (`ChildID`) REFERENCES `Child` (`ChildID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Screening_Question (PDF pp. 64-65 & Global ERD p. 45)
CREATE TABLE `Screening_Question` (
  `QuestionID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `Ausername` VARCHAR(50) NOT NULL,
  `QuestionNumber` INT UNSIGNED NOT NULL,
  `SQquestionText` TEXT NOT NULL,
  `SQactiveStatus` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`QuestionID`),
  UNIQUE KEY `screening_question_number_unique` (`QuestionNumber`),
  KEY `idx_sq_ausername` (`Ausername`),
  CONSTRAINT `fk_sq_admin` FOREIGN KEY (`Ausername`) REFERENCES `NGO_Administrator` (`Ausername`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Screening_Answer (PDF pp. 65-66 & Global ERD p. 45)
CREATE TABLE `Screening_Answer` (
  `AnswerID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ScreeningID` INT UNSIGNED NOT NULL,
  `QuestionID` INT UNSIGNED NOT NULL,
  `SAanswerValue` VARCHAR(10) NOT NULL,
  `AnswerNote` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`AnswerID`),
  UNIQUE KEY `screening_answer_unique` (`ScreeningID`, `QuestionID`),
  KEY `idx_sa_question` (`QuestionID`),
  CONSTRAINT `fk_sa_screening` FOREIGN KEY (`ScreeningID`) REFERENCES `Screening` (`ScreeningID`) ON DELETE CASCADE,
  CONSTRAINT `fk_sa_question` FOREIGN KEY (`QuestionID`) REFERENCES `Screening_Question` (`QuestionID`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Screening_Result (PDF pp. 66-67 & Global ERD p. 45)
CREATE TABLE `Screening_Result` (
  `ResultID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ScreeningID` INT UNSIGNED NOT NULL,
  `SRscore` INT UNSIGNED NOT NULL DEFAULT 0,
  `SRriskLevel` VARCHAR(20) NOT NULL,
  PRIMARY KEY (`ResultID`),
  UNIQUE KEY `screening_result_screening_unique` (`ScreeningID`),
  CONSTRAINT `fk_sr_screening` FOREIGN KEY (`ScreeningID`) REFERENCES `Screening` (`ScreeningID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Notification (PDF pp. 67-68 & Global ERD p. 45)
CREATE TABLE `Notification` (
  `NotificationID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `UserID` INT UNSIGNED NOT NULL,
  `NotificationMessage` TEXT NOT NULL,
  `NotificationDate` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`NotificationID`),
  KEY `idx_notification_user_date` (`UserID`, `NotificationDate`),
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`UserID`) REFERENCES `User` (`UserID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Recommendation_Note (PDF pp. 68-69 & Global ERD p. 45)
CREATE TABLE `Recommendation_Note` (
  `NoteID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `Ausername` VARCHAR(50) NOT NULL,
  `Pemail` VARCHAR(255) NOT NULL,
  `ScreeningID` INT UNSIGNED NOT NULL,
  `NoteMessage` TEXT NOT NULL,
  `SentDateTime` DATETIME NOT NULL,
  `DeliveryStatus` VARCHAR(10) NOT NULL DEFAULT 'Sent',
  PRIMARY KEY (`NoteID`),
  KEY `idx_rn_admin` (`Ausername`),
  KEY `idx_rn_parent` (`Pemail`),
  KEY `idx_rn_screening` (`ScreeningID`),
  CONSTRAINT `fk_rn_admin` FOREIGN KEY (`Ausername`) REFERENCES `NGO_Administrator` (`Ausername`) ON UPDATE CASCADE,
  CONSTRAINT `fk_rn_parent` FOREIGN KEY (`Pemail`) REFERENCES `Parent` (`Pemail`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rn_screening` FOREIGN KEY (`ScreeningID`) REFERENCES `Screening` (`ScreeningID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Daily_Routine (PDF pp. 69-70 & Global ERD p. 45)
CREATE TABLE `Daily_Routine` (
  `RoutineID` INT NOT NULL AUTO_INCREMENT,
  `Pemail` VARCHAR(255) NOT NULL,
  `ChildID` INT UNSIGNED NOT NULL,
  `RoutineName` VARCHAR(100) NOT NULL,
  `RoutineDate` DATE NOT NULL,
  `CreatedDateTime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`RoutineID`),
  UNIQUE KEY `daily_routine_unique` (`ChildID`, `RoutineDate`, `RoutineName`),
  KEY `idx_dr_parent` (`Pemail`),
  CONSTRAINT `fk_dr_parent` FOREIGN KEY (`Pemail`) REFERENCES `Parent` (`Pemail`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_dr_child` FOREIGN KEY (`ChildID`) REFERENCES `Child` (`ChildID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Routine_Activity (PDF pp. 70-71 & Global ERD p. 45)
CREATE TABLE `Routine_Activity` (
  `ActivityID` INT NOT NULL AUTO_INCREMENT,
  `RoutineID` INT NOT NULL,
  `ActivityName` VARCHAR(150) NOT NULL,
  `ScheduledTime` TIME NOT NULL,
  `ActivityPicture` VARCHAR(255) DEFAULT NULL,
  `ActivitySequence` INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`ActivityID`),
  KEY `idx_ra_routine` (`RoutineID`),
  CONSTRAINT `fk_ra_routine` FOREIGN KEY (`RoutineID`) REFERENCES `Daily_Routine` (`RoutineID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Activity_Progress (PDF pp. 71-72 & Global ERD p. 45)
CREATE TABLE `Activity_Progress` (
  `ProgressID` INT NOT NULL AUTO_INCREMENT,
  `ActivityID` INT NOT NULL,
  `ChildID` INT UNSIGNED NOT NULL,
  `ActivityStatus` VARCHAR(20) NOT NULL,
  `UpdateDateTime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ProgressID`),
  KEY `idx_ap_activity` (`ActivityID`),
  KEY `idx_ap_child` (`ChildID`),
  CONSTRAINT `fk_ap_activity` FOREIGN KEY (`ActivityID`) REFERENCES `Routine_Activity` (`ActivityID`) ON DELETE CASCADE,
  CONSTRAINT `fk_ap_child` FOREIGN KEY (`ChildID`) REFERENCES `Child` (`ChildID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Activity_Request (PDF pp. 72-73 & Global ERD p. 45)
CREATE TABLE `Activity_Request` (
  `RequestID` INT NOT NULL AUTO_INCREMENT,
  `ChildID` INT UNSIGNED NOT NULL,
  `ActivityID` INT DEFAULT NULL,
  `ReviewedByPEmail` VARCHAR(255) DEFAULT NULL,
  `RequestType` VARCHAR(30) NOT NULL,
  `RequestDescription` TEXT DEFAULT NULL,
  `RequestStatus` VARCHAR(20) NOT NULL DEFAULT 'Pending',
  `RequestDateTime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `DecisionDateTime` DATETIME DEFAULT NULL,
  PRIMARY KEY (`RequestID`),
  KEY `idx_areq_child` (`ChildID`),
  KEY `idx_areq_activity` (`ActivityID`),
  KEY `idx_areq_reviewer` (`ReviewedByPEmail`),
  CONSTRAINT `fk_areq_child` FOREIGN KEY (`ChildID`) REFERENCES `Child` (`ChildID`) ON DELETE CASCADE,
  CONSTRAINT `fk_areq_activity` FOREIGN KEY (`ActivityID`) REFERENCES `Routine_Activity` (`ActivityID`) ON DELETE SET NULL,
  CONSTRAINT `fk_areq_reviewer` FOREIGN KEY (`ReviewedByPEmail`) REFERENCES `Parent` (`Pemail`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Reward (PDF pp. 73-74 & Global ERD p. 45)
CREATE TABLE `Reward` (
  `RewardID` INT NOT NULL AUTO_INCREMENT,
  `ProgressID` INT DEFAULT NULL,
  `ChildID` INT UNSIGNED NOT NULL,
  `StarAwarded` INT NOT NULL,
  `RewardDateTime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`RewardID`),
  UNIQUE KEY `reward_progress_unique` (`ProgressID`),
  KEY `idx_reward_child` (`ChildID`),
  CONSTRAINT `fk_reward_progress` FOREIGN KEY (`ProgressID`) REFERENCES `Activity_Progress` (`ProgressID`) ON DELETE SET NULL,
  CONSTRAINT `fk_reward_child` FOREIGN KEY (`ChildID`) REFERENCES `Child` (`ChildID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SECTION B: APPLICATION SUPPORT TABLES (Module 1 Auth, Module 4 Report, BPPOKU)
-- ============================================================================

-- Report (PDF Module 4 Section 2.5.2 p. 37 & DFD 6.5 p. 42)
CREATE TABLE `Report` (
  `ReportID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `Ausername` VARCHAR(50) NOT NULL,
  `ReportType` VARCHAR(80) NOT NULL,
  `ReportFormat` VARCHAR(20) NOT NULL DEFAULT 'PDF',
  `StartDate` DATE NOT NULL,
  `EndDate` DATE NOT NULL,
  `GeneratedDateTime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ReportID`),
  KEY `idx_report_admin` (`Ausername`),
  CONSTRAINT `fk_report_admin` FOREIGN KEY (`Ausername`) REFERENCES `NGO_Administrator` (`Ausername`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Therapist Management & Child Assignment Module (NGO Admin Mode)
CREATE TABLE `Therapist` (
  `TherapistID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `Tname` VARCHAR(100) NOT NULL,
  `Tspecialization` VARCHAR(100) NOT NULL,
  `Temail` VARCHAR(255) DEFAULT NULL,
  `Tphone` VARCHAR(20) DEFAULT NULL,
  `Tstatus` VARCHAR(20) NOT NULL DEFAULT 'Active',
  `Ausername` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`TherapistID`),
  KEY `idx_therapist_admin` (`Ausername`),
  CONSTRAINT `fk_therapist_admin` FOREIGN KEY (`Ausername`) REFERENCES `NGO_Administrator` (`Ausername`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Therapist_Assignment` (
  `AssignmentID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ChildID` INT UNSIGNED NOT NULL,
  `TherapistID` INT UNSIGNED NOT NULL,
  `Ausername` VARCHAR(50) NOT NULL,
  `AssignedDate` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `AssignmentStatus` VARCHAR(20) NOT NULL DEFAULT 'Active',
  `AssignmentNote` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`AssignmentID`),
  KEY `idx_ta_therapist_status` (`TherapistID`, `AssignmentStatus`),
  KEY `idx_ta_child_status` (`ChildID`, `AssignmentStatus`),
  KEY `idx_ta_admin` (`Ausername`),
  CONSTRAINT `fk_ta_child` FOREIGN KEY (`ChildID`) REFERENCES `Child` (`ChildID`) ON DELETE CASCADE,
  CONSTRAINT `fk_ta_therapist` FOREIGN KEY (`TherapistID`) REFERENCES `Therapist` (`TherapistID`) ON DELETE CASCADE,
  CONSTRAINT `fk_ta_admin` FOREIGN KEY (`Ausername`) REFERENCES `NGO_Administrator` (`Ausername`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Therapy_Progress` (
  `TherapyProgressID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `AssignmentID` INT UNSIGNED NOT NULL,
  `SessionDate` DATE NOT NULL,
  `ProgressStatus` VARCHAR(20) NOT NULL,
  `ProgressNote` TEXT NOT NULL,
  `RecordedByAusername` VARCHAR(50) NOT NULL,
  `UpdatedDateTime` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`TherapyProgressID`),
  KEY `idx_tp_assignment_date` (`AssignmentID`, `SessionDate`),
  KEY `idx_tp_admin` (`RecordedByAusername`),
  CONSTRAINT `fk_tp_assignment` FOREIGN KEY (`AssignmentID`) REFERENCES `Therapist_Assignment` (`AssignmentID`) ON DELETE CASCADE,
  CONSTRAINT `fk_tp_admin` FOREIGN KEY (`RecordedByAusername`) REFERENCES `NGO_Administrator` (`Ausername`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Therapy_Appointment` (
  `AppointmentID` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `AssignmentID` INT UNSIGNED NOT NULL,
  `AppointmentDateTime` DATETIME NOT NULL,
  `EndTime` TIME DEFAULT NULL,
  `TherapyType` VARCHAR(100) DEFAULT NULL,
  `Location` VARCHAR(255) DEFAULT NULL,
  `AppointmentStatus` VARCHAR(20) NOT NULL DEFAULT 'Scheduled',
  `AppointmentNote` VARCHAR(255) DEFAULT NULL,
  `ScheduledByAusername` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`AppointmentID`),
  KEY `idx_tapp_assignment_dt` (`AssignmentID`, `AppointmentDateTime`),
  KEY `idx_tapp_status_dt` (`AppointmentStatus`, `AppointmentDateTime`),
  KEY `idx_tapp_admin` (`ScheduledByAusername`),
  CONSTRAINT `fk_tapp_assignment` FOREIGN KEY (`AssignmentID`) REFERENCES `Therapist_Assignment` (`AssignmentID`) ON DELETE CASCADE,
  CONSTRAINT `fk_tapp_admin` FOREIGN KEY (`ScheduledByAusername`) REFERENCES `NGO_Administrator` (`Ausername`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Email Verification Tokens (Module 1)
CREATE TABLE `email_verifications` (
  `verification_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `UserID` INT UNSIGNED NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `verified_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`verification_id`),
  UNIQUE KEY `ev_token_hash_unique` (`token_hash`),
  KEY `idx_ev_user` (`UserID`),
  CONSTRAINT `fk_ev_user` FOREIGN KEY (`UserID`) REFERENCES `User` (`UserID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password Reset Tokens (Module 1)
CREATE TABLE `password_reset_tokens` (
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- BPPOKU Bahagian A Applications (Objective 3, PDF p. 5)
CREATE TABLE `oku_applications` (
  `oku_application_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ChildID` INT UNSIGNED NOT NULL,
  `Pemail` VARCHAR(255) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
  `mykad_no` CHAR(12) DEFAULT NULL,
  `army_no` VARCHAR(20) DEFAULT NULL,
  `full_name` VARCHAR(150) DEFAULT NULL,
  `marital_status` VARCHAR(30) DEFAULT NULL,
  `children_count` SMALLINT UNSIGNED DEFAULT NULL,
  `home_phone` VARCHAR(20) DEFAULT NULL,
  `office_phone` VARCHAR(20) DEFAULT NULL,
  `mobile_phone` VARCHAR(20) DEFAULT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `mailing_address` TEXT DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `postcode` CHAR(5) DEFAULT NULL,
  `state` VARCHAR(50) DEFAULT NULL,
  `education_level` VARCHAR(50) DEFAULT NULL,
  `education_other` VARCHAR(100) DEFAULT NULL,
  `study_field` VARCHAR(150) DEFAULT NULL,
  `institution_name` VARCHAR(150) DEFAULT NULL,
  `employment_sector` VARCHAR(50) DEFAULT NULL,
  `employment_status` VARCHAR(50) DEFAULT NULL,
  `occupation` VARCHAR(100) DEFAULT NULL,
  `employer_name` VARCHAR(150) DEFAULT NULL,
  `employer_phone` VARCHAR(20) DEFAULT NULL,
  `employer_address` TEXT DEFAULT NULL,
  `employer_city` VARCHAR(100) DEFAULT NULL,
  `employer_postcode` CHAR(5) DEFAULT NULL,
  `employer_state` VARCHAR(50) DEFAULT NULL,
  `income_range` VARCHAR(50) DEFAULT NULL,
  `other_income` VARCHAR(150) DEFAULT NULL,
  `needs_job` VARCHAR(10) DEFAULT NULL,
  `waris_mykad` CHAR(12) DEFAULT NULL,
  `waris_passport` VARCHAR(30) DEFAULT NULL,
  `waris_name` VARCHAR(150) DEFAULT NULL,
  `waris_nationality` VARCHAR(30) DEFAULT NULL,
  `waris_nationality_other` VARCHAR(60) DEFAULT NULL,
  `waris_relationship` VARCHAR(30) DEFAULT NULL,
  `waris_relationship_other` VARCHAR(60) DEFAULT NULL,
  `waris_occupation` VARCHAR(100) DEFAULT NULL,
  `waris_income_range` VARCHAR(50) DEFAULT NULL,
  `waris_address` TEXT DEFAULT NULL,
  `waris_postcode` CHAR(5) DEFAULT NULL,
  `waris_city` VARCHAR(100) DEFAULT NULL,
  `waris_state` VARCHAR(50) DEFAULT NULL,
  `waris_home_phone` VARCHAR(20) DEFAULT NULL,
  `waris_office_phone` VARCHAR(20) DEFAULT NULL,
  `waris_mobile_phone` VARCHAR(20) DEFAULT NULL,
  `waris_email` VARCHAR(255) DEFAULT NULL,
  `waris_mailing_address` TEXT DEFAULT NULL,
  `waris_mailing_postcode` CHAR(5) DEFAULT NULL,
  `waris_mailing_city` VARCHAR(100) DEFAULT NULL,
  `waris_mailing_state` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`oku_application_id`),
  UNIQUE KEY `oku_applications_childid_unique` (`ChildID`),
  KEY `idx_oku_pemail` (`Pemail`),
  CONSTRAINT `fk_oku_child` FOREIGN KEY (`ChildID`) REFERENCES `Child` (`ChildID`) ON DELETE CASCADE,
  CONSTRAINT `fk_oku_parent` FOREIGN KEY (`Pemail`) REFERENCES `Parent` (`Pemail`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Laravel Migrations Tracking Table
CREATE TABLE `migrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` VARCHAR(255) NOT NULL,
  `batch` INT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SECTION C: MIGRATED DATA & 20 M-CHAT-R SCREENING QUESTIONS
-- ============================================================================

INSERT INTO `User` (`UserID`, `Upassword`) VALUES
(1, '$2y$12$8U7zMTx.eBu16b20Ip2F6u0Ik8LF.S73rEH737j3roGCrNcqMJ21e'),
(2, '$2y$10$5ymfaqLOVaIkZLlSLSNcLeHW15xHKg9zl7VNzEMHygG2VuDaRTl1e'),
(3, '$2y$12$QtyehHBjRdiB2k09CjQmqeUyfsXWqKKwhpiVh7yq3Q6oJGBJLK9i6'),
(6, '$2y$12$KREUcqyyKJ22vRiYX61ZluX09UVS35rVKdLuimYNdAHnfmi0orgb6'),
(7, '$2y$12$T9phzgU/xRb3FJl5CpyJEu/AKCR9iN/M5Xid5PJu7q60xn.qgZvBW'),
(8, '$2y$12$e96o8oRb/GGmCRTqYf49EeyTCwdzWnCaunHl2JdXDr58XODJVKnXe');

INSERT INTO `Parent` (`Pemail`, `UserID`, `Pname`, `Pemailverified`, `Paddress`, `Poccupation`, `PMyKad`) VALUES
('test.parent@aess.local', 1, 'Test Parent', NULL, 'Johor, Malaysia', 'Teacher', NULL),
('limlijing@graduate.utm.my', 2, 'LIM LI JING A25CS0248', NULL, NULL, NULL, NULL),
('lijinglim2904@gmail.com', 3, 'LIM LI JING', '2026-12-08 22:19:59', NULL, NULL, NULL),
('ddolphin445@gmail.com', 7, 'LLL', '2026-12-09 11:02:11', NULL, NULL, NULL);

INSERT INTO `NGO_Administrator` (`Ausername`, `UserID`) VALUES
('admin1', 6),
('admin2', 8);

INSERT INTO `Child` (`ChildID`, `Pemail`, `Cname`, `Cdateofbirth`, `Cgender`, `Cnotes`, `Cphoto`, `CMykad`, `Crace`) VALUES
(1, 'test.parent@aess.local', 'Test Child', '2020-01-01', 'Female', 'Test child profile', NULL, '999999999999', NULL),
(3, 'lijinglim2904@gmail.com', 'sdd', '2002-12-21', 'Female', NULL, NULL, '060429011410', NULL),
(4, 'lijinglim2904@gmail.com', 'DSGFD', '2000-12-21', 'Female', NULL, NULL, NULL, NULL);

INSERT INTO `Screening_Question` (`QuestionID`, `Ausername`, `QuestionNumber`, `SQquestionText`, `SQactiveStatus`) VALUES
(1, 'admin1', 1, 'Sekiranya anda menuding ke arah sesuatu di bilik, adakah anak anda memandang ke arahnya? (CONTOHNYA, sekiranya anda menuding ke arah mainan atau haiwan, adakah anak anda memandang ke arah mainan atau haiwan tersebut?)', 1),
(2, 'admin1', 2, 'Pernahkah anda terfikir bahawa anak anda mungkin menghadapi masalah pendengaran?', 1),
(3, 'admin1', 3, 'Adakah anak anda gemar berolok-olok sambil bermain? (CONTOHNYA, gemar berolok-olok minum dari cawan kosong, olok-olok bercakap melalui telefon atau olok-olok menyuapkan anak patung atau mainannya?)', 1),
(4, 'admin1', 4, 'Adakah anak anda gemar memanjat? (CONTOHNYA, perabot, peralatan taman permainan, atau tangga)', 1),
(5, 'admin1', 5, 'Adakah anak anda gemar menggerakkan jarinya pada mata dengan cara yang pelik? (CONTOHNYA, kerap menggerak-gerakkan jari dekat pada matanya?)', 1),
(6, 'admin1', 6, 'Adakah anak anda meminta sesuatu dengan menuding satu jari sahaja? (CONTOHNYA, menuding ke arah makanan atau mainan yang tidak dapat dicapainya?)', 1),
(7, 'admin1', 7, 'Adakah anak anda menuding dengan satu jari sahaja apabila menunjuk ke arah sesuatu yang menarik minatnya? (CONTOHNYA, apabila menunjuk ke arah kapal terbang di langit atau lori di jalan raya)', 1),
(8, 'admin1', 8, 'Adakah anak anda berminat dengan kanak-kanak lain? (CONTOHNYA, adakah anak anda memerhati, senyum atau menuju ke arah kanak-kanak lain?)', 1),
(9, 'admin1', 9, 'Adakah anak anda gemar menunjukkan sesuatu dengan membawa dan menunjukkannya kepada anda - bukan untuk meminta bantuan, tetapi sekadar ingin berkongsi? (CONTOHNYA, bunga, anak patung atau mainan)', 1),
(10, 'admin1', 10, 'Adakah anak anda bertindak balas apabila namanya dipanggil? (CONTOHNYA, adakah dia mendongak, mengomel atau berhenti melakukan sesuatu apabila namanya dipanggil?)', 1),
(11, 'admin1', 11, 'Adakah anak anda membalas senyuman anda?', 1),
(12, 'admin1', 12, 'Adakah anak anda terganggu dengan bunyi bising di rumah? (CONTOHNYA, adakah dia menjerit atau menangis apabila mendengar bunyi penyedut vakum atau muzik yang kuat?)', 1),
(13, 'admin1', 13, 'Adakah anak anda mampu berjalan?', 1),
(14, 'admin1', 14, 'Adakah anak anda memerhatikan anda sewaktu anda bercakap serta bermain dengannya atau memakaikannya baju?', 1),
(15, 'admin1', 15, 'Adakah anak anda cuba meniru perbuatan anda? (CONTOHNYA, melambai, bertepuk atau membuat sebarang bunyi?)', 1),
(16, 'admin1', 16, 'Apabila anda berpaling ke arah sesuatu, adakah anak anda turut berpaling sama?', 1),
(17, 'admin1', 17, 'Adakah anak anda cuba menarik perhatian anda untuk melihat ke arahnya? (CONTOHNYA, adakah dia melihat ke arah anda untuk mendapatkan pujian, atau berkata "tengoklah, ibu/ayah"?)', 1),
(18, 'admin1', 18, 'Adakah anak anda berupaya memahami arahan anda? (CONTOHNYA, tanpa anda menuding jari, dapatkah dia memahami arahan seperti "letakkan buku di atas kerusi" atau "ambilkan ibu/ayah selimut itu"?)', 1),
(19, 'admin1', 19, 'Apabila berdepan dengan sesuatu yang baharu, adakah anak anda melihat ke arah anda untuk melihat reaksi anda? (CONTOHNYA, apabila dia mendengar bunyi yang pelik atau melihat mainan baharu, adakah dia akan merenung wajah anda?)', 1),
(20, 'admin1', 20, 'Adakah anak anda gemar pada aktiviti-aktiviti yang melibatkan pergerakan? (CONTOHNYA, diayun atau dibuai sambil dipangku?)', 1);

INSERT INTO `Daily_Routine` (`RoutineID`, `Pemail`, `ChildID`, `RoutineName`, `RoutineDate`, `CreatedDateTime`) VALUES
(1, 'lijinglim2904@gmail.com', 3, 'Daily Routine', '2026-12-09', '2026-12-09 03:43:56'),
(2, 'lijinglim2904@gmail.com', 3, 'Daily Routine', '2026-12-15', '2026-12-15 14:38:55');

INSERT INTO `Routine_Activity` (`ActivityID`, `RoutineID`, `ActivityName`, `ScheduledTime`, `ActivityPicture`, `ActivitySequence`) VALUES
(1, 1, 'eat', '22:00:00', '🍱', 1),
(2, 2, 'Wake up', '06:30:00', '⏰', 1),
(3, 2, 'Brush teeth', '07:00:00', '🪥', 2),
(4, 2, 'Breakfast', '07:15:00', '🥣', 3),
(5, 2, 'Get ready for school', '07:45:00', '🎒', 4),
(6, 2, 'Lunch', '12:00:00', '🍱', 5);

INSERT INTO `Activity_Progress` (`ProgressID`, `ActivityID`, `ChildID`, `ActivityStatus`, `UpdateDateTime`) VALUES
(1, 2, 3, 'In Progress', '2026-12-15 14:39:15'),
(2, 2, 3, 'Completed', '2026-12-15 14:39:54');

INSERT INTO `Reward` (`RewardID`, `ProgressID`, `ChildID`, `StarAwarded`, `RewardDateTime`) VALUES
(1, 2, 3, 1, '2026-12-15 14:39:54');

INSERT INTO `Activity_Request` (`RequestID`, `ChildID`, `ActivityID`, `ReviewedByPEmail`, `RequestType`, `RequestDescription`, `RequestStatus`, `RequestDateTime`, `DecisionDateTime`) VALUES
(1, 3, 3, NULL, 'Change Activity', 'Play Puzzle', 'Pending', '2026-12-15 14:40:17', NULL),
(2, 3, 3, NULL, 'Help', NULL, 'Pending', '2026-12-15 14:41:03', NULL);

INSERT INTO `email_verifications` (`verification_id`, `UserID`, `token_hash`, `expires_at`, `verified_at`, `created_at`) VALUES
(1, 3, '042c150370f2e79a4f91285e2ef44cb0a3c6323ae99ae73a314ce1ebe249492a', '2026-12-09 14:16:24', '2026-12-08 22:19:59', '2026-12-08 14:16:24'),
(2, 7, '19a1762ba06ae09f4d2a645b083132aa6c038fd16fe0eb7b1dba80dec29e6a49', '2026-12-10 11:00:27', '2026-12-09 11:02:11', '2026-12-09 03:00:27');

INSERT INTO `oku_applications` (`oku_application_id`, `ChildID`, `Pemail`, `status`, `mykad_no`, `full_name`, `email`, `waris_name`, `waris_nationality`, `waris_email`, `created_at`, `updated_at`) VALUES
(1, 3, 'lijinglim2904@gmail.com', 'draft', '060429011410', 'sdd', 'lijinglim2904@gmail.com', 'LIM LI JING', 'Malaysia', 'lijinglim2904@gmail.com', '2026-12-14 03:51:01', '2026-12-14 03:51:01');

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '2026_12_09_000001_create_aess_user_profiles', 1),
(3, '2026_12_09_000002_create_aess_screening_tables', 1),
(4, '2026_12_09_000003_create_aess_routine_tables', 1),
(5, '2026_12_09_000004_create_aess_support_tables', 1),
(6, '2026_12_09_000005_create_aess_auth_tables', 1),
(7, '2026_12_14_000001_create_oku_applications_table', 1),
(8, '2026_12_23_000001_create_therapist_tables', 1),
(9, '2026_12_23_000002_create_therapy_appointments_table', 1),
(10, '2026_12_23_000003_add_details_to_therapy_appointments_table', 1);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
