<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Get branches
$branches_query = "SELECT * FROM branches ORDER BY id";
$branches_stmt = $db->prepare($branches_query);
$branches_stmt->execute();
$branches = $branches_stmt->fetchAll();

// Get staff count
$staff_query = "SELECT COUNT(*) as count FROM users WHERE is_active = 1";
$staff_stmt = $db->prepare($staff_query);
$staff_stmt->execute();
$staff_count = $staff_stmt->fetch()['count'];

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branches - <?php echo APP_NAME; ?></title>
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
        .metric-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 20px; }
        .mc { background: var(--bg-primary); border-radius: var(--radius-md); padding: 16px; border: 1px solid var(--border); }
        .mc-label { font-size: 10px; color: var(--text-secondary); margin-bottom: 6px; font-weight: 500; text-transform: uppercase; letter-spacing: .04em; }
        .mc-val { font-size: 20px; font-weight: 700; }
        .blue { color: var(--blue); }
        .green { color: var(--green); }

        /* BRANCH CARDS */
        .branch-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; }
        .branch-card { background: var(--bg-primary); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 20px; }
        .branch-name { font-size: 16px; font-weight: 600; margin-bottom: 8px; color: var(--green); }
        .branch-info { font-size: 12px; color: var(--text-secondary); margin-bottom: 4px; }
        .branch-stats { margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border); font-size: 11px; color: var(--text-secondary); }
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
                <a href="suppliers.php" class="nav-item">◎ Suppliers</a>
                <a href="reports.php" class="nav-item">◫ Reports</a>
                <a href="history.php" class="nav-item">≡ History</a>
                <a href="branches.php" class="nav-item active">⊞ Branches</a>
                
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
            <div class="pg-title">Branch Overview</div>
            
            <div class="metric-grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr))">
                <div class="mc">
                    <div class="mc-label">Total Branches</div>
                    <div class="mc-val blue"><?php echo count($branches); ?></div>
                </div>
                <div class="mc">
                    <div class="mc-label">Total Staff</div>
                    <div class="mc-val"><?php echo $staff_count; ?></div>
                </div>
                <div class="mc">
                    <div class="mc-label">Network Sales</div>
                    <div class="mc-val green">TZS 0</div>
                </div>
                <div class="mc">
                    <div class="mc-label">Network Profit</div>
                    <div class="mc-val green">TZS 0</div>
                </div>
            </div>
            
            <div class="branch-grid">
                <?php foreach ($branches as $branch): ?>
                    <div class="branch-card">
                        <div class="branch-name"><?php echo htmlspecialchars($branch['name']); ?></div>
                        <div class="branch-info">📍 <?php echo htmlspecialchars($branch['address']); ?></div>
                        <?php if ($branch['phone']): ?>
                            <div class="branch-info">📞 <?php echo htmlspecialchars($branch['phone']); ?></div>
                        <?php endif; ?>
                        <?php if ($branch['manager'] ?? false): ?>
                            <div class="branch-info">👤 Manager: <?php echo htmlspecialchars($branch['manager']); ?></div>
                        <?php endif; ?>
                        <div class="branch-stats">
                            <div>📊 Sales: TZS 0</div>
                            <div>💰 Profit: TZS 0</div>
                            <div>👥 Staff: TBD</div>
                        </div>
                    </div>
                <?php endforeach; ?>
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
