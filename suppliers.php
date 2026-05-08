<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('manage_suppliers')) {
    handleError('You do not have permission to manage suppliers');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_supplier') {
            try {
                $name = sanitize($_POST['name'] ?? '');
                $contact_person = sanitize($_POST['contact_person'] ?? '');
                $phone = sanitize($_POST['phone'] ?? '');
                $email = sanitize($_POST['email'] ?? '');
                $address = sanitize($_POST['address'] ?? '');
                $products_specialized = sanitize($_POST['products_specialized'] ?? '');
                $payment_terms = sanitize($_POST['payment_terms'] ?? '');
                $notes = sanitize($_POST['notes'] ?? '');
                
                // Validation
                $errors = [];
                if (empty($name)) $errors[] = "Supplier name is required";
                if (empty($phone)) $errors[] = "Phone number is required";
                
                if (!empty($errors)) {
                    $_SESSION['error'] = implode(', ', $errors);
                    header('Location: suppliers.php');
                    exit;
                }
                
                // Check for duplicate supplier (allow updates)
                $checkQuery = "SELECT id FROM suppliers WHERE name = :name AND id != :exclude_id";
                $checkStmt = $db->prepare($checkQuery);
                $checkStmt->bindParam(':name', $name);
                $checkStmt->bindValue(':exclude_id', 0, PDO::PARAM_INT);
                $checkStmt->execute();
                
                $existingSupplier = $checkStmt->fetch();
                
                if ($existingSupplier) {
                    // Update existing supplier instead of blocking
                    $updateQuery = "UPDATE suppliers SET contact_person = :contact_person, phone = :phone, email = :email, address = :address, products_specialized = :products_specialized, payment_terms = :payment_terms, notes = :notes WHERE id = :id";
                    $updateStmt = $db->prepare($updateQuery);
                    $updateResult = $updateStmt->execute([
                        ':contact_person' => $contact_person,
                        ':phone' => $phone,
                        ':email' => $email,
                        ':address' => $address,
                        ':products_specialized' => $products_specialized,
                        ':payment_terms' => $payment_terms,
                        ':notes' => $notes,
                        ':id' => $existingSupplier['id']
                    ]);
                    
                    if ($updateResult) {
                        $_SESSION['success'] = 'Supplier information updated successfully';
                    } else {
                        $_SESSION['error'] = 'Failed to update supplier information';
                    }
                    header('Location: suppliers.php');
                    exit;
                }
                
                // Insert supplier
                $query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                         VALUES (:name, :contact_person, :phone, :email, :address, :products_specialized, :payment_terms, :notes, 1)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':contact_person', $contact_person);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':products_specialized', $products_specialized);
                $stmt->bindParam(':payment_terms', $payment_terms);
                $stmt->bindParam(':notes', $notes);
                $stmt->execute();
                
                $_SESSION['success'] = 'Supplier added successfully';
                header('Location: suppliers.php');
                exit;
                
            } catch (Exception $e) {
                $_SESSION['error'] = 'Failed to add supplier: ' . $e->getMessage();
                header('Location: suppliers.php');
                exit;
            }
        }
        
        elseif ($_POST['action'] === 'edit_supplier') {
            try {
                $supplier_id = intval($_POST['supplier_id'] ?? 0);
                $name = sanitize($_POST['name'] ?? '');
                $contact_person = sanitize($_POST['contact_person'] ?? '');
                $phone = sanitize($_POST['phone'] ?? '');
                $email = sanitize($_POST['email'] ?? '');
                $address = sanitize($_POST['address'] ?? '');
                $products_specialized = sanitize($_POST['products_specialized'] ?? '');
                $payment_terms = sanitize($_POST['payment_terms'] ?? '');
                $notes = sanitize($_POST['notes'] ?? '');
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                // Validation
                $errors = [];
                if (empty($name)) $errors[] = "Supplier name is required";
                if (empty($phone)) $errors[] = "Phone number is required";
                if ($supplier_id <= 0) $errors[] = "Invalid supplier ID";
                
                if (!empty($errors)) {
                    $_SESSION['error'] = implode(', ', $errors);
                    header('Location: suppliers.php');
                    exit;
                }
                
                // Check for duplicate supplier (excluding current)
                $checkQuery = "SELECT id FROM suppliers WHERE name = :name AND id != :exclude_id";
                $checkStmt = $db->prepare($checkQuery);
                $checkStmt->bindParam(':name', $name);
                $checkStmt->bindParam(':exclude_id', $supplier_id);
                $checkStmt->execute();
                
                if ($checkStmt->fetch()) {
                    $_SESSION['error'] = 'A supplier with this name already exists';
                    header('Location: suppliers.php');
                    exit;
                }
                
                // Update supplier
                $query = "UPDATE suppliers SET name = :name, contact_person = :contact_person, phone = :phone, 
                         email = :email, address = :address, products_specialized = :products_specialized, 
                         payment_terms = :payment_terms, notes = :notes, is_active = :is_active 
                         WHERE id = :supplier_id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':contact_person', $contact_person);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':products_specialized', $products_specialized);
                $stmt->bindParam(':payment_terms', $payment_terms);
                $stmt->bindParam(':notes', $notes);
                $stmt->bindParam(':is_active', $is_active);
                $stmt->bindParam(':supplier_id', $supplier_id);
                $stmt->execute();
                
                $_SESSION['success'] = 'Supplier updated successfully';
                header('Location: suppliers.php');
                exit;
                
            } catch (Exception $e) {
                $_SESSION['error'] = 'Failed to update supplier: ' . $e->getMessage();
                header('Location: suppliers.php');
                exit;
            }
        }
        
        elseif ($_POST['action'] === 'delete_supplier') {
            try {
                $supplier_id = intval($_POST['supplier_id'] ?? 0);
                
                if ($supplier_id <= 0) {
                    $_SESSION['error'] = 'Invalid supplier ID';
                    header('Location: suppliers.php');
                    exit;
                }
                
                // Check if supplier has purchases
                $checkPurchases = "SELECT COUNT(*) as count FROM purchases WHERE supplier_id = :supplier_id";
                $stmt = $db->prepare($checkPurchases);
                $stmt->bindParam(':supplier_id', $supplier_id);
                $stmt->execute();
                $purchaseCount = $stmt->fetchColumn();
                
                if ($purchaseCount > 0) {
                    $_SESSION['error'] = "Cannot delete supplier - they have $purchaseCount purchase records. Consider deactivating instead.";
                    header('Location: suppliers.php');
                    exit;
                }
                
                // Delete supplier
                $deleteQuery = "DELETE FROM suppliers WHERE id = :supplier_id";
                $stmt = $db->prepare($deleteQuery);
                $stmt->bindParam(':supplier_id', $supplier_id);
                $stmt->execute();
                
                $_SESSION['success'] = 'Supplier deleted successfully';
                header('Location: suppliers.php');
                exit;
                
            } catch (Exception $e) {
                $_SESSION['error'] = 'Failed to delete supplier: ' . $e->getMessage();
                header('Location: suppliers.php');
                exit;
            }
        }
    }
}

// Get search and filter parameters
$search = sanitize($_GET['search'] ?? '');
$status_filter = sanitize($_GET['status'] ?? 'all');

// Build suppliers query with search and filter (handle missing purchases table gracefully)
$suppliers_query = "SELECT s.*, 
                    COALESCE((SELECT COUNT(*) FROM purchases WHERE supplier_id = s.id), 0) as purchase_count,
                    COALESCE((SELECT COALESCE(SUM(total_amount), 0) FROM purchases WHERE supplier_id = s.id), 0) as total_purchases
                    FROM suppliers s WHERE 1=1";

$params = [];

if (!empty($search)) {
    $suppliers_query .= " AND (s.name LIKE :search OR s.contact_person LIKE :search OR s.phone LIKE :search OR s.email LIKE :search)";
    $search_param = "%$search%";
    $params[] = ['param' => ':search', 'value' => $search_param, 'type' => PDO::PARAM_STR];
}

if ($status_filter !== 'all') {
    $suppliers_query .= " AND s.is_active = :status";
    $params[] = ['param' => ':status', 'value' => ($status_filter === 'active' ? 1 : 0), 'type' => PDO::PARAM_INT];
}

$suppliers_query .= " ORDER BY s.name";

$suppliers_stmt = $db->prepare($suppliers_query);
foreach ($params as $param) {
    $suppliers_stmt->bindValue($param['param'], $param['value'], $param['type']);
}
$suppliers_stmt->execute();
$suppliers = $suppliers_stmt->fetchAll();

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Management - <?php echo APP_NAME; ?></title>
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

        /* HEADER CONTROLS */
        .header-controls { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px; }
        .search-filters { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }

        /* BUTTONS */
        .btn { padding: 8px 16px; border-radius: var(--radius-sm); font-size: 12px; cursor: pointer; font-weight: 600; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary); transition: all 0.15s; text-decoration: none; display: inline-block; }
        .btn:hover { background: var(--bg-secondary); }
        .btn-primary { background: var(--green); color: #fff; border-color: var(--green); }
        .btn-primary:hover { background: var(--green-dark); }
        .btn-secondary { background: var(--bg-secondary); color: var(--text-primary); }
        .btn-danger { background: var(--red); color: #fff; border-color: var(--red); }
        .btn-danger:hover { background: #7a1f1f; }
        .btn-sm { padding: 6px 12px; font-size: 11px; }

        /* SEARCH AND FILTERS */
        .search-input { padding: 8px 12px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 12px; min-width: 200px; }
        .filter-select { padding: 8px 12px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 12px; }

        /* ALERTS */
        .alert { padding: 12px; border-radius: var(--radius-sm); margin-bottom: 16px; border: 1px solid; }
        .alert-success { background: #d4edda; color: #155724; border-color: #c3e6cb; }
        .alert-error { background: #fee2e2; color: #991b1b; border-color: #fecaca; }

        /* SUPPLIER TABLE */
        .supplier-table { width: 100%; border-collapse: collapse; font-size: 12px; background: var(--bg-primary); border-radius: var(--radius-md); overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .supplier-table th { background: var(--bg-secondary); text-align: left; padding: 12px; font-weight: 600; color: var(--text-secondary); border-bottom: 1px solid var(--border); text-transform: uppercase; font-size: 11px; letter-spacing: 0.04em; }
        .supplier-table td { padding: 12px; border-bottom: 1px solid var(--border); }
        .supplier-table tr:hover { background: var(--bg-secondary); }
        .supplier-table tr:last-child td { border-bottom: none; }

        /* STATUS BADGES */
        .status-badge { padding: 4px 8px; border-radius: 12px; font-size: 10px; font-weight: 600; text-transform: uppercase; }
        .status-active { background: #d4edda; color: #155724; }
        .status-inactive { background: #fee2e2; color: #991b1b; }

        /* ACTION BUTTONS */
        .action-buttons { display: flex; gap: 5px; }
        .action-btn { padding: 4px 8px; border-radius: var(--radius-sm); font-size: 10px; cursor: pointer; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary); transition: all 0.15s; }
        .action-btn:hover { background: var(--bg-secondary); }
        .action-btn.edit { color: var(--blue); border-color: var(--blue); }
        .action-btn.delete { color: var(--red); border-color: var(--red); }

        /* MODAL */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal.open { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: var(--bg-primary); border-radius: var(--radius-lg); padding: 24px; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; }
        .modal-header { margin-bottom: 20px; }
        .modal-title { font-size: 18px; font-weight: 700; color: var(--text-primary); }
        .modal-body { margin-bottom: 20px; }
        .modal-footer { display: flex; gap: 10px; justify-content: flex-end; }

        /* FORM */
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: var(--text-secondary); font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 12px; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--green); box-shadow: 0 0 0 2px rgba(29,158,117,0.1); }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        /* STATS */
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .stat-card { background: var(--bg-primary); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 16px; text-align: center; }
        .stat-value { font-size: 24px; font-weight: 700; color: var(--green); margin-bottom: 4px; }
        .stat-label { font-size: 12px; color: var(--text-secondary); text-transform: uppercase; letter-spacing: 0.04em; }

        /* EMPTY STATE */
        .empty-state { text-align: center; padding: 60px 20px; color: var(--text-secondary); }
        .empty-state-icon { font-size: 48px; margin-bottom: 16px; }
        .empty-state-title { font-size: 18px; font-weight: 600; margin-bottom: 8px; }
        .empty-state-text { font-size: 14px; margin-bottom: 20px; }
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
                <a href="inventory.php" class="nav-item">▦ Inventory</a>
                <a href="expiry.php" class="nav-item">⚠ Expiry Alerts</a>
                <a href="suppliers.php" class="nav-item active">◎ Suppliers</a>
                <a href="reports.php" class="nav-item">◫ Reports</a>
                <a href="history.php" class="nav-item">≡ History</a>
                <a href="branches.php" class="nav-item">⊞ Branches</a>
                
                <?php if ($user['can_admin'] ?? false): ?>
                <div class="nav-sep">Admin</div>
                <a href="staff.php" class="nav-item">♟ Staff Accounts</a>
                <?php endif; ?>
            </div>
            
            <div style="padding: 10px 14px; border-top: 1px solid var(--border); margin-top: auto;">
                <button class="btn btn-sm" style="width:100%" onclick="logout()">Sign out</button>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main">
            <div class="header-controls">
                <div class="pg-title">Supplier Management</div>
                <div class="search-filters">
                    <input type="text" class="search-input" placeholder="Search suppliers..." value="<?php echo htmlspecialchars($search); ?>" id="searchInput">
                    <select class="filter-select" id="statusFilter">
                        <option value="all" <?php echo ($status_filter === 'all') ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo ($status_filter === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo ($status_filter === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                    <button class="btn btn-primary" onclick="openAddModal()">+ Add Supplier</button>
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <?php 
                    echo htmlspecialchars($_SESSION['success']); 
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <?php 
                    echo htmlspecialchars($_SESSION['error']); 
                    unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <!-- STATS ROW -->
            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-value"><?php echo count($suppliers); ?></div>
                    <div class="stat-label">Total Suppliers</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo count(array_filter($suppliers, fn($s) => $s['is_active'])); ?></div>
                    <div class="stat-label">Active Suppliers</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo array_sum(array_column($suppliers, 'purchase_count')); ?></div>
                    <div class="stat-label">Total Purchases</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?php echo formatCurrency(array_sum(array_column($suppliers, 'total_purchases'))); ?></div>
                    <div class="stat-label">Total Volume</div>
                </div>
            </div>

            <!-- SUPPLIER TABLE -->
            <?php if (!empty($suppliers)): ?>
                <table class="supplier-table">
                    <thead>
                        <tr>
                            <th>Supplier Name</th>
                            <th>Contact Person</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Products</th>
                            <th>Purchases</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($suppliers as $supplier): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($supplier['name']); ?></strong>
                                    <?php if ($supplier['address']): ?>
                                        <div style="font-size: 11px; color: var(--text-secondary);"><?php echo htmlspecialchars($supplier['address']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($supplier['contact_person'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($supplier['phone']); ?></td>
                                <td><?php echo htmlspecialchars($supplier['email'] ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($supplier['products_specialized'] ?: 'N/A'); ?></td>
                                <td>
                                    <div><?php echo $supplier['purchase_count']; ?> purchases</div>
                                    <div style="font-size: 11px; color: var(--text-secondary);"><?php echo formatCurrency($supplier['total_purchases']); ?></div>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $supplier['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $supplier['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="action-btn edit" onclick="openEditModal(<?php echo $supplier['id']; ?>)" title="Edit">✏️</button>
                                        <button class="action-btn delete" onclick="deleteSupplier(<?php echo $supplier['id']; ?>, '<?php echo htmlspecialchars($supplier['name']); ?>')" title="Delete">🗑️</button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🏢</div>
                    <div class="empty-state-title">No suppliers found</div>
                    <div class="empty-state-text">
                        <?php if (!empty($search) || $status_filter !== 'all'): ?>
                            Try adjusting your search or filters
                        <?php else: ?>
                            Get started by adding your first supplier
                        <?php endif; ?>
                    </div>
                    <button class="btn btn-primary" onclick="openAddModal()">+ Add Supplier</button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ADD/EDIT MODAL -->
    <div id="supplierModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title" id="modalTitle">Add Supplier</div>
            </div>
            <div class="modal-body">
                <form id="supplierForm">
                    <input type="hidden" id="supplierId" name="supplier_id">
                    <input type="hidden" id="formAction" name="action" value="add_supplier">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Supplier Name *</label>
                            <input type="text" id="name" name="name" required>
                        </div>
                        <div class="form-group">
                            <label for="contact_person">Contact Person</label>
                            <input type="text" id="contact_person" name="contact_person">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="phone">Phone *</label>
                            <input type="tel" id="phone" name="phone" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="2"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="products_specialized">Products Specialized</label>
                        <input type="text" id="products_specialized" name="products_specialized" placeholder="e.g., Pharmaceuticals, Medical Equipment">
                    </div>
                    
                    <div class="form-group">
                        <label for="payment_terms">Payment Terms</label>
                        <input type="text" id="payment_terms" name="payment_terms" placeholder="e.g., Net 30, COD">
                    </div>
                    
                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group" id="statusGroup" style="display: none;">
                        <label>
                            <input type="checkbox" id="is_active" name="is_active" checked>
                            Active Supplier
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal()">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveSupplier()">Save Supplier</button>
            </div>
        </div>
    </div>

    <script>
        // Search and filter functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const search = this.value;
            const status = document.getElementById('statusFilter').value;
            window.location.href = `suppliers.php?search=${encodeURIComponent(search)}&status=${status}`;
        });

        document.getElementById('statusFilter').addEventListener('change', function() {
            const search = document.getElementById('searchInput').value;
            const status = this.value;
            window.location.href = `suppliers.php?search=${encodeURIComponent(search)}&status=${status}`;
        });

        // Modal functions
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add Supplier';
            document.getElementById('formAction').value = 'add_supplier';
            document.getElementById('supplierId').value = '';
            document.getElementById('supplierForm').reset();
            document.getElementById('statusGroup').style.display = 'none';
            document.getElementById('supplierModal').classList.add('open');
        }

        function openEditModal(supplierId) {
            document.getElementById('modalTitle').textContent = 'Edit Supplier';
            document.getElementById('formAction').value = 'edit_supplier';
            document.getElementById('supplierId').value = supplierId;
            document.getElementById('statusGroup').style.display = 'block';
            
            // Load supplier data
            fetch(`get_supplier.php?id=${supplierId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('name').value = data.supplier.name;
                        document.getElementById('contact_person').value = data.supplier.contact_person || '';
                        document.getElementById('phone').value = data.supplier.phone;
                        document.getElementById('email').value = data.supplier.email || '';
                        document.getElementById('address').value = data.supplier.address || '';
                        document.getElementById('products_specialized').value = data.supplier.products_specialized || '';
                        document.getElementById('payment_terms').value = data.supplier.payment_terms || '';
                        document.getElementById('notes').value = data.supplier.notes || '';
                        document.getElementById('is_active').checked = data.supplier.is_active;
                        document.getElementById('supplierModal').classList.add('open');
                    } else {
                        alert('Failed to load supplier data: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load supplier data');
                });
        }

        function closeModal() {
            document.getElementById('supplierModal').classList.remove('open');
        }

        function saveSupplier() {
            const form = document.getElementById('supplierForm');
            const formData = new FormData(form);
            
            // Debug: Log form data
            console.log('Saving supplier with data:');
            for (let [key, value] of formData.entries()) {
                console.log(key + ': ' + value);
            }
            
            fetch('suppliers.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.text();
            })
            .then(html => {
                console.log('Response received:', html.substring(0, 200));
                // Check if response contains error message
                if (html.includes('alert-error')) {
                    // Extract error message from HTML
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = html;
                    const errorDiv = tempDiv.querySelector('.alert-error');
                    if (errorDiv) {
                        alert('Error: ' + errorDiv.textContent.trim());
                    } else {
                        alert('Failed to save supplier. Please check the form and try again.');
                    }
                } else {
                    // Success - reload page
                    window.location.reload();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to save supplier: ' + error.message);
            });
        }

        function deleteSupplier(supplierId, supplierName) {
            if (confirm(`Are you sure you want to delete "${supplierName}"? This action cannot be undone.`)) {
                const formData = new FormData();
                formData.append('action', 'delete_supplier');
                formData.append('supplier_id', supplierId);
                
                fetch('suppliers.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.text())
                .then(() => {
                    window.location.reload();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to delete supplier');
                });
            }
        }

        // Logout
        function logout() {
            if (confirm('Are you sure you want to sign out?')) {
                window.location.href = 'logout.php';
            }
        }

        // Close modal on outside click
        document.getElementById('supplierModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>
