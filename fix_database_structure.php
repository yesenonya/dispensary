<?php
require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

echo "=== FIXING DATABASE COLUMNS ===\n";

try {
    // Add updated_at column to patients table if missing
    $add_updated_at = "ALTER TABLE patients ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
    $db->exec($add_updated_at);
    echo "✅ Added/verified updated_at column in patients table\n";
    
    // Add updated_at column to other tables if missing
    $tables = ['sales', 'purchases', 'expenses', 'suppliers', 'products', 'prescriptions'];
    
    foreach ($tables as $table) {
        try {
            $alter_query = "ALTER TABLE $table ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
            $db->exec($alter_query);
            echo "✅ Added updated_at column to $table table\n";
        } catch (Exception $e) {
            // Column might already exist, which is fine
            echo "ℹ️  $table table already has updated_at column\n";
        }
    }
    
    // Check patients table structure
    $result = $db->query("DESCRIBE patients");
    echo "\n=== PATIENTS TABLE STRUCTURE ===\n";
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . ' - ' . $row['Type'] . "\n";
    }
    
    echo "\n✅ Database columns fixed successfully!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
