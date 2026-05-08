<?php
/**
 * Get Expense Receipt
 * 
 * Generates a printable receipt for a specific expense.
 */

require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('view_expenses')) {
    die('You do not have permission to view expenses');
}

// Get expense ID from URL
$expenseId = sanitize($_GET['id'] ?? '');

if (empty($expenseId)) {
    die('Expense ID is required');
}

// Initialize database connection
$database = new Database();
$pdo = $database->getConnection();

// Fetch expense details
$expenseQuery = "SELECT e.*, u.full_name as staff_name, u.phone as staff_phone 
                FROM expenses e 
                LEFT JOIN users u ON e.staff_id = u.id 
                WHERE e.id = :expense_id";
$stmt = $pdo->prepare($expenseQuery);
$stmt->bindParam(':expense_id', $expenseId);
$stmt->execute();
$expense = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$expense) {
    die('Expense not found');
}

// Get user info for receipt
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expense Receipt - <?php echo htmlspecialchars($expenseId); ?></title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background: #fff;
            font-size: 12px;
            line-height: 1.4;
        }
        
        .receipt {
            max-width: 400px;
            margin: 0 auto;
            border: 1px solid #ddd;
            padding: 20px;
            background: #fff;
        }
        
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #A32D2D;
            margin-bottom: 5px;
        }
        
        .company-info {
            font-size: 11px;
            color: #666;
        }
        
        .receipt-info {
            margin-bottom: 15px;
        }
        
        .receipt-info div {
            margin-bottom: 5px;
        }
        
        .expense-details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #A32D2D;
        }
        
        .expense-details h3 {
            margin: 0 0 10px 0;
            color: #A32D2D;
            font-size: 16px;
        }
        
        .expense-details .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 11px;
        }
        
        .expense-details .amount {
            font-size: 18px;
            font-weight: bold;
            color: #A32D2D;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
        }
        
        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 10px;
            color: #666;
        }
        
        @media print {
            body {
                padding: 0;
            }
            
            .receipt {
                border: none;
                box-shadow: none;
            }
            
            .no-print {
                display: none;
            }
        }
        
        .print-btn {
            background: #A32D2D;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 10px;
            font-size: 12px;
        }
        
        .print-btn:hover {
            background: #7a1f1f;
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 20px;">
        <button class="print-btn" onclick="window.print()">🖨️ Print Receipt</button>
        <button class="print-btn" onclick="window.close()">❌ Close</button>
    </div>
    
    <div class="receipt">
        <div class="header">
            <div class="logo">💰 Ebenezer Dispensary</div>
            <div class="company-info">
                Gairo HQ - Single Branch System<br>
                Tel: +255 123 456 789<br>
                Email: gairo@dispensary.com
            </div>
        </div>
        
        <div class="receipt-info">
            <div><strong>Expense #:</strong> EXP<?php echo htmlspecialchars($expense['id']); ?></div>
            <div><strong>Date:</strong> <?php echo date('M j, Y H:i', strtotime($expense['created_at'])); ?></div>
            <div><strong>Recorded by:</strong> <?php echo htmlspecialchars($user['full_name']); ?></div>
            <div><strong>Expense Date:</strong> <?php echo date('M j, Y', strtotime($expense['expense_date'])); ?></div>
            <div><strong>Payment Method:</strong> <?php echo htmlspecialchars($expense['payment_method']); ?></div>
        </div>
        
        <div class="expense-details">
            <h3>Expense Details</h3>
            <div class="detail-row">
                <span><strong>Category:</strong></span>
                <span><?php echo htmlspecialchars($expense['category']); ?></span>
            </div>
            <div class="detail-row">
                <span><strong>Description:</strong></span>
                <span><?php echo htmlspecialchars($expense['description']); ?></span>
            </div>
            <div class="detail-row">
                <span><strong>Staff:</strong></span>
                <span><?php echo htmlspecialchars($expense['staff_name'] ?? 'N/A'); ?></span>
            </div>
            <?php if (!empty($expense['staff_phone'])): ?>
                <div class="detail-row">
                    <span><strong>Staff Phone:</strong></span>
                    <span><?php echo htmlspecialchars($expense['staff_phone']); ?></span>
                </div>
            <?php endif; ?>
            <div class="amount">
                <strong>Amount: <?php echo formatCurrency($expense['amount']); ?></strong>
            </div>
        </div>
        
        <?php if (!empty($expense['notes'])): ?>
            <div style="margin-bottom: 15px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
                <strong>Notes:</strong> <?php echo htmlspecialchars($expense['notes']); ?>
            </div>
        <?php endif; ?>
        
        <div class="footer">
            <strong>Expense recorded successfully!</strong><br>
            This is an official expense record<br>
            <?php echo date('Y'); ?> © Ebenezer Dispensary
        </div>
    </div>
</body>
</html>
