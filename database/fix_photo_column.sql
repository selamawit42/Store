USE store_management;

-- Add photo column if it does not exist yet (safe for fresh and existing databases)
ALTER TABLE admins    ADD COLUMN IF NOT EXISTS photo VARCHAR(255) DEFAULT '';
ALTER TABLE employees ADD COLUMN IF NOT EXISTS photo VARCHAR(255) DEFAULT '';

-- If your database still uses the old 'profile' column name, rename it:
-- ALTER TABLE admins    CHANGE COLUMN profile photo VARCHAR(255) DEFAULT '';
-- ALTER TABLE employees CHANGE COLUMN profile photo VARCHAR(255) DEFAULT '';
