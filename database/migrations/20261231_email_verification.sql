-- TEYRIX email verification (MySQL 8.0.29+ / 8.4)
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS email_verified TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS email_verification_token CHAR(64) NULL,
  ADD COLUMN IF NOT EXISTS email_verification_expires DATETIME NULL;
