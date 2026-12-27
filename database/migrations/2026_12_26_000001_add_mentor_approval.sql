-- =============================================
-- SkillShare Hub - Mentor approval migration
-- =============================================

ALTER TABLE `users`
    ADD COLUMN `mentor_status` ENUM('pending', 'approved', 'rejected') NULL DEFAULT NULL AFTER `role`,
    ADD COLUMN `mentor_approved_at` DATETIME NULL DEFAULT NULL AFTER `mentor_status`,
    ADD COLUMN `mentor_approved_by` INT UNSIGNED NULL DEFAULT NULL AFTER `mentor_approved_at`,
    ADD INDEX `idx_users_mentor_status` (`mentor_status`);

-- Existing mentors were already using the platform and must remain approved.
UPDATE `users`
SET `mentor_status` = 'approved',
    `mentor_approved_at` = COALESCE(`mentor_approved_at`, `updated_at`, `created_at`)
WHERE `role` = 'mentor'
  AND (`mentor_status` IS NULL OR `mentor_status` = 'pending');
