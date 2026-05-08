<?php
require_once 'config.php';

echo "<h2>🚀 Real Data Integration System</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Check current data status
echo "<h3>📊 Current Data Status</h3>";
$sales_count = $pdo->query("SELECT COUNT(*) as count FROM sales")->fetch()['count'];
$purchases_count = $pdo->query("SELECT COUNT(*) as count FROM purchases")->fetch()['count'];
$expenses_count = $pdo->query("SELECT COUNT(*) as count FROM expenses")->fetch()['count'];
$patients_count = $pdo->query("SELECT COUNT(*) as count FROM patients")->fetch()['count'];
$suppliers_count = $pdo->query("SELECT COUNT(*) as count FROM suppliers")->fetch()['count'];
$products_count = $pdo->query("SELECT COUNT(*) as count FROM products")->fetch()['count'];

echo "<div style='display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin: 20px 0;'>";
echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 8px; text-align: center;'>";
echo "<h4>💰 Sales</h4><div style='font-size: 24px; font-weight: bold; color: #1D9E75;'>$sales_count</div>";
echo "</div>";
echo "<div style='background: #fff5f0; padding: 15px; border-radius: 8px; text-align: center;'>";
echo "<h4>📦 Purchases</h4><div style='font-size: 24px; font-weight: bold; color: #ff6b35;'>$purchases_count</div>";
echo "</div>";
echo "<div style='background: #fff0f5; padding: 15px; border-radius: 8px; text-align: center;'>";
echo "<h4>💸 Expenses</h4><div style='font-size: 24px; font-weight: bold; color: #e74c3c;'>$expenses_count</div>";
echo "</div>";
echo "<div style='background: #f0fff0; padding: 15px; border-radius: 8px; text-align: center;'>";
echo "<h4>👥 Patients</h4><div style='font-size: 24px; font-weight: bold; color: #27ae60;'>$patients_count</div>";
echo "</div>";
echo "<div style='background: #f5f0ff; padding: 15px; border-radius: 8px; text-align: center;'>";
echo "<h4>🏢 Suppliers</h4><div style='font-size: 24px; font-weight: bold; color: #8e44ad;'>$suppliers_count</div>";
echo "</div>";
echo "<div style='background: #fff8f0; padding: 15px; border-radius: 8px; text-align: center;'>";
echo "<h4>💊 Products</h4><div style='font-size: 24px; font-weight: bold; color: #f39c12;'>$products_count</div>";
echo "</div>";
echo "</div>";

// Real Data Integration Options
echo "<h3>🔗 Real Data Integration Options</h3>";

echo "<div style='display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin: 20px 0;'>";

// Option 1: CSV Import
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px; border: 2px solid #dee2e6;'>";
echo "<h4>📁 Option 1: CSV Import</h4>";
echo "<p>Import real transaction data from CSV files</p>";
echo "<ul>";
echo "<li>Sales transactions from POS system</li>";
echo "<li>Purchase orders from suppliers</li>";
echo "<li>Expense records from accounting</li>";
echo "<li>Patient records from existing system</li>";
echo "</ul>";
echo "<form action='import_csv_data.php' method='post' enctype='multipart/form-data'>";
echo "<input type='hidden' name='import_type' value='sales'>";
echo "<button type='submit' class='btn' style='background: #1D9E75; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>📤 Import Sales CSV</button>";
echo "</form>";
echo "<br>";
echo "<form action='import_csv_data.php' method='post' enctype='multipart/form-data'>";
echo "<input type='hidden' name='import_type' value='purchases'>";
echo "<button type='submit' class='btn' style='background: #ff6b35; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>📦 Import Purchases CSV</button>";
echo "</form>";
echo "</div>";

// Option 2: Manual Data Entry
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px; border: 2px solid #dee2e6;'>";
echo "<h4>✍️ Option 2: Manual Data Entry</h4>";
echo "<p>Enter real transaction data manually</p>";
echo "<ul>";
echo "<li>Quick sales entry form</li>";
echo "<li>Purchase order creation</li>";
echo "<li>Expense recording system</li>";
echo "<li>Patient registration</li>";
echo "</ul>";
echo "<a href='sales.php' style='display: inline-block; background: #1D9E75; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>💰 Add Sale</a>";
echo "<a href='purchases.php' style='display: inline-block; background: #ff6b35; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>📦 Add Purchase</a>";
echo "<a href='expenses.php' style='display: inline-block; background: #e74c3c; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>💸 Add Expense</a>";
echo "</div>";

// Option 3: API Integration
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px; border: 2px solid #dee2e6;'>";
echo "<h4>🌐 Option 3: API Integration</h4>";
echo "<p>Connect to external systems via API</p>";
echo "<ul>";
echo "<li>Pharmacy management systems</li>";
echo "<li>Accounting software</li>";
echo "<li>Hospital information systems</li>";
echo "<li>Supplier portals</li>";
echo "</ul>";
echo "<button onclick='showAPISetup()' style='background: #8e44ad; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>⚙️ Configure API</button>";
echo "</div>";

// Option 4: Database Sync
echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px; border: 2px solid #dee2e6;'>";
echo "<h4>🔄 Option 4: Database Sync</h4>";
echo "<p>Synchronize with existing databases</p>";
echo "<ul>";
echo "<li>MySQL/MariaDB databases</li>";
echo "<li>SQL Server databases</li>";
echo "<li>PostgreSQL databases</li>";
echo "<li>Oracle databases</li>";
echo "</ul>";
echo "<button onclick='showDatabaseSync()' style='background: #3498db; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>🗄️ Setup Sync</button>";
echo "</div>";

echo "</div>";

// Quick Start Guide
echo "<h3>🚀 Quick Start Guide</h3>";
echo "<div style='background: #e8f5e8; padding: 20px; border-radius: 10px; border-left: 5px solid #27ae60; margin: 20px 0;'>";
echo "<h4>For Immediate Real Data:</h4>";
echo "<ol>";
echo "<li><strong>Manual Entry:</strong> Use the sales, purchases, and expenses forms to enter real transactions</li>";
echo "<li><strong>Patient Registration:</strong> Add real patient records through the patients page</li>";
echo "<li><strong>Supplier Setup:</strong> Add your actual suppliers through the suppliers page</li>";
echo "<li><strong>Product Inventory:</strong> Add real medicines and products to the inventory</li>";
echo "</ol>";
echo "<p><strong>Recommended:</strong> Start with manual entry for immediate results, then set up automated imports later.</p>";
echo "</div>";

// Real Data Templates
echo "<h3>📋 Real Data Templates</h3>";
echo "<div style='display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin: 20px 0;'>";

echo "<div style='background: white; padding: 15px; border-radius: 8px; border: 1px solid #ddd;'>";
echo "<h4>💰 Sales Template</h4>";
echo "<p>CSV format for sales data:</p>";
echo "<code style='background: #f8f9fa; padding: 5px; border-radius: 3px; display: block; font-size: 12px;'>";
echo "patient_id,total_amount,payment_method,branch,created_at<br>";
echo "1,2500.00,Cash,HQ,2026-05-01 10:30:00<br>";
echo "2,1800.00,Mobile,HQ,2026-05-01 11:15:00<br>";
echo "</code>";
echo "<a href='templates/sales_template.csv' download>📥 Download Template</a>";
echo "</div>";

echo "<div style='background: white; padding: 15px; border-radius: 8px; border: 1px solid #ddd;'>";
echo "<h4>📦 Purchases Template</h4>";
echo "<p>CSV format for purchase data:</p>";
echo "<code style='background: #f8f9fa; padding: 5px; border-radius: 3px; display: block; font-size: 12px;'>";
echo "supplier_id,product_id,quantity,unit_cost,total_amount,payment_method<br>";
echo "1,1,10,50.00,500.00,Cash<br>";
echo "2,2,5,100.00,500.00,Mobile<br>";
echo "</code>";
echo "<a href='templates/purchases_template.csv' download>📥 Download Template</a>";
echo "</div>";

echo "<div style='background: white; padding: 15px; border-radius: 8px; border: 1px solid #ddd;'>";
echo "<h4>💸 Expenses Template</h4>";
echo "<p>CSV format for expense data:</p>";
echo "<code style='background: #f8f9fa; padding: 5px; border-radius: 3px; display: block; font-size: 12px;'>";
echo "description,category,amount,payment_method,branch,created_at<br>";
echo "Office Rent,Rent,50000.00,Bank Transfer,HQ,2026-05-01 00:00:00<br>";
echo "Utilities,Utilities,15000.00,Cash,HQ,2026-05-01 00:00:00<br>";
echo "</code>";
echo "<a href='templates/expenses_template.csv' download>📥 Download Template</a>";
echo "</div>";

echo "</div>";

// Current Real Data Summary
echo "<h3>📈 Current Real Data Summary</h3>";
echo "<div style='background: #f0f8ff; padding: 20px; border-radius: 10px; margin: 20px 0;'>";

// Calculate totals
$sales_total = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM sales")->fetch()['total'];
$purchases_total = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM purchases")->fetch()['total'];
$expenses_total = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM expenses")->fetch()['total'];

echo "<div style='display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;'>";
echo "<div style='text-align: center;'>";
echo "<h4>Total Sales Revenue</h4>";
echo "<div style='font-size: 28px; font-weight: bold; color: #27ae60;'>TZS " . number_format($sales_total, 2) . "</div>";
echo "</div>";
echo "<div style='text-align: center;'>";
echo "<h4>Total Purchases</h4>";
echo "<div style='font-size: 28px; font-weight: bold; color: #ff6b35;'>TZS " . number_format($purchases_total, 2) . "</div>";
echo "</div>";
echo "<div style='text-align: center;'>";
echo "<h4>Total Expenses</h4>";
echo "<div style='font-size: 28px; font-weight: bold; color: #e74c3c;'>TZS " . number_format($expenses_total, 2) . "</div>";
echo "</div>";
echo "</div>";

$net_profit = $sales_total - $purchases_total - $expenses_total;
echo "<div style='text-align: center; margin-top: 20px; padding: 15px; background: white; border-radius: 8px;'>";
echo "<h4>Net Profit/Loss</h4>";
echo "<div style='font-size: 32px; font-weight: bold; color: " . ($net_profit >= 0 ? '#27ae60' : '#e74c3c') . ";'>TZS " . number_format($net_profit, 2) . "</div>";
echo "</div>";

echo "</div>";

// Action Buttons
echo "<h3>🎯 Next Steps</h3>";
echo "<div style='text-align: center; margin: 30px 0;'>";
echo "<a href='sales.php' style='display: inline-block; background: #1D9E75; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; margin: 10px; font-size: 16px; font-weight: bold;'>💰 Start Adding Real Sales</a>";
echo "<a href='purchases.php' style='display: inline-block; background: #ff6b35; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; margin: 10px; font-size: 16px; font-weight: bold;'>📦 Add Real Purchases</a>";
echo "<a href='expenses.php' style='display: inline-block; background: #e74c3c; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; margin: 10px; font-size: 16px; font-weight: bold;'>💸 Record Real Expenses</a>";
echo "<a href='reports.php' style='display: inline-block; background: #8e44ad; color: white; padding: 15px 30px; text-decoration: none; border-radius: 8px; margin: 10px; font-size: 16px; font-weight: bold;'>📈 View Real Reports</a>";
echo "</div>";

// JavaScript for modal popups
echo "<script>
function showAPISetup() {
    alert('API Integration Setup\\n\\nTo integrate with external APIs:\\n1. Contact your software vendor for API documentation\\n2. Get API keys and credentials\\n3. Configure endpoints in settings\\n4. Test connection and data flow\\n\\nFor assistance, contact support.');
}

function showDatabaseSync() {
    alert('Database Sync Setup\\n\\nTo sync with existing databases:\\n1. Ensure database accessibility\\n2. Configure connection parameters\\n3. Map table structures\\n4. Set sync schedule\\n5. Monitor sync status\\n\\nFor assistance, contact support.');
}
</script>";

echo "<hr>";
echo "<div style='text-align: center; margin: 30px 0;'>";
echo "<h3>🎊 Your Dispensary System is Ready for Real Data!</h3>";
echo "<p>Choose any of the options above to start integrating your real transaction data.</p>";
echo "<p><strong>Recommendation:</strong> Start with manual data entry for immediate results, then explore automated imports.</p>";
echo "</div>";
?>
