<?php
/**
 * Edit Expense
 * 
 * Allows editing of existing expense transactions.
 */

require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('edit_expenses')) {
    handleError('You do not have permission to edit expenses');
}

// Get expense ID from URL
$expenseId = sanitize($_GET['id'] ?? '');

if (empty($expenseId)) {
    handleError('Expense ID is required');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Fetch expense details
$expenseQuery = "SELECT e.*, u.full_name as staff_name 
                FROM expenses e 
                LEFT JOIN users u ON e.staff_id = u.id 
                WHERE e.id = :expense_id";
$stmt = $db->prepare($expenseQuery);
$stmt->bindParam(':expense_id', $expenseId);
$stmt->execute();
$expense = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$expense) {
    handleError('Expense not found');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = sanitize($_POST['category'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $expense_date = sanitize($_POST['expense_date'] ?? '');
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    try {
        $db->beginTransaction();
        
        // Update expense details
        $updateExpense = "UPDATE expenses SET category = :category, description = :description, 
                        amount = :amount, expense_date = :expense_date, payment_method = :payment_method, 
                        notes = :notes WHERE id = :expense_id";
        $stmt = $db->prepare($updateExpense);
        $stmt->bindParam(':category', $category);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':amount', $amount);
        $stmt->bindParam(':expense_date', $expense_date);
        $stmt->bindParam(':payment_method', $payment_method);
        $stmt->bindParam(':notes', $notes);
        $stmt->bindParam(':expense_id', $expenseId);
        $stmt->execute();
        
        // Log activity
        $user = getCurrentUser();
        logActivity($user['id'], 'Expense Edited', "Expense EXP$expenseId updated", $_SESSION['branch'] ?? 'HQ');
        
        $db->commit();
        
        header('Location: expenses.php?success=Expense updated successfully');
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = 'Failed to update expense: ' . $e->getMessage();
    }
}

// Get user info
$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';

// Define expense categories
$expense_categories = [
    'Rent' => 'Rent',
    'Salaries' => 'Salaries',
    'Utilities' => 'Utilities',
    'Transportation' => 'Transportation',
    'Office Supplies' => 'Office Supplies',
    'Medical Supplies' => 'Medical Supplies',
    'Equipment' => 'Equipment',
    'Maintenance' => 'Maintenance',
    'Insurance' => 'Insurance',
    'Marketing' => 'Marketing',
    'Training' => 'Training',
    'Other' => 'Other'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Expense - EXP<?php echo htmlspecialchars($expenseId); ?></title>
    <style>
        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #f5f5f4;
            --text-primary: #1a1a1a;
            --text-secondary: #6b7280;
            --border: #e5e7eb;
            --red: #A32D2D;
            --red-dark: #7a1f1f;
            --radius-md: 8px;
            --radius-lg: 12px;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-primary);
            font-size: 13px;
            background: var(--bg-secondary);
            padding: 20px;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .title {
            font-size: 24px;
            font-weight: 700;
            color: var(--red);
            margin-bottom: 5px;
        }
        
        .subtitle {
            color: var(--text-secondary);
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 13px;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--red);
            box-shadow: 0 0 0 2px rgba(163, 45, 45, 0.1);
        }
        
        .btn {
            padding: 12px 20px;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
            font-weight: 600;
            border: 1px solid var(--border);
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: all 0.15s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn:hover {
            background: var(--bg-secondary);
        }
        
        .btn-primary {
            background: var(--red);
            color: #fff;
            border-color: var(--red);
        }
        
        .btn-primary:hover {
            background: var(--red-dark);
        }
        
        .btn-danger {
            background: var(--red);
            color: #fff;
            border-color: var(--red);
        }
        
        .btn-danger:hover {
            background: #7a1f1f;
        }
        
        .alert {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-color: #fecaca;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }
        
        .actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        .expense-summary {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .expense-summary h3 {
            color: var(--red);
            margin: 0 0 10px 0;
            font-size: 16px;
        }
        
        .expense-summary .amount {
            font-size: 20px;
            font-weight: bold;
            color: var(--red);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="title">Edit Expense</div>
            <div class="subtitle">Expense #EXP<?php echo htmlspecialchars($expenseId); ?></div>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <div class="expense-summary">
            <h3>Current Expense Details</h3>
            <div>Category: <strong><?php echo htmlspecialchars($expense['category']); ?></strong></div>
            <div>Description: <strong><?php echo htmlspecialchars($expense['description']); ?></strong></div>
            <div class="amount">Amount: <?php echo formatCurrency($expense['amount']); ?></div>
        </div>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <?php foreach ($expense_categories as $value => $label): ?>
                        <option value="<?php echo $value; ?>" 
                                <?php echo ($expense['category'] === $value) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <input type="text" id="description" name="description" 
                       value="<?php echo htmlspecialchars($expense['description']); ?>" 
                       required placeholder="Enter expense description">
            </div>
            
            <div class="form-group">
                <label for="amount">Amount (TZS)</label>
                <input type="number" id="amount" name="amount" 
                       value="<?php echo htmlspecialchars($expense['amount']); ?>" 
                       required min="0" step="0.01" placeholder="0.00">
            </div>
            
            <div class="form-group">
                <label for="expense_date">Expense Date</label>
                <input type="date" id="expense_date" name="expense_date" 
                       value="<?php echo htmlspecialchars($expense['expense_date']); ?>" 
                       required>
            </div>
            
            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method" required>
                    <option value="Cash" <?php echo ($expense['payment_method'] === 'Cash') ? 'selected' : ''; ?>>Cash</option>
                    <option value="Card" <?php echo ($expense['payment_method'] === 'Card') ? 'selected' : ''; ?>>Card</option>
                    <option value="Bank Transfer" <?php echo ($expense['payment_method'] === 'Bank Transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                    <option value="Mobile Money" <?php echo ($expense['payment_method'] === 'Mobile Money') ? 'selected' : ''; ?>>Mobile Money</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="notes">Notes (Optional)</label>
                <textarea id="notes" name="notes" rows="3" 
                          placeholder="Add additional notes about this expense"><?php echo htmlspecialchars($expense['notes'] ?? ''); ?></textarea>
            </div>
            
            <div class="actions">
                <button type="submit" class="btn btn-primary">💾 Update Expense</button>
                <a href="expenses.php" class="btn">❌ Cancel</a>
                <a href="delete_expense.php" class="btn btn-danger" onclick="return confirm('Delete this expense? This cannot be undone.');">🗑️ Delete Expense</a>
            </div>
        </form>
    </div>
</body>
</html>
