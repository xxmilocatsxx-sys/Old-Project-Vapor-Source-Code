-- Project Vapor profile badges
-- Run once during the final database setup, after SQL/database.sql.
-- Existing accounts are unverified by default. Administrators use is_admin
-- from SQL/moderation_system.sql.

ALTER TABLE users
  ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0;

COMMIT;
