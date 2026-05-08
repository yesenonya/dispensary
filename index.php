<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Get current user and branch
$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Get dashboard statistics
$today = date('Y-m-d');

// Today's sales
$sales_query = "SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total 
                FROM sales 
                WHERE DATE(sale_date) = :today AND branch = :branch";
$sales_stmt = $db->prepare($sales_query);
$sales_stmt->bindParam(':today', $today);
$sales_stmt->bindParam(':branch', $branch);
$sales_stmt->execute();
$sales_data = $sales_stmt->fetch();

// Today's purchases
$purchase_query = "SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total 
                  FROM purchases 
                  WHERE purchase_date = :today AND branch = :branch";
$purchase_stmt = $db->prepare($purchase_query);
$purchase_stmt->bindParam(':today', $today);
$purchase_stmt->bindParam(':branch', $branch);
$purchase_stmt->execute();
$purchase_data = $purchase_stmt->fetch();

// Today's expenses
$expense_query = "SELECT COUNT(*) as count, COALESCE(SUM(amount), 0) as total 
                  FROM expenses 
                  WHERE expense_date = :today AND branch = :branch";
$expense_stmt = $db->prepare($expense_query);
$expense_stmt->bindParam(':today', $today);
$expense_stmt->bindParam(':branch', $branch);
$expense_stmt->execute();
$expense_data = $expense_stmt->fetch();

// Calculate profit
$profit = $sales_data['total'] - $purchase_data['total'] - $expense_data['total'];

// Patient count
$patient_query = "SELECT COUNT(*) as count FROM patients";
$patient_stmt = $db->prepare($patient_query);
$patient_stmt->execute();
$patient_count = $patient_stmt->fetch()['count'];

// Pending prescriptions
$prescription_query = "SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Pending'";
$prescription_stmt = $db->prepare($prescription_query);
$prescription_stmt->execute();
$pending_prescriptions = $prescription_stmt->fetch()['count'];

// Stock alerts
$stock_alert_query = "SELECT COUNT(*) as count FROM products 
                      WHERE current_stock <= min_stock_level AND is_active = 1";
$stock_alert_stmt = $db->prepare($stock_alert_query);
$stock_alert_stmt->execute();
$stock_alerts = $stock_alert_stmt->fetch()['count'];

// Expiry alerts
$expiry_alert_query = "SELECT COUNT(*) as count FROM product_batches 
                       WHERE expiry_date <= CURDATE() + INTERVAL 30 DAY 
                       AND quantity_remaining > 0";
$expiry_alert_stmt = $db->prepare($expiry_alert_query);
$expiry_alert_stmt->execute();
$expiry_alerts = $expiry_alert_stmt->fetch()['count'];

// Recent activity
$activity_query = "SELECT action, details, created_at FROM activity_log 
                   WHERE branch = :branch 
                   ORDER BY created_at DESC LIMIT 10";
$activity_stmt = $db->prepare($activity_query);
$activity_stmt->bindParam(':branch', $branch);
$activity_stmt->execute();
$recent_activity = $activity_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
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
            --purple: #534AB7;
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
        
        .branch-bar { 
            padding: 7px 10px; 
            border-bottom: 1px solid var(--border); 
            background: var(--bg-primary); 
        }
        
        .branch-bar select { 
            width: 100%; 
            font-size: 11px; 
            padding: 4px 6px; 
            border: 1px solid var(--border); 
            border-radius: var(--radius-sm); 
            background: var(--bg-primary); 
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

        /* CARDS & GRIDS */
        .metric-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); 
            gap: 10px; 
            margin-bottom: 18px; 
        }
        
        .mc { 
            background: var(--bg-primary); 
            border-radius: var(--radius-md); 
            padding: 12px 14px; 
            border: 1px solid var(--border); 
        }
        
        .mc-label { 
            font-size: 10px; 
            color: var(--text-secondary); 
            margin-bottom: 5px; 
            font-weight: 500; 
            text-transform: uppercase; 
            letter-spacing: .04em; 
        }
        
        .mc-val { 
            font-size: 20px; 
            font-weight: 700; 
        }
        
        .green { color: var(--green); } 
        .amber { color: var(--amber); } 
        .red { color: var(--red); } 
        .blue { color: var(--blue); } 
        .purple { color: var(--purple); }
        
        .card { 
            background: var(--bg-primary); 
            border: 1px solid var(--border); 
            border-radius: var(--radius-lg); 
            padding: 14px; 
            margin-bottom: 14px; 
        }
        
        .card-title { 
            font-size: 11px; 
            font-weight: 700; 
            color: var(--text-secondary); 
            margin-bottom: 12px; 
            text-transform: uppercase; 
            letter-spacing: .05em; 
        }

        /* LAYOUT HELPERS */
        .g2 { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 14px; 
        }

        .branch-badge { 
            display: inline-block; 
            padding: 2px 9px; 
            border-radius: 20px; 
            font-size: 11px; 
            font-weight: 600; 
            background: #dbeafe; 
            color: var(--blue); 
            margin-left: 8px; 
        }

        /* CLOCK */
        .clock-bar { 
            padding: 10px 14px; 
            border-top: 1px solid var(--border); 
            margin-top: auto; 
        }
        
        .clock-bar #sb-clock { 
            font-weight: 700; 
            font-size: 13px; 
            color: var(--text-primary); 
        }
        
        .clock-bar #sb-date { 
            font-size: 10px; 
            color: var(--text-secondary); 
        }
        
        .btn { 
            padding: 7px 14px; 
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
        
        .btn-r { 
            background: var(--red); 
            color: #fff; 
            border-color: var(--red); 
        }
        
        .btn-r:hover { 
            background: #7a1f1f; 
        }

        .btn-sm { 
            padding: 4px 9px; 
            font-size: 11px; 
        }

        /* ACTIVITY LIST */
        .activity-item {
            padding: 8px 0;
            border-bottom: 1px solid var(--border);
            font-size: 12px;
            color: var(--text-secondary);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-time {
            font-size: 10px;
            color: var(--text-secondary);
        }

        /* ALERTS */
        .alert-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 0;
            font-size: 12px;
        }
        
        .alert-icon {
            font-size: 16px;
        }

        /* MOBILE MENU TOGGLE */
        .mobile-menu-toggle {
            display: none;
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 1000;
            background: var(--green);
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: var(--radius-md);
            cursor: pointer;
            font-size: 18px;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .mobile-menu-toggle {
                display: block;
            }
            
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
                z-index: 999;
                width: 250px;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main {
                margin-left: 0;
                padding: 15px;
            }
            
            .metric-grid {
                grid-template-columns: 1fr;
                gap: 10px;
            }
            
            .g2 {
                grid-template-columns: 1fr;
            }
            
            .mc {
                padding: 15px;
            }
            
            .activity-feed {
                max-height: 300px;
            }
        }
        
        @media (max-width: 480px) {
            .metric-grid {
                grid-template-columns: 1fr;
            }
            
            .main {
                padding: 10px;
            }
            
            .mc {
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">☰</button>
    <div class="app">
        <!-- SIDEBAR -->
        <div class="sidebar">
            <div class="s-logo">
                <div class="brand">⚕ Ebenezer</div>
                <div class="sub">Dispensary System v<?php echo APP_VERSION; ?></div>
            </div>
            
            <div class="branch-bar">
                <select id="branch-select" onchange="changeBranch(this.value)">
                    <?php
                    // Load branches from database
                    $branches_query = "SELECT id, name FROM branches ORDER BY name";
                    $branches_stmt = $db->prepare($branches_query);
                    $branches_stmt->execute();
                    $branches_list = $branches_stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($branches_list as $branch_option) {
                        $selected = ($branch === $branch_option['name']) ? 'selected' : '';
                        echo "<option value='" . htmlspecialchars($branch_option['name']) . "' $selected>" . htmlspecialchars($branch_option['name']) . "</option>";
                    }
                    ?>
                </select>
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
                <a href="index.php?page=dashboard" class="nav-item active">📊 Dashboard</a>
                <a href="sales.php" class="nav-item">💰 Sales (POS)</a>
                <a href="purchases.php" class="nav-item">📦 Purchases</a>
                <a href="expenses.php" class="nav-item">💸 Expenses</a>
                
                <div class="nav-sep">Clinical</div>
                <a href="patients.php" class="nav-item">👥 Patients</a>
                <a href="prescriptions.php" class="nav-item">📋 Prescriptions</a>
                
                <div class="nav-sep">Management</div>
                <a href="inventory.php" class="nav-item">📋 Inventory</a>
                <a href="expiry.php" class="nav-item">⚠️ Expiry Alerts</a>
                <a href="suppliers.php" class="nav-item">🏢 Suppliers</a>
                <a href="reports.php" class="nav-item">📈 Reports</a>
                <a href="history.php" class="nav-item">📜 History</a>
                <a href="branches.php" class="nav-item">🏢 Branches</a>
                
                <?php if (hasPermission('manage_staff')): ?>
                <div class="nav-sep">Admin</div>
                <a href="staff.php" class="nav-item">👥 Staff Accounts</a>
                <?php endif; ?>
            </div>
            
            <div class="clock-bar">
                <div id="sb-clock"></div>
                <div id="sb-date"></div>
                <button class="btn btn-r btn-sm" style="margin-top:6px;width:100%" onclick="logout()">Sign out</button>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main">
            <div class="pg-title">
                Dashboard <span class="branch-badge"><?php echo htmlspecialchars($branch); ?></span>
            </div>
            
            <div class="metric-grid">
                <div class="mc">
                    <div class="mc-label">Today's Sales</div>
                    <div class="mc-val green"><?php echo formatCurrency($sales_data['total']); ?></div>
                </div>
                <div class="mc">
                    <div class="mc-label">Today's Purchases</div>
                    <div class="mc-val amber"><?php echo formatCurrency($purchase_data['total']); ?></div>
                </div>
                <div class="mc">
                    <div class="mc-label">Expenses</div>
                    <div class="mc-val red"><?php echo formatCurrency($expense_data['total']); ?></div>
                </div>
                <div class="mc">
                    <div class="mc-label">Net Profit</div>
                    <div class="mc-val green"><?php echo formatCurrency($profit); ?></div>
                </div>
                <div class="mc">
                    <div class="mc-label">Patients</div>
                    <div class="mc-val blue"><?php echo $patient_count; ?></div>
                </div>
                <div class="mc">
                    <div class="mc-label">Pending Rx</div>
                    <div class="mc-val purple"><?php echo $pending_prescriptions; ?></div>
                </div>
            </div>
            
            <div class="g2">
                <div class="card">
                    <div class="card-title">⚠ Stock & Expiry Alerts</div>
                    <div id="alerts-container">
                        <?php if ($stock_alerts > 0): ?>
                            <div class="alert-item">
                                <span class="alert-icon">🔴</span>
                                <span><?php echo $stock_alerts; ?> products with low stock</span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($expiry_alerts > 0): ?>
                            <div class="alert-item">
                                <span class="alert-icon">⏰</span>
                                <span><?php echo $expiry_alerts; ?> products expiring soon</span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($stock_alerts === 0 && $expiry_alerts === 0): ?>
                            <div style="text-align:center;padding:20px;color:var(--text-secondary);font-size:12px">
                                ✅ All systems operational
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-title">📋 Recent Activity</div>
                    <div id="activity-container">
                        <?php if (!empty($recent_activity)): ?>
                            <?php foreach ($recent_activity as $activity): ?>
                                <div class="activity-item">
                                    <div><?php echo htmlspecialchars($activity['action']); ?></div>
                                    <?php if (!empty($activity['details'])): ?>
                                        <div style="font-size:11px;margin-top:2px">
                                            <?php echo htmlspecialchars($activity['details']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="activity-time">
                                        <?php echo date('H:i', strtotime($activity['created_at'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align:center;padding:20px;color:var(--text-secondary);font-size:12px">
                                No activity yet today.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Update clock
        function updateClock() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('en-TZ', { 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            });
            const dateStr = now.toLocaleDateString('en-TZ', { 
                weekday: 'short',
                year: 'numeric', 
                month: 'short', 
                day: 'numeric' 
            });
            
            document.getElementById('sb-clock').textContent = timeStr;
            document.getElementById('sb-date').textContent = dateStr;
        }
        
        updateClock();
        setInterval(updateClock, 1000);
        
        // Change branch
        function changeBranch(branch) {
            if (confirm('Switch to ' + branch + ' branch?')) {
                window.location.href = 'index.php?branch=' + branch;
            }
        }
        
        // Toggle mobile menu
        function toggleMobileMenu() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('open');
        }
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const toggle = document.querySelector('.mobile-menu-toggle');
            
            if (!sidebar.contains(event.target) && !toggle.contains(event.target)) {
                sidebar.classList.remove('open');
            }
        });
        
        // Logout
        function logout() {
            if (confirm('Are you sure you want to sign out?')) {
                window.location.href = 'logout.php';
            }
        }
        
        // Auto-refresh dashboard every 5 minutes
        setInterval(() => {
            window.location.reload();
        }, 300000);
    </script>
</body>
</html>
