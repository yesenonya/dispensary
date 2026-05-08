<?php
/**
 * Branch Cleanup Script
 * 
 * This script will remove all branches except GAIRO HQ from the branches table.
 * It will also update any users assigned to deleted branches to be assigned to GAIRO HQ.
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

// Check if this is a confirmation request
if (!isset($_POST['confirm_cleanup']) || $_POST['confirm_cleanup'] !== 'CLEANUP_BRANCHES') {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Branch Cleanup - Dispensary Management</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                max-width: 800px;
                margin: 50px auto;
                padding: 20px;
                background-color: #f5f5f5;
            }
            .warning-container {
                background: white;
                padding: 30px;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                border-left: 5px solid #ff9800;
            }
            .warning-title {
                color: #ff9800;
                font-size: 24px;
                margin-bottom: 20px;
                font-weight: bold;
            }
            .warning-text {
                color: #333;
                line-height: 1.6;
                margin-bottom: 20px;
            }
            .branch-list {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 5px;
                margin: 20px 0;
            }
            .branch-list h3 {
                color: #495057;
                margin-top: 0;
            }
            .branch-item {
                padding: 10px;
                margin: 5px 0;
                border-radius: 4px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            .keep {
                background: #d4edda;
                color: #155724;
            }
            .remove {
                background: #f8d7da;
                color: #721c24;
            }
            .confirmation-form {
                margin-top: 30px;
                padding-top: 20px;
                border-top: 1px solid #dee2e6;
            }
            .confirmation-input {
                width: 100%;
                padding: 12px;
                font-size: 16px;
                border: 2px solid #ff9800;
                border-radius: 5px;
                margin: 10px 0;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            .cleanup-button {
                background: #ff9800;
                color: white;
                padding: 15px 30px;
                border: none;
                border-radius: 5px;
                font-size: 16px;
                font-weight: bold;
                cursor: pointer;
                margin-top: 10px;
            }
            .cleanup-button:hover {
                background: #f57c00;
            }
            .cancel-button {
                background: #6c757d;
                color: white;
                padding: 15px 30px;
                border: none;
                border-radius: 5px;
                font-size: 16px;
                cursor: pointer;
                margin-left: 10px;
                text-decoration: none;
                display: inline-block;
            }
            .cancel-button:hover {
                background: #5a6268;
            }
        </style>
    </head>
    <body>
        <div class="warning-container">
            <div class="warning-title">🏢 BRANCH CLEANUP WARNING</div>
            
            <div class="warning-text">
                <p><strong>This action will remove all branches except GAIRO HQ from your system.</strong></p>
                <p>Users assigned to deleted branches will be reassigned to GAIRO HQ.</p>
            </div>
            
            <div class="branch-list">
                <h3>📋 Current Branches:</h3>
                <?php
                try {
                    $stmt = $pdo->query("SELECT id, name FROM branches ORDER BY name");
                    $branches = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($branches as $branch) {
                        $is_gairo = stripos($branch['name'], 'GAIRO') !== false || stripos($branch['name'], 'HQ') !== false;
                        $class = $is_gairo ? 'keep' : 'remove';
                        $status = $is_gairo ? '✅ KEEP' : '❌ REMOVE';
                        
                        echo "<div class='branch-item $class'>
                                <div>
                                    <strong>{$branch['name']}</strong><br>
                                    <small>ID: {$branch['id']}</small>
                                </div>
                                <div><strong>$status</strong></div>
                              </div>";
                    }
                } catch (Exception $e) {
                    echo "<p style='color: #dc3545;'>Error loading branches: " . htmlspecialchars($e->getMessage()) . "</p>";
                }
                ?>
            </div>
            
            <div class="warning-text">
                <p><strong>What will happen:</strong></p>
                <ul>
                    <li>🗑️ All branches except GAIRO HQ will be deleted</li>
                    <li>👥 Users assigned to deleted branches will be reassigned to GAIRO HQ</li>
                    <li>📊 All existing data will remain intact</li>
                    <li>🏢 System will operate as single-branch (GAIRO HQ)</li>
                </ul>
            </div>
            
            <div class="confirmation-form">
                <p><strong>To proceed with the cleanup, type "CLEANUP_BRANCHES" in the box below:</strong></p>
                
                <form method="POST" action="">
                    <input type="text" 
                           name="confirm_cleanup" 
                           class="confirmation-input" 
                           placeholder="Type CLEANUP_BRANCHES exactly"
                           required
                           pattern="CLEANUP_BRANCHES">
                    
                    <button type="submit" class="cleanup-button">
                        🏢 CLEANUP BRANCHES
                    </button>
                    
                    <a href="dashboard.php" class="cancel-button">
                        ❌ CANCEL - Go Back to Dashboard
                    </a>
                </form>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// User has confirmed - proceed with branch cleanup
echo "<h2>🏢 Cleaning Up Branches...</h2>";
echo "<style>body{font-family:Arial,sans-serif;max-width:800px;margin:50px auto;padding:20px;background:#f5f5f5;}
      .progress{background:white;padding:20px;border-radius:8px;margin:10px 0;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
      .success{color:#28a745;font-weight:bold;}
      .warning{color:#ff9800;font-weight:bold;}
      .error{color:#dc3545;font-weight:bold;}</style>";

try {
    // Step 1: Find GAIRO HQ branch ID
    echo "<h3>🔍 Step 1: Finding GAIRO HQ Branch</h3>";
    
    $stmt = $pdo->prepare("SELECT id, name FROM branches WHERE (name LIKE ? OR name LIKE ?) LIMIT 1");
    $stmt->execute(['%GAIRO%', '%HQ%']);
    $gairo_branch = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$gairo_branch) {
        // If no GAIRO branch found, create one
        echo "<div class='progress'>
                <strong>GAIRO HQ not found</strong><br>
                <span class='warning'>Creating GAIRO HQ branch...</span>
              </div>";
        
        $stmt = $pdo->prepare("INSERT INTO branches (name, phone, email, manager, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['GAIRO HQ', '+255 123 456 789', 'gairo@dispensary.com', 'System Admin', 'Active']);
        
        $gairo_branch_id = $pdo->lastInsertId();
        echo "<div class='progress'>
                <strong>GAIRO HQ Created</strong><br>
                <span class='success'>Branch ID: $gairo_branch_id</span>
              </div>";
    } else {
        $gairo_branch_id = $gairo_branch['id'];
        echo "<div class='progress'>
                <strong>GAIRO HQ Found</strong><br>
                <span class='success'>Branch: {$gairo_branch['name']} (ID: $gairo_branch_id)</span>
              </div>";
    }
    
    // Step 2: Get all branches except GAIRO
    echo "<h3>📋 Step 2: Identifying Branches to Remove</h3>";
    
    $stmt = $pdo->prepare("SELECT id, name FROM branches WHERE id != ?");
    $stmt->execute([$gairo_branch_id]);
    $branches_to_remove = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $branches_deleted = 0;
    $users_updated = 0;

    if (empty($branches_to_remove)) {
        echo "<div class='progress'>
                <strong>No branches to remove</strong><br>
                <span class='success'>Only GAIRO HQ exists</span>
              </div>";
    } else {
        echo "<div class='progress'>
                <strong>Found " . count($branches_to_remove) . " branches to remove</strong><br>
                <span class='warning'>";
        
        foreach ($branches_to_remove as $branch) {
            echo "- {$branch['name']}<br>";
        }
        
        echo "</span></div>";
        
        // Step 3: Update users assigned to branches being removed
        echo "<h3>👥 Step 3: Reassigning Users</h3>";
        
        $branch_ids = array_map(function($b) { return $b['id']; }, $branches_to_remove);
        $placeholders = str_repeat('?,', count($branch_ids) - 1) . '?';
        
        $stmt = $pdo->prepare("UPDATE users SET branch_id = ? WHERE branch_id IN ($placeholders)");
        array_unshift($branch_ids, $gairo_branch_id);
        $stmt->execute($branch_ids);
        $users_updated = $stmt->rowCount();
        
        echo "<div class='progress'>
                <strong>Users Reassigned</strong><br>
                <span class='success'>$users_updated users moved to GAIRO HQ</span>
              </div>";
        
        // Step 4: Remove the branches
        echo "<h3>🗑️ Step 4: Removing Branches</h3>";
        
        $stmt = $pdo->prepare("DELETE FROM branches WHERE id IN ($placeholders)");
        $stmt->execute($branch_ids);
        $branches_deleted = $stmt->rowCount();
        
        echo "<div class='progress'>
                <strong>Branches Deleted</strong><br>
                <span class='success'>$branches_deleted branches removed</span>
              </div>";
    }
    
    // Step 5: Verify cleanup
    echo "<h3>✅ Step 5: Verification</h3>";
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM branches");
    $total_branches = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $stmt = $pdo->prepare("SELECT name FROM branches WHERE id = ?");
    $stmt->execute([$gairo_branch_id]);
    $remaining_branch = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<div class='progress'>
            <strong>Cleanup Complete</strong><br>
            <span class='success'>
                Total branches remaining: $total_branches<br>
                Active branch: {$remaining_branch['name']}
            </span>
          </div>";
    
    echo "<div style='background:#d4edda;padding:30px;border-radius:8px;margin:20px 0;border-left:5px solid #28a745;'>
            <h2 style='color:#155724;margin-top:0;'>✅ BRANCH CLEANUP COMPLETE!</h2>
            <p style='color:#155724;line-height:1.6;'>
                <strong>Your dispensary system now operates with a single branch (GAIRO HQ).</strong>
            </p>
            <ul style='color:#155724;'>
                <li>$branches_deleted branches removed</li>
                <li>$users_updated users reassigned to GAIRO HQ</li>
                <li>System now operates as single-branch setup</li>
                <li>All data preserved and intact</li>
            </ul>
            <p style='margin-top:20px;'>
                <a href='dashboard.php' style='background:#28a745;color:white;padding:12px 24px;text-decoration:none;border-radius:5px;font-weight:bold;'>
                    🏠 Go to Dashboard
                </a>
            </p>
          </div>";
    
} catch (Exception $e) {
    echo "<div style='background:#f8d7da;padding:30px;border-radius:8px;margin:20px 0;border-left:5px solid #dc3545;'>
            <h2 style='color:#721c24;margin-top:0;'>❌ CLEANUP FAILED</h2>
            <p style='color:#721c24;'>
                <strong>An error occurred during the cleanup process:</strong><br>
                " . htmlspecialchars($e->getMessage()) . "
            </p>
            <p style='margin-top:20px;'>
                <a href='dashboard.php' style='background:#dc3545;color:white;padding:12px 24px;text-decoration:none;border-radius:5px;font-weight:bold;'>
                    🏠 Return to Dashboard
                </a>
            </p>
          </div>";
}
?>
