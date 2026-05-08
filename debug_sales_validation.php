<?php
require_once 'config.php';

// Simulate what happens during a sale submission
echo "=== DEBUGGING SALES VALIDATION ===\n";

// Check what POST data looks like
echo "POST data received:\n";
echo "Items: " . ($_POST["items"] ?? "NOT SET") . "\n";
echo "Customer Name: " . ($_POST["customer_name"] ?? "NOT SET") . "\n";
echo "Payment Method: " . ($_POST["payment_method"] ?? "NOT SET") . "\n";
echo "Total Amount: " . ($_POST["total_amount"] ?? "NOT SET") . "\n";

// Test the validation logic
$items = $_POST["items"] ?? "";
$customer_name = $_POST["customer_name"] ?? "";
$payment_method = $_POST["payment_method"] ?? "";

echo "\n=== VALIDATION CHECKS ===\n";
echo "Items empty? " . (empty($items) ? "YES" : "NO") . "\n";
echo "Customer Name empty? " . (empty($customer_name) ? "YES" : "NO") . "\n";
echo "Payment Method empty? " . (empty($payment_method) ? "YES" : "NO") . "\n";

// Test the combined validation
$validation_passes = !empty($items) && !empty($customer_name) && !empty($payment_method);
echo "\nCombined validation passes? " . ($validation_passes ? "YES" : "NO") . "\n";

// If items is set, decode it to see what's inside
if (!empty($items)) {
    echo "\n=== ITEMS DATA ===\n";
    $decoded_items = json_decode($items, true);
    if ($decoded_items === null) {
        echo "JSON decode failed: " . json_last_error_msg() . "\n";
    } else {
        echo "Items decoded successfully:\n";
        print_r($decoded_items);
    }
}

echo "\n=== RAW POST DATA ===\n";
echo "Full POST array:\n";
print_r($_POST);
?>
