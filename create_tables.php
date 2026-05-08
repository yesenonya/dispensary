<?php
// Quick Table Creation Script
echo "<h2>Creating Database Tables...</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Essential tables for the system to work
$tables = [
    // Users table
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        pin VARCHAR(10) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        role VARCHAR(50) NOT NULL,
        initials VARCHAR(5) NOT NULL,
        can_admin BOOLEAN DEFAULT FALSE,
        default_branch VARCHAR(20) DEFAULT 'HQ',
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Products table
    "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        category VARCHAR(50) NOT NULL,
        description TEXT,
        unit_price DECIMAL(10,2) NOT NULL,
        cost_price DECIMAL(10,2) NOT NULL,
        current_stock INT DEFAULT 0,
        min_stock_level INT DEFAULT 10,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Patients table
    "CREATE TABLE IF NOT EXISTS patients (
        id VARCHAR(20) PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        phone VARCHAR(20),
        email VARCHAR(100),
        address TEXT,
        date_of_birth DATE,
        gender VARCHAR(10),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Sales table
    "CREATE TABLE IF NOT EXISTS sales (
        id VARCHAR(20) PRIMARY KEY,
        patient_id VARCHAR(20),
        customer_name VARCHAR(100),
        payment_method ENUM('Cash', 'M-Pesa', 'Card', 'Insurance', 'NHIF') NOT NULL,
        discount_percentage DECIMAL(5,2) DEFAULT 0,
        discount_amount DECIMAL(10,2) DEFAULT 0,
        subtotal DECIMAL(10,2) NOT NULL,
        vat_amount DECIMAL(10,2) DEFAULT 0,
        total_amount DECIMAL(10,2) NOT NULL,
        staff_id INT NOT NULL,
        branch VARCHAR(20) NOT NULL,
        sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Sale items table
    "CREATE TABLE IF NOT EXISTS sale_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sale_id VARCHAR(20) NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        unit_price DECIMAL(10,2) NOT NULL,
        total_price DECIMAL(10,2) NOT NULL
    )",
    
    // Branches table
    "CREATE TABLE IF NOT EXISTS branches (
        id VARCHAR(20) PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        address TEXT NOT NULL,
        phone VARCHAR(20),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Prescriptions table
    "CREATE TABLE IF NOT EXISTS prescriptions (
        id VARCHAR(20) PRIMARY KEY,
        patient_id VARCHAR(20) NOT NULL,
        doctor_name VARCHAR(100),
        prescription_date DATE NOT NULL,
        status ENUM('Pending', 'Dispensed', 'Cancelled') DEFAULT 'Pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )"
];

$success = 0;
$total = count($tables);

foreach ($tables as $sql) {
    try {
        $pdo->exec($sql);
        $success++;
    } catch(PDOException $e) {
        echo "⚠️ Error creating table: " . $e->getMessage() . "<br>";
    }
}

echo "<h3>Tables Created: $success/$total</h3>";

// Insert basic data if tables are empty
$insert_data = [
    // Users
    "INSERT IGNORE INTO users (username, pin, full_name, role, initials, can_admin) VALUES 
    ('admin', '1234', 'Admin User', 'Administrator', 'AD', 1),
    ('cashier', '5678', 'Jane Cashier', 'Cashier', 'JC', 0),
    ('pharmacist', '9999', 'Dr. Patel', 'Pharmacist', 'DP', 0)",
    
    // Branches
    "INSERT IGNORE INTO branches (id, name, address, phone) VALUES 
    ('HQ', 'HQ — Kariakoo', 'Kariakoo, Dar es Salaam', '+255 22 123 4567'),
    ('Mikocheni', 'Mikocheni Branch', 'Mikocheni, Dar es Salaam', '+255 22 234 5678'),
    ('Mbagala', 'Mbagala Branch', 'Mbagala, Dar es Salaam', '+255 22 345 6789'),
    ('Mwanza', 'Mwanza Branch', 'Mwanza City, Mwanza', '+255 28 456 7890')",
    
    // Sample Products
    "INSERT IGNORE INTO products (name, category, unit_price, cost_price, current_stock) VALUES 
    ('Panadol 500mg', 'Analgesic', 1500.00, 800.00, 85),
    ('Ibuprofen 400mg', 'Analgesic', 2000.00, 1000.00, 60),
    ('Amoxicillin 250mg', 'Antibiotic', 3000.00, 1600.00, 42),
    ('Metformin 500mg', 'Antidiabetic', 2500.00, 1200.00, 60),
    ('Coartem 20/120mg', 'Antimalarial', 8000.00, 4500.00, 20)"
];

foreach ($insert_data as $sql) {
    try {
        $pdo->exec($sql);
    } catch(PDOException $e) {
        echo "⚠️ Data insert error: " . $e->getMessage() . "<br>";
    }
}

// Verify tables exist
$result = $pdo->query("SHOW TABLES");
$tables = $result->fetchAll(PDO::FETCH_COLUMN);

echo "<h3>Database Tables:</h3>";
echo "<ul>";
foreach ($tables as $table) {
    echo "<li>$table</li>";
}
echo "</ul>";

if (in_array('sales', $tables) && in_array('users', $tables)) {
    echo "<h3 style='color: green;'>🎉 SUCCESS! System is ready!</h3>";
    echo "<p><strong>Database tables created successfully!</strong></p>";
    echo "<a href='index.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🚀 Go to Dispensary System</a>";
    echo "<p><strong>Login:</strong> admin / 1234</p>";
} else {
    echo "<h3 style='color: red;'>⚠️ Some tables are still missing</h3>";
    echo "<p>Please check the errors above and try again.</p>";
}

echo "<hr>";
echo "<p><small>If you still see errors, make sure XAMPP MySQL is running properly.</small></p>";
?>
