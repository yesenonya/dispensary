<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Get customer ID from request
$customer_id = sanitize($_GET['id'] ?? '');

if (empty($customer_id)) {
    echo '<div style="padding: 20px; text-align: center; color: red;">Customer ID is required</div>';
    exit;
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

try {
    // Get customer details
    $query = "SELECT p.*, 
                     (SELECT COUNT(*) FROM sales WHERE patient_id = p.id) as total_sales,
                     (SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE patient_id = p.id) as total_spent,
                     (SELECT MAX(created_at) FROM sales WHERE patient_id = p.id) as last_visit
              FROM patients p 
              WHERE p.id = :customer_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':customer_id', $customer_id);
    $stmt->execute();
    
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$customer) {
        echo '<div style="padding: 20px; text-align: center; color: red;">Customer not found</div>';
        exit;
    }
    
    // Display customer details
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Customer Details - Ebenezer Dispensary</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
            .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { text-align: center; margin-bottom: 30px; color: #1D9E75; }
            .detail-row { display: flex; justify-content: space-between; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #eee; }
            .detail-label { font-weight: 600; color: #666; }
            .detail-value { color: #333; }
            .stats { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 20px; }
            .print-btn { background: #1D9E75; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h2>👤 Customer Details</h2>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Name:</span>
                <span class="detail-value"><?php echo htmlspecialchars($customer['name'] ?? ''); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Phone:</span>
                <span class="detail-value"><?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Email:</span>
                <span class="detail-value"><?php echo htmlspecialchars($customer['email'] ?? 'N/A'); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Address:</span>
                <span class="detail-value"><?php echo htmlspecialchars($customer['address'] ?? 'N/A'); ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">Customer Since:</span>
                <span class="detail-value"><?php echo date('M j, Y', strtotime($customer['created_at'] ?? 'now')); ?></span>
            </div>
            
            <div class="stats">
                <h3>📊 Purchase Statistics</h3>
                <div class="detail-row">
                    <span class="detail-label">Total Sales:</span>
                    <span class="detail-value"><?php echo $customer['total_sales'] ?? 0; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Total Spent:</span>
                    <span class="detail-value">TZS <?php echo number_format($customer['total_spent'] ?? 0, 2); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Last Visit:</span>
                    <span class="detail-value"><?php echo $customer['last_visit'] ? date('M j, Y H:i', strtotime($customer['last_visit'])) : 'No visits yet'; ?></span>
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
