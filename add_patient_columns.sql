-- Add missing columns to patients table
-- Run this SQL script in your XAMPP phpMyAdmin or MySQL client

-- Add nhif_number column if it doesn't exist
ALTER TABLE patients ADD COLUMN nhif_number VARCHAR(20) AFTER gender;

-- Add insurance_provider column if it doesn't exist  
ALTER TABLE patients ADD COLUMN insurance_provider VARCHAR(100) AFTER nhif_number;

-- Add insurance_number column if it doesn't exist
ALTER TABLE patients ADD COLUMN insurance_number VARCHAR(50) AFTER insurance_provider;

-- Add allergies column if it doesn't exist
ALTER TABLE patients ADD COLUMN allergies TEXT AFTER insurance_number;

-- Add chronic_conditions column if it doesn't exist
ALTER TABLE patients ADD COLUMN chronic_conditions TEXT AFTER allergies;

-- Add emergency_contact_name column if it doesn't exist
ALTER TABLE patients ADD COLUMN emergency_contact_name VARCHAR(100) AFTER chronic_conditions;

-- Add emergency_contact_phone column if it doesn't exist
ALTER TABLE patients ADD COLUMN emergency_contact_phone VARCHAR(20) AFTER emergency_contact_name;
