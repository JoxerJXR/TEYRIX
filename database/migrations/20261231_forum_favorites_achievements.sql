-- TEYRIX favorites, forum and expanded achievements. Apply once after schema.sql.
UPDATE user_stats SET level=LEAST(level,666);
CREATE TABLE IF NOT EXISTS user_favorites (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
 title VARCHAR(180) NOT NULL, url VARCHAR(500) NOT NULL, image_url VARCHAR(500) NULL, created_at DATETIME NOT NULL,
 UNIQUE KEY uq_favorite_user_url(user_id,url), INDEX idx_favorites_user(user_id,id),
 CONSTRAINT fk_favorite_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS forum_topics (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
 title VARCHAR(180) NOT NULL, body MEDIUMTEXT NOT NULL, category VARCHAR(60) NOT NULL DEFAULT 'Общее', is_pinned TINYINT(1) NOT NULL DEFAULT 0, is_closed TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 INDEX idx_forum_topics(updated_at,id), CONSTRAINT fk_forum_topic_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS forum_posts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, topic_id BIGINT UNSIGNED NOT NULL, user_id VARCHAR(48) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL, body MEDIUMTEXT NOT NULL, created_at DATETIME NOT NULL,
 INDEX idx_forum_posts_topic(topic_id,id), CONSTRAINT fk_forum_post_topic FOREIGN KEY(topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE, CONSTRAINT fk_forum_post_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO achievements(id,title,description,icon,xp_reward,rule_key,threshold) VALUES
('first_lesson','Первый шаг','Заверши первый урок','🚀',50,'lessons',1),('five_lessons','Ученик','Заверши пять уроков','📚',100,'lessons',5),('first_work','Создатель','Опубликуй первую работу в Showcase','🎨',50,'works',1),('ten_comments','Общительный','Оставь десять комментариев','💬',100,'comments',10),('level_five','Опытный участник','Достигни пятого уровня','⭐',150,'level',5),
('lesson_10','Практик','Заверши 10 уроков','🧠',120,'lessons',10),('lesson_25','Мастер обучения','Заверши 25 уроков','🎓',250,'lessons',25),('lesson_50','Энциклопедист','Заверши 50 уроков','📖',500,'lessons',50),('lesson_100','Легенда академии','Заверши 100 уроков','🏅',1000,'lessons',100),
('work_5','Первые проекты','Опубликуй 5 работ','🖼️',100,'works',5),('work_10','Портфолио растёт','Опубликуй 10 работ','🎭',200,'works',10),('work_25','Автор проектов','Опубликуй 25 работ','🧩',400,'works',25),('work_50','Мастер Showcase','Опубликуй 50 работ','🏆',800,'works',50),
('comments_25','Активный собеседник','Оставь 25 комментариев','🗨️',100,'comments',25),('comments_50','Голос сообщества','Оставь 50 комментариев','📣',200,'comments',50),('comments_100','Душа сообщества','Оставь 100 комментариев','🤝',400,'comments',100),('comments_250','Наставник','Оставь 250 комментариев','💡',800,'comments',250),
('level_10','Уверенный участник','Достигни 10 уровня','⭐',100,'level',10),('level_25','Продвинутый','Достигни 25 уровня','🌟',200,'level',25),('level_50','Эксперт','Достигни 50 уровня','💎',350,'level',50),('level_100','Ветеран TEYRIX','Достигни 100 уровня','👑',500,'level',100),('level_250','Элита TEYRIX','Достигни 250 уровня','⚡',1000,'level',250),('level_500','Полумиф','Достигни 500 уровня','🌌',2000,'level',500),('level_666','TEYRIX 666','Достигни максимального 666 уровня','☠️',6666,'level',666),
('lesson_2','Ритм обучения','Заверши 2 урока','📘',40,'lessons',2),('lesson_3','Не останавливайся','Заверши 3 урока','🔥',50,'lessons',3),('lesson_7','Неделя практики','Заверши 7 уроков','🗓️',90,'lessons',7),
('work_2','Второй проект','Опубликуй 2 работы','✏️',40,'works',2),('work_3','Творческий поток','Опубликуй 3 работы','🎨',60,'works',3),('comments_5','Первый диалог','Оставь 5 комментариев','💬',40,'comments',5),('comments_20','Обсуждение','Оставь 20 комментариев','🗣️',80,'comments',20),('level_2','Новый уровень','Достигни 2 уровня','⬆️',25,'level',2),('level_3','Первые ступени','Достигни 3 уровня','🪜',35,'level',3);
