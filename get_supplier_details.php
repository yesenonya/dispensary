<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Get supplier ID from request
$supplier_id = sanitize($_GET['id'] ?? '');

if (empty($supplier_id)) {
    echo '<div style="padding: 20px; text-align: center; color: red;">Supplier ID is required</div>';
    exit;
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

try {
    // Get supplier details
    $query = "SELECT s.*, 
                     (SELECT COUNT(*) FROM purchases WHERE supplier_id = s.id) as total_purchases,
                     (SELECT COALESCE(SUM(total_amount), 0) FROM purchases WHERE supplier_id = s.id) as total_purchased,
                     (SELECT MAX(created_at) FROM purchases WHERE supplier_id = s.id) as last_order
              FROM suppliers s 
              WHERE s.id = :supplier_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':supplier_id', $supplier_id);
    $stmt->execute();
    
    $supplier = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$supplier) {
        echo '<div style="padding: 20px; text-align: center; color: red;">Supplier not found</div>';
        exit;
    }
    
    // Display supplier details
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Supplier Details - Ebenezer Dispensary</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
            .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { text-align: center; margin-bottom: 30px; color: #f39c12; }
            .detail-row { display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #eee; }
            .detail-label { font-weight: 600; color: #666; }
            .detail-value { color: #333; }
            .stats { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 20px; }
            .print-btn { background: #f39c12; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h2>🏢 Supplier Details</h2>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Company Name:</span>
                <span class="detail-value"><?php echo htmlspecialchars($supplier['name'] ?? ''); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Contact Person:</span>
                <span class="detail-value"><?php echo htmlspecialchars($supplier['contact_person'] ?? 'N/A'); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Phone:</span>
                <span class="detail-value"><?php echo htmlspecialchars($supplier['phone'] ?? 'N/A'); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Email:</span>
                <span class="detail-value"><?php echo htmlspecialchars($supplier['email'] ?? 'N/A'); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Address:</span>
                <span class="detail-value"><?php echo htmlspecialchars($supplier['address'] ?? 'N/A'); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Supplier Since:</span>
                <span class="detail-value"><?php echo date('M j, Y', strtotime($supplier['created_at'] ?? 'now')); ?></span>
            </div>
            
            <div class="stats">
                <h3>📊 Purchase Statistics</h3>
                <div class="detail-row">
                    <span class="detail-label">Total Orders:</span>
                    <span class="detail-value"><?php echo $supplier['total_purchases'] ?? 0; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Total Purchased:</span>
                    <span class="detail-value">TZS <?php echo number_format($supplier['total_purchased'] ?? 0, 2); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Last Order:</span>
                    <span class="detail-value"><?php echo $supplier['last_order'] ? date('M j, Y H:i', strtotime($supplier['last_order'])) : 'No orders yet'; ?></span>
                </div>
            </div>
            
            <button class="print-btn" onclick="window.print()">🖨️ Print Details</button>
        </div>
    </body>
    </html>
    <?php
    
} catch (PDOException $e) {
    echo '<div style="padding: 20px; text-align: center; color: red;">Database error: ' . $e->getMessage() . '</div>';
}
?>
