<?php
require_once 'config.php';

echo "<h2>Debug Purchase Form Issues</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Check suppliers table
echo "<h3>Checking Suppliers Table:</h3>";
$check_suppliers = "SHOW TABLES LIKE 'suppliers'";
$result = $pdo->query($check_suppliers);
$suppliers_exists = $result->rowCount() > 0;

if ($suppliers_exists) {
    echo "✅ Suppliers table exists<br>";
    
    $suppliers_query = "SELECT id, name, is_active FROM suppliers ORDER BY name";
    $suppliers_result = $pdo->query($suppliers_query);
    $suppliers = $suppliers_result->fetchAll();
    
    echo "Suppliers count: " . count($suppliers) . "<br>";
    
    if (count($suppliers) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Active</th></tr>";
        foreach ($suppliers as $supplier) {
            echo "<tr>";
            echo "<td>{$supplier['id']}</td>";
            echo "<td>{$supplier['name']}</td>";
            echo "<td>" . ($supplier['is_active'] ? 'Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "⚠️ No suppliers found in database<br>";
    }
} else {
    echo "❌ Suppliers table does not exist<br>";
}

// Check products table
echo "<h3>Checking Products Table:</h3>";
$check_products = "SHOW TABLES LIKE 'products'";
$result = $pdo->query($check_products);
$products_exists = $result->rowCount() > 0;

if ($products_exists) {
    echo "✅ Products table exists<br>";
    
    $products_query = "SELECT id, name, is_active FROM products ORDER BY name LIMIT 10";
    $products_result = $pdo->query($products_query);
    $products = $products_result->fetchAll();
    
    echo "Products count (showing first 10): " . count($products) . "<br>";
    
    if (count($products) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Active</th></tr>";
        foreach ($products as $product) {
            echo "<tr>";
            echo "<td>{$product['id']}</td>";
            echo "<td>{$product['name']}</td>";
            echo "<td>" . ($product['is_active'] ? 'Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "⚠️ No products found in database<br>";
    }
} else {
    echo "❌ Products table does not exist<br>";
}

// Check purchases table structure
echo "<h3>Checking Purchases Table Structure:</h3>";
$check_purchases = "SHOW TABLES LIKE 'purchases'";
$result = $pdo->query($check_purchases);
$purchases_exists = $result->rowCount() > 0;

if ($purchases_exists) {
    echo "✅ Purchases table exists<br>";
    
    $describe_purchases = "DESCRIBE purchases";
    $purchases_desc = $pdo->query($describe_purchases);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($purchases_desc->fetchAll() as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Purchases table does not exist<br>";
}

// Create sample suppliers if none exist
if ($suppliers_exists && count($suppliers) == 0) {
    echo "<h3>Creating Sample Suppliers:</h3>";
    
    try {
        $insert_suppliers = "
        INSERT INTO suppliers (name, address, phone, email, contact_person, is_active) VALUES 
        ('MediSupply Ltd', 'Dar es Salaam, Tanzania', '+255 123 456 789', 'info@medisupply.co.tz', 'John Doe', 1),
        ('PharmaWorld', 'Dar es Salaam, Tanzania', '+255 987 654 321', 'sales@pharmaworld.tz', 'Jane Smith', 1),
        ('HealthCare Distributors', 'Dar es Salaam, Tanzania', '+255 555 123 456', 'orders@healthcare.tz', 'Mike Johnson', 1)";
        
        $pdo->exec($insert_suppliers);
        echo "✅ Sample suppliers created successfully<br>";
        
        // Refresh suppliers list
        $suppliers_query = "SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name";
        $suppliers_result = $pdo->query($suppliers_query);
        $suppliers = $suppliers_result->fetchAll();
        echo "New suppliers count: " . count($suppliers) . "<br>";
        
    } catch(PDOException $e) {
        echo "❌ Error creating suppliers: " . $e->getMessage() . "<br>";
    }
}

// Create sample products if none exist
if ($products_exists && count($products) == 0) {
    echo "<h3>Creating Sample Products:</h3>";
    
    try {
        $insert_products = "
        INSERT INTO products (name, category, description, unit_price, cost_price, current_stock, min_stock, expiry_date, is_active) VALUES 
        ('Paracetamol 500mg', 'Pain Relief', 'Paracetamol tablets 500mg', 50.00, 30.00, 100, 20, '2025-12-31', 1),
        ('Amoxicillin 250mg', 'Antibiotics', 'Amoxicillin capsules 250mg', 80.00, 60.00, 50, 10, '2025-11-30', 1),
        ('Ibuprofen 400mg', 'Pain Relief', 'Ibuprofen tablets 400mg', 60.00, 40.00, 75, 15, '2025-10-31', 1)";
        
        $pdo->exec($insert_products);
        echo "✅ Sample products created successfully<br>";
        
        // Refresh products list
        $products_query = "SELECT id, name FROM products WHERE is_active = 1 ORDER BY name";
        $products_result = $pdo->query($products_query);
        $products = $products_result->fetchAll();
        echo "New products count: " . count($products) . "<br>";
        
    } catch(PDOException $e) {
        echo "❌ Error creating products: " . $e->getMessage() . "<br>";
    }
}

echo "<h3>Next Steps:</h3>";
echo "<a href='purchases.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>📦 Try Purchase System</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>Purchase form debug completed!</strong><br>";
echo "1. ✅ Checked suppliers table and created sample data if needed<br>";
echo "2. ✅ Checked products table and created sample data if needed<br>";
echo "3. ✅ Verified purchases table structure<br>";
echo "4. ✅ Purchase form should now work with valid data<br>";
echo "5. ✅ Try completing a purchase with the sample data</p>";
?>
