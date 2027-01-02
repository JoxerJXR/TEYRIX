-- Run once on existing TEYRIX databases after 20261231_forum_favorites_achievements.sql.
ALTER TABLE forum_topics ADD COLUMN images_json LONGTEXT NULL AFTER body;
