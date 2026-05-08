<?php
/**
 * Fix Suppliers Table - Add Missing Columns
 */

require_once 'config.php';

echo "<h2>🔧 Fixing Suppliers Table</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br>";
    
    // Check current table structure
    $stmt = $pdo->query("DESCRIBE suppliers");
    $existing_columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Current columns:</h3>";
    echo implode(", ", $existing_columns) . "<br><br>";
    
    // Columns that should exist
    $required_columns = [
        'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
        'name' => 'VARCHAR(255) NOT NULL',
        'contact_person' => 'VARCHAR(255)',
        'phone' => 'VARCHAR(50) NOT NULL',
        'email' => 'VARCHAR(255)',
        'address' => 'TEXT',
        'products_specialized' => 'TEXT',
        'payment_terms' => 'VARCHAR(255)',
        'notes' => 'TEXT',
        'is_active' => 'TINYINT(1) DEFAULT 1',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        'updated_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
    ];
    
    // Add missing columns
    $columns_added = 0;
    
    foreach ($required_columns as $column_name => $column_definition) {
        if (!in_array($column_name, $existing_columns)) {
            echo "➕ Adding column: <strong>{$column_name}</strong><br>";
            
            if ($column_name === 'id') {
                // Skip primary key if table already exists
                continue;
            }
            
            $alter_sql = "ALTER TABLE suppliers ADD COLUMN {$column_name} {$column_definition}";
            
            try {
                $pdo->exec($alter_sql);
                echo "   ✅ Added successfully<br>";
                $columns_added++;
            } catch (Exception $e) {
                echo "   ❌ Error: " . $e->getMessage() . "<br>";
            }
        } else {
            echo "✅ Column <strong>{$column_name}</strong> already exists<br>";
        }
    }
    
    echo "<br><h3>🎯 Summary:</h3>";
    echo "Columns added: <strong>{$columns_added}</strong><br>";
    
    if ($columns_added > 0) {
        echo "✅ Suppliers table has been updated!<br>";
        echo "<a href='suppliers.php'>Test supplier addition now</a><br>";
    } else {
        echo "ℹ️ All required columns already exist<br>";
    }
    
    // Test the table
    echo "<br><h3>🧪 Testing Suppliers Table:</h3>";
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM suppliers");
    $count = $stmt->fetchColumn();
    echo "Current suppliers: {$count}<br>";
    
    // Show final structure
    echo "<br><h3>📋 Final Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE suppliers");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<br><br>";
echo "<a href='suppliers.php'>← Go to Suppliers Page</a> | ";
echo "<a href='supplier_diagnostic.php'>← Run Diagnostic</a>";
?>
