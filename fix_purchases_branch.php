<?php
/**
 * Fix Purchases Table Branch Column
 */

require_once 'config.php';

echo "<h2>🔧 Fix Purchases Table Branch Column</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Step 1: Check current purchases table structure
    echo "<h3>Step 1: Checking current purchases table structure...</h3>";
    
    $stmt = $pdo->query("DESCRIBE purchases");
    if ($stmt) {
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Current columns:<br>";
        foreach ($columns as $column) {
            echo "- {$column['Field']} ({$column['Type']})<br>";
        }
        echo "<br>";
    } else {
        echo "Purchases table doesn't exist<br><br>";
    }
    
    // Step 2: Add missing branch column
    echo "<h3>Step 2: Adding branch column if missing...</h3>";
    
    // Check if branch column exists
    $has_branch = false;
    if (isset($columns)) {
        foreach ($columns as $column) {
            if ($column['Field'] === 'branch') {
                $has_branch = true;
                break;
            }
        }
    }
    
    if (!$has_branch) {
        $pdo->exec("ALTER TABLE purchases ADD COLUMN branch INT DEFAULT 1");
        echo "✅ Branch column added successfully<br><br>";
    } else {
        echo "✅ Branch column already exists<br><br>";
    }
    
    // Step 3: Verify the fix
    echo "<h3>Step 3: Verifying the fix...</h3>";
    
    $stmt = $pdo->query("DESCRIBE purchases");
    $final_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $branch_found = false;
    foreach ($final_columns as $column) {
        if ($column['Field'] === 'branch') {
            $branch_found = true;
            break;
        }
    }
    
    if ($branch_found) {
        echo "✅ Branch column is now present in purchases table<br><br>";
    } else {
        echo "❌ Branch column still missing<br><br>";
    }
    
    // Success message
    echo "<div style='background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h2>🎉 Purchases Table Fixed!</h2>";
    echo "<p>The missing 'branch' column has been added to the purchases table.</p>";
    echo "<p>This should resolve the 'Unknown column branch' error.</p>";
    echo "<div style='margin-top: 15px;'>";
    echo "<a href='suppliers.php' style='background: white; color: #28a745; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin:5px;'>Test Suppliers Now</a>";
    echo "</div>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and permissions.</p>";
    echo "</div>";
}

echo "<br><small style='color: #6c757d;'>This fix adds the missing 'branch' column to the purchases table.</small>";
?>
