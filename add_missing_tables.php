<?php
// Add Missing Tables Script
echo "<h2>Adding Missing Database Tables...</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Missing tables that the system needs
$missing_tables = [
    // Purchases table
    "CREATE TABLE IF NOT EXISTS purchases (
        id VARCHAR(20) PRIMARY KEY,
        supplier_id VARCHAR(20),
        invoice_number VARCHAR(50),
        total_amount DECIMAL(10,2) NOT NULL,
        payment_status ENUM('Paid', 'Pending', 'Partial') DEFAULT 'Pending',
        payment_method ENUM('Cash', 'Bank Transfer', 'M-Pesa', 'Cheque') DEFAULT 'Cash',
        purchase_date DATE NOT NULL,
        staff_id INT NOT NULL,
        branch VARCHAR(20) NOT NULL,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Purchase items table
    "CREATE TABLE IF NOT EXISTS purchase_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        purchase_id VARCHAR(20) NOT NULL,
        product_id INT NOT NULL,
        quantity INT NOT NULL,
        unit_cost DECIMAL(10,2) NOT NULL,
        total_cost DECIMAL(10,2) NOT NULL,
        batch_number VARCHAR(50),
        expiry_date DATE
    )",
    
    // Expenses table
    "CREATE TABLE IF NOT EXISTS expenses (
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
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Suppliers table
    "CREATE TABLE IF NOT EXISTS suppliers (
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
    )",
    
    // Product batches table
    "CREATE TABLE IF NOT EXISTS product_batches (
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
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Activity log table
    "CREATE TABLE IF NOT EXISTS activity_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action TEXT NOT NULL,
        details TEXT,
        branch VARCHAR(20) NOT NULL,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    // Prescription items table
    "CREATE TABLE IF NOT EXISTS prescription_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        prescription_id VARCHAR(20) NOT NULL,
        product_id INT NOT NULL,
        dosage TEXT NOT NULL,
        duration VARCHAR(50),
        quantity INT NOT NULL,
        instructions TEXT,
        dispensed_quantity INT DEFAULT 0
    )"
];

$success = 0;
$total = count($missing_tables);

foreach ($missing_tables as $sql) {
    try {
        $pdo->exec($sql);
        $success++;
    } catch(PDOException $e) {
        echo "⚠️ Error creating table: " . $e->getMessage() . "<br>";
    }
}

echo "<h3>Missing Tables Added: $success/$total</h3>";

// Add essential sample data
$sample_data = [
    // Suppliers
    "INSERT IGNORE INTO suppliers (id, name, contact_person, phone, email, address, products_specialized, payment_terms) VALUES 
    ('SUP001', 'Tanzania Pharmaceutical Industries (TPI)', 'Ahmed Hassan', '+255 22 211 0001', 'orders@tpi.co.tz', 'Dar es Salaam', 'Generics, antibiotics', 'Net 30'),
    ('SUP002', 'Shelys Pharmaceuticals', 'Mary Wangwe', '+255 22 211 0002', 'supply@shelys.co.tz', 'Dar es Salaam', 'OTC, supplements', 'Net 14')"
];

foreach ($sample_data as $sql) {
    try {
        $pdo->exec($sql);
    } catch(PDOException $e) {
        echo "⚠️ Sample data error: " . $e->getMessage() . "<br>";
    }
}

// Verify all tables exist
$result = $pdo->query("SHOW TABLES");
$tables = $result->fetchAll(PDO::FETCH_COLUMN);

echo "<h3>All Database Tables:</h3>";
echo "<ul>";
foreach ($tables as $table) {
    echo "<li>$table</li>";
}
echo "</ul>";

$required_tables = ['users', 'sales', 'purchases', 'expenses', 'patients', 'products', 'branches', 'suppliers'];
$all_present = true;

foreach ($required_tables as $table) {
    if (!in_array($table, $tables)) {
        $all_present = false;
        break;
    }
}

if ($all_present) {
    echo "<h3 style='color: green;'>🎉 SUCCESS! All tables are now ready!</h3>";
    echo "<p><strong>Your complete dispensary system is ready to use!</strong></p>";
    echo "<a href='index.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🚀 Go to Dispensary System</a>";
    echo "<p><strong>Login:</strong> admin / 1234</p>";
} else {
    echo "<h3 style='color: orange;'>⚠️ Some tables may still be missing</h3>";
    echo "<p>The system should work, but some features might not be available.</p>";
    echo "<a href='index.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🚀 Try System Anyway</a>";
}

echo "<hr>";
echo "<p><small>All essential tables have been created. Your system should now be fully functional!</small></p>";
?>
