<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('manage_inventory')) {
    handleError('You do not have permission to manage purchases');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Get suppliers for dropdown
$suppliers_query = "SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name";
$suppliers_stmt = $db->prepare($suppliers_query);
$suppliers_stmt->execute();
$suppliers = $suppliers_stmt->fetchAll();

// Get products for dropdown
$products_query = "SELECT id, name FROM products WHERE is_active = 1 ORDER BY name";
$products_stmt = $db->prepare($products_query);
$products_stmt->execute();
$products = $products_stmt->fetchAll();

// Get recent purchases
$purchases_query = "SELECT p.*, s.name as supplier_name FROM purchases p 
                   LEFT JOIN suppliers s ON p.supplier_id = s.id 
                   ORDER BY p.created_at DESC LIMIT 10";
$purchases_stmt = $db->prepare($purchases_query);
$purchases_stmt->execute();
$recent_purchases = $purchases_stmt->fetchAll();

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchases - <?php echo APP_NAME; ?></title>
    <style>
        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #f5f5f4;
            --text-primary: #1a1a1a;
            --text-secondary: #6b7280;
            --border: #e5e7eb;
            --green: #1D9E75;
            --green-dark: #0F6E56;
            --amber: #BA7517;
            --red: #A32D2D;
            --blue: #185FA5;
            --radius-sm: 6px;
            --radius-md: 8px;
            --radius-lg: 12px;
        }
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; color: var(--text-primary); font-size: 13px; background: var(--bg-secondary); }
        .app { display: flex; min-height: 100vh; }

        /* SIDEBAR */
        .sidebar { width: 195px; min-width: 195px; background: var(--bg-secondary); border-right: 1px solid var(--border); display: flex; flex-direction: column; position: fixed; top: 0; left: 0; height: 100vh; z-index: 10; overflow-y: auto; }
        .s-logo { padding: 14px 16px; border-bottom: 1px solid var(--border); }
        .s-logo .brand { font-size: 14px; font-weight: 700; color: var(--green); }
        .s-logo .sub { font-size: 10px; color: var(--text-secondary); }
        .s-user { display: flex; align-items: center; gap: 7px; padding: 8px 12px; border-bottom: 1px solid var(--border); }
        .av { width: 28px; height: 28px; border-radius: 50%; background: var(--green); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700; flex-shrink: 0; }
        .su-name { font-size: 11px; font-weight: 600; }
        .su-role { font-size: 10px; color: var(--text-secondary); }
        .nav-sep { font-size: 10px; color: var(--text-secondary); padding: 9px 16px 3px; text-transform: uppercase; letter-spacing: .05em; font-weight: 600; }
        .nav-item { display: flex; align-items: center; gap: 8px; padding: 7px 16px; font-size: 12px; cursor: pointer; color: var(--text-secondary); border-left: 3px solid transparent; transition: all 0.15s; text-decoration: none; }
        .nav-item:hover { background: var(--bg-primary); color: var(--text-primary); }
        .nav-item.active { background: var(--bg-primary); color: var(--green); font-weight: 600; border-left-color: var(--green); }

        /* MAIN */
        .main { flex: 1; margin-left: 195px; padding: 20px; min-height: 100vh; }
        .pg-title { font-size: 18px; font-weight: 700; margin-bottom: 16px; }

        /* FORMS */
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 11px; color: var(--text-secondary); font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 6px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 8px 12px; font-size: 12px; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg-primary); color: var(--text-primary); transition: border-color 0.15s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--green); box-shadow: 0 0 0 2px rgba(29,158,117,0.12); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

        /* BUTTONS */
        .btn { padding: 8px 16px; border-radius: var(--radius-sm); font-size: 12px; cursor: pointer; font-weight: 600; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary); transition: all 0.15s; text-decoration: none; display: inline-block; }
        .btn:hover { background: var(--bg-secondary); }
        .btn-primary { background: var(--green); color: #fff; border-color: var(--green); }
        .btn-primary:hover { background: var(--green-dark); }

        /* CARDS */
        .card { background: var(--bg-primary); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 20px; margin-bottom: 20px; }
        .card-title { font-size: 12px; font-weight: 700; color: var(--text-secondary); margin-bottom: 16px; text-transform: uppercase; letter-spacing: .05em; }

        /* TABLE */
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th { text-align: left; padding: 8px; font-size: 10px; font-weight: 700; color: var(--text-secondary); border-bottom: 1px solid var(--border); text-transform: uppercase; letter-spacing: 0.04em; }
        td { padding: 8px; border-bottom: 1px solid var(--border); }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f9f9f8; }

        /* LAYOUT */
        .g2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

        /* MODAL */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.open {
            display: flex;
        }
        
        .modal-content {
            background: var(--bg-primary);
            padding: 24px;
            border-radius: 8px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        /* RECEIPT MODAL */
        .receipt-header {
            text-align: center;
            border-bottom: 1px dashed var(--border);
            padding-bottom: 12px;
            margin-bottom: 12px;
        }
        
        .receipt-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--green);
            margin-bottom: 4px;
        }
        
        .receipt-subtitle {
            font-size: 11px;
            color: var(--text-secondary);
        }
        
        .receipt-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 4px;
            font-size: 12px;
        }
        
        .receipt-item.total {
            font-weight: 700;
            border-top: 1px solid var(--border);
            padding-top: 4px;
            margin-top: 8px;
        }
        
        .receipt-footer {
            text-align: center;
            font-size: 10px;
            color: var(--text-secondary);
            margin-top: 12px;
        }
    </style>
</head>
<body>
    <div class="app">
        <!-- SIDEBAR -->
        <div class="sidebar">
            <div class="s-logo">
                <div class="brand">⚕ Ebenezer</div>
                <div class="sub">Dispensary System v<?php echo APP_VERSION; ?></div>
            </div>
            
            <div class="s-user">
                <div class="av"><?php echo htmlspecialchars($user['initials']); ?></div>
                <div>
                    <div class="su-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    <div class="su-role"><?php echo htmlspecialchars($user['role']); ?></div>
                </div>
            </div>
            
            <div style="flex:1;overflow-y:auto">
                <div class="nav-sep">Operations</div>
                <a href="index.php" class="nav-item">◈ Dashboard</a>
                <a href="sales.php" class="nav-item">↑ Sales (POS)</a>
                <a href="purchases.php" class="nav-item active">↓ Purchases</a>
                <a href="expenses.php" class="nav-item">$ Expenses</a>
                
                <div class="nav-sep">Clinical</div>
                <a href="patients.php" class="nav-item">♥ Patients</a>
                <a href="prescriptions.php" class="nav-item">Rx Prescriptions</a>
                
                <div class="nav-sep">Management</div>
                <a href="inventory.php" class="nav-item">▦ Inventory</a>
                <a href="expiry.php" class="nav-item">⚠ Expiry Alerts</a>
                <a href="suppliers.php" class="nav-item">◎ Suppliers</a>
                <a href="reports.php" class="nav-item">◫ Reports</a>
                <a href="history.php" class="nav-item">≡ History</a>
                <a href="branches.php" class="nav-item">⊞ Branches</a>
                
                <?php if ($user['can_admin'] ?? false): ?>
                <div class="nav-sep">Admin</div>
                <a href="staff.php" class="nav-item">♟ Staff Accounts</a>
                <?php endif; ?>
            </div>
            
            <div style="padding: 10px 14px; border-top: 1px solid var(--border); margin-top: auto;">
                <button class="btn btn-r btn-sm" style="width:100%" onclick="logout()">Sign out</button>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main">
            <div class="pg-title">Record Purchase</div>
            
            <div class="g2">
                <div class="card">
                    <div class="card-title">Purchase Details</div>
                    <form id="purchaseForm">
                        <div class="form-group">
                            <label for="supplier">Supplier</label>
                            <select id="supplier" name="supplier_id" required>
                                <option value="">-- select supplier --</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                    <option value="<?php echo $supplier['id']; ?>"><?php echo htmlspecialchars($supplier['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="product">Product</label>
                                <div style="display: flex; gap: 8px;">
                                    <select id="product" name="product_id" required style="flex: 1;">
                                        <option value="">-- select --</option>
                                        <?php foreach ($products as $product): ?>
                                            <option value="<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="btn" onclick="showAddProductModal()" style="white-space: nowrap;">+ Add New</button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="quantity">Quantity</label>
                                <input type="number" id="quantity" name="quantity" value="100" min="1" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="unit_price">Unit Price (TZS)</label>
                                <input type="number" id="unit_price" name="unit_price" placeholder="e.g. 800" step="0.01" required>
                            </div>
                            <div class="form-group">
                                <label for="invoice">Invoice #</label>
                                <input type="text" id="invoice" name="invoice_number" placeholder="INV-001">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="expiry_date">Expiry Date</label>
                            <input type="date" id="expiry_date" name="expiry_date">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Record Purchase</button>
                    </form>
                </div>
                
                <div class="card">
                    <div class="card-title">Recent Purchases</div>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Purchase #</th>
                                <th>Supplier</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recent_purchases)): ?>
                                <?php foreach ($recent_purchases as $purchase): ?>
                                    <tr>
                                        <td><?php echo date('M j, Y H:i', strtotime($purchase['created_at'])); ?></td>
                                        <td><strong><?php echo htmlspecialchars($purchase['id']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($purchase['supplier_name'] ?? 'Unknown'); ?></td>
                                        <td>
                                            <?php 
                                            // Show purchase details from purchases table
                                            echo '1 item';
                                            ?>
                                        </td>
                                        <td style="font-weight: 600; color: #1D9E75;">
                                            <?php echo formatCurrency($purchase['total_amount']); ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons" style="display: flex; gap: 5px;">
                                                <button class="btn btn-sm btn-primary" onclick="viewPurchase('<?php echo $purchase['id']; ?>')" title="View Receipt">
                                                    👁️ View
                                                </button>
                                                <button class="btn btn-sm btn-secondary" onclick="editPurchase('<?php echo $purchase['id']; ?>')" title="Edit Purchase">
                                                    ✏️ Edit
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="deletePurchase('<?php echo $purchase['id']; ?>')" title="Delete Purchase">
                                                    🗑️ Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: var(--text-secondary); padding: 20px;">
                                        No purchases yet
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    
                    <div style="margin-top: 15px; text-align: right;">
                        <a href="history.php?type=purchases" class="btn btn-secondary">View All Purchase History →</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Purchase Receipt Modal -->
    <div id="receiptModal" class="modal">
        <div class="modal-content">
            <div id="receiptContent"></div>
            <div class="action-buttons" style="margin-top: 20px;">
                <button class="btn" onclick="printReceipt()">Print</button>
                <button class="btn btn-primary" onclick="closeReceipt()">New Purchase</button>
            </div>
        </div>
    </div>

    <!-- Add Product Modal -->
    <div id="addProductModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-bottom: 16px;">Add New Medicine</h3>
            <form id="addProductForm">
                <div class="form-group">
                    <label for="newProductName">Medicine Name</label>
                    <input type="text" id="newProductName" name="name" required placeholder="e.g., Paracetamol 500mg">
                </div>
                <div class="form-group">
                    <label for="newProductCategory">Category</label>
                    <select id="newProductCategory" name="category" required>
                        <option value="Analgesic">Analgesic</option>
                        <option value="Antibiotic">Antibiotic</option>
                        <option value="Antimalarial">Antimalarial</option>
                        <option value="Antidiabetic">Antidiabetic</option>
                        <option value="Antihypertensive">Antihypertensive</option>
                        <option value="Vitamin">Vitamin</option>
                        <option value="Supplement">Supplement</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="newProductPrice">Selling Price (TZS)</label>
                        <input type="number" id="newProductPrice" name="unit_price" required placeholder="e.g., 1500" step="0.01">
                    </div>
                    <div class="form-group">
                        <label for="newProductCost">Cost Price (TZS)</label>
                        <input type="number" id="newProductCost" name="cost_price" required placeholder="e.g., 800" step="0.01">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="newProductStock">Initial Stock</label>
                        <input type="number" id="newProductStock" name="current_stock" required value="100" min="1">
                    </div>
                    <div class="form-group">
                        <label for="newProductMinStock">Min Stock Level</label>
                        <input type="number" id="newProductMinStock" name="min_stock_level" required value="10" min="1">
                    </div>
                </div>
                <div class="form-group">
                    <label for="newProductDescription">Description (Optional)</label>
                    <textarea id="newProductDescription" name="description" rows="2" placeholder="e.g., For pain and fever relief"></textarea>
                </div>
                <div class="action-buttons">
                    <button type="button" class="btn" onclick="closeAddProductModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Medicine</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Form submission
        document.getElementById('purchaseForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            // Send AJAX request to record purchase
            fetch('record_purchase.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Show receipt
                    showReceipt(result.purchase_id, result.data);
                    // Refresh recent purchases table after a delay
                    setTimeout(() => {
                        window.location.reload();
                    }, 3000);
                } else {
                    alert('Error: ' + result.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to record purchase');
            });
        });
        
        // Show add product modal
        function showAddProductModal() {
            document.getElementById('addProductModal').classList.add('open');
        }
        
        // Close add product modal
        function closeAddProductModal() {
            document.getElementById('addProductModal').classList.remove('open');
            document.getElementById('addProductForm').reset();
        }
        
        // Handle add product form submission
        document.getElementById('addProductForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);
            
            // Send AJAX request to add product
            fetch('add_product.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    // Add new option to product dropdown
                    const productSelect = document.getElementById('product');
                    const newOption = document.createElement('option');
                    newOption.value = result.product_id;
                    newOption.textContent = data.name;
                    productSelect.appendChild(newOption);
                    
                    // Select the new product
                    productSelect.value = result.product_id;
                    
                    // Set unit price to cost price
                    document.getElementById('unit_price').value = data.cost_price;
                    
                    // Close modal
                    closeAddProductModal();
                    
                    // Show success message
                    alert('Medicine added successfully!');
                } else {
                    alert('Error adding medicine: ' + result.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to add medicine');
            });
        });
        
        // Show purchase receipt
        function showReceipt(purchaseId, purchaseData) {
            const supplierName = document.querySelector('#supplier option[value="' + purchaseData.supplier_id + '"]')?.text.split(' (')[0] || 'Unknown Supplier';
            const paymentMethod = purchaseData.payment_method || 'Cash';
            
            let receiptHtml = `
                <div class="receipt-header">
                    <div class="receipt-title">📦 PURCHASE RECEIPT</div>
                    <div class="receipt-subtitle">Gairo HQ - Ebenezer Dispensary</div>
                    <div class="receipt-subtitle">${new Date().toLocaleString()}</div>
                    <div class="receipt-subtitle">Purchase ID: ${purchaseId}</div>
                </div>
                
                <div class="receipt-item">
                    <span>Supplier:</span>
                    <span>${supplierName}</span>
                </div>
                <div class="receipt-item">
                    <span>Payment:</span>
                    <span>${paymentMethod}</span>
                </div>
                <div class="receipt-item">
                    <span>Staff:</span>
                    <span>${currentUser.full_name}</span>
                </div>
            `;
            
            receiptHtml += '<div style="border-top: 1px dashed var(--border); margin: 8px 0;"></div>';
            
            // Add purchase items
            if (purchaseData.items && purchaseData.items.length > 0) {
                purchaseData.items.forEach(item => {
                    receiptHtml += `
                        <div class="receipt-item">
                            <span>${item.product_name} × ${item.quantity}</span>
                            <span>${formatCurrency(item.total_price)}</span>
                        </div>
                    `;
                });
            }
            
            receiptHtml += `
                <div class="receipt-item total">
                    <span>Subtotal</span>
                    <span>${formatCurrency(purchaseData.subtotal || 0)}</span>
                </div>
                <div class="receipt-item total">
                    <span>TOTAL</span>
                    <span class="green">${formatCurrency(purchaseData.total_amount || 0)}</span>
                </div>
                <div class="receipt-footer">
                    Purchase recorded successfully!<br>
                    Thank you for your business.
                </div>
            `;
            
            document.getElementById('receiptContent').innerHTML = receiptHtml;
            document.getElementById('receiptModal').classList.add('open');
        }
        
        // Close receipt
        function closeReceipt() {
            document.getElementById('receiptModal').classList.remove('open');
            // Clear form
            document.getElementById('purchaseForm').reset();
        }
        
        // Print receipt
        function printReceipt() {
            window.print();
        }
        
        // Format currency helper
        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-TZ', {
                style: 'currency',
                currency: 'TZS',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount);
        }
        
        // View Purchase Receipt
        function viewPurchase(purchaseId) {
            const receiptWindow = window.open('', '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
            
            fetch('get_purchase_receipt.php?id=' + purchaseId)
                .then(response => response.text())
                .then(html => {
                    receiptWindow.document.write(html);
                    receiptWindow.document.close();
                    receiptWindow.focus();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to load receipt');
                });
        }
        
        // Edit Purchase
        function editPurchase(purchaseId) {
            if (confirm('Edit this purchase? This will allow you to modify the purchase details.')) {
                // Redirect to edit page or open edit modal
                window.location.href = 'edit_purchase.php?id=' + purchaseId;
            }
        }
        
        // Delete Purchase
        function deletePurchase(purchaseId) {
            if (confirm('Are you sure you want to delete this purchase? This action cannot be undone.')) {
                if (confirm('WARNING: Deleting this purchase will permanently remove it from the system and affect inventory. Continue?')) {
                    fetch('delete_purchase.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: new URLSearchParams({
                            'purchase_id': purchaseId
                        })
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            alert('Purchase deleted successfully!');
                            location.reload(); // Refresh the page to show updated list
                        } else {
                            alert('Error deleting purchase: ' + result.error);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to delete purchase');
                    });
                }
            }
        }
        
        // Logout
        function logout() {
            if (confirm('Are you sure you want to sign out?')) {
                window.location.href = 'logout.php';
            }
        }
        
        // Global variables for receipt
        const currentUser = <?php echo json_encode($user); ?>;
    </script>
</body>
</html>
