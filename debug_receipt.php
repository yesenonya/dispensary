<!DOCTYPE html>
<html>
<head>
    <title>Receipt Debug Tool</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        pre { background: #f5f5f5; padding: 10px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Receipt Data Debug Tool</h1>
    
    <div class="test-section">
        <h2>Test Receipt Data Endpoint</h2>
        <button onclick="testReceiptData()">Test Receipt Data</button>
        <div id="test-results"></div>
    </div>
    
    <div class="test-section">
        <h2>Available Sales Data</h2>
        <button onclick="loadSalesData()">Load Recent Sales</button>
        <div id="sales-data"></div>
    </div>
    
    <div class="test-section">
        <h2>Manual Test</h2>
        <label>Receipt Type:</label>
        <select id="receipt-type">
            <option value="sales">Sales</option>
            <option value="purchases">Purchases</option>
            <option value="expenses">Expenses</option>
        </select><br><br>
        <label>Date:</label>
        <input type="date" id="test-date" value="<?php echo date('Y-m-d'); ?>"><br><br>
        <button onclick="manualTest()">Manual Test</button>
        <div id="manual-results"></div>
    </div>

    <script>
        async function testReceiptData() {
            const results = document.getElementById('test-results');
            results.innerHTML = '<div class="info">Testing receipt data endpoint...</div>';
            
            try {
                // Test with today's date
                const today = new Date().toISOString().split('T')[0];
                const response = await fetch(`get_receipt_data.php?type=sales&date=${today}`);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                
                results.innerHTML = `
                    <h3>Test Results:</h3>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                    <div class="${data.success ? 'success' : 'error'}">
                        Status: ${data.success ? 'SUCCESS' : 'FAILED'}
                        ${data.success ? '' : 'Message: ' + data.message}
                    </div>
                `;
                
            } catch (error) {
                results.innerHTML = `<div class="error">Error: ${error.message}</div>`;
            }
        }
        
        async function loadSalesData() {
            const salesData = document.getElementById('sales-data');
            salesData.innerHTML = '<div class="info">Loading sales data...</div>';
            
            try {
                const response = await fetch('get_recent_sales.php');
                const data = await response.json();
                
                if (data.success) {
                    let html = '<h3>Recent Sales:</h3>';
                    data.sales.forEach(sale => {
                        html += `
                            <div style="margin: 10px 0; padding: 10px; border: 1px solid #ddd;">
                                <strong>ID:</strong> ${sale.id}<br>
                                <strong>Date:</strong> ${sale.sale_date}<br>
                                <strong>Customer:</strong> ${sale.patient_name || sale.customer_name || 'Walk-in'}<br>
                                <strong>Amount:</strong> TZS ${parseFloat(sale.total_amount).toFixed(2)}<br>
                                <strong>Payment:</strong> ${sale.payment_method}<br>
                                <button onclick="testReceipt('${sale.sale_date}')">Test Receipt</button>
                            </div>
                        `;
                    });
                    salesData.innerHTML = html;
                } else {
                    salesData.innerHTML = `<div class="error">Error: ${data.message}</div>`;
                }
            } catch (error) {
                salesData.innerHTML = `<div class="error">Error: ${error.message}</div>`;
            }
        }
        
        async function testReceipt(date) {
            try {
                const response = await fetch(`get_receipt_data.php?type=sales&date=${date}`);
                const data = await response.json();
                
                alert(`Receipt Test Result:\n\n${JSON.stringify(data, null, 2)}`);
            } catch (error) {
                alert(`Error: ${error.message}`);
            }
        }
        
        async function manualTest() {
            const type = document.getElementById('receipt-type').value;
            const date = document.getElementById('test-date').value;
            const results = document.getElementById('manual-results');
            
            results.innerHTML = '<div class="info">Testing...</div>';
            
            try {
                const response = await fetch(`get_receipt_data.php?type=${type}&date=${date}`);
                const data = await response.json();
                
                results.innerHTML = `
                    <h3>Manual Test Results:</h3>
                    <pre>${JSON.stringify(data, null, 2)}</pre>
                    <div class="${data.success ? 'success' : 'error'}">
                        Status: ${data.success ? 'SUCCESS' : 'FAILED'}
                        ${data.success ? '' : 'Message: ' + data.message}
                    </div>
                `;
            } catch (error) {
                results.innerHTML = `<div class="error">Error: ${error.message}</div>`;
            }
        }
    </script>
</body>
</html>
