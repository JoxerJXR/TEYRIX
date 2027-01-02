-- Idempotent migration for manual practical-work review and certificate issuance.
-- Existing automatically generated certificates remain unverified (issued_by_admin=0).
SET @teyrix_sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='certificates' AND COLUMN_NAME='issued_by_admin')=0,
  'ALTER TABLE certificates ADD COLUMN issued_by_admin TINYINT(1) NOT NULL DEFAULT 0',
  'SELECT 1'
);
PREPARE teyrix_stmt FROM @teyrix_sql;
EXECUTE teyrix_stmt;
DEALLOCATE PREPARE teyrix_stmt;

CREATE TABLE IF NOT EXISTS practice_submissions (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 parent_id BIGINT UNSIGNED NULL,
 user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
