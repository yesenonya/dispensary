<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check staff management permissions
if (!hasPermission('manage_staff')) {
    handleError('You do not have permission to manage staff accounts');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Get staff members
$staff_query = "SELECT * FROM users ORDER BY created_at DESC";
$staff_stmt = $db->prepare($staff_query);
$staff_stmt->execute();
$staff = $staff_stmt->fetchAll();

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Accounts - <?php echo APP_NAME; ?></title>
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

        /* HEADER */
        .header-controls { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }

        /* BUTTONS */
        .btn { padding: 8px 16px; border-radius: var(--radius-sm); font-size: 12px; cursor: pointer; font-weight: 600; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary); transition: all 0.15s; text-decoration: none; display: inline-block; }
        .btn:hover { background: var(--bg-secondary); }
        .btn-primary { background: var(--green); color: #fff; border-color: var(--green); }
        .btn-primary:hover { background: var(--green-dark); }

        /* CARD */
        .card { background: var(--bg-primary); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 20px; margin-bottom: 20px; }

        /* TABLE */
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th { text-align: left; padding: 8px; font-size: 10px; font-weight: 700; color: var(--text-secondary); border-bottom: 1px solid var(--border); text-transform: uppercase; letter-spacing: 0.04em; }
        td { padding: 8px; border-bottom: 1px solid var(--border); }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f9f9f8; }

        /* BADGES */
        .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 10px; font-weight: 600; }
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-inactive { background: #fee2e2; color: #991b1b; }
        .badge-admin { background: #dbeafe; color: #1e40af; }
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
                <a href="branches.php" class="nav-item">⊞ Branches</a>
                
                <div class="nav-sep">Admin</div>
                <a href="staff.php" class="nav-item active">♟ Staff Accounts</a>
            </div>
            
            <div style="padding: 10px 14px; border-top: 1px solid var(--border); margin-top: auto;">
                <button class="btn btn-r btn-sm" style="width:100%" onclick="logout()">Sign out</button>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main">
            <div class="header-controls">
                <div class="pg-title">Staff Accounts</div>
                <button class="btn btn-primary">+ Add Staff</button>
            </div>
            
            <div class="card">
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Branch</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($staff)): ?>
                            <?php foreach ($staff as $member): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($member['username']); ?></td>
                                    <td><?php echo htmlspecialchars($member['full_name']); ?></td>
                                    <td>
                                        <span class="badge badge-admin"><?php echo htmlspecialchars($member['role']); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($member['default_branch']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $member['is_active'] ? 'badge-active' : 'badge-inactive'; ?>">
                                            <?php echo $member['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatDate($member['created_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-secondary); padding: 20px;">
                                    No staff accounts found
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Add staff button
        document.querySelector('.btn-primary').addEventListener('click', function() {
            alert('Staff management features will be available in the next update. This page shows current staff accounts.');
        });
        
        // Logout
        function logout() {
            if (confirm('Are you sure you want to sign out?')) {
                window.location.href = 'logout.php';
            }
        }
    </script>
</body>
</html>
