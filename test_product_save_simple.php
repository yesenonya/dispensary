<?php
// Simple test without permission checks
require_once 'config.php';

echo "<h2>Simple Product Save Test (No Permission Check)</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_save'])) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Skip permission check and go straight to product save
        $errors = validateRequired([
            'name' => $_POST['name'] ?? '',
            'category' => $_POST['category'] ?? '',
            'unit_price' => $_POST['unit_price'] ?? '',
            'cost_price' => $_POST['cost_price'] ?? ''
        ]);
        
        if (empty($errors)) {
            $name = sanitize($_POST['name']);
            $category = sanitize($_POST['category']);
            $description = sanitize($_POST['description'] ?? '');
            $unit_price = floatval($_POST['unit_price']);
            $cost_price = floatval($_POST['cost_price']);
            $current_stock = intval($_POST['current_stock'] ?? 0);
            $min_stock_level = intval($_POST['min_stock_level'] ?? 10);
            $max_stock_level = intval($_POST['max_stock_level'] ?? 1000);
            $reorder_point = intval($_POST['reorder_point'] ?? 20);
            $unit_of_measure = sanitize($_POST['unit_of_measure'] ?? 'units');
            
            $query = "INSERT INTO products (name, category, description, unit_price, cost_price, 
                        current_stock, min_stock_level, max_stock_level, reorder_point, unit_of_measure) 
                        VALUES (:name, :category, :description, :unit_price, :cost_price, 
                        :current_stock, :min_stock, :max_stock, :reorder, :uom)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':category', $category);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':unit_price', $unit_price);
            $stmt->bindParam(':cost_price', $cost_price);
            $stmt->bindParam(':current_stock', $current_stock);
            $stmt->bindParam(':min_stock', $min_stock_level);
            $stmt->bindParam(':max_stock', $max_stock_level);
            $stmt->bindParam(':reorder', $reorder_point);
            $stmt->bindParam(':uom', $unit_of_measure);
            
            if ($stmt->execute()) {
                echo "<p style='color: green; font-weight: bold;'>✅ Product saved successfully!</p>";
                echo "<p style='color: blue;'>This confirms the database logic works. The issue is likely permissions in inventory.php</p>";
                
                // Clean up test product
                $delete_query = "DELETE FROM products WHERE name = :name AND category = :category";
                $delete_stmt = $db->prepare($delete_query);
                $delete_stmt->bindParam(':name', $name);
                $delete_stmt->bindParam(':category', $category);
                $delete_stmt->execute();
                
                echo "<p style='color: gray;'>Test product cleaned up</p>";
            } else {
                $error_info = $stmt->errorInfo();
                echo "<p style='color: red;'>✗ Database error: " . htmlspecialchars($error_info[2]) . "</p>";
            }
        } else {
            echo "<p style='color: orange;'>Validation errors: " . implode(', ', $errors) . "</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>Exception: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}
?>

<form method="post" style="margin: 20px 0;">
    <h3>Test Product Save (No Permission Check)</h3>
    
    <input type="hidden" name="test_save" value="1">
    
    <div style="margin-bottom: 10px;">
        <label>Name: </label>
        <input type="text" name="name" value="Test Product" required>
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Category: </label>
        <input type="text" name="category" value="Test Category" required>
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Description: </label>
        <input type="text" name="description" value="Test Description">
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Unit Price: </label>
        <input type="text" name="unit_price" value="10.50" required>
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Cost Price: </label>
        <input type="text" name="cost_price" value="5.25" required>
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Current Stock: </label>
        <input type="text" name="current_stock" value="100">
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Min Stock: </label>
        <input type="text" name="min_stock_level" value="10">
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Max Stock: </label>
        <input type="text" name="max_stock_level" value="1000">
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Reorder Point: </label>
        <input type="text" name="reorder_point" value="20">
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Unit of Measure: </label>
        <input type="text" name="unit_of_measure" value="units">
    </div>
    
    <button type="submit" style="background: #28a745; color: white; padding: 10px 20px; border: none; cursor: pointer;">
        Test Product Save (No Permissions)
    </button>
</form>

<hr>

<h3>If this test works, the issue is likely:</h3>
<ul>
    <li><strong>Permission issue:</strong> Your user doesn't have 'manage_inventory' permission</li>
    <li><strong>Session issue:</strong> You're not properly logged in</li>
    <li><strong>Role issue:</strong> Your role doesn't include inventory management</li>
</ul>

<p><a href='inventory.php'>Go to Inventory Page</a></p>
