Error: Failed to complete sale: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'notes' in 'field list'-- Ebenezer Dispensary Management System Database
Error: Failed to complete sale: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'notes' in 'field list'-- Ebenezer Dispensary Management System Database
-- Created for XAMPP MySQL/MariaDB

-- Create database
CREATE DATABASE IF NOT EXISTS ebenezer_dispensary;
USE ebenezer_dispensary;

-- Users table for authentication and staff management
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    pin VARCHAR(10) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role VARCHAR(50) NOT NULL,
    initials VARCHAR(5) NOT NULL,
    can_admin BOOLEAN DEFAULT FALSE,
    default_branch VARCHAR(20) DEFAULT 'HQ',
    email VARCHAR(100),
    phone VARCHAR(20),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Branches table
CREATE TABLE IF NOT EXISTS branches (
    id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    phone VARCHAR(20),
    manager VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Suppliers table
CREATE TABLE IF NOT EXISTS suppliers (
    id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    contact_person VARCHAR(100),
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    products_specialized TEXT,
    payment_terms VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products/Inventory table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description TEXT,
    unit_price DECIMAL(10,2) NOT NULL,
    cost_price DECIMAL(10,2) NOT NULL,
    current_stock INT DEFAULT 0,
    min_stock_level INT DEFAULT 10,
    max_stock_level INT DEFAULT 1000,
    reorder_point INT DEFAULT 20,
    unit_of_measure VARCHAR(20) DEFAULT 'units',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Product batches for expiry tracking
CREATE TABLE IF NOT EXISTS product_batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    batch_number VARCHAR(50),
    quantity INT NOT NULL,
    quantity_remaining INT NOT NULL,
    expiry_date DATE NOT NULL,
    purchase_date DATE,
    supplier_id VARCHAR(20),
    cost_per_unit DECIMAL(10,2),
    branch VARCHAR(20) DEFAULT 'HQ',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
);

-- Patients table
CREATE TABLE IF NOT EXISTS patients (
    id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    date_of_birth DATE,
    gender VARCHAR(10),
    nhif_number VARCHAR(20),
    insurance_provider VARCHAR(100),
    insurance_number VARCHAR(50),
    allergies TEXT,
    chronic_conditions TEXT,
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Prescriptions table
CREATE TABLE IF NOT EXISTS prescriptions (
    id VARCHAR(20) PRIMARY KEY,
    patient_id VARCHAR(20) NOT NULL,
    doctor_name VARCHAR(100),
    doctor_license VARCHAR(50),
    prescription_date DATE NOT NULL,
    status ENUM('Pending', 'Dispensed', 'Cancelled') DEFAULT 'Pending',
    notes TEXT,
    dispensed_by VARCHAR(50),
    dispensed_at TIMESTAMP NULL,
    created_by VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id)
);

-- Prescription items table
CREATE TABLE IF NOT EXISTS prescription_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_id VARCHAR(20) NOT NULL,
    product_id INT NOT NULL,
    dosage TEXT NOT NULL,
    duration VARCHAR(50),
    quantity INT NOT NULL,
    instructions TEXT,
    dispensed_quantity INT DEFAULT 0,
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Sales table
CREATE TABLE IF NOT EXISTS sales (
    id VARCHAR(20) PRIMARY KEY,
    patient_id VARCHAR(20),
    customer_name VARCHAR(100),
    payment_method ENUM('Cash', 'M-Pesa', 'Card', 'Insurance', 'NHIF') NOT NULL,
    prescription_id VARCHAR(20),
    discount_percentage DECIMAL(5,2) DEFAULT 0,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    subtotal DECIMAL(10,2) NOT NULL,
    vat_amount DECIMAL(10,2) DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    staff_id INT NOT NULL,
    branch VARCHAR(20) NOT NULL,
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id),
    FOREIGN KEY (staff_id) REFERENCES users(id)
);

-- Sale items table
CREATE TABLE IF NOT EXISTS sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id VARCHAR(20) NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    batch_id INT,
    FOREIGN KEY (sale_id) REFERENCES sales(id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (batch_id) REFERENCES product_batches(id)
);

-- Purchases table
CREATE TABLE IF NOT EXISTS purchases (
    id VARCHAR(20) PRIMARY KEY,
    supplier_id VARCHAR(20) NOT NULL,
    invoice_number VARCHAR(50),
    total_amount DECIMAL(10,2) NOT NULL,
    payment_status ENUM('Paid', 'Pending', 'Partial') DEFAULT 'Pending',
    payment_method ENUM('Cash', 'Bank Transfer', 'M-Pesa', 'Cheque') DEFAULT 'Cash',
    purchase_date DATE NOT NULL,
    expected_delivery_date DATE,
    staff_id INT NOT NULL,
    branch VARCHAR(20) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
    FOREIGN KEY (staff_id) REFERENCES users(id)
);

-- Purchase items table
CREATE TABLE IF NOT EXISTS purchase_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    purchase_id VARCHAR(20) NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_cost DECIMAL(10,2) NOT NULL,
    total_cost DECIMAL(10,2) NOT NULL,
    batch_number VARCHAR(50),
    expiry_date DATE,
    FOREIGN KEY (purchase_id) REFERENCES purchases(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Expenses table
CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Cash', 'Bank Transfer', 'M-Pesa', 'Cheque') NOT NULL,
    expense_date DATE NOT NULL,
    staff_id INT NOT NULL,
    branch VARCHAR(20) NOT NULL,
    receipt_number VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES users(id)
);

-- Activity log table
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action TEXT NOT NULL,
    details TEXT,
    branch VARCHAR(20) NOT NULL,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert default data
INSERT INTO users (username, pin, full_name, role, initials, can_admin, default_branch) VALUES
('admin', '1234', 'Admin User', 'Administrator', 'AD', TRUE, 'HQ'),
('cashier', '5678', 'Jane Cashier', 'Cashier', 'JC', FALSE, 'HQ'),
('pharmacist', '9999', 'Dr. Patel', 'Pharmacist', 'DP', FALSE, 'Mikocheni');

INSERT INTO branches (id, name, address, phone, manager) VALUES
('HQ', 'HQ — Kariakoo', 'Kariakoo, Dar es Salaam', '+255 22 123 4567', 'Admin User'),
('Mikocheni', 'Mikocheni Branch', 'Mikocheni, Dar es Salaam', '+255 22 234 5678', 'Dr. Patel'),
('Mbagala', 'Mbagala Branch', 'Mbagala, Dar es Salaam', '+255 22 345 6789', 'TBD'),
('Mwanza', 'Mwanza Branch', 'Mwanza City, Mwanza', '+255 28 456 7890', 'TBD');

INSERT INTO suppliers (id, name, contact_person, phone, email, address, products_specialized, payment_terms) VALUES
('SUP001', 'Tanzania Pharmaceutical Industries (TPI)', 'Ahmed Hassan', '+255 22 211 0001', 'orders@tpi.co.tz', 'Dar es Salaam', 'Generics, antibiotics', 'Net 30'),
('SUP002', 'Shelys Pharmaceuticals', 'Mary Wangwe', '+255 22 211 0002', 'supply@shelys.co.tz', 'Dar es Salaam', 'OTC, supplements', 'Net 14'),
('SUP003', 'Cosmos Limited', 'James Ouma', '+255 22 211 0003', 'cosmos@pharma.co.tz', 'Nairobi (Kenya)', 'Branded drugs', 'Net 30'),
('SUP004', 'Medisel Tanzania', 'Fatuma Ali', '+255 22 211 0004', 'sales@medisel.co.tz', 'Arusha', 'Antimalarials, injectables', 'Net 7');

-- Insert sample products
INSERT INTO products (name, category, description, unit_price, cost_price, current_stock, min_stock_level) VALUES
('Panadol 500mg', 'Analgesic', 'Paracetamol tablets for pain relief', 1500.00, 800.00, 85, 20),
('Ibuprofen 400mg', 'Analgesic', 'NSAID for pain and inflammation', 2000.00, 1000.00, 60, 15),
('Tramadol 50mg', 'Analgesic', 'Opioid analgesic for severe pain', 3500.00, 1800.00, 30, 10),
('Amoxicillin 250mg', 'Antibiotic', 'Broad-spectrum antibiotic', 3000.00, 1600.00, 42, 20),
('Ciprofloxacin 500mg', 'Antibiotic', 'Fluoroquinolone antibiotic', 4500.00, 2200.00, 25, 10),
('Metronidazole 200mg', 'Antibiotic', 'Antiprotozoal and antibacterial', 2500.00, 1200.00, 55, 20),
('Doxycycline 100mg', 'Antibiotic', 'Tetracycline antibiotic', 3000.00, 1400.00, 18, 15),
('Metformin 500mg', 'Antidiabetic', 'Oral diabetes medication', 2500.00, 1200.00, 60, 25),
('Glibenclamide 5mg', 'Antidiabetic', 'Sulfonylurea diabetes medication', 1800.00, 900.00, 40, 15),
('Insulin Glargine', 'Antidiabetic', 'Long-acting insulin', 18000.00, 10000.00, 3, 5),
('Artemether 80mg', 'Antimalarial', 'Antimalarial medication', 5000.00, 2800.00, 5, 10),
('Coartem 20/120mg', 'Antimalarial', 'Artemisinin-based combination therapy', 8000.00, 4500.00, 20, 15),
('Quinine 300mg', 'Antimalarial', 'Traditional antimalarial', 2000.00, 1000.00, 35, 20),
('Amlodipine 5mg', 'Antihypertensive', 'Calcium channel blocker', 2000.00, 900.00, 50, 20),
('Enalapril 10mg', 'Antihypertensive', 'ACE inhibitor', 2200.00, 1000.00, 45, 15),
('ORS Sachet', 'Rehydration', 'Oral rehydration salts', 500.00, 200.00, 200, 50),
('IV Normal Saline 500ml', 'Rehydration', 'Intravenous saline solution', 4000.00, 2200.00, 15, 10),
('Omeprazole 20mg', 'Gastrointestinal', 'Proton pump inhibitor', 2500.00, 1200.00, 48, 20),
('Loperamide 2mg', 'Gastrointestinal', 'Antidiarrheal medication', 1500.00, 700.00, 35, 15),
('Mebendazole 100mg', 'Antiparasitic', 'Anthelmintic medication', 1500.00, 700.00, 70, 25),
('Albendazole 400mg', 'Antiparasitic', 'Broad-spectrum anthelmintic', 2000.00, 900.00, 45, 20),
('Vitamin C 500mg', 'Supplement', 'Ascorbic acid supplement', 1000.00, 450.00, 120, 30),
('Vitamin D3 1000IU', 'Supplement', 'Vitamin D supplement', 2500.00, 1200.00, 80, 25),
('Folic Acid 5mg', 'Supplement', 'Vitamin B9 supplement', 1200.00, 550.00, 90, 30),
('Salbutamol Inhaler', 'Respiratory', 'Bronchodilator inhaler', 9000.00, 5000.00, 12, 8),
('Prednisolone 5mg', 'Respiratory', 'Corticosteroid', 2000.00, 900.00, 40, 15),
('Hydrocortisone cream', 'Dermatology', 'Topical corticosteroid', 3500.00, 1800.00, 28, 12),
('Clotrimazole cream', 'Dermatology', 'Antifungal cream', 4000.00, 2000.00, 20, 10),
('Cetrizine 10mg', 'OTC / General', 'Antihistamine', 1500.00, 700.00, 65, 20),
('Multivitamin tabs', 'OTC / General', 'Multivitamin supplement', 2000.00, 900.00, 100, 30);

-- Create indexes for better performance
CREATE INDEX idx_products_category ON products(category);
CREATE INDEX idx_products_active ON products(is_active);
CREATE INDEX idx_sales_date ON sales(sale_date);
CREATE INDEX idx_sales_branch ON sales(branch);
CREATE INDEX idx_patient_name ON patients(name);
CREATE INDEX idx_prescriptions_patient ON prescriptions(patient_id);
CREATE INDEX idx_prescriptions_status ON prescriptions(status);
CREATE INDEX idx_batches_expiry ON product_batches(expiry_date);
CREATE INDEX idx_activity_user ON activity_log(user_id);
CREATE INDEX idx_activity_date ON activity_log(created_at);

-- Create views for common queries
CREATE VIEW inventory_summary AS
SELECT 
    p.id,
    p.name,
    p.category,
    p.unit_price,
    p.cost_price,
    p.current_stock,
    p.min_stock_level,
    COALESCE(SUM(pb.quantity_remaining), 0) as batch_stock,
    MIN(pb.expiry_date) as nearest_expiry,
    CASE 
        WHEN p.current_stock <= p.min_stock_level THEN 'Low Stock'
        WHEN EXISTS(SELECT 1 FROM product_batches pb WHERE pb.product_id = p.id AND pb.expiry_date <= CURDATE() + INTERVAL 30 DAY) THEN 'Expiring Soon'
        WHEN EXISTS(SELECT 1 FROM product_batches pb WHERE pb.product_id = p.id AND pb.expiry_date <= CURDATE()) THEN 'Expired'
        ELSE 'Good'
    END as status
FROM products p
LEFT JOIN product_batches pb ON p.id = pb.product_id AND pb.quantity_remaining > 0
WHERE p.is_active = TRUE
GROUP BY p.id, p.name, p.category, p.unit_price, p.cost_price, p.current_stock, p.min_stock_level;

CREATE VIEW daily_sales_summary AS
SELECT 
    DATE(sale_date) as sale_day,
    branch,
    COUNT(*) as transaction_count,
    SUM(total_amount) as total_sales,
    SUM(subtotal) as gross_sales,
    SUM(discount_amount) as total_discount,
    SUM(vat_amount) as total_vat
FROM sales
GROUP BY DATE(sale_date), branch;

CREATE VIEW patient_summary AS
SELECT 
    p.id,
    p.name,
    p.phone,
    COUNT(s.id) as total_purchases,
    COALESCE(SUM(s.total_amount), 0) as total_spent,
    MAX(s.sale_date) as last_purchase_date
FROM patients p
LEFT JOIN sales s ON p.id = s.patient_id
GROUP BY p.id, p.name, p.phone;
