<?php
require_once 'config.php';

echo "<h2>🔍 Debug PDF Export Data Issue</h2>";

// Check if user is logged in
requireLogin();

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';

echo "<h3>📊 Database Connection Status</h3>";
if ($db) {
    echo "<p style='color: green;'>✅ Database connection successful</p>";
} else {
    echo "<p style='color: red;'>❌ Database connection failed</p>";
    exit;
}

echo "<h3>📋 Sales Data Analysis</h3>";

// Check total sales count
try {
    $total_sales = $db->query("SELECT COUNT(*) as count FROM sales")->fetch()['count'];
    echo "<p><strong>Total Sales Records:</strong> {$total_sales}</p>";
    
    if ($total_sales == 0) {
        echo "<p style='color: orange;'>⚠️ No sales records found in database</p>";
        echo "<p><strong>Solution:</strong> Add some sales transactions first</p>";
    } else {
        echo "<p style='color: green;'>✅ Sales data exists</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error checking sales: " . $e->getMessage() . "</p>";
}

// Check sales for current branch
try {
    $branch_sales = $db->prepare("SELECT COUNT(*) as count FROM sales WHERE branch = :branch");
    $branch_sales->bindParam(':branch', $branch);
    $branch_sales->execute();
    $branch_count = $branch_sales->fetch()['count'];
    echo "<p><strong>Sales for Branch '{$branch}':</strong> {$branch_count}</p>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error checking branch sales: " . $e->getMessage() . "</p>";
}

// Check today's sales
try {
    $today_sales = $db->query("SELECT COUNT(*) as count FROM sales WHERE DATE(created_at) = CURDATE()")->fetch()['count'];
    echo "<p><strong>Today's Sales:</strong> {$today_sales}</p>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error checking today's sales: " . $e->getMessage() . "</p>";
}

echo "<h3>🔍 Testing PDF Export Query</h3>";

// Test the exact query used in PDF export
$date_condition = "DATE(created_at) = CURDATE()"; // Daily period

echo "<p><strong>Date Condition:</strong> {$date_condition}</p>";
echo "<p><strong>Branch:</strong> {$branch}</p>";

try {
    $query = "SELECT s.*, p.name as patient_name 
             FROM sales s 
             LEFT JOIN patients p ON s.patient_id = p.id 
             WHERE s.branch = :branch AND $date_condition 
             ORDER BY s.created_at DESC";
    
    echo "<p><strong>Query:</strong> " . htmlspecialchars($query) . "</p>";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':branch', $branch);
    $stmt->execute();
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Query Results:</strong> " . count($transactions) . " records found</p>";
    
    if (count($transactions) > 0) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>Patient Name</th>";
        echo "<th>Total Amount</th>";
        echo "<th>Payment Method</th>";
        echo "<th>Created At</th>";
        echo "</tr>";
        
        foreach ($transactions as $transaction) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($transaction['patient_name'] ?? 'Walk-in') . "</td>";
            echo "<td>TZS " . number_format($transaction['total_amount'], 2) . "</td>";
            echo "<td>" . htmlspecialchars($transaction['payment_method']) . "</td>";
            echo "<td>" . $transaction['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        $total_amount = array_sum(array_column($transactions, 'total_amount'));
        echo "<p><strong>Total Amount:</strong> TZS " . number_format($total_amount, 2) . "</p>";
        echo "<p><strong>Average Amount:</strong> TZS " . number_format($total_amount / count($transactions), 2) . "</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ No transactions found with current criteria</p>";
        
        // Try without date restriction
        echo "<h4>🔍 Testing Without Date Restriction</h4>";
        $query_no_date = "SELECT s.*, p.name as patient_name 
                         FROM sales s 
                         LEFT JOIN patients p ON s.patient_id = p.id 
                         WHERE s.branch = :branch 
                         ORDER BY s.created_at DESC 
                         LIMIT 5";
        
        $stmt_no_date = $db->prepare($query_no_date);
        $stmt_no_date->bindParam(':branch', $branch);
        $stmt_no_date->execute();
        $all_transactions = $stmt_no_date->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p><strong>All Sales for Branch (limit 5):</strong> " . count($all_transactions) . " records</p>";
        
        if (count($all_transactions) > 0) {
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr style='background: #f0f0f0;'>";
            echo "<th>Patient Name</th>";
            echo "<th>Total Amount</th>";
            echo "<th>Created At</th>";
            echo "</tr>";
            
            foreach ($all_transactions as $transaction) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($transaction['patient_name'] ?? 'Walk-in') . "</td>";
                echo "<td>TZS " . number_format($transaction['total_amount'], 2) . "</td>";
                echo "<td>" . $transaction['created_at'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Query Error: " . $e->getMessage() . "</p>";
}

echo "<h3>🛠️ Solutions</h3>";

echo "<div style='background: #f0f8ff; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h4>If no data found:</h4>";
echo "<ol>";
echo "<li><strong>Add Sample Data:</strong> <a href='simple_data_creation.php'>Create sample sales data</a></li>";
echo "<li><strong>Enter Real Sales:</strong> <a href='sales.php'>Add sales transactions</a></li>";
echo "<li><strong>Check Date Range:</strong> Make sure you have sales for the selected period</li>";
echo "<li><strong>Check Branch:</strong> Verify sales exist for your branch</li>";
echo "</ol>";
echo "</div>";

echo "<div style='background: #fff3cd; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
echo "<h4>If data exists but PDF shows zeros:</h4>";
echo "<ol>";
echo "<li><strong>Clear Browser Cache:</strong> Refresh the page and try again</li>";
echo "<li><strong>Check Session:</strong> Make sure you're logged in properly</li>";
echo "<li><strong>Verify Branch:</strong> Check your branch assignment</li>";
echo "<li><strong>Test Different Period:</strong> Try weekly or monthly reports</li>";
echo "</ol>";
echo "</div>";

echo "<h3>🚀 Quick Actions</h3>";
echo "<div style='text-align: center; margin: 20px 0;'>";
echo "<a href='simple_data_creation.php' class='btn' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; margin: 5px;'>📊 Create Sample Data</a>";
echo "<a href='sales.php' class='btn' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; margin: 5px;'>💰 Add Sale</a>";
echo "<a href='reports.php' class='btn' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; margin: 5px;'>📈 Back to Reports</a>";
echo "</div>";

echo "<style>";
echo ".btn { display: inline-block; padding: 10px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 8px; font-weight: bold; transition: all 0.3s ease; margin: 5px; }";
echo ".btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }";
echo "</style>";
?>
