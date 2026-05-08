<?php
require_once 'config.php';

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

echo "<h2>Patient Database Check</h2>";

// Check if patients table exists
$table_check = $db->query("SHOW TABLES LIKE 'patients'");
$table_exists = $table_check->rowCount() > 0;

echo "<h3>Table Status:</h3>";
echo "Patients table exists: " . ($table_exists ? '<strong style="color: green;">YES</strong>' : '<strong style="color: red;">NO</strong>') . "<br>";

if ($table_exists) {
    // Get total count
    $count_check = $db->query("SELECT COUNT(*) as count FROM patients");
    $patient_count = $count_check->fetch(PDO::FETCH_ASSOC)['count'];
    echo "Total patients in table: <strong>" . $patient_count . "</strong><br><br>";
    
    // Show all patients
    echo "<h3>All Patients in Database:</h3>";
    $patients_query = "SELECT id, name, phone, email, address, created_at FROM patients ORDER BY name";
    $patients_stmt = $db->prepare($patients_query);
    $patients_stmt->execute();
    $patients = $patients_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($patients)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th>Created</th>";
        echo "</tr>";
        
        foreach ($patients as $patient) {
            echo "<tr>";
            echo "<td>" . $patient['id'] . "</td>";
            echo "<td>" . htmlspecialchars($patient['name']) . "</td>";
            echo "<td>" . htmlspecialchars($patient['phone'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($patient['email'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($patient['address'] ?? 'N/A') . "</td>";
            echo "<td>" . $patient['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: red;'><strong>No patients found in the database!</strong></p>";
        echo "<p>You need to add patients through the Patients page first.</p>";
    }
} else {
    echo "<p style='color: red;'><strong>Patients table does not exist!</strong></p>";
    echo "<p>Please run the database setup script first.</p>";
}

echo "<br><h3>Quick Actions:</h3>";
echo "<a href='patients.php'>Go to Patients Page</a><br>";
echo "<a href='sales.php'>Go to Sales Page</a><br>";
echo "<a href='index.php'>Go to Dashboard</a>";

?>
