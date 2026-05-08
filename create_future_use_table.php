<?php
require_once 'config.php';

echo "<h2>🔧 Creating Future Use Lists Table</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ Connected to database</p>";
    
    // Create future_use_lists table
    $create_table_query = "CREATE TABLE IF NOT EXISTS future_use_lists (
        id INT AUTO_INCREMENT PRIMARY KEY,
        product_name VARCHAR(255) NOT NULL,
        product_type ENUM('medicine', 'medical_supply', 'equipment', 'other') DEFAULT 'medicine',
        notes TEXT,
        priority ENUM('high', 'medium', 'low') DEFAULT 'medium',
        estimated_date DATE,
        patient_id INT,
        staff_id INT,
        branch VARCHAR(50) DEFAULT 'HQ',
        status ENUM('active', 'completed', 'cancelled') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        completed_at TIMESTAMP NULL,
        
        INDEX idx_branch (branch),
        INDEX idx_status (status),
        INDEX idx_priority (priority),
        INDEX idx_patient_id (patient_id),
        INDEX idx_staff_id (staff_id),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($create_table_query);
    echo "<p>✅ Future use lists table created successfully</p>";
    
    // Check if table exists and show structure
    $table_check = $pdo->query("DESCRIBE future_use_lists");
    echo "<h3>📋 Table Structure:</h3>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th>";
    echo "</tr>";
    
    while ($row = $table_check->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['Field'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($row['Type'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($row['Null'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($row['Key'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($row['Default'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($row['Extra'] ?? '') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Insert sample data
    $sample_data = [
        [
            'product_name' => 'Amoxicillin 500mg',
            'product_type' => 'medicine',
            'notes' => 'Common antibiotic, always keep in stock',
            'priority' => 'high',
            'estimated_date' => date('Y-m-d', strtotime('+1 week')),
            'patient_id' => null,
            'staff_id' => 1,
            'branch' => 'HQ'
        ],
        [
            'product_name' => 'Blood Pressure Monitor',
            'product_type' => 'equipment',
            'notes' => 'Need to replace old unit',
            'priority' => 'medium',
            'estimated_date' => date('Y-m-d', strtotime('+2 weeks')),
            'patient_id' => null,
            'staff_id' => 1,
            'branch' => 'HQ'
        ],
        [
            'product_name' => 'Disposable Gloves',
            'product_type' => 'medical_supply',
            'notes' => 'Running low on large size',
            'priority' => 'high',
            'estimated_date' => date('Y-m-d', strtotime('+3 days')),
            'patient_id' => null,
            'staff_id' => 1,
            'branch' => 'HQ'
        ]
    ];
    
    foreach ($sample_data as $data) {
        $insert_query = "INSERT INTO future_use_lists (product_name, product_type, notes, priority, 
                        estimated_date, patient_id, staff_id, branch) 
                        VALUES (:product_name, :product_type, :notes, :priority, 
                        :estimated_date, :patient_id, :staff_id, :branch)";
        
        $stmt = $pdo->prepare($insert_query);
        $stmt->execute($data);
    }
    
    echo "<p>✅ Sample data inserted successfully</p>";
    
    // Show current data
    $data_query = "SELECT * FROM future_use_lists ORDER BY created_at DESC";
    $data_result = $pdo->query($data_query);
    
    echo "<h3>📊 Current Future Use Lists:</h3>";
    if ($data_result->rowCount() > 0) {
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Product Name</th><th>Type</th><th>Priority</th><th>Est. Date</th><th>Status</th><th>Created</th>";
        echo "</tr>";
        
        while ($row = $data_result->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['product_name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['product_type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['priority']) . "</td>";
            echo "<td>" . ($row['estimated_date'] ?: 'Not set') . "</td>";
            echo "<td>" . htmlspecialchars($row['status']) . "</td>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No data found</p>";
    }
    
    echo "<h3>🎯 Next Steps:</h3>";
    echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 8px; margin: 10px 0;'>";
    echo "<ol>";
    echo "<li><strong>Access Future Use Lists:</strong> <a href='future_use_lists.php'>future_use_lists.php</a></li>";
    echo "<li><strong>Integration:</strong> The feature will be integrated into the sales completion process</li>";
    echo "<li><strong>Management:</strong> Add, update, prioritize, and complete future purchase items</li>";
    echo "<li><strong>Reporting:</strong> Track future purchase needs and planning</li>";
    echo "</ol>";
    echo "</div>";
    
    echo "<div style='text-align: center; margin: 20px 0;'>";
    echo "<a href='future_use_lists.php' class='btn' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; margin: 5px;'>📋 View Future Use Lists</a>";
    echo "<a href='index.php' class='btn' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; margin: 5px;'>🏠 Dashboard</a>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
