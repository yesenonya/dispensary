<?php
require_once 'config.php';

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Test basic database connection
echo "Testing database connection...<br>";
if ($db) {
    echo "✅ Database connection successful<br>";
} else {
    echo "❌ Database connection failed<br>";
    exit;
}

// Test if sales table exists and has data
echo "<br>Testing sales table...<br>";
try {
    $query = "SELECT COUNT(*) as count FROM sales";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "📊 Sales records: " . $result['count'] . "<br>";
} catch (Exception $e) {
    echo "❌ Sales table error: " . $e->getMessage() . "<br>";
}

// Test if sale_items table exists and has data
echo "<br>Testing sale_items table...<br>";
try {
    $query = "SELECT COUNT(*) as count FROM sale_items";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "📊 Sale items records: " . $result['count'] . "<br>";
} catch (Exception $e) {
    echo "❌ Sale items table error: " . $e->getMessage() . "<br>";
}

// Test a sample sales query
echo "<br>Testing sample sales query...<br>";
try {
    $query = "SELECT s.*, p.name as patient_name, u.full_name as staff_name
             FROM sales s 
             LEFT JOIN patients p ON s.patient_id = p.id 
             LEFT JOIN users u ON s.staff_id = u.id
             ORDER BY s.sale_date DESC 
             LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "✅ Sample sales query successful<br>";
        echo "📋 Sample sale ID: " . $result['id'] . "<br>";
        echo "📋 Sample sale date: " . $result['sale_date'] . "<br>";
        echo "📋 Sample customer: " . ($result['patient_name'] ?? $result['customer_name'] ?? 'Walk-in') . "<br>";
        echo "📋 Sample staff: " . ($result['staff_name'] ?? 'N/A') . "<br>";
        
        // Test items query for this sale
        echo "<br>Testing items query for this sale...<br>";
        $items_query = "SELECT si.*, pr.name as product_name
                       FROM sale_items si
                       LEFT JOIN products pr ON si.product_id = pr.id
                       WHERE si.sale_id = :sale_id";
        
        $items_stmt = $db->prepare($items_query);
        $items_stmt->bindParam(':sale_id', $result['id']);
        $items_stmt->execute();
        $items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "📊 Items found: " . count($items) . "<br>";
        foreach ($items as $item) {
            echo "📋 Item: " . ($item['product_name'] ?? 'Unknown') . " - Qty: " . $item['quantity'] . " - Price: " . $item['unit_price'] . "<br>";
        }
    } else {
        echo "❌ No sales records found<br>";
    }
} catch (Exception $e) {
    echo "❌ Sample sales query error: " . $e->getMessage() . "<br>";
}

// Test the actual receipt data endpoint
echo "<br>Testing receipt data endpoint...<br>";
if (isset($_GET['test'])) {
    $receipt_type = 'sales';
    $receipt_date = date('Y-m-d'); // Use today's date
    
    echo "🔍 Testing with date: $receipt_date<br>";
    
    try {
        $query = "SELECT s.*, p.name as patient_name, u.full_name as staff_name
                 FROM sales s 
                 LEFT JOIN patients p ON s.patient_id = p.id 
                 LEFT JOIN users u ON s.staff_id = u.id
                 WHERE DATE(s.sale_date) = DATE(:date) 
                 ORDER BY s.sale_date DESC 
                 LIMIT 1";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':date', $receipt_date);
        $stmt->execute();
        $receipt_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($receipt_data) {
            echo "✅ Receipt data found<br>";
            echo "📋 Receipt data: " . json_encode($receipt_data, JSON_PRETTY_PRINT) . "<br>";
        } else {
            echo "❌ No receipt data found for date: $receipt_date<br>";
            
            // Try to find any sales data
            echo "<br>Looking for any sales data...<br>";
            $any_query = "SELECT s.*, p.name as patient_name, u.full_name as staff_name
                        FROM sales s 
                        LEFT JOIN patients p ON s.patient_id = p.id 
                        LEFT JOIN users u ON s.staff_id = u.id
                        ORDER BY s.sale_date DESC 
                        LIMIT 3";
            
            $any_stmt = $db->prepare($any_query);
            $any_stmt->execute();
            $any_data = $any_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "📊 Found " . count($any_data) . " recent sales:<br>";
            foreach ($any_data as $sale) {
                echo "📋 Sale ID: " . $sale['id'] . " - Date: " . $sale['sale_date'] . " - Customer: " . ($sale['patient_name'] ?? $sale['customer_name'] ?? 'Walk-in') . "<br>";
            }
        }
    } catch (Exception $e) {
        echo "❌ Receipt query error: " . $e->getMessage() . "<br>";
    }
} else {
    echo '<a href="?test=1">Click here to test receipt data endpoint</a><br>';
}

echo "<br>✅ Test completed";
?>
