-- Project Vapor moderation system
-- Run once during the final database setup, after SQL/database.sql.
-- No account is made an administrator automatically.

ALTER TABLE users
  ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE moderation_reports (
  id INT(11) NOT NULL AUTO_INCREMENT,
  reporter_id INT(11) NOT NULL,
  reported_user_id INT(11) NOT NULL,
  reason ENUM('inappropriate_profile','harassment','impersonation','spam','other') NOT NULL,
  details VARCHAR(1000) NOT NULL DEFAULT '',
  status ENUM('open','reviewed','dismissed') NOT NULL DEFAULT 'open',
  reviewed_by INT(11) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_moderation_status_created (status, created_at),
  KEY idx_moderation_reporter_created (reporter_id, created_at),
  KEY idx_moderation_target (reported_user_id),
  CONSTRAINT fk_moderation_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_moderation_target FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_moderation_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
