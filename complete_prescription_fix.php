<?php
require_once 'config.php';

echo "<h2>Complete Prescription Table Fix</h2>";

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

try {
    // Check current prescriptions table structure
    echo "<h3>Current Prescriptions Table Structure:</h3>";
    $structure_query = "DESCRIBE prescriptions";
    $structure_stmt = $db->prepare($structure_query);
    $structure_stmt->execute();
    $columns = $structure_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    
    $existing_columns = [];
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "</tr>";
        $existing_columns[] = $column['Field'];
    }
    echo "</table>";
    
    // All required columns for prescription functionality
    $required_columns = [
        'medicines' => 'TEXT',
        'diagnosis' => 'TEXT',
        'instructions' => 'TEXT',
        'notes' => 'TEXT'
    ];
    
    echo "<h3>Adding Missing Columns:</h3>";
    
    foreach ($required_columns as $column_name => $column_type) {
        if (!in_array($column_name, $existing_columns)) {
            try {
                $alter_query = "ALTER TABLE prescriptions ADD COLUMN $column_name $column_type";
                $alter_stmt = $db->prepare($alter_query);
                $alter_stmt->execute();
                echo "<p style='color: green;'>✓ Added column: $column_name ($column_type)</p>";
            } catch (Exception $e) {
                echo "<p style='color: red;'>✗ Failed to add column: $column_name - " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p style='color: blue;'>→ Column $column_name already exists</p>";
        }
    }
    
    // Show updated structure
    echo "<h3>Updated Prescriptions Table Structure:</h3>";
    $updated_structure_stmt = $db->prepare($structure_query);
    $updated_structure_stmt->execute();
    $updated_columns = $updated_structure_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    
    foreach ($updated_columns as $column) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($column['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($column['Key']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p style='color: green; font-weight: bold;'>Complete prescription table fix finished!</p>";
    echo "<p><a href='prescriptions.php'>Go to Prescriptions Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
