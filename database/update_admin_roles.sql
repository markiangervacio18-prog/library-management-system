USE library_db;

ALTER TABLE admins
    ADD COLUMN role ENUM('super_admin', 'manager')
        NOT NULL DEFAULT 'manager'
        AFTER password;

UPDATE admins
SET role = 'manager';

UPDATE admins
SET role = 'super_admin'
WHERE username = 'Mark Ian';
