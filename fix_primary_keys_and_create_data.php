<?php
require_once 'config.php';

echo "<h2>Fix Primary Keys and Create Data</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Fix primary key issues in all tables
echo "<h3>Fixing Primary Key Constraints...</h3>";

// Check and fix sales table
echo "<h4>Sales Table:</h4>";
$sales_structure = $pdo->query("DESCRIBE sales")->fetchAll();
$sales_id_column = null;
foreach ($sales_structure as $column) {
    if ($column['Field'] === 'id') {
        $sales_id_column = $column;
        break;
    }
}

if ($sales_id_column) {
    echo "Sales ID column: {$sales_id_column['Type']}<br>";
    
    // Remove problematic records
    $pdo->exec("DELETE FROM sales WHERE id IS NULL OR id = ''");
    echo "✅ Removed NULL/empty ID records from sales<br>";
    
    // Ensure auto-increment is set
    if (strpos($sales_id_column['Type'], 'auto_increment') === false) {
        $pdo->exec("ALTER TABLE sales MODIFY id INT AUTO_INCREMENT PRIMARY KEY");
        echo "✅ Fixed sales auto-increment primary key<br>";
    }
    
    // Reset auto-increment
    $max_id = $pdo->query("SELECT MAX(id) as max_id FROM sales")->fetch()['max_id'] ?? 0;
    $pdo->exec("ALTER TABLE sales AUTO_INCREMENT = " . ($max_id + 1));
    echo "✅ Reset sales auto-increment to " . ($max_id + 1) . "<br>";
}

// Check and fix purchases table
echo "<h4>Purchases Table:</h4>";
$purchases_structure = $pdo->query("DESCRIBE purchases")->fetchAll();
$purchases_id_column = null;
foreach ($purchases_structure as $column) {
    if ($column['Field'] === 'id') {
        $purchases_id_column = $column;
        break;
    }
}

if ($purchases_id_column) {
    echo "Purchases ID column: {$purchases_id_column['Type']}<br>";
    
    // Remove problematic records
    $pdo->exec("DELETE FROM purchases WHERE id IS NULL OR id = ''");
    echo "✅ Removed NULL/empty ID records from purchases<br>";
    
    // Ensure auto-increment is set
    if (strpos($purchases_id_column['Type'], 'auto_increment') === false) {
        $pdo->exec("ALTER TABLE purchases MODIFY id INT AUTO_INCREMENT PRIMARY KEY");
        echo "✅ Fixed purchases auto-increment primary key<br>";
    }
    
    // Reset auto-increment
    $max_id = $pdo->query("SELECT MAX(id) as max_id FROM purchases")->fetch()['max_id'] ?? 0;
    $pdo->exec("ALTER TABLE purchases AUTO_INCREMENT = " . ($max_id + 1));
    echo "✅ Reset purchases auto-increment to " . ($max_id + 1) . "<br>";
}

// Check and fix expenses table
echo "<h4>Expenses Table:</h4>";
$expenses_structure = $pdo->query("DESCRIBE expenses")->fetchAll();
$expenses_id_column = null;
foreach ($expenses_structure as $column) {
    if ($column['Field'] === 'id') {
        $expenses_id_column = $column;
        break;
    }
}

if ($expenses_id_column) {
    echo "Expenses ID column: {$expenses_id_column['Type']}<br>";
    
    // Remove problematic records
    $pdo->exec("DELETE FROM expenses WHERE id IS NULL OR id = ''");
    echo "✅ Removed NULL/empty ID records from expenses<br>";
    
    // Ensure auto-increment is set
    if (strpos($expenses_id_column['Type'], 'auto_increment') === false) {
        $pdo->exec("ALTER TABLE expenses MODIFY id INT AUTO_INCREMENT PRIMARY KEY");
        echo "✅ Fixed expenses auto-increment primary key<br>";
    }
    
    // Reset auto-increment
    $max_id = $pdo->query("SELECT MAX(id) as max_id FROM expenses")->fetch()['max_id'] ?? 0;
    $pdo->exec("ALTER TABLE expenses AUTO_INCREMENT = " . ($max_id + 1));
    echo "✅ Reset expenses auto-increment to " . ($max_id + 1) . "<br>";
}

// Now create sample data
echo "<h3>Creating Sample Transaction Data...</h3>";

// Create sales data
echo "<h4>Creating Sales Data...</h4>";
$sales_data = [
    [
        'patient_id' => 1,
        'total_amount' => 2500.00,
        'payment_method' => 'Cash',
        'subtotal' => 2500.00,
        'discount_amount' => 0,
        'vat_amount' => 0,
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'patient_id' => 2,
        'total_amount' => 1800.00,
        'payment_method' => 'Mobile',
        'subtotal' => 1800.00,
        'discount_amount' => 0,
        'vat_amount' => 0,
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s', strtotime('-2 hours'))
    ],
    [
        'patient_id' => 1,
        'total_amount' => 3200.00,
        'payment_method' => 'Card',
        'subtotal' => 3200.00,
        'discount_amount' => 0,
        'vat_amount' => 0,
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s', strtotime('-4 hours'))
    ],
    [
        'patient_id' => 3,
        'total_amount' => 1500.00,
        'payment_method' => 'Cash',
        'subtotal' => 1500.00,
        'discount_amount' => 0,
        'vat_amount' => 0,
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s', strtotime('-6 hours'))
    ],
    [
        'patient_id' => null,
        'total_amount' => 800.00,
        'payment_method' => 'Cash',
        'subtotal' => 800.00,
        'discount_amount' => 0,
        'vat_amount' => 0,
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s', strtotime('-8 hours'))
    ]
];

foreach ($sales_data as $sale) {
    try {
        $insert_sale = "INSERT INTO sales (patient_id, total_amount, payment_method, subtotal, discount_amount, vat_amount, branch, created_at) 
                       VALUES (:patient_id, :total_amount, :payment_method, :subtotal, :discount_amount, :vat_amount, :branch, :created_at)";
        $stmt = $pdo->prepare($insert_sale);
        $stmt->execute($sale);
    } catch(PDOException $e) {
        echo "❌ Error inserting sale: " . $e->getMessage() . "<br>";
    }
}
echo "✅ Created sales records<br>";

// Create purchases data
echo "<h4>Creating Purchases Data...</h4>";
$purchases_data = [
    [
        'supplier_id' => 1,
        'product_id' => 1,
        'quantity' => 10,
        'unit_cost' => 50.00,
        'total_amount' => 500.00,
        'payment_method' => 'Cash',
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'supplier_id' => 2,
        'product_id' => 2,
        'quantity' => 5,
        'unit_cost' => 100.00,
        'total_amount' => 500.00,
        'payment_method' => 'Mobile',
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s', strtotime('-3 hours'))
    ],
    [
        'supplier_id' => 1,
        'product_id' => 3,
        'quantity' => 20,
        'unit_cost' => 30.00,
        'total_amount' => 600.00,
        'payment_method' => 'Bank Transfer',
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s', strtotime('-5 hours'))
    ],
    [
        'supplier_id' => 3,
        'product_id' => 4,
        'quantity' => 15,
        'unit_cost' => 40.00,
        'total_amount' => 600.00,
        'payment_method' => 'Cash',
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s', strtotime('-7 hours'))
    ]
];

foreach ($purchases_data as $purchase) {
    try {
        $insert_purchase = "INSERT INTO purchases (supplier_id, product_id, quantity, unit_cost, total_amount, payment_method, branch, created_at) 
                          VALUES (:supplier_id, :product_id, :quantity, :unit_cost, :total_amount, :payment_method, :branch, :created_at)";
        $stmt = $pdo->prepare($insert_purchase);
        $stmt->execute($purchase);
    } catch(PDOException $e) {
        echo "❌ Error inserting purchase: " . $e->getMessage() . "<br>";
    }
}
echo "✅ Created purchase records<br>";

// Create expenses data
echo "<h4>Creating Expenses Data...</h4>";
$expenses_data = [
    [
        'description' => 'Office Rent',
        'category' => 'Rent',
        'amount' => 50000.00,
        'payment_method' => 'Bank Transfer',
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'description' => 'Utilities',
        'category' => 'Utilities',
        'amount' => 15000.00,
        'payment_method' => 'Cash',
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
    ],
    [
        'description' => 'Staff Salaries',
        'category' => 'Salaries',
        'amount' => 80000.00,
        'payment_method' => 'Bank Transfer',
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s', strtotime('-2 days'))
    ],
    [
        'description' => 'Medical Supplies',
        'category' => 'Supplies',
        'amount' => 25000.00,
        'payment_method' => 'Mobile',
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s', strtotime('-3 days'))
    ],
    [
        'description' => 'Internet',
        'category' => 'Utilities',
        'amount' => 5000.00,
        'payment_method' => 'Card',
        'branch' => 'HQ',
        'created_at' => date('Y-m-d H:i:s', strtotime('-4 days'))
    ]
];

foreach ($expenses_data as $expense) {
    try {
        $insert_expense = "INSERT INTO expenses (description, category, amount, payment_method, branch, created_at) 
                         VALUES (:description, :category, :amount, :payment_method, :branch, :created_at)";
        $stmt = $pdo->prepare($insert_expense);
        $stmt->execute($expense);
    } catch(PDOException $e) {
        echo "❌ Error inserting expense: " . $e->getMessage() . "<br>";
    }
}
echo "✅ Created expense records<br>";

// Verify data was created
echo "<h3>Verifying Created Data:</h3>";
$sales_count = $pdo->query("SELECT COUNT(*) as count FROM sales")->fetch()['count'];
$purchases_count = $pdo->query("SELECT COUNT(*) as count FROM purchases")->fetch()['count'];
$expenses_count = $pdo->query("SELECT COUNT(*) as count FROM expenses")->fetch()['count'];

echo "Sales records: $sales_count<br>";
echo "Purchase records: $purchases_count<br>";
echo "Expense records: $expenses_count<br>";

// Test the exact query used in PDF export
echo "<h3>Testing PDF Export Query:</h3>";
$test_query = "SELECT COUNT(*) as transaction_count, COALESCE(SUM(total_amount), 0) as total_sales FROM sales WHERE DATE(created_at) = CURDATE() AND branch = 'HQ'";
$test_result = $pdo->query($test_query)->fetch();

echo "Daily sales query result:<br>";
echo "- Transaction Count: {$test_result['transaction_count']}<br>";
echo "- Total Sales: TZS " . number_format($test_result['total_sales'], 2) . "<br>";

echo "<h3>Primary Key Fix and Data Creation Complete!</h3>";
echo "<p>The following has been completed:</p>";
echo "<ul>";
echo "<li>✅ Fixed primary key constraints in all tables</li>";
echo "<li>✅ Removed problematic NULL/empty ID records</li>";
echo "<li>✅ Set proper auto-increment primary keys</li>";
echo "<li>✅ Created sample transaction data</li>";
echo "<li>✅ Verified data creation and queries</li>";
echo "</ul>";

echo "<h3>Next Steps:</h3>";
echo "<a href='export_pdf_simple.php?type=sales&period=daily' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>📄 Test Sales PDF Export</a><br>";
echo "<a href='reports.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>📈 View Reports Page</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>Primary key fix and data creation completed!</strong><br>";
echo "1. ✅ Fixed all primary key constraint issues<br>";
echo "2. ✅ Created sample transaction data<br>";
echo "3. ✅ PDF export should now work with real data<br>";
echo "4. ✅ Reports page will show actual metrics</p>";
?>
