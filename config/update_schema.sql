-- SQL Update for adding new activity fields
-- Run this SQL to add the new columns for activity categorization

ALTER TABLE activities 
ADD COLUMN activity_type VARCHAR(50) NULL AFTER category,
ADD COLUMN event_level VARCHAR(50) NULL AFTER activity_type,
ADD COLUMN achievement_level VARCHAR(50) NULL AFTER event_level;