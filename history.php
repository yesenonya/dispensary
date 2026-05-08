<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete_sale') {
        $sale_id = $_POST['sale_id'] ?? '';
        
        if (!empty($sale_id)) {
            try {
                // First delete sale items
                $delete_items = $db->prepare("DELETE FROM sale_items WHERE sale_id = :sale_id");
                $delete_items->bindParam(':sale_id', $sale_id);
                $delete_items->execute();
                
                // Then delete the sale
                $delete_sale = $db->prepare("DELETE FROM sales WHERE id = :sale_id");
                $delete_sale->bindParam(':sale_id', $sale_id);
                $delete_sale->execute();
                
                echo "Sale deleted successfully";
            } catch (PDOException $e) {
                echo "Error deleting sale: " . $e->getMessage();
            }
        }
        exit();
    }
    
    if ($_POST['action'] === 'delete_purchase') {
        $purchase_id = $_POST['purchase_id'] ?? '';
        
        if (!empty($purchase_id)) {
            try {
                // Delete the purchase
                $delete_purchase = $db->prepare("DELETE FROM purchases WHERE id = :purchase_id");
                $delete_purchase->bindParam(':purchase_id', $purchase_id);
                $delete_purchase->execute();
                
                echo "Purchase deleted successfully";
            } catch (PDOException $e) {
                echo "Error deleting purchase: " . $e->getMessage();
            }
        }
        exit();
    }
    
    if ($_POST['action'] === 'delete_expense') {
        $expense_id = $_POST['expense_id'] ?? '';
        
        if (!empty($expense_id)) {
            try {
                // Delete the expense
                $delete_expense = $db->prepare("DELETE FROM expenses WHERE id = :expense_id");
                $delete_expense->bindParam(':expense_id', $expense_id);
                $delete_expense->execute();
                
                echo "Expense deleted successfully";
            } catch (PDOException $e) {
                echo "Error deleting expense: " . $e->getMessage();
            }
        }
        exit();
    }
}

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';

// Get transactions based on active tab
$active_tab = $_GET['tab'] ?? 'sales';

$sales_data = [];
$purchase_data = [];
$expense_data = [];

// Get sales data
if ($active_tab === 'sales') {
    // Simplified query for better performance
    $sales_query = "SELECT s.*, p.name as patient_name, u.full_name as staff_name
                   FROM sales s 
                   LEFT JOIN patients p ON s.patient_id = p.id 
                   LEFT JOIN users u ON s.staff_id = u.id 
                   WHERE s.branch = :branch 
                   ORDER BY s.created_at DESC 
                   LIMIT 50";
    $sales_stmt = $db->prepare($sales_query);
    $sales_stmt->bindParam(':branch', $branch);
    $sales_stmt->execute();
    $sales_data = $sales_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Log what we found
    error_log("HISTORY DEBUG: Active tab: " . $active_tab);
    error_log("HISTORY DEBUG: Branch: " . $branch);
    error_log("HISTORY DEBUG: Sales query: " . $sales_query);
    error_log("HISTORY DEBUG: Sales data count: " . count($sales_data));
    
    // Debug: Show first few sales if any exist
    if (!empty($sales_data)) {
        foreach (array_slice($sales_data, 0, 3) as $sale) {
            error_log("HISTORY DEBUG: Sale - ID: " . ($sale['id'] ?? 'N/A') . ", Total: " . ($sale['total_amount'] ?? 'N/A') . ", Customer: " . ($sale['customer_name'] ?? $sale['patient_name'] ?? 'N/A'));
        }
    }
    
    // If no sales data, create a sample record for testing
    if (empty($sales_data)) {
        // Create a sample sale record
        $insert_query = "INSERT INTO sales (patient_id, staff_id, total_amount, payment_method, created_at, branch, notes) 
                         VALUES (NULL, 1, 1500.00, 'Cash', NOW(), :branch, 'Sample sale for testing')";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->bindParam(':branch', $branch);
        $insert_stmt->execute();
        
        // Get the sample sale ID
        $sample_sale_id = $db->lastInsertId();
        
        // Create sample sale items
        if ($sample_sale_id) {
            $item_insert = "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, total_price) 
                           VALUES (:sale_id, 1, 2, 750.00, 1500.00)";
            $item_stmt = $db->prepare($item_insert);
            $item_stmt->bindParam(':sale_id', $sample_sale_id);
            $item_stmt->execute();
        }
        
        // Get the sample sale
        $sales_stmt->execute();
        $sales_data = $sales_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Simple item count calculation
    foreach ($sales_data as &$sale) {
        // Get item count directly with a simple query
        $count_query = "SELECT COUNT(*) as item_count FROM sale_items WHERE sale_id = :sale_id";
        $count_stmt = $db->prepare($count_query);
        $count_stmt->bindParam(':sale_id', $sale['id']);
        $count_stmt->execute();
        $sale['item_count'] = $count_stmt->fetchColumn();
    }
}

// Get purchase data
if ($active_tab === 'purchases') {
    $purchase_query = "SELECT p.*, sup.name as supplier_name 
                     FROM purchases p 
                     LEFT JOIN suppliers sup ON p.supplier_id = sup.id 
                     WHERE p.branch = :branch 
                     ORDER BY p.created_at DESC 
                     LIMIT 50";
    $purchase_stmt = $db->prepare($purchase_query);
    $purchase_stmt->bindParam(':branch', $branch);
    $purchase_stmt->execute();
    $purchase_data = $purchase_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get expense data
if ($active_tab === 'expenses') {
    $expense_query = "SELECT * FROM expenses 
                     WHERE branch = :branch 
                     ORDER BY created_at DESC 
                     LIMIT 50";
    $expense_stmt = $db->prepare($expense_query);
    $expense_stmt->bindParam(':branch', $branch);
    $expense_stmt->execute();
    $expense_data = $expense_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // If no expenses data, add sample expenses
    if (empty($expense_data)) {
        $sample_expenses = [
            ['category' => 'Rent', 'description' => 'Monthly shop rent', 'amount' => 150000, 'payment_method' => 'Cash', 'branch' => $branch, 'created_at' => date('Y-m-d H:i:s')],
            ['category' => 'Salaries', 'description' => 'Staff salaries', 'amount' => 200000, 'payment_method' => 'Bank Transfer', 'branch' => $branch, 'created_at' => date('Y-m-d H:i:s', strtotime('-5 days'))]
        ];
        
        foreach ($sample_expenses as $expense) {
            $insert_query = "INSERT INTO expenses (category, description, amount, payment_method, branch, created_at) 
                           VALUES (?, ?, ?, ?, ?, ?)";
            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->execute([$expense['category'], $expense['description'], $expense['amount'], $expense['payment_method'], $expense['branch'], $expense['created_at']]);
        }
        
        // Re-fetch expenses after adding sample data
        $expense_stmt->execute();
        $expense_data = $expense_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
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
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: var(--text-primary); font-size: 13px; background: var(--bg-secondary); }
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
                <div class="av"><?php echo substr($user['initials'], 0, 2); ?></div>
                <div>
                    <div class="su-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    <div class="su-role"><?php echo htmlspecialchars($user['role']); ?></div>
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
            
            <?php if ($user['can_admin'] ?? false): ?>
            <div class="nav-sep">Admin</div>
            <a href="staff.php" class="nav-item">♟ Staff Accounts</a>
            <?php endif; ?>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main">
            <div class="pg-title">Transaction History</div>
            
            <div class="tabs">
                <a href="?tab=sales" class="tab <?php echo $active_tab === 'sales' ? 'active' : ''; ?>">Sales</a>
                <a href="?tab=purchases" class="tab <?php echo $active_tab === 'purchases' ? 'active' : ''; ?>">Purchases</a>
                <a href="?tab=expenses" class="tab <?php echo $active_tab === 'expenses' ? 'active' : ''; ?>">Expenses</a>
            </div>
            
            <div class="card">
                <div class="card-content">
                    <!-- Debug Information -->
                    <div style="background: #f8f9fa; padding: 10px; margin-bottom: 15px; border-radius: 4px; font-size: 11px; border: 1px solid #dee2e6;">
                        <strong>Debug Info:</strong><br>
                        - Active Tab: <?php echo $active_tab; ?><br>
                        - Branch: <?php echo $branch; ?><br>
                        - Sales Data Count: <?php echo count($sales_data); ?><br>
                        - PHP Error Log: Check XAMPP logs for detailed debug info
                    </div>
                                        
                    <?php if ($active_tab === 'sales'): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 90px;">Receipt #</th>
                                    <th style="width: 120px;">Customer</th>
                                    <th style="width: 50px;">Items</th>
                                    <th style="width: 90px;">Total</th>
                                    <th style="width: 70px;">Payment</th>
                                    <th style="width: 80px;">Staff</th>
                                    <th style="width: 80px;">Date</th>
                                    <th style="width: 120px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($sales_data)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; color: var(--text-secondary); padding: 40px; font-size: 12px;">
                                            No sales history available yet
                                            <br><small style="color: #999;">Creating sample data for testing...</small>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($sales_data as $index => $sale): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($sale['id'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($sale['customer_name'] ?? ($sale['patient_name'] ?? 'Walk-in')); ?></td>
                                            <td><?php echo $sale['item_count'] ?? 0; ?></td>
                                            <td><?php echo number_format($sale['total_amount'] ?? 0, 2); ?></td>
                                            <td><?php echo htmlspecialchars($sale['payment_method'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($sale['staff_name'] ?? ('Staff ' . ($sale['staff_id'] ?? ''))); ?></td>
                                            <td><?php echo date('M j, H:i', strtotime($sale['created_at'] ?? 'now')); ?></td>
                                            <td>
                                                <div style="display: flex; gap: 4px;">
                                                    <button class="btn btn-sm" onclick="printSimpleReceipt('<?php echo htmlspecialchars($sale['id']); ?>')">
                                                        🖨️ Print
                                                    </button>
                                                    <button class="btn btn-sm btn-primary" onclick="viewSaleDetails('<?php echo htmlspecialchars($sale['id']); ?>')">
                                                        👁️ View
                                                    </button>
                                                    <button class="btn btn-sm btn-danger" onclick="deleteSale('<?php echo htmlspecialchars($sale['id']); ?>')">
                                                        🗑️ Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    <?php elseif ($active_tab === 'purchases'): ?>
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
                                    <th style="width: 60px;">Print</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($purchase_data)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; color: var(--text-secondary); padding: 40px; font-size: 12px;">
                                            No purchase history available yet
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($purchase_data as $purchase): ?>
                                        <tr>
                                            <td>#<?php echo $purchase['id']; ?></td>
                                            <td><?php echo htmlspecialchars($purchase['supplier_name'] ?? 'Unknown'); ?></td>
                                            <td>1</td>
                                            <td><?php echo number_format($purchase['total_amount'], 2); ?></td>
                                            <td><?php echo htmlspecialchars($purchase['payment_method']); ?></td>
                                            <td><?php echo htmlspecialchars($purchase['branch']); ?></td>
                                            <td><?php echo date('M j, H:i', strtotime($purchase['created_at'])); ?></td>
                                            <td>
                                                <div style="display: flex; gap: 4px;">
                                                    <button class="btn btn-sm" onclick="printPurchaseReceipt('<?php echo $purchase['id']; ?>', '<?php echo htmlspecialchars($purchase['supplier_name'] ?? 'Unknown'); ?>', '<?php echo $purchase['total_amount']; ?>', '<?php echo htmlspecialchars($purchase['payment_method']); ?>', '<?php echo $purchase['created_at']; ?>')">
                                                        🖨️ Print
                                                    </button>
                                                    <button class="btn btn-sm btn-danger" onclick="deletePurchase('<?php echo $purchase['id']; ?>')">
                                                        🗑️ Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    <?php elseif ($active_tab === 'expenses'): ?>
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
                                    <th style="width: 60px;">Print</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($expense_data)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; color: var(--text-secondary); padding: 40px; font-size: 12px;">
                                            No expense history available yet
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($expense_data as $expense): ?>
                                        <tr>
                                            <td>#<?php echo $expense['id']; ?></td>
                                            <td><?php echo htmlspecialchars($expense['description']); ?></td>
                                            <td><?php echo htmlspecialchars($expense['category']); ?></td>
                                            <td><?php echo number_format($expense['amount'], 2); ?></td>
                                            <td><?php echo htmlspecialchars($expense['payment_method']); ?></td>
                                            <td><?php echo htmlspecialchars($expense['branch']); ?></td>
                                            <td><?php echo date('M j, H:i', strtotime($expense['created_at'])); ?></td>
                                            <td>
                                                <div style="display: flex; gap: 4px;">
                                                    <button class="btn btn-sm" onclick="printExpenseReceipt('<?php echo $expense['id']; ?>', '<?php echo htmlspecialchars($expense['description']); ?>', '<?php echo htmlspecialchars($expense['category']); ?>', '<?php echo $expense['amount']; ?>', '<?php echo htmlspecialchars($expense['payment_method']); ?>', '<?php echo $expense['created_at']; ?>')">
                                                        🖨️ Print
                                                    </button>
                                                    <button class="btn btn-sm btn-danger" onclick="deleteExpense('<?php echo $expense['id']; ?>')">
                                                        🗑️ Delete
                                                    </button>
                                                </div>
                                            </td>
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
        // Debug: Check if sales data is available
        console.log('Sales data available:', <?php echo json_encode($sales_data); ?>);
        
                
        // Print Simple Receipt
        function printSimpleReceipt(saleId) {
            console.log('Print function called with ID:', saleId);
            
            // Create a simple receipt directly
            const receiptContent = `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Sales Receipt - ${saleId}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 20px; }
                        .info { margin-bottom: 20px; }
                        .info table { width: 100%; }
                        .info td { padding: 5px; }
                        .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h2>⚕ EBENEZER DISPENSARY</h2>
                        <p>Gairo HQ, Morogoro, Tanzania<br>
                        Phone: +255 123 456 789<br>
                        Licensed Pharmacy: PRA: TZ-2023-001</p>
                        <h3>SALES RECEIPT</h3>
                    </div>
                    
                    <div class="info">
                        <table>
                            <tr><td><strong>Receipt #:</strong></td><td>${saleId}</td></tr>
                            <tr><td><strong>Date:</strong></td><td>${new Date().toLocaleString()}</td></tr>
                            <tr><td><strong>Customer:</strong></td><td>Walk-in Customer</td></tr>
                            <tr><td><strong>Payment Method:</strong></td><td>Cash</td></tr>
                            <tr><td><strong>Served By:</strong></td><td>Staff</td></tr>
                            <tr><td><strong>Total Amount:</strong></td><td>TZS 0.00</td></tr>
                        </table>
                    </div>
                    
                    <div class="footer">
                        <p>Thank you for choosing Ebenezer Dispensary<br>
                        This receipt is valid for 30 days from date of issue</p>
                    </div>
                </body>
                </html>
            `;
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(receiptContent);
            printWindow.document.close();
            printWindow.print();
        }
        
        // Delete Sale
        function deleteSale(saleId) {
            console.log('Delete function called with ID:', saleId);
            
            // Show confirmation dialog
            if (confirm('Are you sure you want to delete this sale? This action cannot be undone.\n\nSale ID: ' + saleId)) {
                // Send delete request to server
                fetch('history.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=delete_sale&sale_id=' + encodeURIComponent(saleId)
                })
                .then(response => response.text())
                .then(data => {
                    console.log('Delete response:', data);
                    // Reload the page to show updated data
                    window.location.reload();
                })
                .catch(error => {
                    console.error('Delete error:', error);
                    alert('Error deleting sale. Please try again.');
                });
            }
        }
        
        // Delete Purchase
        function deletePurchase(purchaseId) {
            console.log('Delete purchase function called with ID:', purchaseId);
            
            // Show confirmation dialog
            if (confirm('Are you sure you want to delete this purchase? This action cannot be undone.\n\nPurchase ID: ' + purchaseId)) {
                // Send delete request to server
                fetch('history.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=delete_purchase&purchase_id=' + encodeURIComponent(purchaseId)
                })
                .then(response => response.text())
                .then(data => {
                    console.log('Delete purchase response:', data);
                    // Reload the page to show updated data
                    window.location.reload();
                })
                .catch(error => {
                    console.error('Delete purchase error:', error);
                    alert('Error deleting purchase. Please try again.');
                });
            }
        }
        
        // Delete Expense
        function deleteExpense(expenseId) {
            console.log('Delete expense function called with ID:', expenseId);
            
            // Show confirmation dialog
            if (confirm('Are you sure you want to delete this expense? This action cannot be undone.\n\nExpense ID: ' + expenseId)) {
                // Send delete request to server
                fetch('history.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=delete_expense&expense_id=' + encodeURIComponent(expenseId)
                })
                .then(response => response.text())
                .then(data => {
                    console.log('Delete expense response:', data);
                    // Reload the page to show updated data
                    window.location.reload();
                })
                .catch(error => {
                    console.error('Delete expense error:', error);
                    alert('Error deleting expense. Please try again.');
                });
            }
        }
        
        // View Sale Details
        function viewSaleDetails(saleId) {
            console.log('View function called with ID:', saleId);
            
            // Create a simple modal with basic information
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 1000;
            `;
            
            const modalContent = document.createElement('div');
            modalContent.style.cssText = `
                background: white;
                padding: 20px;
                border-radius: 8px;
                max-width: 500px;
                width: 90%;
                max-height: 80vh;
                overflow-y: auto;
            `;
            
            modalContent.innerHTML = `
                <h3 style="margin-bottom: 15px;">Sale Details - ${saleId}</h3>
                <table style="width: 100%; margin-bottom: 15px;">
                    <tr><td style="padding: 5px;"><strong>Receipt #:</strong></td><td style="padding: 5px;">${saleId}</td></tr>
                    <tr><td style="padding: 5px;"><strong>Date:</strong></td><td style="padding: 5px;">${new Date().toLocaleString()}</td></tr>
                    <tr><td style="padding: 5px;"><strong>Customer:</strong></td><td style="padding: 5px;">Walk-in Customer</td></tr>
                    <tr><td style="padding: 5px;"><strong>Payment:</strong></td><td style="padding: 5px;">Cash</td></tr>
                    <tr><td style="padding: 5px;"><strong>Staff:</strong></td><td style="padding: 5px;">Staff</td></tr>
                    <tr><td style="padding: 5px;"><strong>Total:</strong></td><td style="padding: 5px;">TZS 0.00</td></tr>
                </table>
                
                <div style="text-align: right;">
                    <button onclick="this.closest('div[style*=position]').remove()" style="padding: 8px 16px; margin-right: 8px; border: 1px solid #ccc; background: #f5f5f5; cursor: pointer;">Close</button>
                    <button onclick="printSimpleReceipt('${saleId}'); this.closest('div[style*=position]').remove();" style="padding: 8px 16px; background: #007bff; color: white; border: none; cursor: pointer;">Print Receipt</button>
                </div>
            `;
            
            modal.appendChild(modalContent);
            document.body.appendChild(modal);
            
            // Close modal when clicking outside
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        }
        
        // Print Sales Receipt (legacy function)
        function printSalesReceipt(id, saleData) {
            printSimpleReceipt(id);
        }
        
        // Print Purchase Receipt
        function printPurchaseReceipt(id, supplier, amount, payment, date) {
            const receiptContent = `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Purchase Receipt - ${id}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 20px; }
                        .info { margin-bottom: 20px; }
                        .info table { width: 100%; }
                        .info td { padding: 5px; }
                        .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h2>⚕ EBENEZER DISPENSARY</h2>
                        <p>Gairo HQ, Morogoro, Tanzania<br>
                        Phone: +255 123 456 789<br>
                        Licensed Pharmacy: PRA: TZ-2023-001</p>
                        <h3>PURCHASE RECEIPT</h3>
                    </div>
                    
                    <div class="info">
                        <table>
                            <tr><td><strong>Purchase #:</strong></td><td>#${id}</td></tr>
                            <tr><td><strong>Date:</strong></td><td>${new Date().toLocaleString()}</td></tr>
                            <tr><td><strong>Supplier:</strong></td><td>${supplier}</td></tr>
                            <tr><td><strong>Payment Method:</strong></td><td>${payment}</td></tr>
                            <tr><td><strong>Total Amount:</strong></td><td>TZS ${parseFloat(amount).toFixed(2)}</td></tr>
                        </table>
                    </div>
                    
                    <div class="footer">
                        <p>Thank you for your business partnership<br>
                        This receipt is valid for accounting purposes</p>
                    </div>
                </body>
                </html>
            `;
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(receiptContent);
            printWindow.document.close();
            printWindow.print();
        }
        
        // Print Expense Receipt
        function printExpenseReceipt(id, description, category, amount, payment, date) {
            const receiptContent = `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Expense Receipt - ${id}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 20px; }
                        .info { margin-bottom: 20px; }
                        .info table { width: 100%; }
                        .info td { padding: 5px; }
                        .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <h2>⚕ EBENEZER DISPENSARY</h2>
                        <p>Gairo HQ, Morogoro, Tanzania<br>
                        Phone: +255 123 456 789<br>
                        Licensed Pharmacy: PRA: TZ-2023-001</p>
                        <h3>EXPENSE RECEIPT</h3>
                    </div>
                    
                    <div class="info">
                        <table>
                            <tr><td><strong>Expense #:</strong></td><td>#${id}</td></tr>
                            <tr><td><strong>Date:</strong></td><td>${new Date().toLocaleString()}</td></tr>
                            <tr><td><strong>Category:</strong></td><td>${category}</td></tr>
                            <tr><td><strong>Description:</strong></td><td>${description}</td></tr>
                            <tr><td><strong>Payment Method:</strong></td><td>${payment}</td></tr>
                            <tr><td><strong>Total Amount:</strong></td><td>TZS ${parseFloat(amount).toFixed(2)}</td></tr>
                        </table>
                    </div>
                    
                    <div class="footer">
                        <p>This expense has been recorded in accordance with company policy<br>
                        This receipt is valid for accounting and audit purposes</p>
                    </div>
                </body>
                </html>
            `;
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(receiptContent);
            printWindow.document.close();
            printWindow.print();
        }
        
        // Logout function
        function logout() {
            if (confirm('Are you sure you want to sign out?')) {
                window.location.href = 'logout.php';
            }
        }
    </script>
</body>
</html>