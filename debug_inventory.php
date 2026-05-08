<?php
require_once 'config.php';

echo "<h2>🔍 Inventory Debug Test</h2>";

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo "<p style='color: red;'>❌ Database connection failed</p>";
    exit;
}

echo "<p style='color: green;'>✅ Database connection successful</p>";

// Test 1: Check if products table exists and has data
echo "<h3>Test 1: Check Products Table</h3>";
try {
    $result = $db->query("SELECT COUNT(*) as count FROM products");
    $count = $result->fetch()['count'];
    echo "<p>Products table has $count records</p>";
    
    if ($count > 0) {
        // Get a sample product ID
        $result = $db->query("SELECT id, name FROM products LIMIT 1");
        $sample = $result->fetch();
        echo "<p>Sample product: ID={$sample['id']}, Name={$sample['name']}</p>";
        $test_product_id = $sample['id'];
    } else {
        echo "<p style='color: orange;'>⚠️ No products found in table</p>";
        exit;
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking products table: " . $e->getMessage() . "</p>";
    exit;
}

// Test 2: Test the get_product query directly
echo "<h3>Test 2: Test get_product Query</h3>";
try {
    $query = "SELECT * FROM products WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $test_product_id);
    $stmt->execute();
    
    $product = $stmt->fetch();
    if ($product) {
        echo "<p style='color: green;'>✅ Query successful - Product found</p>";
        echo "<pre>" . print_r($product, true) . "</pre>";
    } else {
        echo "<p style='color: red;'>❌ Query failed - No product found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Query error: " . $e->getMessage() . "</p>";
}

// Test 3: Test the API endpoint directly
echo "<h3>Test 3: Test API Endpoint</h3>";
try {
    // Simulate the API call
    $_GET['action'] = 'get_product';
    $_GET['product_id'] = $test_product_id;
    
    header('Content-Type: application/json');
    
    $product_id = intval($_GET['product_id'] ?? 0);
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid product ID']);
        exit;
    }
    
    $query = "SELECT * FROM products WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $product_id);
    $stmt->execute();
    
    $product = $stmt->fetch();
    if ($product) {
        echo json_encode(['success' => true, 'message' => 'Product found', 'data' => $product]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Product not found']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}

echo "<h3>Test 4: Check Response Format</h3>";
echo "<p>Check the JSON response above - if it's malformed, that could be the issue</p>";

echo "<p><a href='inventory.php'>← Back to Inventory</a></p>";
?>
