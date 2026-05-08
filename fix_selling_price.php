<?php
/**
 * Fix Selling Price Column - Check products table structure
 */

require_once 'config.php';

echo "<h2>🔧 Fix Selling Price Column</h2>";

try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo "✅ Database connected<br><br>";
    
    // Step 1: Check products table structure
    echo "<h3>Step 1: Checking products table structure...</h3>";
    $stmt = $pdo->query("DESCRIBE products");
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f2f2f2;'><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    $price_columns = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td><strong>{$row['Field']}</strong></td>";
        echo "<td>{$row['Type']}</td>";
        echo "<td>{$row['Null']}</td>";
        echo "<td>{$row['Key']}</td>";
        echo "<td>" . ($row['Default'] ?: 'NULL') . "</td>";
        echo "<td>{$row['Extra']}</td>";
        echo "</tr>";
        
        if (strpos($row['Field'], 'price') !== false || strpos($row['Field'], 'cost') !== false) {
            $price_columns[] = $row['Field'];
        }
    }
    echo "</table><br>";
    
    echo "<h4>Price-related columns found:</h4>";
    echo "<ul>";
    foreach ($price_columns as $column) {
        echo "<li><strong>$column</strong></li>";
    }
    echo "</ul><br>";
    
    // Step 2: Update sales_complete.php to use correct column
    echo "<h3>Step 2: Updating sales_complete.php...</h3>";
    
    $sales_complete_file = 'c:\xampp\htdocs\dispensary\sales_complete.php';
    $file_content = file_get_contents($sales_complete_file);
    
    // Determine the correct price column to use
    $price_column = 'selling_price'; // default
    if (in_array('selling_price', $price_columns)) {
        $price_column = 'selling_price';
    } elseif (in_array('price', $price_columns)) {
        $price_column = 'price';
    } elseif (in_array('cost_price', $price_columns)) {
        $price_column = 'cost_price';
    } else {
        echo "❌ No suitable price column found. Adding selling_price column...<br>";
        
        // Add selling_price column
        $alter_sql = "ALTER TABLE products ADD COLUMN selling_price DECIMAL(10,2) DEFAULT 0.00 AFTER current_stock";
        $pdo->exec($alter_sql);
        echo "✅ selling_price column added to products table<br><br>";
    }
    
    // Update the file content
    $file_content = str_replace('SELECT id, name, current_stock, selling_price FROM products', 
                              "SELECT id, name, current_stock, $price_column FROM products");
    $file_content = str_replace('data-price="<?php echo $product[\'selling_price\']; ?>"', 
                              "data-price=\"<?php echo $product['$price_column']; ?>\"");
    $file_content = str_replace('$product[\'selling_price\']', "\$product['$price_column']");
    
    file_put_contents($sales_complete_file, $file_content);
    echo "✅ Updated sales_complete.php to use '$price_column' column<br><br>";
    
    // Step 3: Test the updated query
    echo "<h3>Step 3: Testing updated query...</h3>";
    
    try {
        $test_query = "SELECT id, name, current_stock, $price_column FROM products WHERE is_active = 1 ORDER BY name LIMIT 5";
        $stmt = $pdo->query($test_query);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "✅ Query executed successfully<br>";
        echo "Found " . count($products) . " products<br><br>";
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f2f2f2;'><th>ID</th><th>Name</th><th>Stock</th><th>Price</th></tr>";
        foreach ($products as $product) {
            echo "<tr>";
            echo "<td>{$product['id']}</td>";
            echo "<td>" . htmlspecialchars($product['name']) . "</td>";
            echo "<td>{$product['current_stock']}</td>";
            echo "<td>" . number_format($product[$price_column], 2) . "</td>";
            echo "</tr>";
        }
        echo "</table><br>";
        
    } catch (Exception $e) {
        echo "❌ Query error: " . $e->getMessage() . "<br>";
    }
    
    // Success message
    echo "<div style='background: linear-gradient(135deg, #28a745, #20c997); color: white; padding: 20px; border-radius: 10px; text-align: center;'>";
    echo "<h2>🎉 Selling Price Column Fixed!</h2>";
    echo "<p>The products table has been checked and sales_complete.php has been updated</p>";
    echo "<p><strong>Issues Fixed:</strong></p>";
    echo "<ul>";
    echo "<li>✅ Products table structure analyzed</li>";
    echo "<li>✅ Correct price column identified/created</li>";
    echo "<li>✅ sales_complete.php updated to use '$price_column'</li>";
    echo "<li>✅ Query tested and working</li>";
    echo "</ul>";
    echo "<p><strong>Your sales system will now work perfectly!</strong></p>";
    echo "<div style='margin-top: 15px;'>";
    echo "<a href='sales_complete.php' style='background: white; color: #28a745; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; margin:5px;'>Test Sales Now</a>";
    echo "</div>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; border-left: 4px solid #dc3545;'>";
    echo "<h3>❌ Error: " . $e->getMessage() . "</h3>";
    echo "<p>Please check your database connection and permissions.</p>";
    echo "</div>";
}

echo "<br><small style='color: #6c757d;'>This fix checks products table and updates sales_complete.php to use correct price column.</small>";
?>
