<?php
require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

echo "=== SALES TABLE STRUCTURE ===\n";
$result = $db->query('DESCRIBE sales');
while($row = $result->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . ' - ' . $row['Type'] . ' - ' . $row['Null'] . ' - ' . $row['Key'] . "\n";
}

echo "\n=== RECENT SALES ===\n";
$result = $db->query('SELECT * FROM sales ORDER BY sale_date DESC LIMIT 5');
while($row = $result->fetch(PDO::FETCH_ASSOC)) {
    echo json_encode($row) . "\n";
}

echo "\n=== SALE ITEMS TABLE STRUCTURE ===\n";
$result = $db->query('DESCRIBE sale_items');
while($row = $result->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . ' - ' . $row['Type'] . ' - ' . $row['Null'] . ' - ' . $row['Key'] . "\n";
}

echo "\n=== RECENT SALE ITEMS ===\n";
$result = $db->query('SELECT * FROM sale_items ORDER BY id DESC LIMIT 5');
while($row = $result->fetch(PDO::FETCH_ASSOC)) {
    echo json_encode($row) . "\n";
}
?>
