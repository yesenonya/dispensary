<!DOCTYPE html>
<html>
<head>
    <title>Direct Receipt Endpoint Test</title>
</head>
<body>
    <h1>Direct Receipt Endpoint Test</h1>
    
    <h2>Test 1: Test Endpoint (No Auth)</h2>
    <button onclick="testTestEndpoint()">Test Test Endpoint</button>
    <div id="test-results"></div>
    
    <h2>Test 2: Main Endpoint (With Auth)</h2>
    <button onclick="testMainEndpoint()">Test Main Endpoint</button>
    <div id="main-results"></div>
    
    <h2>Test 3: Check Response Headers</h2>
    <button onclick="checkHeaders()">Check Headers</button>
    <div id="header-results"></div>

    <script>
        async function testTestEndpoint() {
            const results = document.getElementById('test-results');
            results.innerHTML = 'Testing...';
            
            try {
                const today = new Date().toISOString().split('T')[0];
                const response = await fetch(`test_receipt_endpoint.php?type=sales&date=${today}`);
                
                results.innerHTML = `
                    <h3>Response Status: ${response.status}</h3>
                    <h3>Response Headers:</h3>
                    <pre>${JSON.stringify(Object.fromEntries(response.headers), null, 2)}</pre>
                    <h3>Response Text:</h3>
                    <pre>${await response.text()}</pre>
                `;
                
            } catch (error) {
                results.innerHTML = `<div style="color: red;">Error: ${error.message}</div>`;
            }
        }
        
        async function testMainEndpoint() {
            const results = document.getElementById('main-results');
            results.innerHTML = 'Testing...';
            
            try {
                const today = new Date().toISOString().split('T')[0];
                const response = await fetch(`get_receipt_data.php?type=sales&date=${today}`);
                
                const responseText = await response.text();
                
                results.innerHTML = `
                    <h3>Response Status: ${response.status}</h3>
                    <h3>Response Headers:</h3>
                    <pre>${JSON.stringify(Object.fromEntries(response.headers), null, 2)}</pre>
                    <h3>Response Text (First 500 chars):</h3>
                    <pre>${responseText.substring(0, 500)}${responseText.length > 500 ? '...' : ''}</pre>
                    <h3>Is Valid JSON?</h3>
                    <div>${isValidJSON(responseText) ? '✅ Yes' : '❌ No'}</div>
                `;
                
            } catch (error) {
                results.innerHTML = `<div style="color: red;">Error: ${error.message}</div>`;
            }
        }
        
        async function checkHeaders() {
            const results = document.getElementById('header-results');
            results.innerHTML = 'Checking...';
            
            try {
                const today = new Date().toISOString().split('T')[0];
                const response = await fetch(`get_receipt_data.php?type=sales&date=${today}`);
                
                const contentType = response.headers.get('content-type');
                const contentLength = response.headers.get('content-length');
                
                results.innerHTML = `
                    <h3>Header Analysis:</h3>
                    <p><strong>Content-Type:</strong> ${contentType || 'Not set'}</p>
                    <p><strong>Content-Length:</strong> ${contentLength || 'Not set'}</p>
                    <p><strong>Status:</strong> ${response.status}</p>
                    <p><strong>Status Text:</strong> ${response.statusText}</p>
                `;
                
            } catch (error) {
                results.innerHTML = `<div style="color: red;">Error: ${error.message}</div>`;
            }
        }
        
        function isValidJSON(str) {
            try {
                JSON.parse(str);
                return true;
            } catch (e) {
                return false;
            }
        }
    </script>
</body>
</html>
