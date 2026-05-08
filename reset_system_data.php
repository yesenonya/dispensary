<?php
/**
 * Complete System Data Reset Script
 * 
 * This script will clear ALL data from the dispensary system while preserving the structure.
 * Use this when you want to start fresh with an empty system.
 * 
 * WARNING: This action cannot be undone! All data will be permanently deleted.
 */

require_once 'config.php';

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session only if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and has admin privileges
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    die("Access denied. You must be logged in as an administrator to reset the system.<br><br>
        <a href='login.php'>Please login here</a>");
}

// Check if this is a confirmation request
if (!isset($_POST['confirm_reset']) || $_POST['confirm_reset'] !== 'YES_RESET_ALL_DATA') {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>System Data Reset - Dispensary Management</title>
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
                border-left: 5px solid #dc3545;
            }
            .warning-title {
                color: #dc3545;
                font-size: 24px;
                margin-bottom: 20px;
                font-weight: bold;
            }
            .warning-text {
                color: #333;
                line-height: 1.6;
                margin-bottom: 20px;
            }
            .data-list {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 5px;
                margin: 20px 0;
            }
            .data-list h3 {
                color: #495057;
                margin-top: 0;
            }
            .data-list ul {
                columns: 2;
                column-gap: 30px;
                margin: 10px 0;
            }
            .data-list li {
                margin: 5px 0;
                color: #666;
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
                border: 2px solid #dc3545;
                border-radius: 5px;
                margin: 10px 0;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            .reset-button {
                background: #dc3545;
                color: white;
                padding: 15px 30px;
                border: none;
                border-radius: 5px;
                font-size: 16px;
                font-weight: bold;
                cursor: pointer;
                margin-top: 10px;
            }
            .reset-button:hover {
                background: #c82333;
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
            <div class="warning-title">⚠️ SYSTEM DATA RESET WARNING</div>
            
            <div class="warning-text">
                <p><strong>This action will permanently delete ALL data from your dispensary system.</strong></p>
                <p>The following data will be completely removed:</p>
            </div>
            
            <div class="data-list">
                <h3>📋 Data to be Deleted:</h3>
                <ul>
                    <li>💰 All Sales Transactions</li>
                    <li>📦 All Purchase Orders</li>
                    <li>💳 All Expense Records</li>
                    <li>👥 All Customer/Patient Records</li>
                    <li>🏢 All Supplier Information</li>
                    <li>💊 All Medicine/Inventory Items</li>
                    <li>📋 All Prescription Records</li>
                    <li>👨‍⚕️ All Staff/User Accounts (except current admin)</li>
                    <li>📊 All Transaction History</li>
                    <li>📈 All Report Data</li>
                </ul>
            </div>
            
            <div class="warning-text">
                <p><strong>What will be preserved:</strong></p>
                <ul>
                    <li>✅ Database table structure</li>
                    <li>✅ System configuration</li>
                    <li>✅ Your current admin login session</li>
                </ul>
            </div>
            
            <div class="confirmation-form">
                <p><strong>To proceed with the reset, type "YES_RESET_ALL_DATA" in the box below:</strong></p>
                
                <form method="POST" action="">
                    <input type="text" 
                           name="confirm_reset" 
                           class="confirmation-input" 
                           placeholder="Type YES_RESET_ALL_DATA exactly"
                           required
                           pattern="YES_RESET_ALL_DATA">
                    
                    <button type="submit" class="reset-button">
                        🗑️ RESET ALL SYSTEM DATA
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

// User has confirmed - proceed with data reset
try {
    $pdo->beginTransaction();
    
    echo "<h2>🔄 Resetting System Data...</h2>";
    echo "<style>body{font-family:Arial,sans-serif;max-width:800px;margin:50px auto;padding:20px;background:#f5f5f5;}
          .progress{background:white;padding:20px;border-radius:8px;margin:10px 0;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
          .success{color:#28a745;font-weight:bold;}</style>";
    
    // Define tables to clear in order (respecting foreign key constraints)
    $tables_to_clear = [
        // Transaction items first (child tables)
        'sale_items' => 'Sale transaction items',
        'purchase_items' => 'Purchase transaction items',
        
        // Main transaction tables
        'sales' => 'Sales transactions',
        'purchases' => 'Purchase orders',
        'expenses' => 'Expense records',
        
        // Medical records
        'prescriptions' => 'Prescription records',
        
        // Customer and supplier data
        'patients' => 'Customer/Patient records',
        'suppliers' => 'Supplier information',
        
        // Inventory
        'products' => 'Medicine/Inventory items',
        
        // Remove other staff accounts (keep current admin)
        'users' => 'Other staff accounts',
    ];
    
    $cleared_tables = [];
    
    foreach ($tables_to_clear as $table => $description) {
        try {
            // Special handling for users table - keep current admin
            if ($table === 'users') {
                $current_user_id = $_SESSION['user_id'];
                $stmt = $pdo->prepare("DELETE FROM users WHERE id != ?");
                $stmt->execute([$current_user_id]);
                $deleted_count = $stmt->rowCount();
            } else {
                // For all other tables, delete everything
                $stmt = $pdo->prepare("DELETE FROM $table");
                $stmt->execute();
                $deleted_count = $stmt->rowCount();
            }
            
            $cleared_tables[] = "✅ $description: $deleted_count records deleted";
            
            echo "<div class='progress'>
                    <strong>$description</strong><br>
                    <span class='success'>$deleted_count records deleted</span>
                  </div>";
            
        } catch (Exception $e) {
            // If table doesn't exist, skip it
            if (strpos($e->getMessage(), 'doesn\'t exist') !== false) {
                echo "<div class='progress'>
                        <strong>$description</strong><br>
                        <span style='color:#6c757d;'>Table doesn't exist - skipped</span>
                      </div>";
            } else {
                throw $e;
            }
        }
    }
    
    // Reset auto-increment counters
    echo "<h3>🔄 Resetting Auto-Increment Counters...</h3>";
    
    $reset_tables = ['sale_items', 'purchase_items', 'sales', 'purchases', 'expenses', 
                     'prescriptions', 'patients', 'suppliers', 'products'];
    
    foreach ($reset_tables as $table) {
        try {
            $stmt = $pdo->prepare("ALTER TABLE $table AUTO_INCREMENT = 1");
            $stmt->execute();
            echo "<div class='progress'>
                    <strong>$table counter reset</strong><br>
                    <span class='success'>Auto-increment set to 1</span>
                  </div>";
        } catch (Exception $e) {
            // Table doesn't exist, skip
            echo "<div class='progress'>
                    <strong>$table counter</strong><br>
                    <span style='color:#6c757d;'>Table doesn't exist - skipped</span>
                  </div>";
        }
    }
    
    $pdo->commit();
    
    echo "<div style='background:#d4edda;padding:30px;border-radius:8px;margin:20px 0;border-left:5px solid #28a745;'>
            <h2 style='color:#155724;margin-top:0;'>✅ SYSTEM RESET COMPLETE!</h2>
            <p style='color:#155724;line-height:1.6;'>
                <strong>Your dispensary system has been successfully reset to a fresh state.</strong>
            </p>
            <ul style='color:#155724;'>
                <li>All transaction data has been cleared</li>
                <li>All customer and supplier records removed</li>
                <li>All inventory items deleted</li>
                <li>Auto-increment counters reset</li>
                <li>Your admin account preserved</li>
            </ul>
            <p style='margin-top:20px;'>
                <a href='dashboard.php' style='background:#28a745;color:white;padding:12px 24px;text-decoration:none;border-radius:5px;font-weight:bold;'>
                    🏠 Go to Dashboard
                </a>
            </p>
          </div>";
    
    // Log the reset action
    try {
        $stmt = $pdo->prepare("INSERT INTO system_logs (action, details, user_id, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute(['SYSTEM_RESET', 'Complete system data reset performed', $_SESSION['user_id']]);
    } catch (Exception $e) {
        // Log table might not exist, ignore
    }
    
} catch (Exception $e) {
    $pdo->rollBack();
    
    echo "<div style='background:#f8d7da;padding:30px;border-radius:8px;margin:20px 0;border-left:5px solid #dc3545;'>
            <h2 style='color:#721c24;margin-top:0;'>❌ RESET FAILED</h2>
            <p style='color:#721c24;'>
                <strong>An error occurred during the reset process:</strong><br>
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
