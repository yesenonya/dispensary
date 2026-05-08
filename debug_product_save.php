<?php
require_once 'config.php';

echo "<h2>Debug Product Save Process</h2>";

// Simulate a product save with detailed error reporting
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['debug_save'])) {
    echo "<h3>Simulating Product Save...</h3>";
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // Simulate the exact same process as inventory.php
        echo "<p><strong>Step 1: Validating required fields...</strong></p>";
        
        $errors = validateRequired([
            'name' => $_POST['name'] ?? '',
            'category' => $_POST['category'] ?? '',
            'unit_price' => $_POST['unit_price'] ?? '',
            'cost_price' => $_POST['cost_price'] ?? ''
        ]);
        
        if (!empty($errors)) {
            echo "<p style='color: red;'>✗ Validation errors: " . implode(', ', $errors) . "</p>";
        } else {
            echo "<p style='color: green;'>✅ Validation passed</p>";
            
            echo "<p><strong>Step 2: Sanitizing input data...</strong></p>";
            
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
            
            echo "<p style='color: green;'>✅ Data sanitized</p>";
            echo "<p>Name: " . htmlspecialchars($name) . "</p>";
            echo "<p>Category: " . htmlspecialchars($category) . "</p>";
            echo "<p>Unit Price: " . htmlspecialchars($unit_price) . "</p>";
            echo "<p>Cost Price: " . htmlspecialchars($cost_price) . "</p>";
            
            echo "<p><strong>Step 3: Preparing SQL query...</strong></p>";
            
            $query = "INSERT INTO products (name, category, description, unit_price, cost_price, 
                        current_stock, min_stock_level, max_stock_level, reorder_point, unit_of_measure) 
                        VALUES (:name, :category, :description, :unit_price, :cost_price, 
                        :current_stock, :min_stock, :max_stock, :reorder, :uom)";
            
            echo "<p style='color: green;'>✅ Query prepared</p>";
            echo "<p><code>" . htmlspecialchars($query) . "</code></p>";
            
            echo "<p><strong>Step 4: Preparing statement...</strong></p>";
            
            $stmt = $db->prepare($query);
            
            if ($stmt === false) {
                echo "<p style='color: red;'>✗ Statement preparation failed</p>";
                echo "<p>Error: " . implode(', ', $db->errorInfo()) . "</p>";
            } else {
                echo "<p style='color: green;'>✅ Statement prepared successfully</p>";
                
                echo "<p><strong>Step 5: Binding parameters...</strong></p>";
                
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
                
                echo "<p style='color: green;'>✅ Parameters bound</p>";
                
                echo "<p><strong>Step 6: Executing statement...</strong></p>";
                
                if ($stmt->execute()) {
                    echo "<p style='color: green;'>✅ <strong>EXECUTION SUCCESSFUL!</strong></p>";
                    echo "<p>Product was saved successfully!</p>";
                    
                    // Clean up the test product
                    $delete_query = "DELETE FROM products WHERE name = :name AND category = :category";
                    $delete_stmt = $db->prepare($delete_query);
                    $delete_stmt->bindParam(':name', $name);
                    $delete_stmt->bindParam(':category', $category);
                    $delete_stmt->execute();
                    
                    echo "<p style='color: blue;'>ℹ Test product cleaned up</p>";
                } else {
                    echo "<p style='color: red;'>✗ <strong>EXECUTION FAILED!</strong></p>";
                    $error_info = $stmt->errorInfo();
                    echo "<p style='color: red;'>SQL Error: " . htmlspecialchars($error_info[2]) . "</p>";
                    echo "<p style='color: red;'>Error Code: " . htmlspecialchars($error_info[1]) . "</p>";
                    echo "<p style='color: red;'>Driver Error: " . htmlspecialchars($error_info[0]) . "</p>";
                }
            }
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Exception: " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<p style='color: red;'>Stack trace: " . htmlspecialchars($e->getTraceAsString()) . "</p>";
    }
    
    echo "<hr>";
}

?>

<form method="post" style="margin: 20px 0;">
    <h3>Test Product Save with Debugging</h3>
    
    <input type="hidden" name="debug_save" value="1">
    
    <div style="margin-bottom: 10px;">
        <label>Name: </label>
        <input type="text" name="name" value="Debug Product" required>
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Category: </label>
        <input type="text" name="category" value="Debug Category" required>
    </div>
    
    <div style="margin-bottom: 10px;">
        <label>Description: </label>
        <input type="text" name="description" value="Debug Description">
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
    
    <button type="submit" style="background: #007bff; color: white; padding: 10px 20px; border: none; cursor: pointer;">
        Debug Product Save
    </button>
</form>

<p><a href='inventory.php'>Go to Inventory Page</a></p>
