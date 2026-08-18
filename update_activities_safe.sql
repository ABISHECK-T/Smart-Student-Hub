-- Safe SQL Update for adding new activity fields
-- This script checks for existing columns before adding them

-- Add activity_type column if it doesn't exist
SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists 
FROM information_schema.COLUMNS 
WHERE TABLE_SCHEMA = 'sih' 
  AND TABLE_NAME = 'activities' 
  AND COLUMN_NAME = 'activity_type';

SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE activities ADD COLUMN activity_type VARCHAR(50) NULL AFTER category', 
    'SELECT "Column activity_type already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add event_level column if it doesn't exist
SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists 
FROM information_schema.COLUMNS 
WHERE TABLE_SCHEMA = 'sih' 
  AND TABLE_NAME = 'activities' 
  AND COLUMN_NAME = 'event_level';

SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE activities ADD COLUMN event_level VARCHAR(50) NULL AFTER activity_type', 
    'SELECT "Column event_level already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add achievement_level column if it doesn't exist
SET @col_exists = 0;
SELECT COUNT(*) INTO @col_exists 
FROM information_schema.COLUMNS 
WHERE TABLE_SCHEMA = 'sih' 
  AND TABLE_NAME = 'activities' 
  AND COLUMN_NAME = 'achievement_level';

SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE activities ADD COLUMN achievement_level VARCHAR(50) NULL AFTER event_level', 
    'SELECT "Column achievement_level already exists" as message');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verify the final structure
SELECT 'Final table structure:' as status;
DESCRIBE activities;