-- TEYRIX email verification migration.
-- Idempotent on MySQL 5.7+ and MariaDB 10.3+; safe if a column was added manually.
SET @teyrix_sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='email_verified')=0,
  'ALTER TABLE users ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 1',
  'SELECT 1'
);
PREPARE teyrix_stmt FROM @teyrix_sql;
EXECUTE teyrix_stmt;
DEALLOCATE PREPARE teyrix_stmt;

SET @teyrix_sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='email_verification_token')=0,
  'ALTER TABLE users ADD COLUMN email_verification_token CHAR(64) NULL',
  'SELECT 1'
);
PREPARE teyrix_stmt FROM @teyrix_sql;
EXECUTE teyrix_stmt;
DEALLOCATE PREPARE teyrix_stmt;

SET @teyrix_sql := IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='email_verification_expires')=0,
  'ALTER TABLE users ADD COLUMN email_verification_expires DATETIME NULL',
  'SELECT 1'
);
PREPARE teyrix_stmt FROM @teyrix_sql;
EXECUTE teyrix_stmt;
DEALLOCATE PREPARE teyrix_stmt;
