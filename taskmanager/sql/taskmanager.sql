-- Task Manager database (MySQL / MariaDB)
--
-- Built from last year's model (TASK, CATEGORY, PRIORITY, STATUS, DIFFICULTY and the
-- TO_BELONG_TO many-to-many table). Changes for this project:
--   * single user, so EMPLOYEE and TO_ASSIGNED_TO are removed
--   * new TAG table and TASK_TAG many-to-many table
--   * statuses follow the brief: pending, in progress, completed, cancelled
--   * TaskID and CategoryID are AUTO_INCREMENT
--   * TASK gets UpdatedAt, CompletedAt, Progress and IsArchived
--   * Deadline and TaskDescription are optional
--   * foreign keys cascade on the link tables
--
-- Import it in phpMyAdmin (Import tab) on an empty database.
-- Sample dates are relative to the import day, so the demo always has
-- overdue, upcoming and finished tasks.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS TASK_TAG;
DROP TABLE IF EXISTS TO_BELONG_TO;
DROP TABLE IF EXISTS TO_ASSIGNED_TO;
DROP TABLE IF EXISTS TASK;
DROP TABLE IF EXISTS TAG;
DROP TABLE IF EXISTS CATEGORY;
DROP TABLE IF EXISTS EMPLOYEE;
DROP TABLE IF EXISTS PRIORITY;
DROP TABLE IF EXISTS STATUS;
DROP TABLE IF EXISTS DIFFICULTY;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE PRIORITY (
    PriorityID   VARCHAR(20) NOT NULL,
    PriorityRank TINYINT     NOT NULL,
    PRIMARY KEY (PriorityID),
    UNIQUE KEY uq_priority_rank (PriorityRank)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE STATUS (
    StatusID    VARCHAR(20) NOT NULL,
    StatusOrder TINYINT     NOT NULL,
    IsClosed    TINYINT(1)  NOT NULL DEFAULT 0,
    PRIMARY KEY (StatusID),
    UNIQUE KEY uq_status_order (StatusOrder)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE DIFFICULTY (
    DifficultyID    TINYINT     NOT NULL,
    DifficultyLabel VARCHAR(20) NOT NULL,
    PRIMARY KEY (DifficultyID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE CATEGORY (
    CategoryID   INT         NOT NULL AUTO_INCREMENT,
    CategoryName VARCHAR(30) NOT NULL,
    Color        CHAR(7)     NOT NULL DEFAULT '#257de0',
    PRIMARY KEY (CategoryID),
    UNIQUE KEY uq_category_name (CategoryName)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE TAG (
    TagID   INT         NOT NULL AUTO_INCREMENT,
    TagName VARCHAR(30) NOT NULL,
    PRIMARY KEY (TagID),
    UNIQUE KEY uq_tag_name (TagName)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE TASK (
    TaskID          INT              NOT NULL AUTO_INCREMENT,
    TaskName        VARCHAR(100)     NOT NULL,
    TaskDescription TEXT             NULL,
    DateMade        DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    Deadline        DATE             NULL,
    CompletedAt     DATETIME         NULL,
    Progress        TINYINT UNSIGNED NOT NULL DEFAULT 0,
    IsArchived      TINYINT(1)       NOT NULL DEFAULT 0,
    PriorityID      VARCHAR(20)      NOT NULL,
    StatusID        VARCHAR(20)      NOT NULL DEFAULT 'pending',
    DifficultyID    TINYINT          NOT NULL DEFAULT 2,
    PRIMARY KEY (TaskID),
    KEY idx_task_status (StatusID),
    KEY idx_task_priority (PriorityID),
    KEY idx_task_deadline (Deadline),
    KEY idx_task_made (DateMade),
    KEY idx_task_archived (IsArchived),
    CONSTRAINT chk_task_progress CHECK (Progress BETWEEN 0 AND 100),
    CONSTRAINT fk_task_priority FOREIGN KEY (PriorityID) REFERENCES PRIORITY (PriorityID) ON UPDATE CASCADE,
    CONSTRAINT fk_task_status FOREIGN KEY (StatusID) REFERENCES STATUS (StatusID) ON UPDATE CASCADE,
    CONSTRAINT fk_task_difficulty FOREIGN KEY (DifficultyID) REFERENCES DIFFICULTY (DifficultyID) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Many-to-many: a task belongs to one or more categories.
CREATE TABLE TO_BELONG_TO (
    TaskID     INT NOT NULL,
    CategoryID INT NOT NULL,
    PRIMARY KEY (TaskID, CategoryID),
    KEY idx_belong_category (CategoryID),
    CONSTRAINT fk_belong_task FOREIGN KEY (TaskID) REFERENCES TASK (TaskID) ON DELETE CASCADE,
    CONSTRAINT fk_belong_category FOREIGN KEY (CategoryID) REFERENCES CATEGORY (CategoryID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Many-to-many: a task has any number of tags, a tag is shared by many tasks.
CREATE TABLE TASK_TAG (
    TaskID INT NOT NULL,
    TagID  INT NOT NULL,
    PRIMARY KEY (TaskID, TagID),
    KEY idx_tasktag_tag (TagID),
    CONSTRAINT fk_tasktag_task FOREIGN KEY (TaskID) REFERENCES TASK (TaskID) ON DELETE CASCADE,
    CONSTRAINT fk_tasktag_tag FOREIGN KEY (TagID) REFERENCES TAG (TagID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO PRIORITY (PriorityID, PriorityRank) VALUES
('urgent', 1), ('high', 2), ('medium', 3), ('low', 4);

INSERT INTO STATUS (StatusID, StatusOrder, IsClosed) VALUES
('pending', 1, 0), ('in progress', 2, 0), ('completed', 3, 1), ('cancelled', 4, 1);

INSERT INTO DIFFICULTY (DifficultyID, DifficultyLabel) VALUES
(0, 'Very easy'), (1, 'Easy'), (2, 'Medium'), (3, 'Hard'), (4, 'Very hard');

INSERT INTO CATEGORY (CategoryID, CategoryName, Color) VALUES
(1, 'Studies',  '#257de0'),
(2, 'Work',     '#f47230'),
(3, 'Home',     '#00b894'),
(4, 'Shopping', '#f2a600'),
(5, 'Personal', '#6a4ce2');

INSERT INTO TAG (TagID, TagName) VALUES
(1, 'exam'), (2, 'project'), (3, 'reading'), (4, 'meeting'), (5, 'bills'),
(6, 'groceries'), (7, 'online'), (8, 'weekend'), (9, 'family'), (10, 'report');

INSERT INTO TASK (TaskID, TaskName, TaskDescription, DateMade, Deadline, CompletedAt, Progress, IsArchived, PriorityID, StatusID, DifficultyID) VALUES
(1,  'Revise multivariable calculus', 'Double and triple integrals, change of variables, past exam papers.', NOW() - INTERVAL 12 DAY, CURDATE() + INTERVAL 3 DAY, NULL, 60, 0, 'urgent', 'in progress', 4),
(2,  'Back-end project deployment', 'Upload the PHP files to Alwaysdata, import the SQL script and test every page.', NOW() - INTERVAL 9 DAY, CURDATE() + INTERVAL 5 DAY, NULL, 40, 0, 'high', 'in progress', 3),
(3,  'Software engineering slides', 'Prepare my part of the final presentation (rooms module).', NOW() - INTERVAL 15 DAY, CURDATE() + INTERVAL 6 DAY, NULL, 25, 0, 'high', 'in progress', 2),
(4,  'Pay electricity bill', NULL, NOW() - INTERVAL 6 DAY, CURDATE() - INTERVAL 2 DAY, NULL, 0, 0, 'high', 'pending', 0),
(5,  'Weekly groceries', 'Milk, eggs, rice, vegetables, tea.', NOW() - INTERVAL 2 DAY, CURDATE() + INTERVAL 1 DAY, NULL, 0, 0, 'medium', 'pending', 0),
(6,  'Read chapter 7 of OS book', 'Process scheduling. Take notes for the exam.', NOW() - INTERVAL 20 DAY, CURDATE() - INTERVAL 4 DAY, NULL, 50, 0, 'medium', 'in progress', 2),
(7,  'Team meeting notes', 'Write a short summary of the sprint meeting and share it with the team.', NOW() - INTERVAL 3 DAY, CURDATE(), NULL, 0, 0, 'medium', 'pending', 1),
(8,  'Clean the balcony', NULL, NOW() - INTERVAL 10 DAY, CURDATE() + INTERVAL 9 DAY, NULL, 0, 0, 'low', 'pending', 1),
(9,  'IELTS writing practice', 'Two task 2 essays this week, timed.', NOW() - INTERVAL 5 DAY, CURDATE() + INTERVAL 12 DAY, NULL, 10, 0, 'high', 'in progress', 3),
(10, 'Buy birthday gift', 'Something small for my cousin.', NOW() - INTERVAL 4 DAY, CURDATE() + INTERVAL 15 DAY, NULL, 0, 0, 'low', 'pending', 1),
(11, 'Monthly report', 'Usage numbers and support tickets for November.', NOW() - INTERVAL 18 DAY, CURDATE() - INTERVAL 1 DAY, NULL, 80, 0, 'urgent', 'in progress', 3),
(12, 'Fix laptop charger', NULL, NOW() - INTERVAL 1 DAY, NULL, NULL, 0, 0, 'low', 'pending', 1),
(13, 'Signals homework', 'Exercises 3 to 8 on Fourier series.', NOW() - INTERVAL 40 DAY, CURDATE() - INTERVAL 30 DAY, NOW() - INTERVAL 31 DAY, 100, 0, 'high', 'completed', 3),
(14, 'Database course project', 'ER diagram, SQL scripts and the final report.', NOW() - INTERVAL 75 DAY, CURDATE() - INTERVAL 50 DAY, NOW() - INTERVAL 52 DAY, 100, 1, 'urgent', 'completed', 4),
(15, 'Renew library card', NULL, NOW() - INTERVAL 70 DAY, CURDATE() - INTERVAL 60 DAY, NOW() - INTERVAL 63 DAY, 100, 1, 'low', 'completed', 0),
(16, 'Kitchen deep clean', 'Oven, fridge and cupboards.', NOW() - INTERVAL 45 DAY, CURDATE() - INTERVAL 38 DAY, NOW() - INTERVAL 36 DAY, 100, 0, 'medium', 'completed', 2),
(17, 'Client onboarding call', 'Prepare the demo account before the call.', NOW() - INTERVAL 33 DAY, CURDATE() - INTERVAL 28 DAY, NOW() - INTERVAL 29 DAY, 100, 0, 'high', 'completed', 2),
(18, 'Online course module 3', 'Finish the videos and the quiz.', NOW() - INTERVAL 100 DAY, CURDATE() - INTERVAL 80 DAY, NOW() - INTERVAL 85 DAY, 100, 1, 'medium', 'completed', 2),
(19, 'Gym membership', 'Decided to run outside instead.', NOW() - INTERVAL 60 DAY, CURDATE() - INTERVAL 45 DAY, NULL, 0, 0, 'low', 'cancelled', 0),
(20, 'Winter clothes shopping', 'Jacket and boots.', NOW() - INTERVAL 28 DAY, CURDATE() - INTERVAL 20 DAY, NOW() - INTERVAL 21 DAY, 100, 0, 'medium', 'completed', 1),
(21, 'Network exam revision', 'Subnetting, routing tables, TCP handshake.', NOW() - INTERVAL 50 DAY, CURDATE() - INTERVAL 31 DAY, NOW() - INTERVAL 32 DAY, 100, 0, 'urgent', 'completed', 4),
(22, 'Update CV', 'Add the research assistant role and the latest projects.', NOW() - INTERVAL 22 DAY, CURDATE() - INTERVAL 14 DAY, NOW() - INTERVAL 15 DAY, 100, 0, 'high', 'completed', 2),
(23, 'Family dinner plan', 'Menu and shopping list for Sunday.', NOW() - INTERVAL 8 DAY, CURDATE() - INTERVAL 6 DAY, NOW() - INTERVAL 6 DAY, 100, 0, 'medium', 'completed', 1),
(24, 'Old blog redesign', 'Not worth it anymore, the blog is closed.', NOW() - INTERVAL 90 DAY, CURDATE() - INTERVAL 70 DAY, NULL, 30, 1, 'low', 'cancelled', 3),
(25, 'Research paper summary', 'Summarise the deduplication paper for the lab meeting.', NOW() - INTERVAL 14 DAY, CURDATE() - INTERVAL 9 DAY, NOW() - INTERVAL 10 DAY, 100, 0, 'high', 'completed', 3),
(26, 'Bank appointment', NULL, NOW() - INTERVAL 120 DAY, CURDATE() - INTERVAL 110 DAY, NOW() - INTERVAL 111 DAY, 100, 1, 'medium', 'completed', 1);

INSERT INTO TO_BELONG_TO (TaskID, CategoryID) VALUES
(1, 1), (2, 1), (2, 2), (3, 1), (4, 3), (5, 4), (5, 3), (6, 1), (7, 2), (8, 3),
(9, 1), (9, 5), (10, 4), (10, 5), (11, 2), (12, 5), (13, 1), (14, 1), (15, 5), (16, 3),
(17, 2), (18, 1), (19, 5), (20, 4), (21, 1), (22, 5), (22, 2), (23, 3), (24, 5), (25, 2), (25, 1), (26, 5);

INSERT INTO TASK_TAG (TaskID, TagID) VALUES
(1, 1), (2, 2), (2, 7), (3, 2), (3, 4), (4, 5), (5, 6), (5, 8), (6, 3), (6, 1),
(7, 4), (7, 10), (9, 1), (9, 7), (10, 9), (11, 10), (13, 1), (14, 2), (14, 10), (16, 8),
(17, 4), (17, 7), (18, 7), (20, 8), (21, 1), (22, 7), (23, 9), (23, 6), (25, 3), (25, 10), (26, 5);

-- Give the sample tasks a believable "last modified" date.
UPDATE TASK SET UpdatedAt = LEAST(NOW(), COALESCE(CompletedAt, DateMade + INTERVAL 2 DAY));
