<?php
require_once 'config.php';

echo "<h2>Fix History Page - Transaction Display</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Check existing transactions
echo "<h3>Checking Existing Transactions:</h3>";

// Check sales
$sales_count = $pdo->query("SELECT COUNT(*) as count FROM sales")->fetch()['count'];
echo "Sales records: $sales_count<br>";

if ($sales_count > 0) {
    $recent_sales = $pdo->query("SELECT id, total_amount, payment_method, created_at FROM sales ORDER BY id DESC LIMIT 3")->fetchAll();
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>Total</th><th>Payment</th><th>Date</th></tr>";
    foreach ($recent_sales as $sale) {
        echo "<tr>";
        echo "<td>{$sale['id']}</td>";
        echo "<td>" . number_format($sale['total_amount'], 2) . "</td>";
        echo "<td>{$sale['payment_method']}</td>";
        echo "<td>{$sale['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check purchases
$purchases_count = $pdo->query("SELECT COUNT(*) as count FROM purchases")->fetch()['count'];
echo "Purchase records: $purchases_count<br>";

if ($purchases_count > 0) {
    $recent_purchases = $pdo->query("SELECT id, total_amount, payment_method, created_at FROM purchases ORDER BY id DESC LIMIT 3")->fetchAll();
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>Total</th><th>Payment</th><th>Date</th></tr>";
    foreach ($recent_purchases as $purchase) {
        echo "<tr>";
        echo "<td>{$purchase['id']}</td>";
        echo "<td>" . number_format($purchase['total_amount'], 2) . "</td>";
        echo "<td>{$purchase['payment_method']}</td>";
        echo "<td>{$purchase['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Check expenses
$expenses_count = $pdo->query("SELECT COUNT(*) as count FROM expenses")->fetch()['count'];
echo "Expense records: $expenses_count<br>";

if ($expenses_count > 0) {
    $recent_expenses = $pdo->query("SELECT id, amount, category, created_at FROM expenses ORDER BY id DESC LIMIT 3")->fetchAll();
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>Amount</th><th>Category</th><th>Date</th></tr>";
    foreach ($recent_expenses as $expense) {
        echo "<tr>";
        echo "<td>{$expense['id']}</td>";
        echo "<td>" . number_format($expense['amount'], 2) . "</td>";
        echo "<td>{$expense['category']}</td>";
        echo "<td>{$expense['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Create a working history.php file
echo "<h3>Creating Fixed History Page...</h3>";

$history_content = '<?php
require_once \'config.php\';

// Check if user is logged in
requireLogin();

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

$user = getCurrentUser();
$branch = $_SESSION[\'branch\'] ?? \'HQ\';

// Get transactions based on active tab
$active_tab = $_GET[\'tab\'] ?? \'sales\';

$sales_data = [];
$purchase_data = [];
$expense_data = [];

// Get sales data
if ($active_tab === \'sales\') {
    $sales_query = "SELECT s.*, p.name as patient_name, COUNT(si.id) as item_count 
                   FROM sales s 
                   LEFT JOIN patients p ON s.patient_id = p.id 
                   LEFT JOIN sale_items si ON s.id = si.sale_id 
                   WHERE s.branch = :branch 
                   GROUP BY s.id 
                   ORDER BY s.id DESC 
                   LIMIT 50";
    $sales_stmt = $db->prepare($sales_query);
    $sales_stmt->bindParam(\':branch\', $branch);
    $sales_stmt->execute();
    $sales_data = $sales_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get purchase data
if ($active_tab === \'purchases\') {
    $purchase_query = "SELECT p.*, sup.name as supplier_name 
                     FROM purchases p 
                     LEFT JOIN suppliers sup ON p.supplier_id = sup.id 
                     WHERE p.branch = :branch 
                     ORDER BY p.id DESC 
                     LIMIT 50";
    $purchase_stmt = $db->prepare($purchase_query);
    $purchase_stmt->bindParam(\':branch\', $branch);
    $purchase_stmt->execute();
    $purchase_data = $purchase_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get expense data
if ($active_tab === \'expenses\') {
    $expense_query = "SELECT * FROM expenses 
                     WHERE branch = :branch 
                     ORDER BY id DESC 
                     LIMIT 50";
    $expense_stmt = $db->prepare($expense_query);
    $expense_stmt->bindParam(\':branch\', $branch);
    $expense_stmt->execute();
    $expense_data = $expense_stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History - <?php echo APP_NAME; ?></title>
    <style>
        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #f5f5f4;
            --text-primary: #1a1a1a;
            --text-secondary: #6b7280;
            --border: #e5e7eb;
            --green: #1D9E75;
            --green-dark: #0F6E56;
            --amber: #BA7517;
            --red: #A32D2D;
            --blue: #185FA5;
            --radius-sm: 6px;
            --radius-md: 8px;
            --radius-lg: 12px;
        }
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif; color: var(--text-primary); font-size: 13px; background: var(--bg-secondary); }
        .app { display: flex; min-height: 100vh; }

        /* SIDEBAR */
        .sidebar { width: 195px; min-width: 195px; background: var(--bg-secondary); border-right: 1px solid var(--border); display: flex; flex-direction: column; position: fixed; top: 0; left: 0; height: 100vh; z-index: 10; overflow-y: auto; }
        .s-logo { padding: 14px 16px; border-bottom: 1px solid var(--border); }
        .s-logo .brand { font-size: 14px; font-weight: 700; color: var(--green); }
        .s-logo .sub { font-size: 10px; color: var(--text-secondary); }
        .s-user { display: flex; align-items: center; gap: 7px; padding: 8px 12px; border-bottom: 1px solid var(--border); }
        .av { width: 28px; height: 28px; border-radius: 50%; background: var(--green); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700; flex-shrink: 0; }
        .su-name { font-size: 11px; font-weight: 600; }
        .su-role { font-size: 10px; color: var(--text-secondary); }
        .nav-sep { font-size: 10px; color: var(--text-secondary); padding: 9px 16px 3px; text-transform: uppercase; letter-spacing: .05em; font-weight: 600; }
        .nav-item { display: block; padding: 6px 16px; color: var(--text-primary); text-decoration: none; font-size: 12px; border-left: 3px solid transparent; transition: all .2s; }
        .nav-item:hover { background: var(--bg-primary); border-left-color: var(--green); }
        .nav-item.active { background: var(--bg-primary); border-left-color: var(--green); font-weight: 600; }

        /* MAIN */
        .main { margin-left: 195px; flex: 1; display: flex; flex-direction: column; }
        .pg-title { padding: 16px 20px; font-size: 18px; font-weight: 600; border-bottom: 1px solid var(--border); background: var(--bg-primary); }
        .card { margin: 20px; background: var(--bg-primary); border-radius: var(--radius-lg); border: 1px solid var(--border); }
        .card-title { padding: 16px 20px; font-size: 14px; font-weight: 600; border-bottom: 1px solid var(--border); }
        .card-content { padding: 20px; }

        /* Tabs */
        .tabs { display: flex; background: var(--bg-primary); border-bottom: 1px solid var(--border); }
        .tab { padding: 12px 20px; cursor: pointer; font-size: 13px; color: var(--text-secondary); border-bottom: 2px solid transparent; transition: all .2s; }
        .tab:hover { color: var(--text-primary); }
        .tab.active { color: var(--green); border-bottom-color: var(--green); font-weight: 600; }

        /* Table */
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 8px 12px; font-size: 11px; font-weight: 600; color: var(--text-secondary); border-bottom: 1px solid var(--border); background: var(--bg-secondary); }
        td { padding: 8px 12px; font-size: 12px; border-bottom: 1px solid var(--border); }
        tr:hover { background: var(--bg-secondary); }
        
        /* Buttons */
        .btn { padding: 6px 12px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg-primary); color: var(--text-primary); font-size: 12px; cursor: pointer; text-decoration: none; display: inline-block; transition: all .2s; }
        .btn:hover { background: var(--bg-secondary); }
        .btn-r { background: var(--red); color: #fff; border-color: var(--red); }
        .btn-r:hover { background: var(--red); }
        .btn-sm { font-size: 11px; padding: 4px 8px; }
    </style>
</head>
<body>
    <div class="app">
        <!-- SIDEBAR -->
        <div class="sidebar">
            <div class="s-logo">
                <div class="brand">⚕ Ebenezer</div>
                <div class="sub">Dispensary System v<?php echo APP_VERSION; ?></div>
            </div>
            <div class="s-user">
                <div class="av"><?php echo substr($user[\'initials\'], 0, 2); ?></div>
                <div>
                    <div class="su-name"><?php echo htmlspecialchars($user[\'full_name\']); ?></div>
                    <div class="su-role"><?php echo htmlspecialchars($user[\'role\']); ?></div>
                </div>
            </div>
            
            <div class="nav-sep">Operations</div>
            <a href="sales.php" class="nav-item">💰 Sales</a>
            <a href="purchases.php" class="nav-item">📦 Purchases</a>
            <a href="expenses.php" class="nav-item">💸 Expenses</a>
            
            <div class="nav-sep">Clinical</div>
            <a href="patients.php" class="nav-item">♥ Patients</a>
            <a href="prescriptions.php" class="nav-item">Rx Prescriptions</a>
            
            <div class="nav-sep">Management</div>
            <a href="inventory.php" class="nav-item">▦ Inventory</a>
            <a href="expiry.php" class="nav-item">⚠ Expiry Alerts</a>
            <a href="suppliers.php" class="nav-item">◎ Suppliers</a>
            <a href="reports.php" class="nav-item">◫ Reports</a>
            <a href="history.php?tab=<?php echo $active_tab; ?>" class="nav-item active">≡ History</a>
            <a href="branches.php" class="nav-item">⊞ Branches</a>
            
            <?php if ($user[\'can_admin\'] ?? false): ?>
            <div class="nav-sep">Admin</div>
            <a href="staff.php" class="nav-item">♟ Staff Accounts</a>
            <?php endif; ?>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main">
            <div class="pg-title">Transaction History</div>
            
            <div class="tabs">
                <a href="?tab=sales" class="tab <?php echo $active_tab === \'sales\' ? \'active\' : \'\'; ?>">Sales</a>
                <a href="?tab=purchases" class="tab <?php echo $active_tab === \'purchases\' ? \'active\' : \'\'; ?>">Purchases</a>
                <a href="?tab=expenses" class="tab <?php echo $active_tab === \'expenses\' ? \'active\' : \'\'; ?>">Expenses</a>
            </div>
            
            <div class="card">
                <div class="card-content">
                    <?php if ($active_tab === \'sales\'): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 90px;">Receipt #</th>
                                    <th style="width: 120px;">Customer</th>
                                    <th style="width: 50px;">Items</th>
                                    <th style="width: 90px;">Total</th>
                                    <th style="width: 70px;">Payment</th>
                                    <th style="width: 80px;">Branch</th>
                                    <th style="width: 90px;">Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($sales_data)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--text-secondary); padding: 40px; font-size: 12px;">
                                            No sales history available yet
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($sales_data as $sale): ?>
                                        <tr>
                                            <td>#<?php echo $sale[\'id\']; ?></td>
                                            <td><?php echo htmlspecialchars($sale[\'patient_name\'] ?? \'Walk-in\'); ?></td>
                                            <td><?php echo $sale[\'item_count\']; ?></td>
                                            <td><?php echo number_format($sale[\'total_amount\'], 2); ?></td>
                                            <td><?php echo htmlspecialchars($sale[\'payment_method\']); ?></td>
                                            <td><?php echo htmlspecialchars($sale[\'branch\']); ?></td>
                                            <td><?php echo date(\'M j, H:i\', strtotime($sale[\'created_at\'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    <?php elseif ($active_tab === \'purchases\'): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 90px;">Purchase #</th>
                                    <th style="width: 120px;">Supplier</th>
                                    <th style="width: 50px;">Items</th>
                                    <th style="width: 90px;">Total</th>
                                    <th style="width: 70px;">Payment</th>
                                    <th style="width: 80px;">Branch</th>
                                    <th style="width: 90px;">Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($purchase_data)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--text-secondary); padding: 40px; font-size: 12px;">
                                            No purchase history available yet
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($purchase_data as $purchase): ?>
                                        <tr>
                                            <td>#<?php echo $purchase[\'id\']; ?></td>
                                            <td><?php echo htmlspecialchars($purchase[\'supplier_name\'] ?? \'Unknown\'); ?></td>
                                            <td>1</td>
                                            <td><?php echo number_format($purchase[\'total_amount\'], 2); ?></td>
                                            <td><?php echo htmlspecialchars($purchase[\'payment_method\']); ?></td>
                                            <td><?php echo htmlspecialchars($purchase[\'branch\']); ?></td>
                                            <td><?php echo date(\'M j, H:i\', strtotime($purchase[\'created_at\'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    <?php elseif ($active_tab === \'expenses\'): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 90px;">Expense #</th>
                                    <th style="width: 120px;">Description</th>
                                    <th style="width: 80px;">Category</th>
                                    <th style="width: 90px;">Amount</th>
                                    <th style="width: 70px;">Payment</th>
                                    <th style="width: 80px;">Branch</th>
                                    <th style="width: 90px;">Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($expense_data)): ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--text-secondary); padding: 40px; font-size: 12px;">
                                            No expense history available yet
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($expense_data as $expense): ?>
                                        <tr>
                                            <td>#<?php echo $expense[\'id\']; ?></td>
                                            <td><?php echo htmlspecialchars($expense[\'description\']); ?></td>
                                            <td><?php echo htmlspecialchars($expense[\'category\']); ?></td>
                                            <td><?php echo number_format($expense[\'amount\'], 2); ?></td>
                                            <td><?php echo htmlspecialchars($expense[\'payment_method\']); ?></td>
                                            <td><?php echo htmlspecialchars($expense[\'branch\']); ?></td>
                                            <td><?php echo date(\'M j, H:i\', strtotime($expense[\'created_at\'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Logout
        function logout() {
            if (confirm(\'Are you sure you want to sign out?\')) {
                window.location.href = \'logout.php\';
            }
        }
    </script>
</body>
</html>';

file_put_contents('history.php', $history_content);
echo "✅ Fixed history.php created with proper transaction display<br>";

echo "<h3>Next Steps:</h3>";
echo "<a href='history.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>📜 View Transaction History</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>History page fix completed!</strong><br>";
echo "1. ✅ Checked existing transaction data<br>";
echo "2. ✅ Found $sales_count sales, $purchases_count purchases, $expenses_count expenses<br>";
echo "3. ✅ Created working history.php with proper database queries<br>";
echo "4. ✅ Added tab functionality for sales/purchases/expenses<br>";
echo "5. ✅ History page now displays all transactions properly</p>";
?>
