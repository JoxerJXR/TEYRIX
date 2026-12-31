-- TEYRIX MySQL 5.7+/MariaDB 10.3+ schema. UTF-8, InnoDB.
CREATE TABLE IF NOT EXISTS users (
 id VARCHAR(48) NOT NULL PRIMARY KEY, username VARCHAR(32) NOT NULL UNIQUE,
 email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
 email_verified TINYINT(1) NOT NULL DEFAULT 1, email_verification_token CHAR(64) NULL, email_verification_expires DATETIME NULL,
 role VARCHAR(20) NOT NULL DEFAULT 'user', display_name VARCHAR(60) NOT NULL,
 bio TEXT NULL, website VARCHAR(500) NULL, avatar VARCHAR(500) NULL,
 created_at DATETIME NOT NULL, updated_at DATETIME NULL,
 INDEX idx_users_created(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS user_stats (
 user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL PRIMARY KEY, xp BIGINT UNSIGNED NOT NULL DEFAULT 0,
 level INT UNSIGNED NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL,
 CONSTRAINT fk_stats_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS xp_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
 event_key VARCHAR(100) NOT NULL, xp INT UNSIGNED NOT NULL, reference_id VARCHAR(100) NULL,
 created_at DATETIME NOT NULL, UNIQUE KEY uq_xp_once(user_id,event_key,reference_id),
 INDEX idx_xp_user_date(user_id,created_at),
 CONSTRAINT fk_xp_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS achievements (
 id VARCHAR(64) NOT NULL PRIMARY KEY, title VARCHAR(120) NOT NULL, description VARCHAR(500) NOT NULL,
 icon VARCHAR(32) NOT NULL DEFAULT '🏆', xp_reward INT UNSIGNED NOT NULL DEFAULT 0,
 rule_key VARCHAR(64) NOT NULL, threshold INT UNSIGNED NOT NULL DEFAULT 1, active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS user_achievements (
 user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL, achievement_id VARCHAR(64) NOT NULL, earned_at DATETIME NOT NULL,
 PRIMARY KEY(user_id,achievement_id),
 CONSTRAINT fk_ua_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_ua_achievement FOREIGN KEY(achievement_id) REFERENCES achievements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS conversations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS conversation_members (
 conversation_id BIGINT UNSIGNED NOT NULL, user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL, last_read_at DATETIME NULL,
 PRIMARY KEY(conversation_id,user_id), INDEX idx_member_user(user_id),
 CONSTRAINT fk_cm_conversation FOREIGN KEY(conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
 CONSTRAINT fk_cm_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS messages (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, conversation_id BIGINT UNSIGNED NOT NULL,
 sender_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL, body TEXT NOT NULL, created_at DATETIME NOT NULL,
 INDEX idx_messages_conversation(conversation_id,id),
 CONSTRAINT fk_msg_conversation FOREIGN KEY(conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
 CONSTRAINT fk_msg_sender FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
 kind VARCHAR(40) NOT NULL, title VARCHAR(180) NOT NULL, body VARCHAR(1000) NOT NULL,
 url VARCHAR(500) NULL, is_read TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL,
 INDEX idx_notifications_user(user_id,is_read,created_at),
 CONSTRAINT fk_notif_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS portfolio_items (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
 title VARCHAR(180) NOT NULL, description TEXT NULL, project_url VARCHAR(500) NULL,
 image_url VARCHAR(500) NULL, skills VARCHAR(500) NULL, sort_order INT NOT NULL DEFAULT 0,
 is_public TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, updated_at DATETIME NULL,
 INDEX idx_portfolio_user(user_id,is_public,sort_order),
 CONSTRAINT fk_portfolio_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS certificates (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, public_id CHAR(32) NOT NULL UNIQUE,
 user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL, lesson_id VARCHAR(100) NOT NULL, lesson_title VARCHAR(255) NOT NULL,
 recipient_name VARCHAR(120) NOT NULL, issued_at DATETIME NOT NULL, revoked_at DATETIME NULL, issued_by_admin TINYINT(1) NOT NULL DEFAULT 0,
 UNIQUE KEY uq_user_lesson_cert(user_id,lesson_id),
 INDEX idx_cert_issued(issued_at),
 CONSTRAINT fk_cert_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO achievements(id,title,description,icon,xp_reward,rule_key,threshold) VALUES
('first_lesson','Первый шаг','Заверши первый урок','🚀',50,'lessons',1),
('five_lessons','Ученик','Заверши пять уроков','📚',100,'lessons',5),
('first_work','Создатель','Опубликуй первую работу в Showcase','🎨',50,'works',1),
('ten_comments','Общительный','Оставь десять комментариев','💬',100,'comments',10),
('level_five','Опытный участник','Достигни пятого уровня','⭐',150,'level',5);

-- Lossless staging area for every existing JSON dataset during migration.
CREATE TABLE IF NOT EXISTS legacy_json_records (
 dataset VARCHAR(100) NOT NULL, record_key VARCHAR(190) NOT NULL,
 payload LONGTEXT NOT NULL, payload_sha CHAR(64) NOT NULL, imported_at DATETIME NOT NULL,
 PRIMARY KEY(dataset,record_key), INDEX idx_legacy_imported(imported_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 created_at DATETIME NOT NULL,
 INDEX idx_password_reset_user(user_id,created_at),
 INDEX idx_password_reset_expiry(expires_at),
 CONSTRAINT fk_password_reset_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
