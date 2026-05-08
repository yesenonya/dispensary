<?php
echo "<h2>Sales Error Log Viewer</h2>";

// Try to find the error log file
$log_files = [
    'C:/xampp/apache/logs/error.log',
    'C:/xampp/php/logs/php_error_log',
    'C:/xampp/logs/php_error.log',
    $_SERVER['DOCUMENT_ROOT'] . '/../logs/php_error.log',
    ini_get('error_log')
];

echo "<h3>Checking for Error Logs:</h3>";

$found_log = false;
foreach ($log_files as $log_file) {
    if (file_exists($log_file)) {
        echo "✅ Found log file: " . htmlspecialchars($log_file) . "<br>";
        $found_log = true;
        
        // Read last 50 lines of the log
        $lines = file($log_file);
        $recent_lines = array_slice($lines, -50);
        
        echo "<h3>Recent Sales Debug Logs (Last 50 lines):</h3>";
        echo "<div style='background-color: #f5f5f5; padding: 10px; border: 1px solid #ddd;'>";
        echo "<pre style='white-space: pre-wrap; font-family: monospace;'>";
        
        $sales_logs = [];
        foreach ($recent_lines as $line) {
            if (strpos($line, 'SALES DEBUG:') !== false) {
                $sales_logs[] = htmlspecialchars($line);
            }
        }
        
        if (!empty($sales_logs)) {
            echo implode("", array_reverse($sales_logs));
        } else {
            echo "No SALES DEBUG logs found in recent entries.<br>";
            echo "Showing last 10 general log entries:<br><br>";
            for ($i = count($recent_lines) - 1; $i >= max(0, count($recent_lines) - 10); $i--) {
                echo htmlspecialchars($recent_lines[$i]) . "<br>";
            }
        }
        
        echo "</pre>";
        echo "</div>";
        break;
    }
}

if (!$found_log) {
    echo "❌ No error log files found in standard locations.<br>";
    echo "<h3>Try These Steps:</h3>";
    echo "1. Complete a sale attempt (it will fail)<br>";
    echo "2. Check XAMPP Apache error logs<br>";
    echo "3. Look for 'SALES DEBUG:' entries<br>";
    echo "4. Share the exact error message<br>";
    
    echo "<h3>XAMPP Log Locations:</h3>";
    echo "<ul>";
    echo "<li>Apache logs: C:/xampp/apache/logs/error.log</li>";
    echo "<li>PHP logs: C:/xampp/php/logs/php_error_log</li>";
    echo "</ul>";
}

echo "<h3>How to Use This:</h3>";
echo "<ol>";
echo "<li>Try to complete a sale (it will fail)</li>";
echo "<li>Refresh this page to see the detailed error logs</li>";
echo "<li>Look for 'SALES DEBUG:' entries to see exactly what failed</li>";
echo "<li>Share the error details so we can fix the exact issue</li>";
echo "</ol>";

echo "<br><a href='sales.php'>Go back to Sales Page</a>";
?>
