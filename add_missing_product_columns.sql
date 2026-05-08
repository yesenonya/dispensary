-- Add missing columns to products table
-- Run this in phpMyAdmin SQL tab

ALTER TABLE products ADD COLUMN max_stock_level INT DEFAULT 1000;
ALTER TABLE products ADD COLUMN reorder_point INT DEFAULT 20;
ALTER TABLE products ADD COLUMN unit_of_measure VARCHAR(50) DEFAULT 'units';
