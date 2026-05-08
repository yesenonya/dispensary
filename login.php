<?php
require_once 'config.php';

// Handle login submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = sanitize($_POST['role'] ?? '');
    $pin = sanitize($_POST['pin'] ?? '');
    $branch = 'Gairo HQ'; // Single branch setup
    
    // Map role to username
    $username = '';
    switch ($role) {
        case 'admin':
            $username = 'Administrator';
            break;
        case 'Administrator':
            $username = 'Administrator';
            break;
        case 'pharmacist':
            $username = 'pharmacist';
            break;
        case 'reception':
            $username = 'reception';
            break;
        case 'mr':
            $username = 'mr';
            break;
    }
    
    if (empty($username) || empty($pin)) {
        $error = 'Username and PIN are required';
    } else {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT * FROM users WHERE username = :username AND is_active = 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        $user = $stmt->fetch();
        
        if ($user && password_verify($pin, $user['pin'])) {
            // Login successful
            $_SESSION['user'] = $user;
            $_SESSION['branch'] = $branch;
            
            // Log activity
            logActivity($user['id'], 'Login', "User logged in from branch: $branch", $branch);
            
            // Redirect to dashboard
            header('Location: index.php');
            exit();
        } else {
            $error = 'Invalid username or PIN';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <style>
        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #f5f5f4;
            --text-primary: #1a1a1a;
            --text-secondary: #6b7280;
            --border: #e5e7eb;
            --green: #1D9E75;
            --green-dark: #0F6E56;
            --red: #A32D2D;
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
            background: linear-gradient(135deg, #f0faf7 0%, #e8f5f0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            background: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 32px;
            width: 380px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 28px;
        }
        
        .logo {
            font-size: 48px;
            margin-bottom: 12px;
        }
        
        .app-name {
            font-size: 20px;
            font-weight: 800;
            color: var(--green);
            margin-bottom: 4px;
        }
        
        .app-subtitle {
            font-size: 12px;
            color: var(--text-secondary);
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-group label {
            display: block;
            font-size: 11px;
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 6px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 12px;
            font-size: 13px;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: border-color 0.15s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 2px rgba(29,158,117,0.12);
        }
        
        .btn {
            padding: 12px 20px;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
            font-weight: 600;
            border: 1px solid var(--border);
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: all 0.15s;
            width: 100%;
        }
        
        .btn:hover {
            background: var(--bg-secondary);
        }
        
        .btn-primary {
            background: var(--green);
            color: #fff;
            border-color: var(--green);
        }
        
        .btn-primary:hover {
            background: var(--green-dark);
        }
        
        .alert {
            padding: 10px 12px;
            border-radius: 6px;
            font-size: 12px;
            margin-bottom: 16px;
            border: 1px solid;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-color: #fecaca;
        }
        
        .demo-accounts {
            margin-top: 20px;
            padding: 16px;
            background: #f9fafb;
            border-radius: 6px;
            font-size: 11px;
            color: var(--text-secondary);
            text-align: center;
            line-height: 1.8;
        }
        
        .demo-accounts strong {
            color: var(--text-primary);
        }
        
        .footer {
            margin-top: 24px;
            text-align: center;
            font-size: 10px;
            color: var(--text-secondary);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">💊</div>
            <div class="app-name">Ebenezer Dispensary</div>
            <div class="app-subtitle">Gairo HQ - Admin Only System</div>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                ❌ <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="login.php">
            <div class="form-group">
                <label for="role">Select Your Role</label>
                <select id="role" name="role" required onchange="updateUsername()">
                    <option value="">-- select role --</option>
                    <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'selected' : ''; ?>>
                        👨‍💼 Administrator
                    </option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="pin">PIN</label>
                <input 
                    type="password" 
                    id="pin" 
                    name="pin" 
                    placeholder="Enter your PIN"
                    required
                >
            </div>
            
                        
            <button type="submit" class="btn btn-primary">
                Sign in →
            </button>
        </form>
        
        <div class="demo-accounts">
            <strong>System Access:</strong><br>
            Please contact administrator for login credentials
        </div>
        
        <div class="footer">
            <?php echo APP_NAME; ?> v<?php echo APP_VERSION; ?>
        </div>
    </div>
<script>
        // Auto-focus on role select
        document.getElementById('role').focus();
        
        // Update username based on role selection
        function updateUsername() {
            const role = document.getElementById('role').value;
            const pinField = document.getElementById('pin');
            
            // Clear PIN when role changes
            pinField.value = '';
            pinField.focus();
        }
        
        // Handle form submission
        document.querySelector('form').addEventListener('submit', function(e) {
            const role = document.getElementById('role').value;
            const pin = document.getElementById('pin').value;
            
            if (!role) {
                e.preventDefault();
                alert('Please select your role');
                document.getElementById('role').focus();
                return false;
            }
            
            if (!pin) {
                e.preventDefault();
                alert('Please enter your PIN');
                document.getElementById('pin').focus();
                return false;
            }
        });
    </script>
</body>
</html>
