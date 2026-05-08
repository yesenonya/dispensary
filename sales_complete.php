<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('manage_sales')) {
    handleError('You do not have permission to manage sales');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_sale') {
            try {
                $customer_name = sanitize($_POST['customer_name'] ?? 'Walk-in');
                $payment_method = sanitize($_POST['payment_method'] ?? 'Cash');
                $total_amount = floatval($_POST['total_amount'] ?? 0);
                $branch = sanitize($_POST['branch'] ?? 'HQ');
                $notes = sanitize($_POST['notes'] ?? '');
                
                // Get sale items from form
                $sale_items = [];
                if (isset($_POST['items'])) {
                    foreach ($_POST['items'] as $item) {
                        if (!empty($item['product_id']) && !empty($item['quantity']) && !empty($item['unit_price'])) {
                            $sale_items[] = [
                                'product_id' => $item['product_id'],
                                'product_name' => $item['product_name'] ?? '',
                                'quantity' => intval($item['quantity']),
                                'unit_price' => floatval($item['unit_price']),
                                'total_price' => floatval($item['quantity']) * floatval($item['unit_price'])
                            ];
                        }
                    }
                }
                
                // Validation
                $errors = [];
                if (empty($sale_items)) $errors[] = "At least one item is required";
                if ($total_amount <= 0) $errors[] = "Total amount must be greater than 0";
                
                if (!empty($errors)) {
                    $_SESSION['error'] = implode(', ', $errors);
                    header('Location: sales_complete.php');
                    exit;
                }
                
                // Start transaction
                $db->beginTransaction();
                
                // Insert sale record
                $sale_query = "INSERT INTO sales (customer_name, total_amount, payment_method, branch, notes) 
                              VALUES (?, ?, ?, ?, ?)";
                $stmt = $db->prepare($sale_query);
                $stmt->execute([$customer_name, $total_amount, $payment_method, $branch, $notes]);
                $sale_id = $db->lastInsertId();
                
                // Insert sale items
                foreach ($sale_items as $item) {
                    $item_query = "INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, total_price) 
                                  VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = $db->prepare($item_query);
                    $stmt->execute([
                        $sale_id,
                        $item['product_id'],
                        $item['product_name'],
                        $item['quantity'],
                        $item['unit_price'],
                        $item['total_price']
                    ]);
                    
                    // Update product stock (subtract from current stock)
                    $stock_query = "UPDATE products SET current_stock = current_stock - :quantity WHERE id = :product_id";
                    $stock_stmt = $db->prepare($stock_query);
                    $stock_stmt->bindParam(':quantity', $item['quantity']);
                    $stock_stmt->bindParam(':product_id', $item['product_id']);
                    $stock_stmt->execute();
                }
                
                // Log activity
                logActivity($_SESSION['user']['id'], 'Sale', "Recorded sale for {$customer_name} (Total: {$total_amount})", $branch);
                
                // Commit transaction
                $db->commit();
                
                $_SESSION['success'] = 'Sale completed successfully';
                header('Location: sales_complete.php');
                exit;
            } catch (Exception $e) {
                if (isset($db) && $db->inTransaction()) {
                    $db->rollBack();
                }
                $_SESSION['error'] = 'Database error: ' . $e->getMessage();
                header('Location: sales_complete.php');
                exit;
            }
        }
        
        if ($_POST['action'] === 'delete_sale') {
            try {
                $sale_id = sanitize($_POST['sale_id'] ?? '');
                
                if (empty($sale_id)) {
                    $_SESSION['error'] = 'Sale ID is required';
                    header('Location: sales_complete.php');
                    exit;
                }
                
                // Start transaction
                $db->beginTransaction();
                
                // Get sale items to restore stock
                $items_query = "SELECT product_id, quantity FROM sale_items WHERE sale_id = :sale_id";
                $stmt = $db->prepare($items_query);
                $stmt->bindParam(':sale_id', $sale_id);
                $stmt->execute();
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Restore product stock
                foreach ($items as $item) {
                    $stock_query = "UPDATE products SET current_stock = current_stock + :quantity WHERE id = :product_id";
                    $stock_stmt = $db->prepare($stock_query);
                    $stock_stmt->bindParam(':quantity', $item['quantity']);
                    $stock_stmt->bindParam(':product_id', $item['product_id']);
                    $stock_stmt->execute();
                }
                
                // Delete sale items
                $delete_items_query = "DELETE FROM sale_items WHERE sale_id = :sale_id";
                $stmt = $db->prepare($delete_items_query);
                $stmt->bindParam(':sale_id', $sale_id);
                $stmt->execute();
                
                // Delete sale
                $delete_sale_query = "DELETE FROM sales WHERE id = :sale_id";
                $stmt = $db->prepare($delete_sale_query);
                $stmt->bindParam(':sale_id', $sale_id);
                $stmt->execute();
                
                // Log activity
                logActivity($_SESSION['user']['id'], 'Sale', "Deleted sale ID: {$sale_id}", $_SESSION['branch']);
                
                // Commit transaction
                $db->commit();
                
                $_SESSION['success'] = 'Sale deleted successfully';
                header('Location: sales_complete.php');
                exit;
            } catch (Exception $e) {
                if (isset($db) && $db->inTransaction()) {
                    $db->rollBack();
                }
                $_SESSION['error'] = 'Database error: ' . $e->getMessage();
                header('Location: sales_complete.php');
                exit;
            }
        }
    }
}

// Get search and filter parameters
$search = sanitize($_GET['search'] ?? '');
$payment_filter = sanitize($_GET['payment'] ?? 'all');

// Build sales query
$sales_query = "SELECT s.*, COUNT(si.id) as item_count, GROUP_CONCAT(si.product_name SEPARATOR ', ') as items
                FROM sales s 
                LEFT JOIN sale_items si ON s.id = si.sale_id 
                WHERE 1=1";

$params = [];

if (!empty($search)) {
    $sales_query .= " AND (s.customer_name LIKE :search OR s.payment_method LIKE :search OR si.product_name LIKE :search)";
    $search_param = "%$search%";
    $params[] = ['param' => ':search', 'value' => $search_param, 'type' => PDO::PARAM_STR];
}

if ($payment_filter !== 'all') {
    $sales_query .= " AND s.payment_method = :payment";
    $params[] = ['param' => ':payment', 'value' => $payment_filter, 'type' => PDO::PARAM_STR];
}

$sales_query .= " GROUP BY s.id ORDER BY s.sale_date DESC";

$sales_stmt = $db->prepare($sales_query);
foreach ($params as $param) {
    $sales_stmt->bindValue($param['param'], $param['value'], $param['type']);
}
$sales_stmt->execute();

// Fetch sales
$sales = $sales_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get products for dropdown - handle missing selling_price column gracefully
try {
    $products_stmt = $db->query("SELECT id, name, current_stock, selling_price FROM products WHERE is_active = 1 ORDER BY name");
    $products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Try alternative column names
    try {
        $products_stmt = $db->query("SELECT id, name, current_stock, price FROM products WHERE is_active = 1 ORDER BY name");
        $products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);
        // Rename the column for consistency
        $products = array_map(function($product) {
            $product['selling_price'] = $product['price'];
            return $product;
        }, $products);
    } catch (Exception $e2) {
        try {
            $products_stmt = $db->query("SELECT id, name, current_stock, cost_price FROM products WHERE is_active = 1 ORDER BY name");
            $products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);
            // Rename the column for consistency
            $products = array_map(function($product) {
                $product['selling_price'] = $product['cost_price'];
                return $product;
            }, $products);
        } catch (Exception $e3) {
            // Last resort - get products without price
            $products_stmt = $db->query("SELECT id, name, current_stock FROM products WHERE is_active = 1 ORDER BY name");
            $products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);
            // Add default price
            $products = array_map(function($product) {
                $product['selling_price'] = 0;
                return $product;
            }, $products);
        }
    }
}

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Management - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #f5f5f4;
            --text-primary: #1a1a1a;
            --text-secondary: #6b7280;
            --border: #e5e7eb;
            --green: #1D9E75;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-secondary);
            margin: 0;
            padding: 20px;
        }

        .app {
            max-width: 1200px;
            margin: 0 auto;
            background: var(--bg-primary);
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, var(--green), #16a34a);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .content {
            padding: 30px;
        }

        .card {
            background: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: 6px;
            font-size: 14px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary {
            background: var(--green);
            color: white;
        }

        .btn-primary:hover {
            background: #16a34a;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .btn-danger {
            background: #dc2626;
            color: white;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .table th {
            text-align: left;
            padding: 12px;
            font-weight: 600;
            color: var(--text-secondary);
            border-bottom: 2px solid var(--border);
        }

        .table td {
            padding: 12px;
            border-bottom: 1px solid var(--border);
        }

        .table tr:hover {
            background: #f9fafb;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .items-table {
            margin-top: 15px;
        }

        .item-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
            gap: 10px;
            align-items: center;
            margin-bottom: 10px;
        }

        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #ef4444;
        }

        .text-right {
            text-align: right;
        }

        .text-green {
            color: var(--green);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="app">
        <div class="header">
            <div>
                <h1>Sales Management</h1>
                <p>Complete sales transactions</p>
            </div>
            <div>
                <span style="opacity: 0.9;"><?php echo htmlspecialchars($user['full_name']); ?></span>
            </div>
        </div>

        <div class="content">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Add Sale Form -->
            <div class="card">
                <h2 class="card-title">New Sale</h2>
                <form id="saleForm" method="POST">
                    <input type="hidden" name="action" value="add_sale">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="customer_name">Customer Name</label>
                            <input type="text" id="customer_name" name="customer_name" placeholder="Enter customer name (optional)">
                        </div>
                        <div class="form-group">
                            <label for="payment_method">Payment Method</label>
                            <select id="payment_method" name="payment_method">
                                <option value="Cash">Cash</option>
                                <option value="Mobile Money">Mobile Money</option>
                                <option value="Card">Card</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Sale Items</label>
                        <div id="itemsContainer">
                            <div class="item-row">
                                <select name="items[0][product_id]" onchange="updateItemPrice(0)" required>
                                    <option value="">Select Product</option>
                                    <?php foreach ($products as $product): ?>
                                        <option value="<?php echo $product['id']; ?>" 
                                                data-price="<?php echo $product['selling_price']; ?>"
                                                data-stock="<?php echo $product['current_stock']; ?>">
                                            <?php echo htmlspecialchars($product['name']); ?> (Stock: <?php echo $product['current_stock']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="number" name="items[0][quantity]" placeholder="Qty" min="1" value="1" onchange="calculateTotal()" required>
                                <input type="number" name="items[0][unit_price]" placeholder="Price" step="0.01" min="0" readonly>
                                <input type="text" placeholder="Total" readonly>
                                <button type="button" onclick="removeItem(0)" class="btn btn-danger btn-sm">Remove</button>
                            </div>
                        </div>
                        <button type="button" onclick="addItem()" class="btn btn-secondary btn-sm" style="margin-top: 10px;">+ Add Item</button>
                    </div>

                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Enter notes (optional)"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Total Amount: <span id="totalAmount" class="text-green">TZS 0.00</span></label>
                        <input type="hidden" name="total_amount" id="totalAmountHidden" value="0">
                    </div>

                    <div class="text-right">
                        <button type="submit" class="btn btn-primary">Complete Sale</button>
                    </div>
                </form>
            </div>

            <!-- Sales List -->
            <div class="card">
                <h2 class="card-title">Sales History</h2>
                
                <!-- Search and Filter -->
                <div style="display: flex; gap: 15px; margin-bottom: 20px;">
                    <input type="text" placeholder="Search sales..." value="<?php echo htmlspecialchars($search); ?>" 
                           style="flex: 1;">
                    <select>
                        <option value="all" <?php echo $payment_filter === 'all' ? 'selected' : ''; ?>>All Payments</option>
                        <option value="Cash" <?php echo $payment_filter === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                        <option value="Mobile Money" <?php echo $payment_filter === 'Mobile Money' ? 'selected' : ''; ?>>Mobile Money</option>
                        <option value="Card" <?php echo $payment_filter === 'Card' ? 'selected' : ''; ?>>Card</option>
                        <option value="Bank Transfer" <?php echo $payment_filter === 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                    </select>
                    <button class="btn btn-primary">Search</button>
                </div>

                <!-- Sales Table -->
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Receipt #</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sales)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: #6b7280;">
                                    No sales transactions found
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sales as $sale): ?>
                                <tr>
                                    <td><?php echo date('M j, Y H:i', strtotime($sale['sale_date'])); ?></td>
                                    <td><strong><?php echo htmlspecialchars($sale['id']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($sale['customer_name'] ?: 'Walk-in'); ?></td>
                                    <td>
                                        <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" 
                                             title="<?php echo htmlspecialchars($sale['items']); ?>">
                                            <?php echo htmlspecialchars($sale['items']); ?> 
                                            (<?php echo $sale['item_count']; ?> items)
                                        </div>
                                    </td>
                                    <td class="text-green">
                                        TZS <?php echo number_format($sale['total_amount'], 2); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($sale['payment_method']); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn btn-primary btn-sm" onclick="viewSale(<?php echo $sale['id']; ?>)">👁️ View</button>
                                            <button class="btn btn-secondary btn-sm" onclick="editSale(<?php echo $sale['id']; ?>)">✏️ Edit</button>
                                            <button class="btn btn-danger btn-sm" onclick="deleteSale(<?php echo $sale['id']; ?>)">🗑️ Delete</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        let itemCount = 0;

        function addItem() {
            itemCount++;
            const container = document.getElementById('itemsContainer');
            const itemRow = document.createElement('div');
            itemRow.className = 'item-row';
            itemRow.innerHTML = `
                <select name="items[${itemCount}][product_id]" onchange="updateItemPrice(${itemCount})" required>
                    <option value="">Select Product</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?php echo $product['id']; ?>" 
                                data-price="<?php echo $product['selling_price']; ?>"
                                data-stock="<?php echo $product['current_stock']; ?>">
                            <?php echo htmlspecialchars($product['name']); ?> (Stock: <?php echo $product['current_stock']; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="items[${itemCount}][quantity]" placeholder="Qty" min="1" value="1" onchange="calculateTotal()" required>
                <input type="number" name="items[${itemCount}][unit_price]" placeholder="Price" step="0.01" min="0" readonly>
                <input type="text" placeholder="Total" readonly>
                <button type="button" onclick="removeItem(${itemCount})" class="btn btn-danger btn-sm">Remove</button>
            `;
            container.appendChild(itemRow);
        }

        function removeItem(index) {
            const container = document.getElementById('itemsContainer');
            const items = container.querySelectorAll('.item-row');
            if (items.length > 1) {
                items[index].remove();
                calculateTotal();
            }
        }

        function updateItemPrice(index) {
            const select = document.querySelector(`select[name="items[${index}][product_id]"]`);
            const priceInput = document.querySelector(`input[name="items[${index}][unit_price]"]`);
            const selectedOption = select.options[select.selectedIndex];
            const price = selectedOption.getAttribute('data-price');
            
            if (price) {
                priceInput.value = price;
                calculateTotal();
            }
        }

        function calculateTotal() {
            const items = document.querySelectorAll('.item-row');
            let total = 0;
            
            items.forEach((item, index) => {
                const quantity = parseFloat(item.querySelector(`input[name="items[${index}][quantity]"]`).value) || 0;
                const unitPrice = parseFloat(item.querySelector(`input[name="items[${index}][unit_price]"]`).value) || 0;
                const itemTotal = quantity * unitPrice;
                
                item.querySelector('input[placeholder="Total"]').value = 'TZS ' + itemTotal.toFixed(2);
                total += itemTotal;
            });
            
            document.getElementById('totalAmount').textContent = 'TZS ' + total.toFixed(2);
            document.getElementById('totalAmountHidden').value = total;
        }

        function viewSale(id) {
            // Implement view sale functionality
            alert('View sale ID: ' + id);
        }

        function editSale(id) {
            // Implement edit sale functionality
            alert('Edit sale ID: ' + id);
        }

        function deleteSale(id) {
            if (confirm('Are you sure you want to delete this sale? This will restore the product stock.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_sale">
                    <input type="hidden" name="sale_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Initialize first item
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotal();
        });
    </script>
</body>
</html>
