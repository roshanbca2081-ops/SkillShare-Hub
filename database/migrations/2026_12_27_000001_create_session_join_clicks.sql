-- =============================================
-- SkillShare Hub - Session join click tracking
-- =============================================

CREATE TABLE IF NOT EXISTS `session_attendance` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `session_id` INT UNSIGNED NOT NULL,
    `fresher_id` INT UNSIGNED NULL,
    `mentor_id` INT UNSIGNED NULL,
    `role` ENUM('mentor', 'fresher') NOT NULL,
    `joined_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `left_at` DATETIME NULL DEFAULT NULL,
    INDEX `idx_session_attendance_session_joined` (`session_id`, `joined_at`),
    INDEX `idx_session_attendance_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
