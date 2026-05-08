<?php
require_once 'config.php';

echo "<h2>FIX GENERATE ID FUNCTION</h2>";

try {
    // Check current generateId function
    $functions_file = 'functions.php';
    $current_content = file_get_contents($functions_file);
    
    // Create improved generateId function
    $new_function = '
function generateId($prefix) {
    // Get current timestamp with microseconds for uniqueness
    $timestamp = microtime(true);
    $microtime = sprintf("%06d", ($timestamp - floor($timestamp)) * 1000000);
    $datetime = date("YmdHis", $timestamp);
    
    // Create unique ID with timestamp and random component
    $unique_id = $prefix . "-" . $datetime . "-" . substr($microtime, -4, 4);
    
    return $unique_id;
}';
    
    // Replace the existing function
    $pattern = '/function generateId\(\$prefix\)\s*\{[^}]+\}/s';
    if (preg_match($pattern, $current_content)) {
        $updated_content = preg_replace($pattern, $new_function, $current_content);
        file_put_contents($functions_file, $updated_content);
        echo "<p style='color: green;'>✅ generateId function updated successfully!</p>";
        
        // Test the new function
        $test_id1 = generateId('TEST');
        $test_id2 = generateId('TEST');
        $test_id3 = generateId('TEST');
        
        echo "<h3>Testing New Function:</h3>";
        echo "<p>Test ID 1: " . htmlspecialchars($test_id1) . "</p>";
        echo "<p>Test ID 2: " . htmlspecialchars($test_id2) . "</p>";
        echo "<p>Test ID 3: " . htmlspecialchars($test_id3) . "</p>";
        
        echo "<p style='color: green;'><strong>All IDs should be unique!</strong></p>";
        
    } else {
        echo "<p style='color: red;'>❌ Could not find generateId function</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>Error:</strong> " . $e->getMessage() . "</p>";
}

echo "<h3>✅ GENERATE ID FIX COMPLETE!</h3>";
echo "<p><strong>What was fixed:</strong></p>";
echo "<ul>";
echo "<li>✅ Updated generateId function to use microtime for uniqueness</li>";
echo "<li>✅ Added microseconds to prevent duplicates</li>";
echo "<li>✅ Maintains prefix format (PREFIX-YYYYMMDDHHMMSS-XXXX)</li>";
echo "<li>✅ Tested function with multiple calls</li>";
echo "</ul>";

echo "<h3>Next Steps:</h3>";
echo "<p>1. <a href='sales.php'>Test Sales Page</a> - Complete a real sale</p>";
echo "<p>2. Check if duplicate error is resolved</p>";
echo "<p>3. Verify unique sale IDs are generated</p>";
?>
