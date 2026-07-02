-- Migration: Add photo column to users table
-- Run this if you already have an existing database without the photo column

ALTER TABLE users ADD COLUMN photo VARCHAR(255) DEFAULT NULL;

-- Optional: Add photo column to existing users if needed
-- UPDATE users SET photo = NULL WHERE photo IS NULL;
