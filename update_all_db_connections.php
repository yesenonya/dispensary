<?php
require_once 'config.php';
// Script to update all hardcoded localhost references to use config constants

$files = [
    'sales.php' => [
        'search' => 'mysql:host=localhost;dbname=ebenezer_dispensary;charset=utf8mb4", "root", ""',
        'replace' => 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4", "' . DB_USER . '", "' . DB_PASS . '"'
    ],
    'functions.php' => [
        'search' => 'mysql:host=localhost;dbname=ebenezer_dispensary;charset=utf8mb4", "root", ""',
        'replace' => 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4", "' . DB_USER . '", "' . DB_PASS . '"'
    ],
    // Add other files as needed
];

echo "Updating database connections to use infinityfree credentials...\n";

foreach ($files as $filename => $replacements) {
    $filepath = __DIR__ . '/' . $filename;
    
    if (file_exists($filepath)) {
        $content = file_get_contents($filepath);
        
        if (strpos($content, $replacements['search']) !== false) {
            $content = str_replace($replacements['search'], $replacements['replace'], $content);
            file_put_contents($filepath, $content);
            echo "✅ Updated $filename\n";
        } else {
            echo "⚠️  No localhost reference found in $filename\n";
        }
    } else {
        echo "❌ File not found: $filename\n";
    }
}

echo "\nDatabase connection updates completed!\n";
echo "Note: Some files may need manual updating if they have different connection patterns.\n";
?>
