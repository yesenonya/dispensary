<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('manage_expenses')) {
    handleError('You do not have permission to manage expenses');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_expense') {
        try {
            $category = sanitize($_POST['category'] ?? '');
            $amount = floatval($_POST['amount'] ?? 0);
            $description = sanitize($_POST['description'] ?? '');
            $expense_date = sanitize($_POST['expense_date'] ?? '');
            $payment_method = sanitize($_POST['payment_method'] ?? '');
            $notes = sanitize($_POST['notes'] ?? '');
            
            // Validation
            $errors = [];
            if (empty($category)) $errors[] = "Category is required";
            if ($amount <= 0) $errors[] = "Amount must be greater than 0";
            if (empty($description)) $errors[] = "Description is required";
            if (empty($expense_date)) $errors[] = "Date is required";
            if (empty($payment_method)) $errors[] = "Payment method is required";
            
            if (!empty($errors)) {
                $_SESSION['error'] = implode(', ', $errors);
                header('Location: expenses.php');
                exit;
            }
            
            // Get current user
            $user = getCurrentUser();
            $branch = $_SESSION['branch'] ?? 'HQ';
            
            // Insert expense (auto-increment ID)
            $query = "INSERT INTO expenses (category, description, amount, payment_method, expense_date, staff_id, branch, notes) 
                     VALUES (:category, :description, :amount, :payment_method, :expense_date, :staff_id, :branch, :notes)";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':category', $category);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':amount', $amount);
            $stmt->bindParam(':payment_method', $payment_method);
            $stmt->bindParam(':expense_date', $expense_date);
            $stmt->bindParam(':staff_id', $user['id']);
            $stmt->bindParam(':branch', $branch);
            $stmt->bindParam(':notes', $notes);
            
            if ($stmt->execute()) {
                $expense_id = $db->lastInsertId();
                $_SESSION['success'] = "Expense recorded successfully! ID: EXP$expense_id";
            } else {
                $_SESSION['error'] = "Failed to record expense";
            }
            
        } catch (Exception $e) {
            $_SESSION['error'] = "Error: " . $e->getMessage();
        }
        
        header('Location: expenses.php');
        exit;
    }
}

// Get recent expenses
$expenses_query = "SELECT e.*, u.full_name as staff_name, CONCAT('EXP', e.id) as expense_id_formatted FROM expenses e 
                 LEFT JOIN users u ON e.staff_id = u.id 
                 ORDER BY e.created_at DESC LIMIT 10";
$expenses_stmt = $db->prepare($expenses_query);
$expenses_stmt->execute();
$recent_expenses = $expenses_stmt->fetchAll();

// Get expense totals
$total_query = "SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total FROM expenses";
$total_stmt = $db->prepare($total_query);
$total_stmt->execute();
$totals = $total_stmt->fetch();

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses - <?php echo APP_NAME; ?></title>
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
        .nav-item { display: flex; align-items: center; gap: 8px; padding: 7px 16px; font-size: 12px; cursor: pointer; color: var(--text-secondary); border-left: 3px solid transparent; transition: all 0.15s; text-decoration: none; }
        .nav-item:hover { background: var(--bg-primary); color: var(--text-primary); }
        .nav-item.active { background: var(--bg-primary); color: var(--green); font-weight: 600; border-left-color: var(--green); }

        /* MAIN */
        .main { flex: 1; margin-left: 195px; padding: 20px; min-height: 100vh; }
        .pg-title { font-size: 18px; font-weight: 700; margin-bottom: 16px; }

        /* METRICS */
        .metric-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px; }
        .mc { background: var(--bg-primary); border-radius: var(--radius-md); padding: 16px; border: 1px solid var(--border); }
        .mc-label { font-size: 10px; color: var(--text-secondary); margin-bottom: 6px; font-weight: 500; text-transform: uppercase; letter-spacing: .04em; }
        .mc-val { font-size: 20px; font-weight: 700; }
        .red { color: var(--red); }
        .amber { color: var(--amber); }

        /* FORMS */
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 11px; color: var(--text-secondary); font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 6px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 8px 12px; font-size: 12px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg-primary); color: var(--text-primary); transition: border-color 0.15s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--green); box-shadow: 0 0 0 2px rgba(29,158,117,0.12); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        /* BUTTONS */
        .btn { padding: 8px 16px; border-radius: var(--radius-sm); font-size: 12px; cursor: pointer; font-weight: 600; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary); transition: all 0.15s; text-decoration: none; display: inline-block; }
        .btn:hover { background: var(--bg-secondary); }
        .btn-primary { background: var(--green); color: #fff; border-color: var(--green); }
        .btn-primary:hover { background: var(--green-dark); }

        /* CARDS */
        .card { background: var(--bg-primary); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 20px; margin-bottom: 20px; }
        .card-title { font-size: 12px; font-weight: 700; color: var(--text-secondary); margin-bottom: 16px; text-transform: uppercase; letter-spacing: .05em; }

        /* TABLE */
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th { text-align: left; padding: 8px; font-size: 10px; font-weight: 700; color: var(--text-secondary); border-bottom: 1px solid var(--border); text-transform: uppercase; letter-spacing: 0.04em; }
        td { padding: 8px; border-bottom: 1px solid var(--border); }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f9f9f8; }

        /* LAYOUT */
        .g2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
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
                <div class="av"><?php echo htmlspecialchars($user['initials']); ?></div>
                <div>
                    <div class="su-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    <div class="su-role"><?php echo htmlspecialchars($user['role']); ?></div>
                </div>
            </div>
            
            <div style="flex:1;overflow-y:auto">
                <div class="nav-sep">Operations</div>
                <a href="index.php" class="nav-item">◈ Dashboard</a>
                <a href="sales.php" class="nav-item">↑ Sales (POS)</a>
                <a href="purchases.php" class="nav-item">↓ Purchases</a>
                <a href="expenses.php" class="nav-item active">$ Expenses</a>
                
                <div class="nav-sep">Clinical</div>
                <a href="patients.php" class="nav-item">♥ Patients</a>
                <a href="prescriptions.php" class="nav-item">Rx Prescriptions</a>
                
                <div class="nav-sep">Management</div>
                <a href="inventory.php" class="nav-item">▦ Inventory</a>
                <a href="expiry.php" class="nav-item">⚠ Expiry Alerts</a>
                <a href="suppliers.php" class="nav-item">◎ Suppliers</a>
                <a href="reports.php" class="nav-item">◫ Reports</a>
                <a href="history.php" class="nav-item">≡ History</a>
                <a href="branches.php" class="nav-item">⊞ Branches</a>
                
                <?php if ($user['can_admin'] ?? false): ?>
                <div class="nav-sep">Admin</div>
                <a href="staff.php" class="nav-item">♟ Staff Accounts</a>
                <?php endif; ?>
            </div>
            
            <div style="padding: 10px 14px; border-top: 1px solid var(--border); margin-top: auto;">
                <button class="btn btn-r btn-sm" style="width:100%" onclick="logout()">Sign out</button>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main">
            <div class="pg-title">Expense Tracking</div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div style="background: #d1fae5; color: #065f46; padding: 12px; border-radius: 6px; margin-bottom: 16px; border: 1px solid #10b981;">
                    <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div style="background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 16px; border: 1px solid #ef4444;">
                    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <div class="g2">
                <div class="card">
                    <div class="card-title">Record Expense</div>
                    <form id="expenseForm" method="POST">
                        <input type="hidden" name="action" value="add_expense">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="category">Category</label>
                                <select id="category" name="category" required>
                                    <option value="Rent">Rent</option>
                                    <option value="Salaries">Salaries</option>
                                    <option value="Utilities (water/electricity)">Utilities (water/electricity)</option>
                                    <option value="Internet & phone">Internet & phone</option>
                                    <option value="Transport & delivery">Transport & delivery</option>
                                    <option value="Equipment maintenance">Equipment maintenance</option>
                                    <option value="Licensing & permits">Licensing & permits</option>
                                    <option value="Cleaning & supplies">Cleaning & supplies</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="amount">Amount (TZS)</label>
                                <input type="number" id="amount" name="amount" placeholder="e.g. 500000" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <input type="text" id="description" name="description" placeholder="e.g. Monthly rent — May 2026" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">Notes (Optional)</label>
                            <textarea id="notes" name="notes" rows="2" placeholder="Additional notes or details..."></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="date">Date</label>
                                <input type="date" id="date" name="expense_date" required>
                            </div>
                            <div class="form-group">
                                <label for="payment">Paid By</label>
                                <select id="payment" name="payment_method" required>
                                    <option>Cash</option>
                                    <option>Bank transfer</option>
                                    <option>M-Pesa</option>
                                    <option>Cheque</option>
                                </select>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 8px;">
                            <button type="submit" class="btn btn-primary">Record Expense</button>
                            <button type="button" class="btn" onclick="clearExpenseForm()">Clear</button>
                        </div>
                    </form>
                </div>
                
                <div class="card">
                    <div class="metric-grid" style="grid-template-columns:1fr 1fr;margin-bottom:12px">
                        <div class="mc">
                            <div class="mc-label">Total Expenses</div>
                            <div class="mc-val red"><?php echo formatCurrency($totals['total']); ?></div>
                        </div>
                        <div class="mc">
                            <div class="mc-label">Total Count</div>
                            <div class="mc-val amber"><?php echo $totals['count']; ?></div>
                        </div>
                    </div>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Expense #</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Staff</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recent_expenses)): ?>
                                <?php foreach ($recent_expenses as $expense): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y H:i', strtotime($expense['created_at'])); ?></td>
                                        <td><strong><?php echo htmlspecialchars($expense['expense_id_formatted']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($expense['category']); ?></td>
                                        <td><?php echo htmlspecialchars($expense['description']); ?></td>
                                        <td style="font-weight: 600; color: #A32D2D;">
                                            <?php echo formatCurrency($expense['amount']); ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($expense['staff_name'] ?? 'N/A'); ?></td>
                                        <td>
                                            <div class="action-buttons" style="display: flex; gap: 5px;">
                                                <button class="btn btn-sm btn-primary" onclick="viewExpense('<?php echo $expense['id']; ?>')" title="View Expense">
                                                    👁️ View
                                                </button>
                                                <button class="btn btn-sm btn-secondary" onclick="editExpense('<?php echo $expense['id']; ?>')" title="Edit Expense">
                                                    ✏️ Edit
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="deleteExpense('<?php echo $expense['id']; ?>')" title="Delete Expense">
                                                    🗑️ Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: var(--text-secondary); padding: 20px;">
                                        No expenses recorded yet
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <div style="margin-top: 15px; text-align: right;">
                        <a href="history.php?type=expenses" class="btn btn-secondary">View All Expense History →</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Set today's date as default
        document.getElementById('date').valueAsDate = new Date();
        
        // Form submission
        document.getElementById('expenseForm').addEventListener('submit', function(e) {
            // Let the form submit normally to the backend
            // No need to prevent default - we want the POST request to go through
        });
        
        // Clear expense form
        function clearExpenseForm() {
            if (confirm('Are you sure you want to clear the form?')) {
                document.getElementById('expenseForm').reset();
                document.getElementById('date').valueAsDate = new Date();
            }
        }
        
        // View Expense Receipt
        function viewExpense(expenseId) {
            const receiptWindow = window.open('', '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
            
            fetch('get_expense_receipt.php?id=' + expenseId)
                .then(response => response.text())
                .then(html => {
                    receiptWindow.document.write(html);
                    receiptWindow.document.close();
                    receiptWindow.focus();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load expense receipt');
                });
        }
        
        // Edit Expense
        function editExpense(expenseId) {
            if (confirm('Edit this expense? This will allow you to modify the expense details.')) {
                // Redirect to edit page or open edit modal
                window.location.href = 'edit_expense.php?id=' + expenseId;
            }
        }
        
        // Delete Expense
        function deleteExpense(expenseId) {
            if (confirm('Are you sure you want to delete this expense? This action cannot be undone.')) {
                if (confirm('WARNING: Deleting this expense will permanently remove it from the system and affect financial records. Continue?')) {
                    fetch('delete_expense.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            'expense_id': expenseId
                        })
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            alert('Expense deleted successfully!');
                            location.reload(); // Refresh the page to show updated list
                        } else {
                            alert('Error deleting expense: ' + result.error);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to delete expense');
                    });
                }
            }
        }
        
        // Logout
        function logout() {
            if (confirm('Are you sure you want to sign out?')) {
                window.location.href = 'logout.php';
            }
        }
    </script>
</body>
</html>
