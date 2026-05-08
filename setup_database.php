<?php
// Database Setup Script for Ebenezer Dispensary
// This script creates the database and imports all data

echo "<h2>Ebenezer Dispensary Database Setup</h2>";

// Step 1: Connect to MySQL without database name
try {
    $pdo = new PDO("mysql:host=localhost", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to MySQL successfully<br>";
} catch(PDOException $e) {
    die("❌ MySQL connection failed: " . $e->getMessage());
}

// Step 2: Create database if it doesn't exist
try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS ebenezer_dispensary");
    echo "✅ Database 'ebenezer_dispensary' created/verified<br>";
} catch(PDOException $e) {
    die("❌ Database creation failed: " . $e->getMessage());
}

// Step 3: Connect to the new database
try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to 'ebenezer_dispensary' database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Step 4: Read and execute SQL file
$sql_file = __DIR__ . '/database_setup.sql';
if (!file_exists($sql_file)) {
    die("❌ SQL file not found: " . $sql_file);
}

$sql_content = file_get_contents($sql_file);
if ($sql_content === false) {
    die("❌ Could not read SQL file");
}

// Split SQL into individual statements
$statements = array_filter(array_map('trim', explode(';', $sql_content)));

// Step 5: Execute each SQL statement
$success_count = 0;
$error_count = 0;

foreach ($statements as $statement) {
    if (empty($statement) || strpos(trim($statement), '--') === 0) {
        continue; // Skip empty lines and comments
    }
    
    try {
        $pdo->exec($statement);
        $success_count++;
    } catch(PDOException $e) {
        $error_count++;
        echo "⚠️ SQL Error: " . $e->getMessage() . "<br>";
        echo "Failed statement: " . substr($statement, 0, 100) . "...<br><br>";
    }
}

echo "<h3>Setup Complete!</h3>";
echo "✅ Successful statements: $success_count<br>";
if ($error_count > 0) {
    echo "⚠️ Failed statements: $error_count<br>";
}

// Step 6: Verify database was created
try {
    $result = $pdo->query("SHOW TABLES");
    $tables = $result->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Database Tables Created:</h3>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
    
    if (count($tables) >= 10) {
        echo "<h3 style='color: green;'>🎉 SUCCESS! Database setup completed successfully!</h3>";
        echo "<p><strong>You can now access the system:</strong></p>";
        echo "<a href='index.php' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>🚀 Go to Dispensary System</a>";
        echo "<p><strong>Login credentials:</strong> admin / 1234</p>";
    } else {
        echo "<h3 style='color: red;'>⚠️ WARNING: Some tables may be missing</h3>";
    }
    
} catch(PDOException $e) {
    echo "❌ Could not verify tables: " . $e->getMessage();
}

echo "<hr>";
echo "<p><small>If you see any errors above, please check your XAMPP MySQL service is running.</small></p>";
?>
