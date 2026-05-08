<?php
// Quick test to check database and data availability
require_once 'config.php';

echo "<h2>Quick Database Test</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    echo "✅ Database connection successful<br>";
    
    // Check if sales table has data
    $query = "SELECT COUNT(*) as count FROM sales";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "📊 Total sales records: " . $result['count'] . "<br>";
    
    // Get recent sales with dates - avoid 'id' column which may not exist
    $query = "SELECT sale_date, customer_name, total_amount, payment_method 
             FROM sales 
             ORDER BY sale_date DESC 
             LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Recent Sales:</h3>";
    foreach ($sales as $index => $sale) {
        $date = date('Y-m-d', strtotime($sale['sale_date']));
        $customer = $sale['customer_name'] ?? 'Walk-in';
        echo "📋 Sale #" . ($index + 1) . " | Date: {$date} | Customer: {$customer} | Amount: TZS {$sale['total_amount']}<br>";
        echo "<button onclick=\"testReceipt('{$date}')\">Test Receipt</button><br><br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
?>

<script>
async function testReceipt(date) {
    console.log('Testing receipt for date:', date);
    
    try {
        const response = await fetch(`get_receipt_data.php?type=sales&date=${date}`);
        const data = await response.json();
        
        console.log('Receipt data response:', data);
        
        alert(`Receipt Test for ${date}:\n\n${JSON.stringify(data, null, 2)}`);
    } catch (error) {
        console.error('Error testing receipt:', error);
        alert(`Error: ${error.message}`);
    }
}
</script>
