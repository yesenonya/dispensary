<?php
/**
 * Auto Fix Suppliers Table - One Click Solution
 */

require_once 'config.php';

echo "<h2>🔧 Auto-Fixing Suppliers Table</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Connected to database<br>";
    
    // Check if table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'suppliers'");
    if ($stmt->rowCount() == 0) {
        echo "❌ Suppliers table doesn't exist. Creating it...<br>";
        
        $create_table = "CREATE TABLE suppliers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            contact_person VARCHAR(255),
            phone VARCHAR(50) NOT NULL,
            email VARCHAR(255),
            address TEXT,
            products_specialized TEXT,
            payment_terms VARCHAR(255),
            notes TEXT,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        $pdo->exec($create_table);
        echo "✅ Suppliers table created successfully<br>";
    } else {
        echo "✅ Suppliers table exists<br>";
        
        // Get existing columns
        $stmt = $pdo->query("SHOW COLUMNS FROM suppliers");
        $existing_columns = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $existing_columns[] = $row['Field'];
        }
        
        echo "Current columns: " . implode(", ", $existing_columns) . "<br><br>";
        
        // Add missing columns
        $columns_to_add = [
            'notes' => 'TEXT',
            'address' => 'TEXT',
            'products_specialized' => 'TEXT',
            'payment_terms' => 'VARCHAR(255)',
            'is_active' => 'TINYINT(1) DEFAULT 1',
            'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
        ];
        
        $added_count = 0;
        foreach ($columns_to_add as $column => $definition) {
            if (!in_array($column, $existing_columns)) {
                echo "➕ Adding column: <strong>$column</strong><br>";
                try {
                    $pdo->exec("ALTER TABLE suppliers ADD COLUMN $column $definition");
                    echo "   ✅ Success<br>";
                    $added_count++;
                } catch (Exception $e) {
                    echo "   ❌ Error: " . $e->getMessage() . "<br>";
                }
            } else {
                echo "✅ Column <strong>$column</strong> already exists<br>";
            }
        }
        
        echo "<br><h3>🎯 Result:</h3>";
        echo "Columns added: <strong>$added_count</strong><br>";
        
        // Test adding a supplier
        echo "<br><h3>🧪 Testing Supplier Addition:</h3>";
        try {
            $test_name = "Test Supplier " . date('H:i:s');
            $test_phone = "1234567890";
            
            $query = "INSERT INTO suppliers (name, phone, notes, is_active) VALUES (?, ?, ?, 1)";
            $stmt = $pdo->prepare($query);
            $stmt->execute([$test_name, $test_phone, "Test notes"]);
            
            $new_id = $pdo->lastInsertId();
            echo "✅ Test supplier added successfully! ID: $new_id<br>";
            
            // Clean up test supplier
            $pdo->exec("DELETE FROM suppliers WHERE id = $new_id");
            echo "✅ Test supplier cleaned up<br>";
            
        } catch (Exception $e) {
            echo "❌ Test failed: " . $e->getMessage() . "<br>";
        }
        
        // Show final structure
        echo "<br><h3>📋 Final Table Structure:</h3>";
        $stmt = $pdo->query("DESCRIBE suppliers");
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>{$row['Field']}</td>";
            echo "<td>{$row['Type']}</td>";
            echo "<td>{$row['Null']}</td>";
            echo "<td>{$row['Key']}</td>";
            echo "<td>{$row['Default']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<br><div style='background: #d4edda; padding: 15px; border-radius: 5px;'>";
    echo "<h3>✅ Fix Complete!</h3>";
    echo "<p>Your suppliers table has been fixed. You can now:</p>";
    echo "<ul>";
    echo "<li>✅ Add suppliers without errors</li>";
    echo "<li>✅ See suppliers in the list</li>";
    echo "<li>✅ Use all supplier management features</li>";
    echo "</ul>";
    echo "<p><a href='suppliers.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px;'>Go to Suppliers Page</a></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px;'>";
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
    echo "</div>";
}

echo "<br><small>This script can be safely run multiple times - it only adds missing columns.</small>";
?>
