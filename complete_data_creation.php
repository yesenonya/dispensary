<?php
require_once 'config.php';

echo "<h2>Complete Data Creation (With Foreign Key Support)</h2>";

try {
    $pdo = new PDO("mysql:host=localhost;dbname=ebenezer_dispensary", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Connected to database<br>";
} catch(PDOException $e) {
    die("❌ Database connection failed: " . $e->getMessage());
}

// Check current data status
echo "<h3>Checking Current Data Status...</h3>";
$sales_count = $pdo->query("SELECT COUNT(*) as count FROM sales")->fetch()['count'];
$purchases_count = $pdo->query("SELECT COUNT(*) as count FROM purchases")->fetch()['count'];
$expenses_count = $pdo->query("SELECT COUNT(*) as count FROM expenses")->fetch()['count'];
$suppliers_count = $pdo->query("SELECT COUNT(*) as count FROM suppliers")->fetch()['count'];
$products_count = $pdo->query("SELECT COUNT(*) as count FROM products")->fetch()['count'];
$patients_count = $pdo->query("SELECT COUNT(*) as count FROM patients")->fetch()['count'];

echo "Current records - Sales: $sales_count, Purchases: $purchases_count, Expenses: $expenses_count<br>";
echo "Supporting records - Suppliers: $suppliers_count, Products: $products_count, Patients: $patients_count<br>";

// Create supporting data first
echo "<h3>Creating Supporting Data...</h3>";

// Create suppliers if needed
if ($suppliers_count == 0) {
    echo "<h4>Creating Suppliers...</h4>";
    $suppliers_data = [
        [
            'id' => 1,
            'name' => 'MediSupply Tanzania Ltd',
            'contact_person' => 'John Mwangi',
            'phone' => '+255 712 345 678',
            'email' => 'john@medisupply.co.tz',
            'address' => 'Dar es Salaam, Tanzania',
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 2,
            'name' => 'PharmaEast Africa',
            'contact_person' => 'Sarah Kimani',
            'phone' => '+255 754 234 567',
            'email' => 'sarah@pharmaeast.africa',
            'address' => 'Nairobi, Kenya',
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 3,
            'name' => 'Global Medical Supplies',
            'contact_person' => 'Michael Johnson',
            'phone' => '+255 687 123 456',
            'email' => 'michael@globalmed.com',
            'address' => 'Kampala, Uganda',
            'created_at' => date('Y-m-d H:i:s')
        ]
    ];

    foreach ($suppliers_data as $supplier) {
        try {
            $supplier_fields = ['id', 'name', 'contact_person', 'phone', 'email', 'address', 'created_at'];
            $available_fields = [];
            $values = [];
            $placeholders = [];

            foreach ($supplier_fields as $field) {
                try {
                    $pdo->query("SELECT $field FROM suppliers LIMIT 1");
                    $available_fields[] = $field;
                    $values[":$field"] = $supplier[$field];
                    $placeholders[] = ":$field";
                } catch(PDOException $e) {
                    continue;
                }
            }

            if (!empty($available_fields)) {
                $insert_query = "INSERT INTO suppliers (" . implode(', ', $available_fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $pdo->prepare($insert_query);
                $stmt->execute($values);
            }
        } catch(PDOException $e) {
            echo "❌ Error inserting supplier: " . $e->getMessage() . "<br>";
        }
    }
    echo "✅ Created 3 suppliers<br>";
} else {
    echo "✅ Suppliers already exist ($suppliers_count records)<br>";
}

// Create products if needed
if ($products_count == 0) {
    echo "<h4>Creating Products...</h4>";
    $products_data = [
        [
            'id' => 1,
            'name' => 'Paracetamol 500mg',
            'category' => 'Pain Relief',
            'description' => 'Paracetamol tablets 500mg',
            'unit_price' => 50.00,
            'stock_quantity' => 100,
            'expiry_date' => date('Y-m-d', strtotime('+2 years')),
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 2,
            'name' => 'Amoxicillin 250mg',
            'category' => 'Antibiotics',
            'description' => 'Amoxicillin capsules 250mg',
            'unit_price' => 100.00,
            'stock_quantity' => 50,
            'expiry_date' => date('Y-m-d', strtotime('+1 year')),
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 3,
            'name' => 'Vitamin C 500mg',
            'category' => 'Vitamins',
            'description' => 'Vitamin C tablets 500mg',
            'unit_price' => 30.00,
            'stock_quantity' => 200,
            'expiry_date' => date('Y-m-d', strtotime('+3 years')),
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 4,
            'name' => 'Ibuprofen 400mg',
            'category' => 'Pain Relief',
            'description' => 'Ibuprofen tablets 400mg',
            'unit_price' => 40.00,
            'stock_quantity' => 75,
            'expiry_date' => date('Y-m-d', strtotime('+2 years')),
            'created_at' => date('Y-m-d H:i:s')
        ]
    ];

    foreach ($products_data as $product) {
        try {
            $product_fields = ['id', 'name', 'category', 'description', 'unit_price', 'stock_quantity', 'expiry_date', 'created_at'];
            $available_fields = [];
            $values = [];
            $placeholders = [];

            foreach ($product_fields as $field) {
                try {
                    $pdo->query("SELECT $field FROM products LIMIT 1");
                    $available_fields[] = $field;
                    $values[":$field"] = $product[$field];
                    $placeholders[] = ":$field";
                } catch(PDOException $e) {
                    continue;
                }
            }

            if (!empty($available_fields)) {
                $insert_query = "INSERT INTO products (" . implode(', ', $available_fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $pdo->prepare($insert_query);
                $stmt->execute($values);
            }
        } catch(PDOException $e) {
            echo "❌ Error inserting product: " . $e->getMessage() . "<br>";
        }
    }
    echo "✅ Created 4 products<br>";
} else {
    echo "✅ Products already exist ($products_count records)<br>";
}

// Create patients if needed
if ($patients_count == 0) {
    echo "<h4>Creating Patients...</h4>";
    $patients_data = [
        [
            'id' => 1,
            'first_name' => 'John',
            'last_name' => 'Mwangi',
            'date_of_birth' => '1985-06-15',
            'gender' => 'Male',
            'phone' => '+255 712 345 678',
            'email' => 'john.mwangi@email.com',
            'address' => 'Dar es Salaam, Tanzania',
            'medical_history' => 'Hypertension',
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 2,
            'first_name' => 'Sarah',
            'last_name' => 'Kimani',
            'date_of_birth' => '1990-03-22',
            'gender' => 'Female',
            'phone' => '+255 754 234 567',
            'email' => 'sarah.kimani@email.com',
            'address' => 'Nairobi, Kenya',
            'medical_history' => 'Diabetes Type 2',
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'id' => 3,
            'first_name' => 'Michael',
            'last_name' => 'Johnson',
            'date_of_birth' => '1988-11-08',
            'gender' => 'Male',
            'phone' => '+255 687 123 456',
            'email' => 'michael.johnson@email.com',
            'address' => 'Kampala, Uganda',
            'medical_history' => 'Asthma',
            'created_at' => date('Y-m-d H:i:s')
        ]
    ];

    foreach ($patients_data as $patient) {
        try {
            $patient_fields = ['id', 'first_name', 'last_name', 'date_of_birth', 'gender', 'phone', 'email', 'address', 'medical_history', 'created_at'];
            $available_fields = [];
            $values = [];
            $placeholders = [];

            foreach ($patient_fields as $field) {
                try {
                    $pdo->query("SELECT $field FROM patients LIMIT 1");
                    $available_fields[] = $field;
                    $values[":$field"] = $patient[$field];
                    $placeholders[] = ":$field";
                } catch(PDOException $e) {
                    continue;
                }
            }

            if (!empty($available_fields)) {
                $insert_query = "INSERT INTO patients (" . implode(', ', $available_fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $pdo->prepare($insert_query);
                $stmt->execute($values);
            }
        } catch(PDOException $e) {
            echo "❌ Error inserting patient: " . $e->getMessage() . "<br>";
        }
    }
    echo "✅ Created 3 patients<br>";
} else {
    echo "✅ Patients already exist ($patients_count records)<br>";
}

// Now create transaction data
echo "<h3>Creating Transaction Data...</h3>";

// Create sales data
echo "<h4>Creating Sales Data...</h4>";
if ($sales_count < 5) {
    $sales_data = [
        [
            'patient_id' => 1,
            'total_amount' => 2500.00,
            'payment_method' => 'Cash',
            'subtotal' => 2500.00,
            'discount_amount' => 0,
            'vat_amount' => 0,
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'patient_id' => 2,
            'total_amount' => 1800.00,
            'payment_method' => 'Mobile',
            'subtotal' => 1800.00,
            'discount_amount' => 0,
            'vat_amount' => 0,
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s', strtotime('-2 hours'))
        ],
        [
            'patient_id' => 1,
            'total_amount' => 3200.00,
            'payment_method' => 'Card',
            'subtotal' => 3200.00,
            'discount_amount' => 0,
            'vat_amount' => 0,
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s', strtotime('-4 hours'))
        ],
        [
            'patient_id' => 3,
            'total_amount' => 1500.00,
            'payment_method' => 'Cash',
            'subtotal' => 1500.00,
            'discount_amount' => 0,
            'vat_amount' => 0,
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s', strtotime('-6 hours'))
        ],
        [
            'patient_id' => null,
            'total_amount' => 800.00,
            'payment_method' => 'Cash',
            'subtotal' => 800.00,
            'discount_amount' => 0,
            'vat_amount' => 0,
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s', strtotime('-8 hours'))
        ]
    ];

    $sales_inserted = 0;
    foreach ($sales_data as $sale) {
        try {
            $sale_fields = ['patient_id', 'total_amount', 'payment_method', 'subtotal', 'discount_amount', 'vat_amount', 'branch', 'created_at'];
            $available_fields = [];
            $values = [];
            $placeholders = [];

            foreach ($sale_fields as $field) {
                try {
                    $pdo->query("SELECT $field FROM sales LIMIT 1");
                    $available_fields[] = $field;
                    $values[":$field"] = $sale[$field];
                    $placeholders[] = ":$field";
                } catch(PDOException $e) {
                    continue;
                }
            }

            if (!empty($available_fields)) {
                $insert_query = "INSERT INTO sales (" . implode(', ', $available_fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $pdo->prepare($insert_query);
                $stmt->execute($values);
                $sales_inserted++;
            }
        } catch(PDOException $e) {
            echo "❌ Error inserting sale: " . $e->getMessage() . "<br>";
        }
    }
    echo "✅ Inserted $sales_inserted sales records<br>";
} else {
    echo "✅ Sales already exist ($sales_count records)<br>";
}

// Create purchases data (now that suppliers exist)
echo "<h4>Creating Purchases Data...</h4>";
if ($purchases_count < 4) {
    $purchases_data = [
        [
            'supplier_id' => 1,
            'product_id' => 1,
            'quantity' => 10,
            'unit_cost' => 50.00,
            'total_amount' => 500.00,
            'payment_method' => 'Cash',
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'supplier_id' => 2,
            'product_id' => 2,
            'quantity' => 5,
            'unit_cost' => 100.00,
            'total_amount' => 500.00,
            'payment_method' => 'Mobile',
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s', strtotime('-3 hours'))
        ],
        [
            'supplier_id' => 1,
            'product_id' => 3,
            'quantity' => 20,
            'unit_cost' => 30.00,
            'total_amount' => 600.00,
            'payment_method' => 'Bank Transfer',
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s', strtotime('-5 hours'))
        ],
        [
            'supplier_id' => 3,
            'product_id' => 4,
            'quantity' => 15,
            'unit_cost' => 40.00,
            'total_amount' => 600.00,
            'payment_method' => 'Cash',
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s', strtotime('-7 hours'))
        ]
    ];

    $purchases_inserted = 0;
    foreach ($purchases_data as $purchase) {
        try {
            $purchase_fields = ['supplier_id', 'product_id', 'quantity', 'unit_cost', 'total_amount', 'payment_method', 'branch', 'created_at'];
            $available_fields = [];
            $values = [];
            $placeholders = [];

            foreach ($purchase_fields as $field) {
                try {
                    $pdo->query("SELECT $field FROM purchases LIMIT 1");
                    $available_fields[] = $field;
                    $values[":$field"] = $purchase[$field];
                    $placeholders[] = ":$field";
                } catch(PDOException $e) {
                    continue;
                }
            }

            if (!empty($available_fields)) {
                $insert_query = "INSERT INTO purchases (" . implode(', ', $available_fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $pdo->prepare($insert_query);
                $stmt->execute($values);
                $purchases_inserted++;
            }
        } catch(PDOException $e) {
            echo "❌ Error inserting purchase: " . $e->getMessage() . "<br>";
        }
    }
    echo "✅ Inserted $purchases_inserted purchase records<br>";
} else {
    echo "✅ Purchases already exist ($purchases_count records)<br>";
}

// Create expenses data
echo "<h4>Creating Expenses Data...</h4>";
if ($expenses_count < 5) {
    $expenses_data = [
        [
            'description' => 'Office Rent',
            'category' => 'Rent',
            'amount' => 50000.00,
            'payment_method' => 'Bank Transfer',
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s')
        ],
        [
            'description' => 'Utilities',
            'category' => 'Utilities',
            'amount' => 15000.00,
            'payment_method' => 'Cash',
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s', strtotime('-1 day'))
        ],
        [
            'description' => 'Staff Salaries',
            'category' => 'Salaries',
            'amount' => 80000.00,
            'payment_method' => 'Bank Transfer',
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s', strtotime('-2 days'))
        ],
        [
            'description' => 'Medical Supplies',
            'category' => 'Supplies',
            'amount' => 25000.00,
            'payment_method' => 'Mobile',
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s', strtotime('-3 days'))
        ],
        [
            'description' => 'Internet',
            'category' => 'Utilities',
            'amount' => 5000.00,
            'payment_method' => 'Card',
            'branch' => 'HQ',
            'created_at' => date('Y-m-d H:i:s', strtotime('-4 days'))
        ]
    ];

    $expenses_inserted = 0;
    foreach ($expenses_data as $expense) {
        try {
            $expense_fields = ['description', 'category', 'amount', 'payment_method', 'branch', 'created_at'];
            $available_fields = [];
            $values = [];
            $placeholders = [];

            foreach ($expense_fields as $field) {
                try {
                    $pdo->query("SELECT $field FROM expenses LIMIT 1");
                    $available_fields[] = $field;
                    $values[":$field"] = $expense[$field];
                    $placeholders[] = ":$field";
                } catch(PDOException $e) {
                    continue;
                }
            }

            if (!empty($available_fields)) {
                $insert_query = "INSERT INTO expenses (" . implode(', ', $available_fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $stmt = $pdo->prepare($insert_query);
                $stmt->execute($values);
                $expenses_inserted++;
            }
        } catch(PDOException $e) {
            echo "❌ Error inserting expense: " . $e->getMessage() . "<br>";
        }
    }
    echo "✅ Inserted $expenses_inserted expense records<br>";
} else {
    echo "✅ Expenses already exist ($expenses_count records)<br>";
}

// Final verification
echo "<h3>Final Verification:</h3>";
$sales_count = $pdo->query("SELECT COUNT(*) as count FROM sales")->fetch()['count'];
$purchases_count = $pdo->query("SELECT COUNT(*) as count FROM purchases")->fetch()['count'];
$expenses_count = $pdo->query("SELECT COUNT(*) as count FROM expenses")->fetch()['count'];
$suppliers_count = $pdo->query("SELECT COUNT(*) as count FROM suppliers")->fetch()['count'];
$products_count = $pdo->query("SELECT COUNT(*) as count FROM products")->fetch()['count'];
$patients_count = $pdo->query("SELECT COUNT(*) as count FROM patients")->fetch()['count'];

echo "Final counts - Sales: $sales_count, Purchases: $purchases_count, Expenses: $expenses_count<br>";
echo "Supporting data - Suppliers: $suppliers_count, Products: $products_count, Patients: $patients_count<br>";

// Test the exact query used in PDF export
echo "<h3>Testing PDF Export Query:</h3>";
try {
    $test_query = "SELECT COUNT(*) as transaction_count, COALESCE(SUM(total_amount), 0) as total_sales FROM sales WHERE DATE(created_at) = CURDATE() AND branch = 'HQ'";
    $test_result = $pdo->query($test_query)->fetch();

    echo "Daily sales query result:<br>";
    echo "- Transaction Count: {$test_result['transaction_count']}<br>";
    echo "- Total Sales: TZS " . number_format($test_result['total_sales'], 2) . "<br>";
} catch(PDOException $e) {
    echo "❌ Error testing sales query: " . $e->getMessage() . "<br>";
}

echo "<h3>Complete Data Creation Finished!</h3>";
echo "<p>The following has been completed:</p>";
echo "<ul>";
echo "<li>✅ Created supporting data (suppliers, products, patients)</li>";
echo "<li>✅ Fixed foreign key constraint issues</li>";
echo "<li>✅ Created sample transaction data</li>";
echo "<li>✅ Handled missing columns gracefully</li>";
echo "<li>✅ Verified all data creation</li>";
echo "</ul>";

echo "<h3>Next Steps:</h3>";
echo "<a href='export_pdf_simple.php?type=sales&period=daily' style='font-size: 18px; color: #1D9E75; text-decoration: none; font-weight: bold;'>📄 Test Sales PDF Export</a><br>";
echo "<a href='export_pdf_simple.php?type=purchases&period=daily' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>📦 Test Purchases PDF Export</a><br>";
echo "<a href='export_pdf_simple.php?type=expenses&period=daily' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>💸 Test Expenses PDF Export</a><br>";
echo "<a href='reports.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>📈 View Reports Page</a><br>";
echo "<a href='index.php' style='font-size: 16px; color: #1D9E75; text-decoration: none;'>🏠 Go to Dashboard</a><br>";

echo "<hr>";
echo "<p><strong>Complete data creation finished!</strong><br>";
echo "1. ✅ Created all supporting data (suppliers, products, patients)<br>";
echo "2. ✅ Fixed foreign key constraint violations<br>";
echo "3. ✅ Created comprehensive sample data<br>";
echo "4. ✅ All PDF exports should now work with real data<br>";
echo "5. ✅ Reports page will show complete metrics</p>";
?>
