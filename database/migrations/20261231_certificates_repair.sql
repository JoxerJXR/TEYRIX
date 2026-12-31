-- Repair the certificate storage for installations that did not import the full schema.
CREATE TABLE IF NOT EXISTS certificates (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 public_id CHAR(32) NOT NULL UNIQUE,
 user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
 lesson_id VARCHAR(100) NOT NULL,
 lesson_title VARCHAR(255) NOT NULL,
 recipient_name VARCHAR(120) NOT NULL,
 issued_at DATETIME NOT NULL,
 revoked_at DATETIME NULL,
 issued_by_admin TINYINT(1) NOT NULL DEFAULT 0,
 UNIQUE KEY uq_user_lesson_cert(user_id,lesson_id),
 INDEX idx_cert_issued(issued_at),
 CONSTRAINT fk_cert_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET @teyrix_sql := IF(
 (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='certificates' AND COLUMN_NAME='issued_by_admin')=0,
 'ALTER TABLE certificates ADD COLUMN issued_by_admin TINYINT(1) NOT NULL DEFAULT 0',
 'SELECT 1'
);
PREPARE teyrix_stmt FROM @teyrix_sql;
EXECUTE teyrix_stmt;
DEALLOCATE PREPARE teyrix_stmt;
