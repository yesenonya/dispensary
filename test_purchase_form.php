<?php
require_once 'config.php';

echo "<h2>Test Purchase Form Data</h2>";

// Simulate form submission with test data
echo "<h3>Testing Form Data Submission:</h3>";

// Test data that should work
$test_data = [
    'supplier_id' => 1,
    'product_id' => 1,
    'quantity' => 10,
    'unit_cost' => 50.00,
    'payment_method' => 'Cash'
];

echo "Test data: " . json_encode($test_data) . "<br>";

// Test validation logic
$supplier_id = $test_data['supplier_id'];
$product_id = $test_data['product_id'];
$quantity = intval($test_data['quantity']);
$unit_cost = floatval($test_data['unit_cost']);

echo "Processed data:<br>";
echo "- Supplier ID: $supplier_id<br>";
echo "- Product ID: $product_id<br>";
echo "- Quantity: $quantity<br>";
echo "- Unit Cost: $unit_cost<br>";

// Test validation
$errors = [];

if (empty($supplier_id)) {
    $errors[] = "Supplier is required";
}

if (empty($product_id)) {
    $errors[] = "Product is required";
}

if ($quantity <= 0) {
    $errors[] = "Quantity must be greater than 0";
}

if ($unit_cost <= 0) {
    $errors[] = "Unit cost must be greater than 0";
}

if (!empty($errors)) {
    echo "❌ Validation failed: " . implode(', ', $errors) . "<br>";
    echo "Error details: " . json_encode($errors) . "<br>";
} else {
    echo "✅ Validation passed!<br>";
}

// Check database connection and data
echo "<h3>Checking Database Data:</h3>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Database connection successful<br>";
    
    // Check suppliers
    $supplier_query = "SELECT id, name FROM suppliers WHERE id = ? AND is_active = 1";
    $supplier_stmt = $pdo->prepare($supplier_query);
    $supplier_stmt->execute([$supplier_id]);
    $supplier = $supplier_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($supplier) {
        echo "✅ Supplier found: {$supplier['name']} (ID: {$supplier['id']})<br>";
    } else {
        echo "❌ Supplier not found with ID: $supplier_id<br>";
    }
    
    // Check products
    $product_query = "SELECT id, name FROM products WHERE id = ? AND is_active = 1";
    $product_stmt = $pdo->prepare($product_query);
    $product_stmt->execute([$product_id]);
    $product = $product_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($product) {
        echo "✅ Product found: {$product['name']} (ID: {$product['id']})<br>";
    } else {
        echo "❌ Product not found with ID: $product_id<br>";
    }
    
    // Show all available suppliers and products
    echo "<h3>All Available Suppliers:</h3>";
    $all_suppliers = $pdo->query("SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name")->fetchAll();
    foreach ($all_suppliers as $sup) {
        echo "- ID {$sup['id']}: {$sup['name']}<br>";
    }
    
    echo "<h3>All Available Products:</h3>";
    $all_products = $pdo->query("SELECT id, name FROM products WHERE is_active = 1 ORDER BY name")->fetchAll();
    foreach ($all_products as $prod) {
        echo "- ID {$prod['id']}: {$prod['name']}<br>";
    }
    
} catch(PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

echo "<h3>Next Steps:</h3>";
echo "<a href='purchases.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>📦 Try Purchase Form</a><br>";
echo "<a href='fix_purchase_system.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🔧 Run Purchase System Fix</a><br>";

echo "<hr>";
echo "<p><strong>Purchase form test completed!</strong><br>";
echo "1. ✅ Form data validation tested<br>";
echo "2. ✅ Database connection tested<br>";
echo "3. ✅ Supplier and product data verified<br>";
echo "4. ✅ Available options displayed<br>";
echo "5. ✅ Use this information to complete purchase form</p>";
?>
