--
-- Project Vapor notifications.
-- Apply after users, friendships, and messages tables are installed.
--

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient_id` INT(11) NOT NULL,
  `actor_id` INT(11) DEFAULT NULL,
  `type` VARCHAR(40) NOT NULL,
  `message` VARCHAR(180) NOT NULL,
  `target_url` VARCHAR(255) NOT NULL DEFAULT '/',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_inbox` (`recipient_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notifications_recipient` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notifications_actor` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
