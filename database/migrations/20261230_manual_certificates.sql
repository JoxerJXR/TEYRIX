-- Run once on existing TEYRIX databases after deploying this version.
-- Existing automatically generated certificates are intentionally marked as unverified
-- and are hidden from user lists and public verification until re-issued by an administrator.
ALTER TABLE certificates ADD COLUMN issued_by_admin TINYINT(1) NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS practice_submissions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 parent_id BIGINT UNSIGNED NULL,
 user_id VARCHAR(48) NOT NULL,
 lesson_id VARCHAR(100) NOT NULL,
 lesson_title VARCHAR(255) NOT NULL,
 version_no INT UNSIGNED NOT NULL DEFAULT 1,
 status ENUM('pending','revision_requested','approved') NOT NULL DEFAULT 'pending',
 files_json LONGTEXT NOT NULL,
 work_text TEXT NULL,
 admin_comment TEXT NULL,
 created_at DATETIME NOT NULL,
 reviewed_at DATETIME NULL,
 INDEX idx_practice_queue(status,created_at),
 INDEX idx_practice_user_lesson(user_id,lesson_id,created_at),
 INDEX idx_practice_parent(parent_id),
 CONSTRAINT fk_practice_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
