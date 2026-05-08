<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('manage_inventory')) {
    handleError('You do not have permission to manage inventory');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        header('Content-Type: application/json');
        switch ($_POST['action']) {
            case 'add_product':
                try {
                    $errors = validateRequired([
                        'name' => $_POST['name'] ?? '',
                        'category' => $_POST['category'] ?? '',
                        'unit_price' => $_POST['unit_price'] ?? '',
                        'cost_price' => $_POST['cost_price'] ?? ''
                    ]);
                    
                    if (empty($errors)) {
                    $name = sanitize($_POST['name']);
                    $category = sanitize($_POST['category']);
                    $description = sanitize($_POST['description'] ?? '');
                    $unit_price = floatval($_POST['unit_price']);
                    $cost_price = floatval($_POST['cost_price']);
                    $current_stock = intval($_POST['current_stock'] ?? 0);
                    $min_stock_level = intval($_POST['min_stock_level'] ?? 10);
                    $max_stock_level = intval($_POST['max_stock_level'] ?? 1000);
                    $reorder_point = intval($_POST['reorder_point'] ?? 20);
                    $unit_of_measure = sanitize($_POST['unit_of_measure'] ?? 'units');
                    
                    $query = "INSERT INTO products (name, category, description, unit_price, cost_price, 
                            current_stock, min_stock_level, max_stock_level, reorder_point, unit_of_measure) 
                            VALUES (:name, :category, :description, :unit_price, :cost_price, 
                            :current_stock, :min_stock, :max_stock, :reorder, :uom)";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':category', $category);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':unit_price', $unit_price);
                    $stmt->bindParam(':cost_price', $cost_price);
                    $stmt->bindParam(':current_stock', $current_stock);
                    $stmt->bindParam(':min_stock', $min_stock_level);
                    $stmt->bindParam(':max_stock', $max_stock_level);
                    $stmt->bindParam(':reorder', $reorder_point);
                    $stmt->bindParam(':uom', $unit_of_measure);
                    
                    if ($stmt->execute()) {
                        $user = getCurrentUser();
                        $branch = $_SESSION['branch'] ?? 'HQ';
                        logActivity($user['id'], 'Product Added', "New product added: $name", $branch);
                        successResponse('Product added successfully');
                    } else {
                        handleError('Failed to add product');
                    }
                } else {
                    handleError('Please fill in all required fields', 400);
                }
                } catch (Exception $e) {
                    handleError('Database error: ' . $e->getMessage());
                }
                break;
                
            case 'update_product':
                try {
                    $product_id = intval($_POST['product_id'] ?? 0);
                    if ($product_id <= 0) {
                        handleError('Invalid product ID');
                    }
                
                $name = sanitize($_POST['name'] ?? '');
                $category = sanitize($_POST['category'] ?? '');
                $description = sanitize($_POST['description'] ?? '');
                $unit_price = floatval($_POST['unit_price'] ?? 0);
                $cost_price = floatval($_POST['cost_price'] ?? 0);
                $min_stock_level = intval($_POST['min_stock_level'] ?? 10);
                $max_stock_level = intval($_POST['max_stock_level'] ?? 1000);
                $reorder_point = intval($_POST['reorder_point'] ?? 20);
                $unit_of_measure = sanitize($_POST['unit_of_measure'] ?? 'units');
                
                $query = "UPDATE products SET name = :name, category = :category, description = :description,
                        unit_price = :unit_price, cost_price = :cost_price, min_stock_level = :min_stock,
                        max_stock_level = :max_stock, reorder_point = :reorder, unit_of_measure = :uom
                        WHERE id = :id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':category', $category);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':unit_price', $unit_price);
                $stmt->bindParam(':cost_price', $cost_price);
                $stmt->bindParam(':min_stock', $min_stock_level);
                $stmt->bindParam(':max_stock', $max_stock_level);
                $stmt->bindParam(':reorder', $reorder_point);
                $stmt->bindParam(':uom', $unit_of_measure);
                $stmt->bindParam(':id', $product_id);
                
                if ($stmt->execute()) {
                    $user = getCurrentUser();
                    $branch = $_SESSION['branch'] ?? 'HQ';
                    logActivity($user['id'], 'Product Updated', "Product updated: $name", $branch);
                    successResponse('Product updated successfully');
                } else {
                    handleError('Failed to update product');
                }
                } catch (Exception $e) {
                    handleError('Database error: ' . $e->getMessage());
                }
                break;
                
            case 'adjust_stock':
                $product_id = intval($_POST['product_id'] ?? 0);
                $adjustment_type = sanitize($_POST['adjustment_type'] ?? '');
                $quantity = intval($_POST['quantity'] ?? 0);
                $reason = sanitize($_POST['reason'] ?? '');
                
                if ($product_id <= 0 || empty($adjustment_type) || $quantity <= 0) {
                    handleError('Invalid stock adjustment data');
                }
                
                // Get current stock
                $stmt = $db->prepare("SELECT current_stock, name FROM products WHERE id = :id");
                $stmt->bindParam(':id', $product_id);
                $stmt->execute();
                $product = $stmt->fetch();
                
                if (!$product) {
                    handleError('Product not found');
                }
                
                $new_stock = $adjustment_type === 'add' ? 
                    $product['current_stock'] + $quantity : 
                    max(0, $product['current_stock'] - $quantity);
                
                $query = "UPDATE products SET current_stock = :new_stock WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':new_stock', $new_stock);
                $stmt->bindParam(':id', $product_id);
                
                if ($stmt->execute()) {
                    $user = getCurrentUser();
                    $branch = $_SESSION['branch'] ?? 'HQ';
                    $action_text = $adjustment_type === 'add' ? 'Stock Added' : 'Stock Removed';
                    logActivity($user['id'], $action_text, 
                        "{$product['name']}: " . ($adjustment_type === 'add' ? '+' : '-') . "$quantity units. Reason: $reason", 
                        $branch);
                    successResponse('Stock adjusted successfully');
                } else {
                    handleError('Failed to adjust stock');
                }
                break;
                
            case 'delete_product':
                $product_id = intval($_POST['product_id'] ?? 0);
                if ($product_id <= 0) {
                    handleError('Invalid product ID');
                }
                
                // Check if product exists
                $check_query = "SELECT name FROM products WHERE id = :id";
                $check_stmt = $db->prepare($check_query);
                $check_stmt->bindParam(':id', $product_id);
                $check_stmt->execute();
                $product = $check_stmt->fetch();
                
                if (!$product) {
                    handleError('Product not found');
                }
                
                // Check if product has any sales records
                $sales_check = "SELECT COUNT(*) as count FROM sale_items WHERE product_id = :product_id";
                $sales_stmt = $db->prepare($sales_check);
                $sales_stmt->bindParam(':product_id', $product_id);
                $sales_stmt->execute();
                $sales_count = $sales_stmt->fetch()['count'];
                
                if ($sales_count > 0) {
                    handleError('Cannot delete product with existing sales records');
                }
                
                // Check if product has any purchase records
                $purchase_check = "SELECT COUNT(*) as count FROM purchase_items WHERE product_id = :product_id";
                $purchase_stmt = $db->prepare($purchase_check);
                $purchase_stmt->bindParam(':product_id', $product_id);
                $purchase_stmt->execute();
                $purchase_count = $purchase_stmt->fetch()['count'];
                
                if ($purchase_count > 0) {
                    handleError('Cannot delete product with existing purchase records');
                }
                
                // Delete the product
                $delete_query = "DELETE FROM products WHERE id = :id";
                $delete_stmt = $db->prepare($delete_query);
                $delete_stmt->bindParam(':id', $product_id);
                
                if ($delete_stmt->execute()) {
                    $user = getCurrentUser();
                    $branch = $_SESSION['branch'] ?? 'HQ';
                    logActivity($user['id'], 'Product Deleted', "Product deleted: " . $product['name'], $branch);
                    successResponse('Product deleted successfully');
                } else {
                    handleError('Failed to delete product');
                }
                break;
        }
    }
}

// Handle GET requests
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    header('Content-Type: application/json');
    switch ($_GET['action']) {
        case 'get_product':
            try {
                $product_id = intval($_GET['product_id'] ?? 0);
                if ($product_id <= 0) {
                    handleError('Invalid product ID');
                }
                
                $query = "SELECT * FROM products WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $product_id);
                $stmt->execute();
                
                $product = $stmt->fetch();
                if ($product) {
                    successResponse('Product found', $product);
                } else {
                    handleError('Product not found', 404);
                }
            } catch (Exception $e) {
                handleError('Database error: ' . $e->getMessage());
            }
            break;
    }
}

// Get inventory data
$search = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');

$inventory_query = "SELECT p.*, 
                   MIN(pb.expiry_date) as nearest_expiry,
                   SUM(pb.quantity_remaining) as batch_stock
                   FROM products p
                   LEFT JOIN product_batches pb ON p.id = pb.product_id AND pb.quantity_remaining > 0
                   WHERE p.is_active = 1";

$params = [];
if (!empty($search)) {
    $inventory_query .= " AND (p.name LIKE :search OR p.category LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($category)) {
    $inventory_query .= " AND p.category = :category";
    $params[':category'] = $category;
}

$inventory_query .= " GROUP BY p.id ORDER BY p.name";

$stmt = $db->prepare($inventory_query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$inventory = $stmt->fetchAll();

// Get categories for filter
$categories_query = "SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category";
$categories_stmt = $db->prepare($categories_query);
$categories_stmt->execute();
$categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - <?php echo APP_NAME; ?></title>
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
        }
        
        .app { 
            display: flex; 
            min-height: 100vh; 
        }

        /* SIDEBAR */
        .sidebar { 
            width: 195px; 
            min-width: 195px; 
            background: var(--bg-secondary); 
            border-right: 1px solid var(--border); 
            display: flex; 
            flex-direction: column; 
            position: fixed; 
            top: 0; 
            left: 0; 
            height: 100vh; 
            z-index: 10; 
            overflow-y: auto; 
        }
        
        .s-logo { 
            padding: 14px 16px; 
            border-bottom: 1px solid var(--border); 
        }
        
        .s-logo .brand { 
            font-size: 14px; 
            font-weight: 700; 
            color: var(--green); 
        }
        
        .s-logo .sub { 
            font-size: 10px; 
            color: var(--text-secondary); 
        }
        
        .s-user { 
            display: flex; 
            align-items: center; 
            gap: 7px; 
            padding: 8px 12px; 
            border-bottom: 1px solid var(--border); 
        }
        
        .av { 
            width: 28px; 
            height: 28px; 
            border-radius: 50%; 
            background: var(--green); 
            color: #fff; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 10px; 
            font-weight: 700; 
            flex-shrink: 0; 
        }
        
        .su-name { 
            font-size: 11px; 
            font-weight: 600; 
        }
        
        .su-role { 
            font-size: 10px; 
            color: var(--text-secondary); 
        }
        
        .nav-sep { 
            font-size: 10px; 
            color: var(--text-secondary); 
            padding: 9px 16px 3px; 
            text-transform: uppercase; 
            letter-spacing: .05em; 
            font-weight: 600; 
        }
        
        .nav-item { 
            display: flex; 
            align-items: center; 
            gap: 8px; 
            padding: 7px 16px; 
            font-size: 12px; 
            cursor: pointer; 
            color: var(--text-secondary); 
            border-left: 3px solid transparent; 
            transition: all 0.15s; 
            text-decoration: none;
        }
        
        .nav-item:hover { 
            background: var(--bg-primary); 
            color: var(--text-primary); 
        }
        
        .nav-item.active { 
            background: var(--bg-primary); 
            color: var(--green); 
            font-weight: 600; 
            border-left-color: var(--green); 
        }

        /* MAIN */
        .main { 
            flex: 1; 
            margin-left: 195px; 
            padding: 20px; 
            min-height: 100vh; 
        }
        
        .pg-title { 
            font-size: 18px; 
            font-weight: 700; 
            margin-bottom: 16px; 
        }

        /* SEARCH BAR */
        .search-bar {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
        }
        
        .search-bar input {
            flex: 1;
        }

        /* TABLE */
        .table-container {
            background: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 14px;
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        
        th {
            text-align: left;
            padding: 8px;
            font-size: 10px;
            font-weight: 700;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }
        
        td {
            padding: 8px;
            border-bottom: 1px solid var(--border);
        }
        
        tr:last-child td {
            border-bottom: none;
        }
        
        tr:hover td {
            background: #f9f9f8;
        }

        /* FORMS */
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-group label {
            display: block;
            font-size: 11px;
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 6px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px 12px;
            font-size: 12px;
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: border-color 0.15s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 2px rgba(29,158,117,0.12);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        /* BUTTONS */
        .btn {
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            font-size: 12px;
            cursor: pointer;
            font-weight: 600;
            border: 1px solid var(--border);
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: all 0.15s;
            text-decoration: none;
            display: inline-block;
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
        
        .btn-sm {
            padding: 4px 8px;
            font-size: 11px;
        }

        /* STATUS BADGES */
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
        }
        
        .status-good {
            background: #dcfce7;
            color: #166534;
        }
        
        .status-low {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-expired {
            background: #fee2e2;
            color: #991b1b;
        }

        /* MODAL */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.open {
            display: flex;
        }
        
        .modal-content {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 24px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-title {
            font-size: 16px;
            font-weight: 700;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: var(--text-secondary);
        }
        
        .modal-footer {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
        }

        /* STOCK ADJUSTMENT */
        .stock-controls {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        
        .stock-display {
            font-weight: 600;
            min-width: 40px;
            text-align: center;
        }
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
                <a href="expenses.php" class="nav-item">$ Expenses</a>
                
                <div class="nav-sep">Clinical</div>
                <a href="patients.php" class="nav-item">♥ Patients</a>
                <a href="prescriptions.php" class="nav-item">Rx Prescriptions</a>
                
                <div class="nav-sep">Management</div>
                <a href="inventory.php" class="nav-item active">▦ Inventory</a>
                <a href="expiry.php" class="nav-item">⚠ Expiry Alerts</a>
                <a href="suppliers.php" class="nav-item">◎ Suppliers</a>
                <a href="reports.php" class="nav-item">◫ Reports</a>
                <a href="history.php" class="nav-item">≡ History</a>
                <a href="branches.php" class="nav-item">⊞ Branches</a>
                
                <?php if ($user['can_admin']): ?>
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
            <div class="pg-title">Inventory Management</div>
            
            <div class="search-bar">
                <input type="text" id="search-input" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                <select id="category-filter">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button class="btn" onclick="filterInventory()">Filter</button>
                <button class="btn btn-primary" onclick="openAddProductModal()">+ Add Product</button>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Stock</th>
                            <th>Unit Price</th>
                            <th>Cost Price</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($inventory)): ?>
                            <?php foreach ($inventory as $product): ?>
                                <?php
                                $status = 'good';
                                $status_class = 'status-good';
                                $status_text = 'Good';
                                
                                if ($product['current_stock'] <= $product['min_stock_level']) {
                                    $status = 'low';
                                    $status_class = 'status-low';
                                    $status_text = 'Low Stock';
                                }
                                
                                if ($product['nearest_expiry'] && $product['nearest_expiry'] <= date('Y-m-d')) {
                                    $status = 'expired';
                                    $status_class = 'status-expired';
                                    $status_text = 'Expired';
                                } elseif ($product['nearest_expiry'] && $product['nearest_expiry'] <= date('Y-m-d', strtotime('+30 days'))) {
                                    $status = 'expiring';
                                    $status_class = 'status-low';
                                    $status_text = 'Expiring Soon';
                                }
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                        <?php if ($product['description']): ?>
                                            <div style="font-size: 11px; color: var(--text-secondary); margin-top: 2px;">
                                                <?php echo htmlspecialchars($product['description']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                                    <td>
                                        <div class="stock-controls">
                                            <button class="btn btn-sm" onclick="adjustStock(<?php echo $product['id']; ?>, 'remove')">-</button>
                                            <span class="stock-display"><?php echo $product['current_stock']; ?></span>
                                            <button class="btn btn-sm" onclick="adjustStock(<?php echo $product['id']; ?>, 'add')">+</button>
                                        </div>
                                    </td>
                                    <td><?php echo formatCurrency($product['unit_price']); ?></td>
                                    <td><?php echo formatCurrency($product['cost_price']); ?></td>
                                    <td>
                                        <?php if ($product['nearest_expiry']): ?>
                                            <?php echo formatDate($product['nearest_expiry']); ?>
                                        <?php else: ?>
                                            <span style="color: var(--text-secondary);">No batches</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick="editProduct(<?php echo $product['id']; ?>)">✏ Edit</button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')">🗑 Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 40px; color: var(--text-secondary);">
                                    <div style="font-size: 24px; margin-bottom: 8px;">📦</div>
                                    <div>No products found</div>
                                    <div style="margin-top: 8px;">Click "+ Add Product" to add your first product</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add/Edit Product Modal -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title" id="modalTitle">Add New Product</div>
                <button class="modal-close" onclick="closeProductModal()">&times;</button>
            </div>
            
            <form id="productForm">
                <input type="hidden" id="productId" name="product_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="category">Category *</label>
                        <select id="category" name="category" required>
                            <option value="">Select Category</option>
                            <option value="Analgesic">Analgesic</option>
                            <option value="Antibiotic">Antibiotic</option>
                            <option value="Antidiabetic">Antidiabetic</option>
                            <option value="Antimalarial">Antimalarial</option>
                            <option value="Antihypertensive">Antihypertensive</option>
                            <option value="Gastrointestinal">Gastrointestinal</option>
                            <option value="Rehydration">Rehydration</option>
                            <option value="Supplement">Supplement</option>
                            <option value="Antiparasitic">Antiparasitic</option>
                            <option value="Respiratory">Respiratory</option>
                            <option value="Dermatology">Dermatology</option>
                            <option value="OTC / General">OTC / General</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="2"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="unit_price">Unit Price (TZS) *</label>
                        <input type="number" id="unit_price" name="unit_price" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="cost_price">Cost Price (TZS) *</label>
                        <input type="number" id="cost_price" name="cost_price" step="0.01" min="0" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="current_stock">Current Stock</label>
                        <input type="number" id="current_stock" name="current_stock" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label for="unit_of_measure">Unit of Measure</label>
                        <select id="unit_of_measure" name="unit_of_measure">
                            <option value="units">Units</option>
                            <option value="boxes">Boxes</option>
                            <option value="bottles">Bottles</option>
                            <option value="packs">Packs</option>
                            <option value="vials">Vials</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="min_stock_level">Min Stock Level</label>
                        <input type="number" id="min_stock_level" name="min_stock_level" min="0" value="10">
                    </div>
                    <div class="form-group">
                        <label for="reorder_point">Reorder Point</label>
                        <input type="number" id="reorder_point" name="reorder_point" min="0" value="20">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="max_stock_level">Max Stock Level</label>
                    <input type="number" id="max_stock_level" name="max_stock_level" min="0" value="1000">
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeProductModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Product</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Stock Adjustment Modal -->
    <div id="stockModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title">Adjust Stock</div>
                <button class="modal-close" onclick="closeStockModal()">&times;</button>
            </div>
            
            <form id="stockForm">
                <input type="hidden" id="stockProductId" name="product_id">
                <input type="hidden" id="adjustmentType" name="adjustment_type">
                
                <div class="form-group">
                    <label>Product</label>
                    <input type="text" id="stockProductName" readonly style="background: #f9f9f9;">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="quantity">Quantity *</label>
                        <input type="number" id="quantity" name="quantity" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="reason">Reason *</label>
                        <input type="text" id="reason" name="reason" placeholder="e.g., New stock arrival, damaged goods" required>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closeStockModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Adjust Stock</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Product modal functions
        function openAddProductModal() {
            document.getElementById('modalTitle').textContent = 'Add New Product';
            document.getElementById('productForm').reset();
            document.getElementById('productId').value = '';
            document.getElementById('productModal').classList.add('open');
        }
        
        function closeProductModal() {
            document.getElementById('productModal').classList.remove('open');
        }
        
        function editProduct(productId) {
            fetch(`inventory.php?action=get_product&product_id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const product = data.data;
                        document.getElementById('modalTitle').textContent = 'Edit Product';
                        document.getElementById('productId').value = product.id;
                        document.getElementById('name').value = product.name;
                        document.getElementById('category').value = product.category;
                        document.getElementById('description').value = product.description || '';
                        document.getElementById('unit_price').value = product.unit_price;
                        document.getElementById('cost_price').value = product.cost_price;
                        document.getElementById('current_stock').value = product.current_stock;
                        document.getElementById('min_stock_level').value = product.min_stock_level;
                        document.getElementById('max_stock_level').value = product.max_stock_level;
                        document.getElementById('reorder_point').value = product.reorder_point;
                        document.getElementById('unit_of_measure').value = product.unit_of_measure;
                        
                        document.getElementById('productModal').classList.add('open');
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to fetch product data');
                });
        }
        
        // Stock adjustment functions
        function adjustStock(productId, type) {
            const productName = event.target.closest('tr').querySelector('strong').textContent;
            document.getElementById('stockProductId').value = productId;
            document.getElementById('adjustmentType').value = type;
            document.getElementById('stockProductName').value = productName;
            document.getElementById('quantity').value = '';
            document.getElementById('reason').value = '';
            document.getElementById('stockModal').classList.add('open');
        }
        
        function closeStockModal() {
            document.getElementById('stockModal').classList.remove('open');
        }
        
        // Form submissions
        document.getElementById('productForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const productId = document.getElementById('productId').value;
            const action = productId ? 'update_product' : 'add_product';
            
            formData.append('action', action);
            
            fetch('inventory.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeProductModal();
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to save product');
            });
        });
        
        document.getElementById('stockForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'adjust_stock');
            
            fetch('inventory.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closeStockModal();
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to adjust stock');
            });
        });
        
        // Filter functionality
        function filterInventory() {
            const search = document.getElementById('search-input').value;
            const category = document.getElementById('category-filter').value;
            
            const params = new URLSearchParams();
            if (search) params.append('search', search);
            if (category) params.append('category', category);
            
            window.location.href = 'inventory.php?' + params.toString();
        }
        
        // Search on Enter key
        document.getElementById('search-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                filterInventory();
            }
        });
        
        // Category filter change
        document.getElementById('category-filter').addEventListener('change', filterInventory);
        
        // Logout
        function logout() {
            if (confirm('Are you sure you want to sign out?')) {
                window.location.href = 'logout.php';
            }
        }
        
        // Close modals on outside click
        document.getElementById('productModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeProductModal();
            }
        });
        
        document.getElementById('stockModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeStockModal();
            }
        });
        
                
        // Delete product function
        function deleteProduct(productId, productName) {
            if (confirm(`Are you sure you want to delete product "${productName}"?\n\nThis action cannot be undone.\n\nNote: Products with existing sales or purchase records cannot be deleted.`)) {
                const formData = new FormData();
                formData.append('action', 'delete_product');
                formData.append('product_id', productId);
                
                fetch('inventory.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to delete product');
                });
            }
        }
    </script>
</body>
</html>
