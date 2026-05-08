<!DOCTYPE html>
<html>
<head>
    <title>Safe Suppliers Fix</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .btn { background: #28a745; color: white; padding: 15px 30px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        .btn:hover { background: #218838; }
        .result { margin: 20px 0; padding: 15px; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .warning { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
    </style>
</head>
<body>
    <h2>🔧 Safe Suppliers Table Fix</h2>
    
    <div class="warning">
        <h4>⚠️ Foreign Key Constraint Detected</h4>
        <p>Your suppliers table has related data in other tables (purchases). This fix will add missing columns safely without dropping the table or losing any data.</p>
    </div>
    
    <button class="btn" onclick="executeSafeFix()">⚡ Execute Safe Fix</button>
    
    <div id="result"></div>
    
    <script>
        function executeSafeFix() {
            const resultDiv = document.getElementById('result');
            resultDiv.innerHTML = '<div class="result">⏳ Executing safe fix...</div>';
            
            fetch('safe_suppliers_fix.php')
                .then(response => response.text())
                .then(data => {
                    if (data.includes('Safe Fix Complete') || data.includes('All required columns already exist')) {
                        resultDiv.innerHTML = '<div class="result success">✅ Safe fix completed successfully!</div>';
                        setTimeout(() => {
                            window.location.href = 'suppliers.php';
                        }, 2000);
                    } else {
                        resultDiv.innerHTML = '<div class="result error">❌ Fix encountered issues. Please check the detailed output.</div>';
                    }
                })
                .catch(error => {
                    resultDiv.innerHTML = '<div class="result error">❌ Error: ' + error.message + '</div>';
                });
        }
    </script>
    
    <br><br>
    <p><strong>This safe fix will:</strong></p>
    <ul>
        <li>✅ Add missing columns (notes, address, products_specialized, payment_terms, is_active, updated_at)</li>
        <li>✅ Preserve all existing supplier data</li>
        <li>✅ Respect foreign key constraints</li>
        <li>✅ Test supplier addition functionality</li>
        <li>✅ Fix the "Column not found" error permanently</li>
    </ul>
    
    <p><strong>No data will be lost or modified.</strong></p>
    
    <p><a href="suppliers.php">← Back to Suppliers</a></p>
</body>
</html>
