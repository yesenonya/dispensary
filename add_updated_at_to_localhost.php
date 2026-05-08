<?php
require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

echo "=== ADDING UPDATED_AT COLUMNS TO LOCALHOST DATABASE ===\n";

try {
    // Tables that need updated_at column
    $tables = ['patients', 'products', 'sales', 'purchases', 'expenses', 'suppliers', 'prescriptions'];
    
    foreach ($tables as $table) {
        try {
            // Check if table exists first
            $result = $db->query("SHOW TABLES LIKE '$table'");
            if ($result->rowCount() == 0) {
                echo "⚠️  Table '$table' does not exist, skipping...\n";
                continue;
            }
            
            // Check if column already exists
            $column_check = $db->query("SHOW COLUMNS FROM `$table` LIKE 'updated_at'");
            if ($column_check->rowCount() > 0) {
                echo "ℹ️  '$table' table already has updated_at column\n";
                continue;
            }
            
            // Add the column
            $alter_query = "ALTER TABLE `$table` ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
            $db->exec($alter_query);
            echo "✅ Added updated_at column to '$table' table\n";
            
        } catch (Exception $e) {
            echo "❌ Error adding column to '$table': " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n=== VERIFICATION ===\n";
    foreach ($tables as $table) {
        try {
            $result = $db->query("SHOW COLUMNS FROM `$table` LIKE 'updated_at'");
            if ($result->rowCount() > 0) {
                echo "✅ '$table' has updated_at column\n";
            } else {
                echo "❌ '$table' missing updated_at column\n";
            }
        } catch (Exception $e) {
            echo "❌ Could not verify '$table': " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n✅ Database update completed!\n";
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}
?>
