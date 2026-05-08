<?php
/**
 * Reset Admin PIN
 * 
 * This script resets the PIN for an admin user.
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $new_pin = trim($_POST['new_pin'] ?? '');
    
    $errors = [];
    
    // Validation
    if (empty($username)) {
        $errors[] = "Username is required";
    }
    
    if (empty($new_pin)) {
        $errors[] = "New PIN is required";
    } elseif (strlen($new_pin) < 4) {
        $errors[] = "PIN must be at least 4 digits";
    } elseif (!is_numeric($new_pin)) {
        $errors[] = "PIN must contain only numbers";
    }
    
    if (empty($errors)) {
        try {
            // Check if user exists and is admin
            $stmt = $pdo->prepare("SELECT id, username, full_name, role FROM users WHERE username = ? AND role = 'Admin'");
            $stmt->execute([$username]);
            $admin_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$admin_user) {
                $errors[] = "Admin user '$username' not found";
            } else {
                // Update PIN
                $hashed_pin = password_hash($new_pin, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET pin = ? WHERE id = ?");
                $stmt->execute([$hashed_pin, $admin_user['id']]);
                
                $success_message = "PIN reset successfully for admin user: {$admin_user['username']}";
                $success_message .= "<br>New PIN: <strong>$new_pin</strong>";
            }
        } catch (Exception $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Admin PIN - Dispensary Management</title>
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
            border-left: 5px solid #ff9800;
        }
        .title {
            color: #ff9800;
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
            border-color: #ff9800;
        }
        .button {
            background: #ff9800;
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
            text-decoration: none;
            display: inline-block;
        }
        .cancel-button:hover {
            background: #5a6268;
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
        .login-credentials {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            border-left: 4px solid #2196f3;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="title">🔄 Reset Admin PIN</div>
        
        <?php if (isset($success_message)): ?>
            <div class="message success">
                <?php echo $success_message; ?>
            </div>
            
            <div class="login-credentials">
                <h3>🔑 Updated Login Credentials:</h3>
                <p><strong>Username:</strong> <?php echo htmlspecialchars($username); ?></p>
                <p><strong>PIN:</strong> <?php echo htmlspecialchars($new_pin); ?></p>
            </div>
            
            <p>
                <a href="login.php" class="button">
                    🔐 Go to Login
                </a>
                <a href="check_admin.php" class="cancel-button">
                    👤 Check Admin Accounts
                </a>
            </p>
            
        <?php else: ?>
        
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
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Admin Username:</label>
                    <input type="text" id="username" name="username" 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                           required>
                    <div class="note">Enter the admin username you want to reset</div>
                </div>
                
                <div class="form-group">
                    <label for="new_pin">New PIN:</label>
                    <input type="password" id="new_pin" name="new_pin" 
                           value="<?php echo htmlspecialchars($_POST['new_pin'] ?? ''); ?>" 
                           required>
                    <div class="note">4-digit or longer numeric PIN</div>
                </div>
                
                <button type="submit" class="button">
                    🔄 Reset PIN
                </button>
                
                <a href="check_admin.php" class="cancel-button">
                    ❌ Cancel
                </a>
            </form>
            
        <?php endif; ?>
    </div>
</body>
</html>
