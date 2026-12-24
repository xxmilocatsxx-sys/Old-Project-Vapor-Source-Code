-- Project Vapor followers and following lists.
-- Run once during final database setup, after SQL/database.sql.
CREATE TABLE IF NOT EXISTS follows (
  id INT(11) NOT NULL AUTO_INCREMENT,
  follower_id INT(11) NOT NULL,
  followed_id INT(11) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_follow_pair (follower_id, followed_id),
  KEY idx_follows_followed (followed_id, created_at),
  KEY idx_follows_follower (follower_id, created_at),
  CONSTRAINT fk_follows_follower FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_follows_followed FOREIGN KEY (followed_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
