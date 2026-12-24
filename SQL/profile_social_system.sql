-- Run once in the same MySQL database configured in Website/db.php.
-- Adds profile descriptions and last-seen tracking without replacing existing accounts.

ALTER TABLE `users`
  ADD COLUMN `display_name` varchar(30) NOT NULL DEFAULT '' AFTER `username`,
  ADD COLUMN `bio` varchar(500) NOT NULL DEFAULT '' AFTER `display_name`;

CREATE TABLE IF NOT EXISTS `player_presence` (
  `user_id` int(11) NOT NULL,
  `last_seen` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  KEY `idx_presence_last_seen` (`last_seen`),
  CONSTRAINT `fk_presence_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
