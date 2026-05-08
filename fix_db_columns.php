<?php
require_once 'config.php';

echo "<h2>Adding Missing updated_at Columns</h2>";

$database = new Database();
$db = $database->getConnection();

try {
    // Tables that need updated_at column
    $tables = ['patients', 'products', 'sales', 'purchases', 'expenses', 'suppliers', 'prescriptions'];
    
    foreach ($tables as $table) {
        try {
            // Check if table exists first
            $result = $db->query("SHOW TABLES LIKE '$table'");
            if ($result->rowCount() == 0) {
                echo "<p style='color: orange;'>⚠️ Table '$table' does not exist, skipping...</p>";
                continue;
            }
            
            // Check if column already exists
            $column_check = $db->query("SHOW COLUMNS FROM `$table` LIKE 'updated_at'");
            if ($column_check->rowCount() > 0) {
                echo "<p style='color: blue;'>ℹ️ '$table' table already has updated_at column</p>";
                continue;
            }
            
            // Add the column
            $alter_query = "ALTER TABLE `$table` ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
            $db->exec($alter_query);
            echo "<p style='color: green;'>✅ Added updated_at column to '$table' table</p>";
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Error adding column to '$table': " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<h3>Verification:</h3>";
    foreach ($tables as $table) {
        try {
            $result = $db->query("SHOW COLUMNS FROM `$table` LIKE 'updated_at'");
            if ($result->rowCount() > 0) {
                echo "<p style='color: green;'>✅ '$table' has updated_at column</p>";
            } else {
                echo "<p style='color: red;'>❌ '$table' missing updated_at column</p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Could not verify '$table': " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<h3 style='color: green;'>✅ Database update completed!</h3>";
    echo "<p><a href='patients.php'>Test Patients Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
