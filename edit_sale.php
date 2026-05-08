<?php
/**
 * Edit Sale
 * 
 * Allows editing of existing sales transactions.
 */

require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('edit_sales')) {
    handleError('You do not have permission to edit sales');
}

// Get sale ID from URL
$saleId = sanitize($_GET['id'] ?? '');

if (empty($saleId)) {
    handleError('Sale ID is required');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Fetch sale details
$saleQuery = "SELECT s.*, p.name as patient_name, p.phone as patient_phone 
             FROM sales s 
             LEFT JOIN patients p ON s.patient_id = p.id 
             WHERE s.id = :sale_id";
$stmt = $db->prepare($saleQuery);
$stmt->bindParam(':sale_id', $saleId);
$stmt->execute();
$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    handleError('Sale not found');
}

// Fetch sale items
$itemsQuery = "SELECT si.*, pr.category 
              FROM sale_items si 
              LEFT JOIN products pr ON si.product_id = pr.id 
              WHERE si.sale_id = :sale_id";
$stmt = $db->prepare($itemsQuery);
$stmt->bindParam(':sale_id', $saleId);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = sanitize($_POST['customer_name'] ?? '');
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    $discount_percentage = floatval($_POST['discount_percentage'] ?? 0);
    $notes = sanitize($_POST['notes'] ?? '');
    
    try {
        $db->beginTransaction();
        
        // Update sale details
        $updateSale = "UPDATE sales SET customer_name = :customer_name, payment_method = :payment_method, 
                       discount_percentage = :discount_percentage, notes = :notes 
                       WHERE id = :sale_id";
        $stmt = $db->prepare($updateSale);
        $stmt->bindParam(':customer_name', $customer_name);
        $stmt->bindParam(':payment_method', $payment_method);
        $stmt->bindParam(':discount_percentage', $discount_percentage);
        $stmt->bindParam(':notes', $notes);
        $stmt->bindParam(':sale_id', $saleId);
        $stmt->execute();
        
        // Handle item updates if provided
        if (isset($_POST['items']) && is_array($_POST['items'])) {
            foreach ($_POST['items'] as $itemId => $itemData) {
                $quantity = intval($itemData['quantity'] ?? 0);
                $unit_price = floatval($itemData['unit_price'] ?? 0);
                
                if ($quantity > 0 && $unit_price > 0) {
                    $total_price = $quantity * $unit_price;
                    
                    $updateItem = "UPDATE sale_items SET quantity = :quantity, unit_price = :unit_price, total_price = :total_price 
                                   WHERE id = :item_id AND sale_id = :sale_id";
                    $stmt = $db->prepare($updateItem);
                    $stmt->bindParam(':quantity', $quantity);
                    $stmt->bindParam(':unit_price', $unit_price);
                    $stmt->bindParam(':total_price', $total_price);
                    $stmt->bindParam(':item_id', $itemId);
                    $stmt->bindParam(':sale_id', $saleId);
                    $stmt->execute();
                }
            }
        }
        
        // Recalculate totals
        $recalcQuery = "SELECT SUM(total_price) as subtotal FROM sale_items WHERE sale_id = :sale_id";
        $stmt = $db->prepare($recalcQuery);
        $stmt->bindParam(':sale_id', $saleId);
        $stmt->execute();
        $subtotal = $stmt->fetchColumn();
        
        $discount_amount = $subtotal * ($discount_percentage / 100);
        $vat_amount = $subtotal * 0.18; // 18% VAT
        $total_amount = $subtotal - $discount_amount + $vat_amount;
        
        $updateTotals = "UPDATE sales SET subtotal = :subtotal, discount_amount = :discount_amount, 
                        vat_amount = :vat_amount, total_amount = :total_amount 
                        WHERE id = :sale_id";
        $stmt = $db->prepare($updateTotals);
        $stmt->bindParam(':subtotal', $subtotal);
        $stmt->bindParam(':discount_amount', $discount_amount);
        $stmt->bindParam(':vat_amount', $vat_amount);
        $stmt->bindParam(':total_amount', $total_amount);
        $stmt->bindParam(':sale_id', $saleId);
        $stmt->execute();
        
        // Log activity
        $user = getCurrentUser();
        logActivity($user['id'], 'Sale Edited', "Sale $saleId updated", $_SESSION['branch'] ?? 'HQ');
        
        $db->commit();
        
        header('Location: sales.php?success=Sale updated successfully');
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = 'Failed to update sale: ' . $e->getMessage();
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
    <title>Edit Sale - <?php echo htmlspecialchars($saleId); ?></title>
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
            <div class="title">Edit Sale</div>
            <div class="subtitle">Receipt #<?php echo htmlspecialchars($saleId); ?></div>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="customer_name">Customer Name</label>
                    <input type="text" id="customer_name" name="customer_name" 
                           value="<?php echo htmlspecialchars($sale['customer_name'] ?? ''); ?>" 
                           placeholder="Enter customer name">
                </div>
                
                <div class="form-group">
                    <label for="payment_method">Payment Method</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="Cash" <?php echo ($sale['payment_method'] === 'Cash') ? 'selected' : ''; ?>>Cash</option>
                        <option value="Card" <?php echo ($sale['payment_method'] === 'Card') ? 'selected' : ''; ?>>Card</option>
                        <option value="Insurance" <?php echo ($sale['payment_method'] === 'Insurance') ? 'selected' : ''; ?>>Insurance</option>
                        <option value="NHIF" <?php echo ($sale['payment_method'] === 'NHIF') ? 'selected' : ''; ?>>NHIF</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="discount_percentage">Discount Percentage</label>
                <input type="number" id="discount_percentage" name="discount_percentage" 
                       value="<?php echo htmlspecialchars($sale['discount_percentage'] ?? 0); ?>" 
                       min="0" max="100" step="0.1">
            </div>
            
            <div class="form-group">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Add notes about this sale"><?php echo htmlspecialchars($sale['notes'] ?? ''); ?></textarea>
            </div>
            
            <div class="items-section">
                <div class="items-title">Sale Items</div>
                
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
                <button type="submit" class="btn btn-primary">💾 Update Sale</button>
                <a href="sales.php" class="btn">❌ Cancel</a>
                <a href="delete_sale.php" class="btn btn-danger" onclick="return confirm('Delete this sale? This cannot be undone.');">🗑️ Delete Sale</a>
            </div>
        </form>
    </div>
</body>
</html>
