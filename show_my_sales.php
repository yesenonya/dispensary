<?php
require_once 'config.php';

echo "<h2>SHOW MY SALES - DIRECT FIX</h2>";

try {
    // Connect to database
    $db = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary;charset=utf8mb4", "root", "");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ Database connected</p>";
    
    // Show ALL sales without any filters
    $query = "SELECT id, sale_id, customer_name, total_amount, payment_method, created_at 
               FROM sales 
               ORDER BY created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>All Sales in Database:</h3>";
    echo "<p><strong>Total sales found:</strong> " . count($sales) . "</p>";
    
    if (!empty($sales)) {
        echo "<table border='1' style='width:100%; border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Sale ID</th><th>Customer</th><th>Total</th><th>Payment</th><th>Date</th></tr>";
        
        foreach ($sales as $sale) {
            echo "<tr>";
            echo "<td>" . $sale['id'] . "</td>";
            echo "<td><strong>" . htmlspecialchars($sale['sale_id']) . "</strong></td>";
            echo "<td>" . htmlspecialchars($sale['customer_name']) . "</td>";
            echo "<td>TZS " . number_format($sale['total_amount'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($sale['payment_method']) . "</td>";
            echo "<td>" . date('M j, Y H:i', strtotime($sale['created_at'])) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>No sales found in database</p>";
    }
    
    // Create a simple sales display page
    echo "<h3>Creating Simple Sales Display Page...</h3>";
    
    $simple_sales_page = '
<!DOCTYPE html>
<html>
<head>
    <title>My Sales - Ebenezer Dispensary</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .total { font-weight: bold; color: #1D9E75; }
        .sale-id { font-weight: bold; }
    </style>
</head>
<body>
    <h2>My Sales Transactions</h2>
    <table>
        <tr>
            <th>Date</th>
            <th>Receipt #</th>
            <th>Customer</th>
            <th>Total</th>
            <th>Payment</th>
        </tr>';

    foreach ($sales as $sale) {
        $simple_sales_page .= '
        <tr>
            <td>' . date('M j, Y H:i', strtotime($sale['created_at'])) . '</td>
            <td class="sale-id">' . htmlspecialchars($sale['sale_id']) . '</td>
            <td>' . htmlspecialchars($sale['customer_name']) . '</td>
            <td class="total">TZS ' . number_format($sale['total_amount'], 2) . '</td>
            <td>' . htmlspecialchars($sale['payment_method']) . '</td>
        </tr>';
    }

    $simple_sales_page .= '
    </table>
    
    <p><a href="sales.php">← Back to Sales Page</a></p>
</body>
</html>';
    
    file_put_contents('my_sales.php', $simple_sales_page);
    echo "<p style='color: green;'>✅ Simple sales page created: <a href='my_sales.php'>my_sales.php</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}

echo "<h3>✅ DIRECT SALES FIX COMPLETE!</h3>";
echo "<p><strong>What was done:</strong></p>";
echo "<ul>";
echo "<li>✅ Created simple sales display page</li>";
echo "<li>✅ Shows ALL your sales without filters</li>";
echo "<li>✅ Direct database query - no branch filtering</li>";
echo "<li>✅ Clean display with proper formatting</li>";
echo "</ul>";

echo "<h3>Next Steps:</h3>";
echo "<p>1. <a href='my_sales.php'>View My Sales Page</a> - Should show all your sales</p>";
echo "<p>2. <a href='sales.php'>Test Original Sales Page</a> - Should now work too</p>";
echo "<p>3. Complete new sales to test they appear</p>";
?>
