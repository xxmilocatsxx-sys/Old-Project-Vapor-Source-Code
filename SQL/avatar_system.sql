-- Project Vapor avatar customization storage.
-- Run once against the same MySQL database used by Website/db.php.
-- Existing users are preserved and receive the default avatar automatically.

CREATE TABLE IF NOT EXISTS avatar_looks (
  user_id int(11) NOT NULL,
  skin_color varchar(7) NOT NULL DEFAULT '#F2C9A5',
  shirt_color varchar(7) NOT NULL DEFAULT '#2878C8',
  pants_color varchar(7) NOT NULL DEFAULT '#354B70',
  face_style varchar(20) NOT NULL DEFAULT 'classic',
  updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_avatar_looks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
