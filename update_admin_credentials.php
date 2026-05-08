<?php
/**
 * Update Admin Login Credentials
 * 
 * This script allows you to modify the admin login credentials.
 * You can change username, PIN, and full name for the admin account.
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

// Check if this is a form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pin = trim($_POST['pin'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $confirm_pin = trim($_POST['confirm_pin'] ?? '');
    
    $errors = [];
    
    // Validation
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    
    if (empty($pin)) {
        $errors[] = "PIN is required";
    } elseif (strlen($pin) < 4) {
        $errors[] = "PIN must be at least 4 digits";
    } elseif (!is_numeric($pin)) {
        $errors[] = "PIN must contain only numbers";
    }
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if ($pin !== $confirm_pin) {
        $errors[] = "PIN confirmation does not match";
    }
    
    if (empty($errors)) {
        try {
            // Check if admin user exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'Admin' LIMIT 1");
            $stmt->execute();
            $admin_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($admin_user) {
                // Update existing admin
                $hashed_pin = password_hash($pin, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET username = ?, pin = ?, full_name = ? WHERE id = ?");
                $stmt->execute([$username, $hashed_pin, $full_name, $admin_user['id']]);
                
                $message = "Admin credentials updated successfully!";
                $message_type = "success";
            } else {
                // Create new admin user
                $hashed_pin = password_hash($pin, PASSWORD_DEFAULT);
                $initials = strtoupper(substr($full_name, 0, 2));
                
                $stmt = $pdo->prepare("INSERT INTO users (username, pin, full_name, role, initials, is_active) VALUES (?, ?, ?, 'Admin', ?, 1)");
                $stmt->execute([$username, $hashed_pin, $full_name, $initials]);
                
                $message = "Admin account created successfully!";
                $message_type = "success";
            }
        } catch (Exception $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

// Get current admin credentials for display
$current_admin = null;
try {
    $stmt = $pdo->prepare("SELECT username, full_name, role FROM users WHERE role = 'Admin' LIMIT 1");
    $stmt->execute();
    $current_admin = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Ignore errors for now
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Admin Credentials - Dispensary Management</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 5px solid #1D9E75;
        }
        .title {
            color: #1D9E75;
            font-size: 24px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
        }
        input[type="text"]:focus, input[type="password"]:focus {
            outline: none;
            border-color: #1D9E75;
        }
        .button {
            background: #1D9E75;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-right: 10px;
        }
        .button:hover {
            background: #0F6E56;
        }
        .cancel-button {
            background: #6c757d;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .cancel-button:hover {
            background: #5a6268;
        }
        .current-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #17a2b8;
        }
        .current-info h3 {
            margin-top: 0;
            color: #17a2b8;
            font-size: 16px;
        }
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .error-list {
            list-style: none;
            padding: 0;
            margin: 10px 0 0 0;
        }
        .error-list li {
            margin: 5px 0;
        }
        .note {
            font-size: 12px;
            color: #6c757d;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="title">🔐 Update Admin Credentials</div>
        
        <?php if (isset($message)): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="message error">
                <strong>Please fix the following errors:</strong>
                <ul class="error-list">
                    <?php foreach ($errors as $error): ?>
                        <li>• <?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if ($current_admin): ?>
            <div class="current-info">
                <h3>📋 Current Admin Information</h3>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($current_admin['username']); ?></p>
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($current_admin['full_name']); ?></p>
                <p><strong>Role:</strong> <?php echo htmlspecialchars($current_admin['role']); ?></p>
            </div>
        <?php else: ?>
            <div class="current-info">
                <h3>ℹ️ No Admin Account Found</h3>
                <p>No admin account exists yet. This form will create a new admin account.</p>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" 
                       value="<?php echo htmlspecialchars($_POST['username'] ?? $current_admin['username'] ?? ''); ?>" 
                       required>
                <div class="note">This is what you'll use to log in</div>
            </div>
            
            <div class="form-group">
                <label for="full_name">Full Name:</label>
                <input type="text" id="full_name" name="full_name" 
                       value="<?php echo htmlspecialchars($_POST['full_name'] ?? $current_admin['full_name'] ?? ''); ?>" 
                       required>
                <div class="note">Your full name for display purposes</div>
            </div>
            
            <div class="form-group">
                <label for="pin">PIN:</label>
                <input type="password" id="pin" name="pin" 
                       value="<?php echo htmlspecialchars($_POST['pin'] ?? ''); ?>" 
                       required>
                <div class="note">4-digit or longer numeric PIN for login</div>
            </div>
            
            <div class="form-group">
                <label for="confirm_pin">Confirm PIN:</label>
                <input type="password" id="confirm_pin" name="confirm_pin" 
                       value="<?php echo htmlspecialchars($_POST['confirm_pin'] ?? ''); ?>" 
                       required>
                <div class="note">Re-enter your PIN to confirm</div>
            </div>
            
            <button type="submit" class="button">
                🔐 Update Admin Credentials
            </button>
            
            <a href="login.php" class="cancel-button">
                ❌ Cancel
            </a>
        </form>
    </div>
</body>
</html>
