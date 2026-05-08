<?php
require_once 'config.php';

echo "<h2>📁 CSV Data Import System</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $import_type = $_POST['import_type'] ?? 'sales';
    
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        if ($_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $csv_file = $_FILES['csv_file']['tmp_name'];
            $csv_name = $_FILES['csv_file']['name'];
            
            echo "<h3>📊 Processing: $csv_name</h3>";
            echo "<p><strong>Import Type:</strong> $import_type</p>";
            
            // Read CSV file
            $csv_data = array_map('str_getlines', file($csv_file));
            $headers = str_getcsv(array_shift($csv_data));
            
            echo "<p><strong>Headers found:</strong> " . implode(', ', $headers) . "</p>";
            echo "<p><strong>Records to process:</strong> " . count($csv_data) . "</p>";
            
            $imported = 0;
            $errors = 0;
            
            foreach ($csv_data as $row_num => $row) {
                $values = str_getcsv($row);
                
                if (count($values) !== count($headers)) {
                    echo "<p style='color: red;'>❌ Row " . ($row_num + 2) . ": Column count mismatch</p>";
                    $errors++;
                    continue;
                }
                
                $data = array_combine($headers, $values);
                
                try {
                    switch ($import_type) {
                        case 'sales':
                            importSales($pdo, $data);
                            break;
                        case 'purchases':
                            importPurchases($pdo, $data);
                            break;
                        case 'expenses':
                            importExpenses($pdo, $data);
                            break;
                        case 'patients':
                            importPatients($pdo, $data);
                            break;
                    }
                    $imported++;
                } catch (Exception $e) {
                    echo "<p style='color: red;'>❌ Row " . ($row_num + 2) . ": " . $e->getMessage() . "</p>";
                    $errors++;
                }
            }
            
            echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
            echo "<h3>✅ Import Complete</h3>";
            echo "<p><strong>Successfully imported:</strong> $imported records</p>";
            echo "<p><strong>Errors:</strong> $errors records</p>";
            echo "</div>";
            
            echo "<a href='real_data_integration.php' style='display: inline-block; background: #1D9E75; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 10px;'>🔙 Back to Integration</a>";
            echo "<a href='reports.php' style='display: inline-block; background: #8e44ad; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 10px;'>📈 View Reports</a>";
            
        } else {
            echo "<p style='color: red;'>❌ File upload error: " . $_FILES['csv_file']['error'] . "</p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    }
} else {
    // Show upload form
    $import_type = $_GET['type'] ?? 'sales';
    
    echo "<h3>📤 Upload CSV File for $import_type</h3>";
    
    echo "<div style='background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0;'>";
    
    switch ($import_type) {
        case 'sales':
            echo "<h4>💰 Sales Data Import</h4>";
            echo "<p><strong>Required columns:</strong> patient_id, total_amount, payment_method, branch, created_at</p>";
            echo "<p><strong>Optional columns:</strong> subtotal, discount_amount, vat_amount, notes</p>";
            break;
        case 'purchases':
            echo "<h4>📦 Purchases Data Import</h4>";
            echo "<p><strong>Required columns:</strong> supplier_id, product_id, quantity, unit_cost, total_amount, payment_method, branch, created_at</p>";
            break;
        case 'expenses':
            echo "<h4>💸 Expenses Data Import</h4>";
            echo "<p><strong>Required columns:</strong> description, category, amount, payment_method, branch, created_at</p>";
            break;
        case 'patients':
            echo "<h4>👥 Patients Data Import</h4>";
            echo "<p><strong>Required columns:</strong> first_name, last_name, date_of_birth, gender, phone</p>";
            echo "<p><strong>Optional columns:</strong> email, address, medical_history</p>";
            break;
    }
    
    echo "</div>";
    
    echo "<form method='post' enctype='multipart/form-data'>";
    echo "<input type='hidden' name='import_type' value='$import_type'>";
    echo "<div style='margin: 20px 0;'>";
    echo "<label for='csv_file' style='display: block; margin-bottom: 10px; font-weight: bold;'>📁 Select CSV File:</label>";
    echo "<input type='file' name='csv_file' id='csv_file' accept='.csv' required style='padding: 10px; border: 2px solid #ddd; border-radius: 5px; width: 100%;'>";
    echo "</div>";
    echo "<button type='submit' style='background: #1D9E75; color: white; padding: 15px 30px; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; font-weight: bold;'>📤 Import CSV Data</button>";
    echo "</form>";
    
    echo "<div style='margin: 30px 0;'>";
    echo "<h4>📋 CSV Format Examples</h4>";
    
    switch ($import_type) {
        case 'sales':
            echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
            echo "patient_id,total_amount,payment_method,branch,created_at
1,2500.00,Cash,HQ,2026-05-01 10:30:00
2,1800.00,Mobile,HQ,2026-05-01 11:15:00
3,3200.00,Card,HQ,2026-05-01 12:00:00";
            echo "</pre>";
            break;
        case 'purchases':
            echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
            echo "supplier_id,product_id,quantity,unit_cost,total_amount,payment_method,branch,created_at
1,1,10,50.00,500.00,Cash,HQ,2026-05-01 09:00:00
2,2,5,100.00,500.00,Mobile,HQ,2026-05-01 10:00:00";
            echo "</pre>";
            break;
        case 'expenses':
            echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
            echo "description,category,amount,payment_method,branch,created_at
Office Rent,Rent,50000.00,Bank Transfer,HQ,2026-05-01 00:00:00
Utilities,Utilities,15000.00,Cash,HQ,2026-05-01 00:00:00";
            echo "</pre>";
            break;
        case 'patients':
            echo "<pre style='background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
            echo "first_name,last_name,date_of_birth,gender,phone,email,address
John,Mwangi,1985-06-15,Male,+255712345678,john@email.com,Dar es Salaam
Sarah,Kimani,1990-03-22,Female,+255754234567,sarah@email.com,Nairobi";
            echo "</pre>";
            break;
    }
    
    echo "</div>";
    
    echo "<a href='real_data_integration.php' style='display: inline-block; background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔙 Back to Integration Options</a>";
}

// Import functions
function importSales($pdo, $data) {
    $required_fields = ['patient_id', 'total_amount', 'payment_method', 'branch', 'created_at'];
    
    foreach ($required_fields as $field) {
        if (!isset($data[$field]) || $data[$field] === '') {
            throw new Exception("Missing required field: $field");
        }
    }
    
    $patient_id = $data['patient_id'] === '' ? null : $data['patient_id'];
    $total_amount = floatval($data['total_amount']);
    $payment_method = $data['payment_method'];
    $branch = $data['branch'];
    $created_at = $data['created_at'];
    
    $subtotal = floatval($data['subtotal'] ?? $total_amount);
    $discount_amount = floatval($data['discount_amount'] ?? 0);
    $vat_amount = floatval($data['vat_amount'] ?? 0);
    
    $query = "INSERT INTO sales (patient_id, total_amount, payment_method, branch, created_at, subtotal, discount_amount, vat_amount) 
              VALUES (:patient_id, :total_amount, :payment_method, :branch, :created_at, :subtotal, :discount_amount, :vat_amount)";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':patient_id' => $patient_id,
        ':total_amount' => $total_amount,
        ':payment_method' => $payment_method,
        ':branch' => $branch,
        ':created_at' => $created_at,
        ':subtotal' => $subtotal,
        ':discount_amount' => $discount_amount,
        ':vat_amount' => $vat_amount
    ]);
}

function importPurchases($pdo, $data) {
    $required_fields = ['supplier_id', 'product_id', 'quantity', 'unit_cost', 'total_amount', 'payment_method', 'branch', 'created_at'];
    
    foreach ($required_fields as $field) {
        if (!isset($data[$field]) || $data[$field] === '') {
            throw new Exception("Missing required field: $field");
        }
    }
    
    $query = "INSERT INTO purchases (supplier_id, product_id, quantity, unit_cost, total_amount, payment_method, branch, created_at) 
              VALUES (:supplier_id, :product_id, :quantity, :unit_cost, :total_amount, :payment_method, :branch, :created_at)";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':supplier_id' => $data['supplier_id'],
        ':product_id' => $data['product_id'],
        ':quantity' => intval($data['quantity']),
        ':unit_cost' => floatval($data['unit_cost']),
        ':total_amount' => floatval($data['total_amount']),
        ':payment_method' => $data['payment_method'],
        ':branch' => $data['branch'],
        ':created_at' => $data['created_at']
    ]);
}

function importExpenses($pdo, $data) {
    $required_fields = ['description', 'category', 'amount', 'payment_method', 'branch', 'created_at'];
    
    foreach ($required_fields as $field) {
        if (!isset($data[$field]) || $data[$field] === '') {
            throw new Exception("Missing required field: $field");
        }
    }
    
    $query = "INSERT INTO expenses (description, category, amount, payment_method, branch, created_at) 
              VALUES (:description, :category, :amount, :payment_method, :branch, :created_at)";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':description' => $data['description'],
        ':category' => $data['category'],
        ':amount' => floatval($data['amount']),
        ':payment_method' => $data['payment_method'],
        ':branch' => $data['branch'],
        ':created_at' => $data['created_at']
    ]);
}

function importPatients($pdo, $data) {
    $required_fields = ['first_name', 'last_name', 'date_of_birth', 'gender', 'phone'];
    
    foreach ($required_fields as $field) {
        if (!isset($data[$field]) || $data[$field] === '') {
            throw new Exception("Missing required field: $field");
        }
    }
    
    $query = "INSERT INTO patients (first_name, last_name, date_of_birth, gender, phone, email, address, created_at) 
              VALUES (:first_name, :last_name, :date_of_birth, :gender, :phone, :email, :address, :created_at)";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([
        ':first_name' => $data['first_name'],
        ':last_name' => $data['last_name'],
        ':date_of_birth' => $data['date_of_birth'],
        ':gender' => $data['gender'],
        ':phone' => $data['phone'],
        ':email' => $data['email'] ?? null,
        ':address' => $data['address'] ?? null,
        ':created_at' => date('Y-m-d H:i:s')
    ]);
}
?>
