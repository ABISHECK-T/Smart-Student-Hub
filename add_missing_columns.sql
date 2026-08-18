-- Individual SQL statements to add missing columns
-- Run these one by one in phpMyAdmin
-- If a column already exists, you'll get an error but can skip to the next one

-- 1. Try to add activity_type (skip if error about duplicate)
ALTER TABLE activities 
ADD COLUMN activity_type VARCHAR(50) NULL AFTER category;

-- 2. Try to add event_level (skip if error about duplicate)  
ALTER TABLE activities 
ADD COLUMN event_level VARCHAR(50) NULL AFTER activity_type;

-- 3. Try to add achievement_level (skip if error about duplicate)
ALTER TABLE activities 
ADD COLUMN achievement_level VARCHAR(50) NULL AFTER event_level;

-- 4. Check the final structure
DESCRIBE activities;