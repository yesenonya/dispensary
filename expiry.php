<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Get products with expiry information
$expiry_query = "SELECT p.*, MIN(pb.expiry_date) as nearest_expiry FROM products p 
                 LEFT JOIN product_batches pb ON p.id = pb.product_id AND pb.quantity_remaining > 0
                 WHERE p.is_active = 1 GROUP BY p.id ORDER BY nearest_expiry ASC";
$expiry_stmt = $db->prepare($expiry_query);
$expiry_stmt->execute();
$products = $expiry_stmt->fetchAll();

// Count expiry alerts
$expired = 0;
$expiring_soon = 0;
$expiring_later = 0;
$good = 0;

foreach ($products as $product) {
    if (!$product['nearest_expiry']) continue;
    
    $days_left = (strtotime($product['nearest_expiry']) - strtotime(date('Y-m-d'))) / 86400;
    
    if ($days_left < 0) {
        $expired++;
    } elseif ($days_left <= 30) {
        $expiring_soon++;
    } elseif ($days_left <= 90) {
        $expiring_later++;
    } else {
        $good++;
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
    <title>Expiry Alerts - <?php echo APP_NAME; ?></title>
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

        /* METRICS */
        .metric-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; margin-bottom: 18px; }
        .mc { background: var(--bg-primary); border-radius: var(--radius-md); padding: 12px 14px; border: 1px solid var(--border); }
        .mc-label { font-size: 10px; color: var(--text-secondary); margin-bottom: 5px; font-weight: 500; text-transform: uppercase; letter-spacing: .04em; }
        .mc-val { font-size: 20px; font-weight: 700; }
        .red { color: var(--red); }
        .amber { color: var(--amber); }
        .green { color: var(--green); }

        /* CARD */
        .card { background: var(--bg-primary); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 14px; margin-bottom: 14px; overflow-x: auto; }
        .card-title { font-size: 11px; font-weight: 700; color: var(--text-secondary); margin-bottom: 12px; text-transform: uppercase; letter-spacing: .05em; }

        /* TABLE */
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th { text-align: left; padding: 7px 8px; font-size: 10px; font-weight: 700; color: var(--text-secondary); border-bottom: 1px solid var(--border); text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }
        td { padding: 8px 8px; border-bottom: 1px solid var(--border); }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f9f9f8; }

        /* EXPIRY ROWS */
        .expiry-critical td { background: #fff1f1 !important; }
        .expiry-warn td { background: #fffbeb !important; }

        /* STATUS BADGES */
        .status-badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 10px; font-weight: 600; }
        .status-expired { background: #fee2e2; color: #991b1b; }
        .status-soon { background: #fef3c7; color: #92400e; }
        .status-later { background: #f0f9ff; color: #1e40af; }
        .status-good { background: #dcfce7; color: #166534; }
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
                <a href="expiry.php" class="nav-item active">⚠ Expiry Alerts</a>
                <a href="suppliers.php" class="nav-item">◎ Suppliers</a>
                <a href="reports.php" class="nav-item">◫ Reports</a>
                <a href="history.php" class="nav-item">≡ History</a>
                <a href="branches.php" class="nav-item">⊞ Branches</a>
                
                <?php if ($user['can_admin'] ?? false): ?>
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
            <div class="pg-title">Expiry Alerts</div>
            
            <div class="metric-grid">
                <div class="mc">
                    <div class="mc-label">⛔ Expired</div>
                    <div class="mc-val red"><?php echo $expired; ?></div>
                </div>
                <div class="mc">
                    <div class="mc-label">🔴 Expiring ≤30 days</div>
                    <div class="mc-val amber"><?php echo $expiring_soon; ?></div>
                </div>
                <div class="mc">
                    <div class="mc-label">🟡 Expiring ≤90 days</div>
                    <div class="mc-val"><?php echo $expiring_later; ?></div>
                </div>
                <div class="mc">
                    <div class="mc-label">✅ Good</div>
                    <div class="mc-val green"><?php echo $good; ?></div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-title">Products by Expiry Status</div>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 160px; padding-left: 14px;">Product</th>
                            <th style="width: 110px;">Category</th>
                            <th style="width: 55px;">Stock</th>
                            <th style="width: 100px;">Expiry Date</th>
                            <th style="width: 90px;">Days Left</th>
                            <th style="width: 80px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($products)): ?>
                            <?php foreach ($products as $product): ?>
                                <?php
                                $status = 'good';
                                $status_class = 'status-good';
                                $status_text = 'Good';
                                $row_class = '';
                                
                                if ($product['nearest_expiry']) {
                                    $days_left = (strtotime($product['nearest_expiry']) - strtotime(date('Y-m-d'))) / 86400;
                                    
                                    if ($days_left < 0) {
                                        $status = 'expired';
                                        $status_class = 'status-expired';
                                        $status_text = 'Expired';
                                        $row_class = 'expiry-critical';
                                    } elseif ($days_left <= 30) {
                                        $status = 'soon';
                                        $status_class = 'status-soon';
                                        $status_text = 'Expiring Soon';
                                        $row_class = 'expiry-warn';
                                    } elseif ($days_left <= 90) {
                                        $status = 'later';
                                        $status_class = 'status-later';
                                        $status_text = 'Expiring Soon';
                                    }
                                } else {
                                    $status_text = 'No Batches';
                                    $status_class = 'status-later';
                                }
                                ?>
                                <tr class="<?php echo $row_class; ?>">
                                    <td style="padding-left: 14px;"><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                                    <td><?php echo $product['current_stock']; ?></td>
                                    <td><?php echo $product['nearest_expiry'] ? formatDate($product['nearest_expiry']) : 'No batches'; ?></td>
                                    <td><?php 
                                        if ($product['nearest_expiry']) {
                                            $days_left = (strtotime($product['nearest_expiry']) - strtotime(date('Y-m-d'))) / 86400;
                                            echo $days_left >= 0 ? floor($days_left) : 'Expired';
                                        } else {
                                            echo 'N/A';
                                        }
                                    ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-secondary); padding: 20px;">
                                        No products found
                                    </td>
                                </tr>
                            <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Logout
        function logout() {
            if (confirm('Are you sure you want to sign out?')) {
                window.location.href = 'logout.php';
            }
        }
    </script>
</body>
</html>
