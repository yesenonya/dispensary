<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"] ?? "";
    $pin = $_POST["pin"] ?? "";
    
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user && hash("sha256", $pin) === $user["pin"]) {
            $_SESSION["user"] = $user;
            $_SESSION["branch"] = "Gairo HQ";
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid username or PIN";
        }
    } catch(PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Login</title>
    <style>
        body { font-family: Arial; max-width: 400px; margin: 50px auto; padding: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; }
        input { width: 100%; padding: 8px; border: 1px solid #ccc; }
        button { background: #1D9E75; color: white; padding: 10px 20px; border: none; cursor: pointer; }
        .error { color: red; margin-bottom: 15px; }
    </style>
</head>
<body>
    <h2>Test Login</h2>
    <?php if (isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    <form method="post">
        <div class="form-group">
            <label>Username:</label>
            <input type="text" name="username" required>
        </div>
        <div class="form-group">
            <label>PIN:</label>
            <input type="password" name="pin" required>
        </div>
        <button type="submit">Login</button>
    </form>
    <p><strong>Credentials:</strong><br>
    admin / 1234<br>
    cashier / 5678<br>
    pharmacist / 9999</p>
</body>
</html>