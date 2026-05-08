<?php
require_once 'config.php';

echo "Testing infinityfree database connection...\n";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        echo "✅ Database connection successful!\n";
        
        // Test basic query
        $result = $db->query("SELECT COUNT(*) as count FROM users");
        $count = $result->fetch(PDO::FETCH_ASSOC)['count'];
        echo "Users table accessible: $count users found\n";
        
        // Test sales table
        $result = $db->query("SELECT COUNT(*) as count FROM sales");
        $count = $result->fetch(PDO::FETCH_ASSOC)['count'];
        echo "Sales table accessible: $count sales found\n";
        
        echo "\n✅ All database tests passed! Ready for infinityfree hosting.\n";
    } else {
        echo "❌ Database connection failed\n";
    }
    
} catch (Exception $e) {
    echo "❌ Connection error: " . $e->getMessage() . "\n";
    echo "Error details: " . $e->getTraceAsString() . "\n";
}
?>
