<?php
/**
 * Remove Non-Admin Users
 * 
 * This script removes all users except the admin account.
 */

require_once 'config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize database connection
$database = new Database();
$pdo = $database->getConnection();

if (!$pdo) {
    die("Database connection failed. Please check your database configuration.");
}

echo "<h2>🗑️ Remove Non-Admin Users</h2>";
echo "<style>body{font-family:Arial,sans-serif;max-width:800px;margin:50px auto;padding:20px;background:#f5f5f5;}
      .info{background:white;padding:20px;border-radius:8px;margin:10px 0;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
      .success{color:#28a745;font-weight:bold;}
      .warning{color:#ff9800;font-weight:bold;}
      .error{color:#dc3545;font-weight:bold;}
      .code{background:#f8f9fa;padding:15px;border-radius:4px;font-family:monospace;margin:15px 0;border-left:4px solid #1D9E75;}
      .btn{background:#1D9E75;color:white;padding:12px 24px;text-decoration:none;border-radius:5px;font-weight:bold;display:inline-block;margin:10px 5px;}
      .btn:hover{background:#0F6E56;}
      .btn-red{background:#dc3545;}
      .btn-red:hover{background:#c82333;}</style>";

// Check if this is a confirmation request
if (!isset($_POST['confirm_removal']) || $_POST['confirm_removal'] !== 'REMOVE_NON_ADMIN') {
    // Show current users
    echo "<h3>📋 Current Users in Database:</h3>";
    
    try {
        $stmt = $pdo->query("SELECT id, username, full_name, role, is_active FROM users ORDER BY role");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($users)) {
            echo "<div class='info'>
                    <strong>❌ No users found</strong><br>
                    <span class='warning'>There are no users in the database.</span>
                  </div>";
        } else {
            echo "<div class='info'>";
            echo "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr style='background: #f8f9fa;'>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Role</th>
                    <th>Active</th>
                    <th>Action</th>
                  </tr>";
            
            foreach ($users as $user) {
                $status = $user['is_active'] ? '✅ Yes' : '❌ No';
                $action = ($user['role'] === 'Admin') ? '✅ KEEP' : '❌ REMOVE';
                $row_class = ($user['role'] === 'Admin') ? 'style="background: #d4edda;"' : 'style="background: #f8d7da;"';
                
                echo "<tr $row_class>
                        <td>{$user['id']}</td>
                        <td><strong>" . htmlspecialchars($user['username']) . "</strong></td>
                        <td>" . htmlspecialchars($user['full_name']) . "</td>
                        <td>" . htmlspecialchars($user['role']) . "</td>
                        <td>$status</td>
                        <td><strong>$action</strong></td>
                      </tr>";
            }
            echo "</table>";
            echo "</div>";
            
            // Count non-admin users
            $non_admin_count = 0;
            foreach ($users as $user) {
                if ($user['role'] !== 'Admin') {
                    $non_admin_count++;
                }
            }
            
            if ($non_admin_count > 0) {
                echo "<div class='info'>
                        <h3>⚠️ Confirmation Required</h3>
                        <p><strong>You are about to remove $non_admin_count non-admin user(s):</strong></p>";
                
                foreach ($users as $user) {
                    if ($user['role'] !== 'Admin') {
                        echo "<div style='color: #dc3545; margin: 5px 0;'>
                                • {$user['username']} ({$user['role']})
                              </div>";
                    }
                }
                
                echo "<p><strong>This action cannot be undone!</strong></p>";
                echo "<p>All non-admin users will be permanently deleted from the system.</p>";
                
                echo "<form method='POST' action='remove_non_admin_users.php' style='margin-top: 20px;'>
                        <label style='display: block; margin-bottom: 10px; font-weight: 600;'>
                            Type <code>REMOVE_NON_ADMIN</code> to confirm:
                        </label>
                        <input type='text' 
                               name='confirm_removal' 
                               placeholder='Type REMOVE_NON_ADMIN exactly'
                               required
                               pattern='REMOVE_NON_ADMIN'
                               style='width: 100%; padding: 10px; border: 2px solid #dc3545; border-radius: 5px; margin-bottom: 10px;'>
                        
                        <button type='submit' style='background:#dc3545;color:white;padding:12px 24px;border:none;border-radius:5px;font-weight:bold;cursor:pointer;'>
                            🗑️ Remove Non-Admin Users
                        </button>
                        
                        <a href='role_overview.php' style='background:#6c757d;color:white;padding:12px 24px;text-decoration:none;border-radius:5px;font-weight:bold;margin-left:10px;'>
                            ❌ Cancel
                        </a>
                      </form>
                      </div>";
            } else {
                echo "<div class='info'>
                        <strong>✅ No Non-Admin Users Found</strong><br>
                        <span class='success'>
                            Only admin user(s) exist in the system. No removal needed.
                        </span>
                      </div>";
                
                echo "<div style='text-align:center;margin:30px 0;'>
                        <a href='login.php' class='btn'>🔐 Go to Login</a>
                        <a href='index.php' class='btn'>🏠 Go to Dashboard</a>
                      </div>";
            }
        }
        
    } catch (Exception $e) {
        echo "<div class='info'>
                <strong>❌ Database Error</strong><br>
                <span class='error'>" . htmlspecialchars($e->getMessage()) . "</span>
              </div>";
    }
    
} else {
    // User has confirmed - proceed with removal
    echo "<h3>🗑️ Removing Non-Admin Users...</h3>";
    
    try {
        // Get users to be removed (for reporting)
        $stmt = $pdo->query("SELECT id, username, full_name, role FROM users WHERE role != 'Admin'");
        $users_to_remove = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($users_to_remove)) {
            echo "<div class='info'>
                    <strong>✅ No Non-Admin Users to Remove</strong><br>
                    <span class='success'>Only admin users exist in the system.</span>
                  </div>";
        } else {
            echo "<div class='info'>
                    <strong>📋 Users Being Removed:</strong><br>
                    <span class='warning'>";
            
            foreach ($users_to_remove as $user) {
                echo "• {$user['username']} ({$user['role']})<br>";
            }
            
            echo "</span></div>";
            
            // Remove non-admin users
            $stmt = $pdo->prepare("DELETE FROM users WHERE role != 'Admin'");
            $stmt->execute();
            $removed_count = $stmt->rowCount();
            
            echo "<div class='info'>
                    <strong>✅ Removal Complete</strong><br>
                    <span class='success'>$removed_count non-admin user(s) removed from the system.</span>
                  </div>";
        }
        
        // Verify admin users remain
        echo "<h3>✅ Verification - Remaining Admin Users:</h3>";
        
        $stmt = $pdo->query("SELECT id, username, full_name, role, is_active FROM users WHERE role = 'Admin' ORDER BY id");
        $admin_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($admin_users)) {
            echo "<div class='info'>
                    <strong>⚠️ Warning: No Admin Users Found</strong><br>
                    <span class='error'>You may need to create an admin account.</span>
                  </div>";
        } else {
            echo "<div class='info'>";
            echo "<table border='1' cellpadding='8' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr style='background: #d4edda;'>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Role</th>
                    <th>Active</th>
                  </tr>";
            
            foreach ($admin_users as $admin) {
                $status = $admin['is_active'] ? '✅ Yes' : '❌ No';
                echo "<tr style='background: #d4edda;'>
                        <td>{$admin['id']}</td>
                        <td><strong>" . htmlspecialchars($admin['username']) . "</strong></td>
                        <td>" . htmlspecialchars($admin['full_name']) . "</td>
                        <td>" . htmlspecialchars($admin['role']) . "</td>
                        <td>$status</td>
                      </tr>";
            }
            echo "</table>";
            echo "</div>";
            
            echo "<div class='code'>
                    <strong>🔑 Admin Login Credentials:</strong><br>";
            
            foreach ($admin_users as $admin) {
                echo "Username: <strong>" . htmlspecialchars($admin['username']) . "</strong><br>";
                echo "PIN: <strong>1234</strong><br>";
                echo "Role: <strong>" . htmlspecialchars($admin['role']) . "</strong><br><br>";
            }
            echo "</div>";
        }
        
        echo "<div style='background:#d4edda;padding:30px;border-radius:8px;margin:20px 0;border-left:5px solid #28a745;'>
                <h2 style='color:#155724;margin-top:0;'>✅ USER CLEANUP COMPLETE!</h2>
                <p style='color:#155724;line-height:1.6;'>
                    <strong>Your dispensary system now has only admin user(s).</strong>
                </p>
                <ul style='color:#155724;'>
                    <li>$removed_count non-admin user(s) removed</li>
                    <li>" . count($admin_users) . " admin user(s) remain</li>
                    <li>System is now admin-only</li>
                    <li>All admin functionality preserved</li>
                </ul>
              </div>";
        
        echo "<div style='text-align:center;margin:30px 0;'>
                <a href='login.php' class='btn'>🔐 Go to Login</a>
                <a href='index.php' class='btn'>🏠 Go to Dashboard</a>
                <a href='role_overview.php' class='btn btn-red'>👥 View Role Overview</a>
              </div>";
        
    } catch (Exception $e) {
        echo "<div class='info'>
                <strong>❌ Error During Removal</strong><br>
                <span class='error'>" . htmlspecialchars($e->getMessage()) . "</span>
              </div>";
    }
}
?>
