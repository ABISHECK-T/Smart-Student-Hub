-- Additional fields for teacher profiles
-- Run this SQL to add teacher profile fields

ALTER TABLE users 
ADD COLUMN faculty_id VARCHAR(20) NULL AFTER department,
ADD COLUMN phone VARCHAR(15) NULL AFTER faculty_id,
ADD COLUMN address TEXT NULL AFTER phone,
ADD COLUMN experience_years INT NULL DEFAULT 0 AFTER address,
ADD COLUMN subjects_taught TEXT NULL AFTER experience_years,
ADD COLUMN special_skills TEXT NULL AFTER subjects_taught,
ADD COLUMN achievements TEXT NULL AFTER special_skills,
ADD COLUMN profile_image VARCHAR(255) NULL AFTER achievements;