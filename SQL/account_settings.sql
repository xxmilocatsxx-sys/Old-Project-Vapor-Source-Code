-- Project Vapor profile privacy preferences.
-- Apply only after the main feature build is complete.
CREATE TABLE IF NOT EXISTS user_settings (
  user_id INT(11) NOT NULL,
  profile_visibility ENUM('public','friends','private') NOT NULL DEFAULT 'public',
  allow_friend_requests TINYINT(1) NOT NULL DEFAULT 1,
  allow_messages TINYINT(1) NOT NULL DEFAULT 1,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_user_settings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
