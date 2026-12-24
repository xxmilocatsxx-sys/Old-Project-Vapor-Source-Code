-- Project Vapor username history
-- Run once during the final database setup, after SQL/database.sql.
-- Username changes should insert the old username before updating users.username.

CREATE TABLE username_history (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  old_username VARCHAR(50) NOT NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_username_history_user_date (user_id, changed_at),
  CONSTRAINT fk_username_history_user FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
