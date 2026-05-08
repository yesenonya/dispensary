<?php
/**
 * Get Purchase Receipt
 * 
 * Generates a printable receipt for a specific purchase.
 */

require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('view_purchases')) {
    die('You do not have permission to view purchases');
}

// Get purchase ID from URL
$purchaseId = sanitize($_GET['id'] ?? '');

if (empty($purchaseId)) {
    die('Purchase ID is required');
}

// Initialize database connection
$database = new Database();
$pdo = $database->getConnection();

// Fetch purchase details
$purchaseQuery = "SELECT p.*, s.name as supplier_name, s.phone as supplier_phone, s.email as supplier_email 
                 FROM purchases p 
                 LEFT JOIN suppliers s ON p.supplier_id = s.id 
                 WHERE p.id = :purchase_id";
$stmt = $pdo->prepare($purchaseQuery);
$stmt->bindParam(':purchase_id', $purchaseId);
$stmt->execute();
$purchase = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$purchase) {
    die('Purchase not found');
}

// Fetch purchase items
$itemsQuery = "SELECT pi.*, pr.category 
              FROM purchase_items pi 
              LEFT JOIN products pr ON pi.product_id = pr.id 
              WHERE pi.purchase_id = :purchase_id";
$stmt = $pdo->prepare($itemsQuery);
$stmt->bindParam(':purchase_id', $purchaseId);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user info for receipt
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Receipt - <?php echo htmlspecialchars($purchaseId); ?></title>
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
            color: #1D9E75;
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
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        
        .items-table th {
            border-bottom: 1px solid #333;
            padding: 5px;
            text-align: left;
            font-weight: bold;
            font-size: 11px;
        }
        
        .items-table td {
            padding: 5px;
            font-size: 11px;
        }
        
        .totals {
            border-top: 2px solid #333;
            padding-top: 10px;
            margin-bottom: 15px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 11px;
        }
        
        .grand-total {
            font-weight: bold;
            font-size: 13px;
            border-top: 1px solid #ccc;
            padding-top: 5px;
            margin-top: 5px;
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
            background: #1D9E75;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 10px;
            font-size: 12px;
        }
        
        .print-btn:hover {
            background: #0F6E56;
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
            <div class="logo">📦 Ebenezer Dispensary</div>
            <div class="company-info">
                Gairo HQ - Single Branch System<br>
                Tel: +255 123 456 789<br>
                Email: gairo@dispensary.com
            </div>
        </div>
        
        <div class="receipt-info">
            <div><strong>Purchase #:</strong> <?php echo htmlspecialchars($purchase['id']); ?></div>
            <div><strong>Date:</strong> <?php echo date('M j, Y H:i', strtotime($purchase['created_at'])); ?></div>
            <div><strong>Recorded by:</strong> <?php echo htmlspecialchars($user['full_name']); ?></div>
            <div><strong>Supplier:</strong> <?php echo htmlspecialchars($purchase['supplier_name'] ?: 'Unknown'); ?></div>
            <?php if (!empty($purchase['supplier_phone'])): ?>
                <div><strong>Supplier Phone:</strong> <?php echo htmlspecialchars($purchase['supplier_phone']); ?></div>
            <?php endif; ?>
            <div><strong>Payment:</strong> <?php echo htmlspecialchars($purchase['payment_method']); ?></div>
        </div>
        
        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td><?php echo formatCurrency($item['unit_price']); ?></td>
                        <td><?php echo formatCurrency($item['total_price']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="totals">
            <div class="total-row">
                <span>Subtotal:</span>
                <span><?php echo formatCurrency($purchase['subtotal'] ?? $purchase['total_amount']); ?></span>
            </div>
            <?php if (($purchase['vat_amount'] ?? 0) > 0): ?>
                <div class="total-row">
                    <span>VAT (18%):</span>
                    <span><?php echo formatCurrency($purchase['vat_amount']); ?></span>
                </div>
            <?php endif; ?>
            <div class="total-row grand-total">
                <span><strong>TOTAL PAID:</strong></span>
                <span><strong><?php echo formatCurrency($purchase['total_amount']); ?></strong></span>
            </div>
        </div>
        
        <?php if (!empty($purchase['notes'])): ?>
            <div style="margin-bottom: 15px; padding: 10px; background: #f8f9fa; border-radius: 4px;">
                <strong>Notes:</strong> <?php echo htmlspecialchars($purchase['notes']); ?>
            </div>
        <?php endif; ?>
        
        <div class="footer">
            <strong>Purchase recorded successfully!</strong><br>
            Thank you for your business<br>
            <?php echo date('Y'); ?> © Ebenezer Dispensary
        </div>
    </div>
</body>
</html>
