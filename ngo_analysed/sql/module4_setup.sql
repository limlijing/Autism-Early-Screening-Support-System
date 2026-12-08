-- ============================================================================
-- module4_setup.sql  -  tables used by the NGO Dashboard & Analytics module
--
-- HOW TO RUN: open phpMyAdmin / HeidiSQL (Laragon) and import this file.
--
-- Part A  : tables that belong to OTHER modules. They use "CREATE TABLE IF NOT
--           EXISTS", so if your teammates already created them, nothing is
--           changed. They are here only so this module can run on its own.
-- Part B  : tables that belong to THIS module (Module 4).
-- Names and columns follow the Local ERD (Parent, Child, Screening, ...).
-- ============================================================================

CREATE DATABASE IF NOT EXISTS aess CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE aess;

-- ---------------------------------------------------------------- PART A ----
CREATE TABLE IF NOT EXISTS NGO_Administrator (
    Ausername       VARCHAR(50)  NOT NULL PRIMARY KEY
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Parent (
    Pemail          VARCHAR(100) NOT NULL PRIMARY KEY,
    Pname           VARCHAR(100) NOT NULL,
    Pemailverified  TINYINT(1)   NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Child (
    ChildID         INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    Cname           VARCHAR(100) NOT NULL,
    Cdateofbirth    DATE         NULL,
    Cgender         VARCHAR(10)  NULL,
    Cnotes          TEXT         NULL,
    Cphoto          VARCHAR(255) NULL,
    CMykad          VARCHAR(20)  NULL,
    CPemail         VARCHAR(100) NOT NULL,            -- the parent who manages this child
    FOREIGN KEY (CPemail) REFERENCES Parent(Pemail)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Screening (
    ScreeningID     INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    SChildID        INT          NOT NULL,
    SscreeningDate  DATE         NOT NULL,
    Sstatus         VARCHAR(20)  NOT NULL DEFAULT 'Completed',
    FOREIGN KEY (SChildID) REFERENCES Child(ChildID)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Screening_Result (
    ResultID        INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    SRScreeningID   INT          NOT NULL UNIQUE,     -- 1 screening = 1 result
    SRscore         INT          NOT NULL,            -- total score 0 - 20
    SRriskLevel     ENUM('Low','Moderate','High') NOT NULL,   -- Low 0-2, Moderate 3-7, High 8-20
    FOREIGN KEY (SRScreeningID) REFERENCES Screening(ScreeningID)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Activity_Progress (       -- belongs to the Daily Routine module (read only here)
    ProgressID      INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    PActivityID     INT          NOT NULL,
    PChildID        INT          NOT NULL,
    ActivityStatus  VARCHAR(20)  NOT NULL,            -- Completed / In Progress / Skipped
    UpdateDateTime  DATETIME     NOT NULL,
    FOREIGN KEY (PChildID) REFERENCES Child(ChildID)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- PART B ----
-- 6.1  Screening questions are managed by the NGO administrator
CREATE TABLE IF NOT EXISTS Screening_Question (
    QuestionID        INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    SQquestionNumber  INT          NOT NULL UNIQUE,   -- Business Rule 4: number must be unique
    SQquestionText    VARCHAR(500) NOT NULL,          -- Business Rule 3
    SQactiveStatus    ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',   -- Business Rule 5
    SQAusername       VARCHAR(50)  NOT NULL,          -- administrator who maintains the question
    FOREIGN KEY (SQAusername) REFERENCES NGO_Administrator(Ausername)
) ENGINE=InnoDB;

-- one answer for each question in each screening (20 answers per screening)
CREATE TABLE IF NOT EXISTS Screening_Answer (
    AnswerID         INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    SAScreeningID    INT          NOT NULL,
    SAQuestionID     INT          NOT NULL,
    SAanswerValue    ENUM('Yes','No') NOT NULL,
    FOREIGN KEY (SAScreeningID) REFERENCES Screening(ScreeningID),
    FOREIGN KEY (SAQuestionID)  REFERENCES Screening_Question(QuestionID)
) ENGINE=InnoDB;

-- 6.5  every report that an administrator generates is recorded here
CREATE TABLE IF NOT EXISTS Report (
    ReportID           INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    RAusername         VARCHAR(50)  NOT NULL,
    ReportType         VARCHAR(50)  NOT NULL,         -- Screening Records / Risk Distribution Summary / Activity Summary
    ReportFormat       ENUM('PDF','Excel') NOT NULL,  -- Business Rule 12
    StartDate          DATE         NOT NULL,
    EndDate            DATE         NOT NULL,
    GeneratedDateTime  DATETIME     NOT NULL,
    FOREIGN KEY (RAusername) REFERENCES NGO_Administrator(Ausername)
) ENGINE=InnoDB;

-- 6.6  recommendation notes written by the administrator for a parent
CREATE TABLE IF NOT EXISTS Recommendation_Note (
    NoteID          INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    NAusername      VARCHAR(50)  NOT NULL,            -- who wrote the note
    NPemail         VARCHAR(100) NOT NULL,            -- which parent receives it
    NScreeningID    INT          NOT NULL,            -- which screening it is about (Business Rule 17)
    NoteMessage     TEXT         NOT NULL,
    SentDateTime    DATETIME     NOT NULL,
    DeliveryStatus  ENUM('Sent','Read','Failed') NOT NULL DEFAULT 'Sent',   -- Business Rule 18
    FOREIGN KEY (NAusername)   REFERENCES NGO_Administrator(Ausername),
    FOREIGN KEY (NPemail)      REFERENCES Parent(Pemail),
    FOREIGN KEY (NScreeningID) REFERENCES Screening(ScreeningID)
) ENGINE=InnoDB;
