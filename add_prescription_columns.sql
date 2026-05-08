-- Add missing columns to prescriptions table
-- Run this in phpMyAdmin SQL tab

ALTER TABLE prescriptions ADD COLUMN diagnosis TEXT;
ALTER TABLE prescriptions ADD COLUMN instructions TEXT;
