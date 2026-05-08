<?php
require_once 'config.php';

// Simple test to add a supplier directly
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $database = new Database();
        $pdo = $database->getConnection();
        
        $name = $_POST['name'] ?? 'Test Supplier';
        $phone = $_POST['phone'] ?? '1234567890';
        
        $query = "INSERT INTO suppliers (name, phone, is_active) VALUES (:name, :phone, 1)";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':phone', $phone);
        
        if ($stmt->execute()) {
            echo "✅ Supplier added successfully! ID: " . $pdo->lastInsertId();
            echo "<br><a href='suppliers.php'>Check suppliers list</a>";
        } else {
            echo "❌ Failed to add supplier";
        }
        
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage();
    }
    exit;
}

// Check current suppliers
try {
    $database = new Database();
    $pdo = $database->getConnection();
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM suppliers");
    $count = $stmt->fetchColumn();
    echo "Current suppliers count: {$count}<br><br>";
    
    if ($count > 0) {
        $stmt = $pdo->query("SELECT * FROM suppliers ORDER BY created_at DESC LIMIT 3");
        $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Recent suppliers:<br>";
        foreach ($suppliers as $s) {
            echo "- {$s['name']} (ID: {$s['id']})<br>";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

<h3>Add Test Supplier</h3>
<form method="POST">
    Name: <input type="text" name="name" value="Test Supplier <?php echo date('H:i:s'); ?>"><br><br>
    Phone: <input type="text" name="phone" value="1234567890"><br><br>
    <button type="submit">Add Supplier</button>
</form>

<br><br>
<a href="suppliers.php">← Back to Suppliers Page</a>
