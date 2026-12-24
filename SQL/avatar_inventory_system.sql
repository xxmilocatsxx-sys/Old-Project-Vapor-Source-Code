-- Project Vapor starter avatar shop and inventory.
-- Run once after the users table exists.
CREATE TABLE IF NOT EXISTS avatar_catalog_items (
  id int(11) NOT NULL AUTO_INCREMENT,
  item_code varchar(40) NOT NULL,
  item_name varchar(80) NOT NULL,
  item_type varchar(20) NOT NULL,
  slot_name varchar(20) NOT NULL,
  icon_text varchar(12) NOT NULL DEFAULT '★',
  is_free tinyint(1) NOT NULL DEFAULT 1,
  is_active tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_avatar_item_code (item_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_avatar_inventory (
  user_id int(11) NOT NULL,
  item_id int(11) NOT NULL,
  acquired_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, item_id),
  CONSTRAINT fk_vapor_inventory_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_vapor_inventory_item FOREIGN KEY (item_id) REFERENCES avatar_catalog_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS avatar_equipped_items (
  user_id int(11) NOT NULL,
  slot_name varchar(20) NOT NULL,
  item_id int(11) NOT NULL,
  equipped_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, slot_name),
  UNIQUE KEY uq_vapor_equipped_item (user_id, item_id),
  CONSTRAINT fk_vapor_equipped_inventory FOREIGN KEY (user_id, item_id) REFERENCES user_avatar_inventory(user_id, item_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO avatar_catalog_items (item_code,item_name,item_type,slot_name,icon_text,is_free,is_active) VALUES
('classic_blue_cap','Classic Blue Cap','Hat','head','🧢',1,1),
('golden_crown','Golden Crown','Hat','head','♛',1,1),
('retro_headphones','Retro Headphones','Accessory','head','♫',1,1),
('square_shades','Square Shades','Face accessory','face','▰',1,1)
ON DUPLICATE KEY UPDATE item_name=VALUES(item_name),item_type=VALUES(item_type),slot_name=VALUES(slot_name),icon_text=VALUES(icon_text),is_free=VALUES(is_free),is_active=VALUES(is_active);
