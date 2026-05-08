<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_multiple_items') {
        $items = json_decode($_POST['items'], true);
        $added_count = 0;
        $errors = [];
        
        if (!empty($items)) {
            foreach ($items as $item) {
                try {
                    $query = "INSERT INTO future_use_lists (product_name, product_type, notes, priority, 
                              estimated_date, patient_id, staff_id, branch, created_at) 
                              VALUES (:product_name, :product_type, :notes, :priority, 
                              :estimated_date, :patient_id, :staff_id, :branch, NOW())";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':product_name', $item['product_name']);
                    $stmt->bindParam(':product_type', $item['product_type'] ?? 'medicine');
                    $stmt->bindParam(':notes', $item['notes']);
                    $stmt->bindParam(':priority', $item['priority']);
                    $stmt->bindParam(':estimated_date', $item['estimated_date']);
                    $stmt->bindParam(':patient_id', $_POST['patient_id'] ?? null);
                    $stmt->bindParam(':staff_id', $user['id']);
                    $stmt->bindParam(':branch', $branch);
                    $stmt->execute();
                    
                    $added_count++;
                } catch (PDOException $e) {
                    $errors[] = "Error adding {$item['product_name']}: " . $e->getMessage();
                }
            }
        }
        
        if ($added_count > 0) {
            echo json_encode(['success' => true, 'message' => "$added_count items added successfully"]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No items were added. Errors: ' . implode(', ', $errors)]);
        }
        exit;
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'add_to_future_list') {
        $product_name = $_POST['product_name'] ?? '';
        $product_type = $_POST['product_type'] ?? 'medicine';
        $notes = $_POST['notes'] ?? '';
        $priority = $_POST['priority'] ?? 'medium';
        $estimated_date = $_POST['estimated_date'] ?? '';
        
        if (!empty($product_name)) {
            try {
                $query = "INSERT INTO future_use_lists (product_name, product_type, notes, priority, 
                          estimated_date, patient_id, staff_id, branch, created_at) 
                          VALUES (:product_name, :product_type, :notes, :priority, 
                          :estimated_date, :patient_id, :staff_id, :branch, NOW())";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':product_name', $product_name);
                $stmt->bindParam(':product_type', $product_type);
                $stmt->bindParam(':notes', $notes);
                $stmt->bindParam(':priority', $priority);
                $stmt->bindParam(':estimated_date', $estimated_date);
                $stmt->bindParam(':patient_id', $_POST['patient_id']);
                $stmt->bindParam(':staff_id', $user['id']);
                $stmt->bindParam(':branch', $branch);
                $stmt->execute();
                
                $success_message = "Product added to future use list successfully!";
            } catch (PDOException $e) {
                $error_message = "Error adding to future use list: " . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'update_priority') {
        $list_id = $_POST['list_id'];
        $priority = $_POST['priority'];
        
        try {
            $query = "UPDATE future_use_lists SET priority = :priority WHERE id = :list_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':priority', $priority);
            $stmt->bindParam(':list_id', $list_id);
            $stmt->execute();
            
            $success_message = "Priority updated successfully!";
        } catch (PDOException $e) {
            $error_message = "Error updating priority: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'mark_completed') {
        $list_id = $_POST['list_id'];
        
        try {
            $query = "UPDATE future_use_lists SET status = 'completed', completed_at = NOW() WHERE id = :list_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':list_id', $list_id);
            $stmt->execute();
            
            $success_message = "Item marked as completed!";
        } catch (PDOException $e) {
            $error_message = "Error marking as completed: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['action']) && $_POST['action'] === 'delete_item') {
        $list_id = $_POST['list_id'];
        
        try {
            $query = "DELETE FROM future_use_lists WHERE id = :list_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':list_id', $list_id);
            $stmt->execute();
            
            $success_message = "Item deleted successfully!";
        } catch (PDOException $e) {
            $error_message = "Error deleting item: " . $e->getMessage();
        }
    }
}

// Get future use lists
try {
    $query = "SELECT ful.*, p.name as patient_name 
              FROM future_use_lists ful 
              LEFT JOIN patients p ON ful.patient_id = p.id 
              WHERE ful.branch = :branch AND ful.status != 'completed'
              ORDER BY ful.priority DESC, ful.created_at ASC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':branch', $branch);
    $stmt->execute();
    $future_lists = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching future use lists: " . $e->getMessage();
    $future_lists = [];
}

// Get patients for dropdown
try {
    $patients_query = "SELECT id, name FROM patients WHERE branch = :branch ORDER BY name ASC";
    $patients_stmt = $db->prepare($patients_query);
    $patients_stmt->bindParam(':branch', $branch);
    $patients_stmt->execute();
    $patients = $patients_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $patients = [];
}

// Get completed items
try {
    $completed_query = "SELECT ful.*, p.name as patient_name 
                        FROM future_use_lists ful 
                        LEFT JOIN patients p ON ful.patient_id = p.id 
                        WHERE ful.branch = :branch AND ful.status = 'completed'
                        ORDER BY ful.completed_at DESC 
                        LIMIT 10";
    
    $completed_stmt = $db->prepare($completed_query);
    $completed_stmt->bindParam(':branch', $branch);
    $completed_stmt->execute();
    $completed_items = $completed_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $completed_items = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📋 Future Use Lists - Ebenezer Dispensary</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: rgba(255,255,255,0.95); border-radius: 15px; padding: 30px; margin-bottom: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .header h1 { color: #2c3e50; font-size: 2.5em; margin-bottom: 10px; }
        .header p { color: #7f8c8d; font-size: 1.2em; }
        .grid { display: grid; grid-template-columns: 1fr 2fr; gap: 25px; margin-bottom: 30px; }
        .card { background: rgba(255,255,255,0.95); border-radius: 15px; padding: 25px; box-shadow: 0 8px 25px rgba(0,0,0,0.15); }
        .card h3 { color: #2c3e50; font-size: 1.5em; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; color: #2c3e50; font-weight: bold; }
        .form-group input, .form-group select, .form-group textarea { 
            width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; 
            font-size: 16px; transition: border-color 0.3s ease; 
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { 
            outline: none; border-color: #667eea; 
        }
        .btn { display: inline-block; padding: 12px 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
               color: white; text-decoration: none; border-radius: 8px; font-weight: bold; 
               transition: all 0.3s ease; margin: 5px; border: none; cursor: pointer; 
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }
        .btn-success { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); }
        .btn-warning { background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%); }
        .btn-danger { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); }
        .btn-sm { padding: 8px 15px; font-size: 14px; }
        .alert { padding: 15px; border-radius: 8px; margin: 15px 0; }
        .alert-success { background: #d4edda; color: #155724; border-left: 5px solid #27ae60; }
        .alert-error { background: #f8d7da; color: #721c24; border-left: 5px solid #e74c3c; }
        .list-item { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 15px; border-left: 5px solid #667eea; }
        .list-item.high-priority { border-left-color: #e74c3c; }
        .list-item.medium-priority { border-left-color: #f39c12; }
        .list-item.low-priority { border-left-color: #27ae60; }
        .list-item h4 { color: #2c3e50; margin-bottom: 10px; }
        .list-item .meta { color: #7f8c8d; font-size: 14px; margin-bottom: 10px; }
        .list-item .actions { margin-top: 15px; }
        .priority-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; color: white; }
        .priority-high { background: #e74c3c; }
        .priority-medium { background: #f39c12; }
        .priority-low { background: #27ae60; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-card { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 20px; border-radius: 10px; text-align: center; }
        .stat-card h4 { color: #2c3e50; font-size: 2em; margin-bottom: 5px; }
        .stat-card p { color: #7f8c8d; font-weight: bold; }
        .completed-item { opacity: 0.7; background: #e9ecef; }
        .empty-state { text-align: center; padding: 40px; color: #7f8c8d; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 Future Use Lists</h1>
            <p>Manage products for future purchases and reorders</p>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="grid">
            <!-- Add New Item Form -->
            <div class="card">
                <h3>➕ Add to Future Use List</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_to_future_list">
                    
                    <div class="form-group">
                        <label for="product_name">Product Name *</label>
                        <input type="text" id="product_name" name="product_name" required placeholder="Enter product name">
                    </div>

                    <div class="form-group">
                        <label for="product_type">Product Type</label>
                        <select id="product_type" name="product_type">
                            <option value="medicine">Medicine</option>
                            <option value="medical_supply">Medical Supply</option>
                            <option value="equipment">Equipment</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="patient_id">Associated Patient (Optional)</label>
                        <select id="patient_id" name="patient_id">
                            <option value="">No specific patient</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo $patient['id']; ?>"><?php echo htmlspecialchars($patient['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="priority">Priority</label>
                        <select id="priority" name="priority">
                            <option value="high">High Priority</option>
                            <option value="medium" selected>Medium Priority</option>
                            <option value="low">Low Priority</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="estimated_date">Estimated Purchase Date</label>
                        <input type="date" id="estimated_date" name="estimated_date">
                    </div>

                    <div class="form-group">
                        <label for="notes">Notes</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Add any notes or special instructions"></textarea>
                    </div>

                    <button type="submit" class="btn btn-success">➕ Add to List</button>
                </form>
            </div>

            <!-- Future Use Lists -->
            <div class="card">
                <h3>📋 Current Future Use List</h3>
                
                <!-- Statistics -->
                <div class="stats">
                    <div class="stat-card">
                        <h4><?php echo count($future_lists); ?></h4>
                        <p>Active Items</p>
                    </div>
                    <div class="stat-card">
                        <h4><?php echo count(array_filter($future_lists, fn($item) => $item['priority'] === 'high')); ?></h4>
                        <p>High Priority</p>
                    </div>
                    <div class="stat-card">
                        <h4><?php echo count(array_filter($future_lists, fn($item) => $item['priority'] === 'medium')); ?></h4>
                        <p>Medium Priority</p>
                    </div>
                    <div class="stat-card">
                        <h4><?php echo count(array_filter($future_lists, fn($item) => $item['priority'] === 'low')); ?></h4>
                        <p>Low Priority</p>
                    </div>
                </div>

                <?php if (empty($future_lists)): ?>
                    <div class="empty-state">
                        <h4>📝 No items in future use list</h4>
                        <p>Add products that you'll need to purchase in the future</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($future_lists as $item): ?>
                        <div class="list-item <?php echo $item['priority'] . '-priority'; ?>">
                            <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                            <div class="meta">
                                <span class="priority-badge priority-<?php echo $item['priority']; ?>">
                                    <?php echo ucfirst($item['priority']); ?> Priority
                                </span>
                                <span> | Type: <?php echo ucfirst(str_replace('_', ' ', $item['product_type'])); ?></span>
                                <?php if ($item['patient_name']): ?>
                                    <span> | Patient: <?php echo htmlspecialchars($item['patient_name']); ?></span>
                                <?php endif; ?>
                                <?php if ($item['estimated_date']): ?>
                                    <span> | Est. Date: <?php echo date('M j, Y', strtotime($item['estimated_date'])); ?></span>
                                <?php endif; ?>
                                <span> | Added: <?php echo date('M j, Y', strtotime($item['created_at'])); ?></span>
                            </div>
                            <?php if ($item['notes']): ?>
                                <p><strong>Notes:</strong> <?php echo htmlspecialchars($item['notes']); ?></p>
                            <?php endif; ?>
                            <div class="actions">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="update_priority">
                                    <input type="hidden" name="list_id" value="<?php echo $item['id']; ?>">
                                    <select name="priority" onchange="this.form.submit()" class="btn-sm">
                                        <option value="high" <?php echo $item['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                                        <option value="medium" <?php echo $item['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                        <option value="low" <?php echo $item['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                                    </select>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="mark_completed">
                                    <input type="hidden" name="list_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="btn btn-success btn-sm">✅ Complete</button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="delete_item">
                                    <input type="hidden" name="list_id" value="<?php echo $item['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">🗑️ Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Completed Items -->
        <?php if (!empty($completed_items)): ?>
            <div class="card">
                <h3>✅ Recently Completed Items</h3>
                <?php foreach ($completed_items as $item): ?>
                    <div class="list-item completed-item">
                        <h4><?php echo htmlspecialchars($item['product_name']); ?> ✅</h4>
                        <div class="meta">
                            <span>Completed: <?php echo date('M j, Y H:i', strtotime($item['completed_at'])); ?></span>
                            <?php if ($item['patient_name']): ?>
                                <span> | Patient: <?php echo htmlspecialchars($item['patient_name']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Navigation -->
        <div style="text-align: center; margin-top: 30px;">
            <a href="index.php" class="btn">🏠 Dashboard</a>
            <a href="sales.php" class="btn">💰 Sales</a>
            <a href="inventory.php" class="btn">📦 Inventory</a>
            <a href="reports.php" class="btn">📊 Reports</a>
        </div>
    </div>
</body>
</html>
