<!DOCTYPE html>
<html>
<head>
    <title>Execute Suppliers Fix</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .btn { background: #28a745; color: white; padding: 15px 30px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        .btn:hover { background: #218838; }
        .result { margin: 20px 0; padding: 15px; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <h2>🔧 Execute Suppliers Table Fix</h2>
    
    <button class="btn" onclick="executeFix()">⚡ Execute Fix Now</button>
    
    <div id="result"></div>
    
    <script>
        function executeFix() {
            const resultDiv = document.getElementById('result');
            resultDiv.innerHTML = '<div class="result">⏳ Executing fix...</div>';
            
            fetch('execute_fix.php')
                .then(response => response.text())
                .then(data => {
                    if (data.includes('SUCCESS')) {
                        resultDiv.innerHTML = '<div class="result success">✅ ' + data + '</div>';
                        setTimeout(() => {
                            window.location.href = 'suppliers.php';
                        }, 2000);
                    } else {
                        resultDiv.innerHTML = '<div class="result error">❌ ' + data + '</div>';
                    }
                })
                .catch(error => {
                    resultDiv.innerHTML = '<div class="result error">❌ Error: ' + error.message + '</div>';
                });
        }
    </script>
    
    <br><br>
    <p><strong>This will:</strong></p>
    <ul>
        <li>✅ Backup existing supplier data</li>
        <li>✅ Recreate suppliers table with complete structure</li>
        <li>✅ Restore all supplier data</li>
        <li>✅ Add all missing columns including 'notes'</li>
        <li>✅ Fix the "Column not found" error permanently</li>
    </ul>
    
    <p><a href="suppliers.php">← Back to Suppliers</a></p>
</body>
</html>
