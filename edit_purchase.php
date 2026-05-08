<?php
/**
 * Edit Purchase
 * 
 * Allows editing of existing purchase transactions.
 */

require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('edit_purchases')) {
    handleError('You do not have permission to edit purchases');
}

// Get purchase ID from URL
$purchaseId = sanitize($_GET['id'] ?? '');

if (empty($purchaseId)) {
    handleError('Purchase ID is required');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Get suppliers for dropdown
$suppliers_query = "SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name";
$suppliers_stmt = $db->prepare($suppliers_query);
$suppliers_stmt->execute();
$suppliers = $suppliers_stmt->fetchAll();

// Fetch purchase details
$purchaseQuery = "SELECT p.*, s.name as supplier_name, s.phone as supplier_phone 
                 FROM purchases p 
                 LEFT JOIN suppliers s ON p.supplier_id = s.id 
                 WHERE p.id = :purchase_id";
$stmt = $db->prepare($purchaseQuery);
$stmt->bindParam(':purchase_id', $purchaseId);
$stmt->execute();
$purchase = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$purchase) {
    handleError('Purchase not found');
}

// Fetch purchase items
$itemsQuery = "SELECT pi.*, pr.category 
              FROM purchase_items pi 
              LEFT JOIN products pr ON pi.product_id = pr.id 
              WHERE pi.purchase_id = :purchase_id";
$stmt = $db->prepare($itemsQuery);
$stmt->bindParam(':purchase_id', $purchaseId);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier_id = sanitize($_POST['supplier_id'] ?? '');
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    
    try {
        $db->beginTransaction();
        
        // Update purchase details
        $updatePurchase = "UPDATE purchases SET supplier_id = :supplier_id, payment_method = :payment_method, 
                          notes = :notes WHERE id = :purchase_id";
        $stmt = $db->prepare($updatePurchase);
        $stmt->bindParam(':supplier_id', $supplier_id);
        $stmt->bindParam(':payment_method', $payment_method);
        $stmt->bindParam(':notes', $notes);
        $stmt->bindParam(':purchase_id', $purchaseId);
        $stmt->execute();
        
        // Handle item updates if provided
        if (isset($_POST['items']) && is_array($_POST['items'])) {
            foreach ($_POST['items'] as $itemId => $itemData) {
                $quantity = intval($itemData['quantity'] ?? 0);
                $unit_price = floatval($itemData['unit_price'] ?? 0);
                
                if ($quantity > 0 && $unit_price > 0) {
                    $total_price = $quantity * $unit_price;
                    
                    $updateItem = "UPDATE purchase_items SET quantity = :quantity, unit_price = :unit_price, total_price = :total_price 
                                   WHERE id = :item_id AND purchase_id = :purchase_id";
                    $stmt = $db->prepare($updateItem);
                    $stmt->bindParam(':quantity', $quantity);
                    $stmt->bindParam(':unit_price', $unit_price);
                    $stmt->bindParam(':total_price', $total_price);
                    $stmt->bindParam(':item_id', $itemId);
                    $stmt->bindParam(':purchase_id', $purchaseId);
                    $stmt->execute();
                }
            }
        }
        
        // Recalculate totals
        $recalcQuery = "SELECT SUM(total_price) as subtotal FROM purchase_items WHERE purchase_id = :purchase_id";
        $stmt = $db->prepare($recalcQuery);
        $stmt->bindParam(':purchase_id', $purchaseId);
        $stmt->execute();
        $subtotal = $stmt->fetchColumn();
        
        $vat_amount = $subtotal * 0.18; // 18% VAT
        $total_amount = $subtotal + $vat_amount;
        
        $updateTotals = "UPDATE purchases SET subtotal = :subtotal, vat_amount = :vat_amount, 
                        total_amount = :total_amount WHERE id = :purchase_id";
        $stmt = $db->prepare($updateTotals);
        $stmt->bindParam(':subtotal', $subtotal);
        $stmt->bindParam(':vat_amount', $vat_amount);
        $stmt->bindParam(':total_amount', $total_amount);
        $stmt->bindParam(':purchase_id', $purchaseId);
        $stmt->execute();
        
        // Log activity
        $user = getCurrentUser();
        logActivity($user['id'], 'Purchase Edited', "Purchase $purchaseId updated", $_SESSION['branch'] ?? 'HQ');
        
        $db->commit();
        
        header('Location: purchases.php?success=Purchase updated successfully');
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = 'Failed to update purchase: ' . $e->getMessage();
    }
}

// Get user info
$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Purchase - <?php echo htmlspecialchars($purchaseId); ?></title>
    <style>
        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #f5f5f4;
            --text-primary: #1a1a1a;
            --text-secondary: #6b7280;
            --border: #e5e7eb;
            --green: #1D9E75;
            --green-dark: #0F6E56;
            --red: #A32D2D;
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
            max-width: 800px;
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
            color: var(--green);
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
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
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
            background: var(--green);
            color: #fff;
            border-color: var(--green);
        }
        
        .btn-primary:hover {
            background: var(--green-dark);
        }
        
        .btn-danger {
            background: var(--red);
            color: #fff;
            border-color: var(--red);
        }
        
        .btn-danger:hover {
            background: #7a1f1f;
        }
        
        .items-section {
            margin: 30px 0;
        }
        
        .items-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--text-primary);
        }
        
        .item-row {
            display: grid;
            grid-template-columns: 2fr 100px 100px 100px;
            gap: 10px;
            margin-bottom: 10px;
            align-items: center;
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
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="title">Edit Purchase</div>
            <div class="subtitle">Purchase #<?php echo htmlspecialchars($purchaseId); ?></div>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="supplier_id">Supplier</label>
                    <select id="supplier_id" name="supplier_id" required>
                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?php echo $supplier['id']; ?>" 
                                    <?php echo ($purchase['supplier_id'] == $supplier['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($supplier['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="Cash" <?php echo ($purchase['payment_method'] === 'Cash') ? 'selected' : ''; ?>>Cash</option>
                        <option value="Card" <?php echo ($purchase['payment_method'] === 'Card') ? 'selected' : ''; ?>>Card</option>
                        <option value="Bank Transfer" <?php echo ($purchase['payment_method'] === 'Bank Transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                        <option value="Credit" <?php echo ($purchase['payment_method'] === 'Credit') ? 'selected' : ''; ?>>Credit</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Add notes about this purchase"><?php echo htmlspecialchars($purchase['notes'] ?? ''); ?></textarea>
            </div>
            
            <div class="items-section">
                <div class="items-title">Purchase Items</div>
                
                <?php foreach ($items as $index => $item): ?>
                    <div class="item-row">
                        <input type="text" value="<?php echo htmlspecialchars($item['product_name']); ?>" readonly style="background: #f8f9fa;">
                        
                        <input type="number" name="items[<?php echo $item['id']; ?>][quantity]" 
                               value="<?php echo $item['quantity']; ?>" min="1" required>
                        
                        <input type="number" name="items[<?php echo $item['id']; ?>][unit_price]" 
                               value="<?php echo $item['unit_price']; ?>" min="0" step="0.01" required>
                        
                        <input type="text" value="<?php echo formatCurrency($item['total_price']); ?>" readonly style="background: #f8f9fa;">
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="actions">
                <button type="submit" class="btn btn-primary">💾 Update Purchase</button>
                <a href="purchases.php" class="btn">❌ Cancel</a>
                <a href="delete_purchase.php" class="btn btn-danger" onclick="return confirm('Delete this purchase? This cannot be undone.');">🗑️ Delete Purchase</a>
            </div>
        </form>
    </div>
</body>
</html>
