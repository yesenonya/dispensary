-- Fix products table columns
-- Run this in phpMyAdmin SQL tab if products table is missing columns

-- Check if columns exist and add them if needed
ALTER TABLE products ADD COLUMN IF NOT EXISTS name VARCHAR(255);
ALTER TABLE products ADD COLUMN IF NOT EXISTS category VARCHAR(100);
ALTER TABLE products ADD COLUMN IF NOT EXISTS description TEXT;
ALTER TABLE products ADD COLUMN IF NOT EXISTS unit_price DECIMAL(10,2);
ALTER TABLE products ADD COLUMN IF NOT EXISTS cost_price DECIMAL(10,2);
ALTER TABLE products ADD COLUMN IF NOT EXISTS current_stock INT DEFAULT 0;
ALTER TABLE products ADD COLUMN IF NOT EXISTS min_stock_level INT DEFAULT 10;
ALTER TABLE products ADD COLUMN IF NOT EXISTS max_stock_level INT DEFAULT 1000;
ALTER TABLE products ADD COLUMN IF NOT EXISTS reorder_point INT DEFAULT 20;
ALTER TABLE products ADD COLUMN IF NOT EXISTS unit_of_measure VARCHAR(50) DEFAULT 'units';
