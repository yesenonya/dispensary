<?php
require_once 'config.php';

$database = new Database();
$pdo = $database->getConnection();

echo "<h3>Branches Table Structure:</h3>";
$stmt = $pdo->query('DESCRIBE branches');
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";

foreach ($columns as $column) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
    echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
    echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
    echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
    echo "<td>" . htmlspecialchars($column['Default']) . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h3>Current Branches:</h3>";
$stmt = $pdo->query('SELECT * FROM branches');
$branches = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($branches)) {
    echo "<p>No branches found in the table.</p>";
} else {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Name</th>";
    
    // Show all available columns dynamically
    foreach ($branches[0] as $key => $value) {
        if ($key !== 'id' && $key !== 'name') {
            echo "<th>" . htmlspecialchars(ucfirst(str_replace('_', ' ', $key))) . "</th>";
        }
    }
    echo "</tr>";
    
    foreach ($branches as $branch) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($branch['id']) . "</td>";
        echo "<td>" . htmlspecialchars($branch['name']) . "</td>";
        
        foreach ($branch as $key => $value) {
            if ($key !== 'id' && $key !== 'name') {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
        }
        echo "</tr>";
    }
    echo "</table>";
}
?>
