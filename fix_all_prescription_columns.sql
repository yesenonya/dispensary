-- Complete prescription table fix
-- Run this in phpMyAdmin SQL tab to add all missing columns

ALTER TABLE prescriptions ADD COLUMN medicines TEXT;
ALTER TABLE prescriptions ADD COLUMN diagnosis TEXT;
ALTER TABLE prescriptions ADD COLUMN instructions TEXT;
ALTER TABLE prescriptions ADD COLUMN notes TEXT;
