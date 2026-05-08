<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('manage_purchases')) {
    handleError('You do not have permission to manage purchases');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_purchase') {
            try {
                $supplier_id = sanitize($_POST['supplier_id'] ?? '');
                $product_id = sanitize($_POST['product_id'] ?? '');
                $quantity = sanitize($_POST['quantity'] ?? 1);
                $unit_price = sanitize($_POST['unit_price'] ?? 0);
                $total_amount = sanitize($_POST['total_amount'] ?? 0);
                $purchase_date = sanitize($_POST['purchase_date'] ?? date('Y-m-d'));
                $invoice_number = sanitize($_POST['invoice_number'] ?? '');
                $payment_status = sanitize($_POST['payment_status'] ?? 'pending');
                $notes = sanitize($_POST['notes'] ?? '');
                $branch = sanitize($_POST['branch'] ?? 1);
                
                // Validation
                $errors = [];
                if (empty($supplier_id)) $errors[] = "Supplier is required";
                if (empty($quantity)) $errors[] = "Quantity is required";
                if (empty($unit_price)) $errors[] = "Unit price is required";
                
                if (!empty($errors)) {
                    $_SESSION['error'] = implode(', ', $errors);
                    header('Location: purchases_standalone.php');
                    exit;
                }
                
                // Insert purchase using unit_price (not unit_cost)
                $query = "INSERT INTO purchases (supplier_id, product_id, quantity, unit_price, total_amount, purchase_date, invoice_number, payment_status, notes, branch) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $db->prepare($query);
                $result = $stmt->execute([
                    $supplier_id,
                    $product_id,
                    $quantity,
                    $unit_price,
                    $total_amount,
                    $purchase_date,
                    $invoice_number,
                    $payment_status,
                    $notes,
                    $branch
                ]);
                
                if ($result) {
                    $_SESSION['success'] = 'Purchase added successfully';
                } else {
                    $_SESSION['error'] = 'Failed to save purchase. Please check the form and try again.';
                }
                header('Location: purchases_standalone.php');
                exit;
            } catch (Exception $e) {
                $_SESSION['error'] = 'Database error: ' . $e->getMessage();
                header('Location: purchases_standalone.php');
                exit;
            }
        }
    }
}

// Get search and filter parameters
$search = sanitize($_GET['search'] ?? '');
$status_filter = sanitize($_GET['status'] ?? 'all');

// Build purchases query (simple without complex joins)
$purchases_query = "SELECT p.*, s.name as supplier_name FROM purchases p LEFT JOIN suppliers s ON p.supplier_id = s.id WHERE 1=1";

$params = [];

if (!empty($search)) {
    $purchases_query .= " AND (p.invoice_number LIKE :search OR s.name LIKE :search OR p.notes LIKE :search)";
    $search_param = "%$search%";
    $params[] = ['param' => ':search', 'value' => $search_param, 'type' => PDO::PARAM_STR];
}

if ($status_filter !== 'all') {
    $purchases_query .= " AND p.payment_status = :status";
    $params[] = ['param' => ':status', 'value' => $status_filter, 'type' => PDO::PARAM_STR];
}

$purchases_query .= " ORDER BY p.purchase_date DESC";

$purchases_stmt = $db->prepare($purchases_query);
foreach ($params as $param) {
    $purchases_stmt->bindValue($param['param'], $param['value'], $param['type']);
}
$purchases_stmt->execute();

// Fetch purchases
$purchases = $purchases_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get suppliers for dropdown
$suppliers_stmt = $db->query("SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name");
$suppliers = $suppliers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Helper function for payment status styling
function getPaymentStatusClass($status) {
    switch($status) {
        case 'paid':
            return 'bg-green-100 text-green-800';
        case 'pending':
            return 'bg-yellow-100 text-yellow-800';
        case 'partial':
            return 'bg-blue-100 text-blue-800';
        case 'overdue':
            return 'bg-red-100 text-red-800';
        default:
            return 'bg-gray-100 text-gray-800';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Management - Ebenezer Dispensary</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        [x-cloak] {
            display: none;
        }
    </style>
</head>
<body class="bg-gray-50 font-sans antialiased">
    <!-- Simple Header -->
    <header class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <h1 class="text-xl font-semibold text-gray-800">Ebenezer Dispensary</h1>
                <nav class="flex space-x-4">
                    <a href="suppliers_final.php" class="text-gray-600 hover:text-gray-800 font-medium">Suppliers</a>
                    <a href="purchases_standalone.php" class="text-blue-600 hover:text-blue-800 font-medium">Purchases</a>
                    <a href="index.php" class="text-gray-600 hover:text-gray-800 font-medium">Dashboard</a>
                </nav>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <!-- Top bar -->
        <div class="bg-white shadow-sm border-b border-gray-200 px-4 py-3 rounded-lg mb-6">
            <div class="flex justify-between items-center">
                <h1 class="text-xl font-semibold text-gray-800">Purchase Management</h1>
                <div class="flex items-center space-x-2">
                    <a href="purchases_standalone.php" class="text-blue-600 hover:text-blue-800 font-medium">All Purchases</a>
                    <a href="purchases_standalone.php?action=add" class="bg-blue-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-blue-700">Add Purchase</a>
                </div>
            </div>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <!-- Purchase Form -->
        <div class="bg-white shadow-lg rounded-lg p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">
                <?php echo isset($_GET['action']) && $_GET['action'] === 'add' ? 'Add New Purchase' : 'Purchase List'; ?>
            </h2>

            <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
                <!-- Add Purchase Form -->
                <form id="purchaseForm" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add_purchase">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Supplier *</label>
                            <select name="supplier_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2">
                                <option value="">Select Supplier</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                    <option value="<?php echo $supplier['id']; ?>"><?php echo htmlspecialchars($supplier['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Product ID</label>
                            <input type="number" name="product_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter product ID">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Quantity *</label>
                            <input type="number" name="quantity" required min="1" value="1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter quantity">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Unit Price *</label>
                            <input type="number" name="unit_price" required step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter unit price">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Total Amount</label>
                            <input type="number" name="total_amount" step="0.01" min="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter total amount">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Purchase Date</label>
                            <input type="date" name="purchase_date" value="<?php echo date('Y-m-d'); ?>" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Invoice Number</label>
                            <input type="text" name="invoice_number" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter invoice number">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Payment Status</label>
                            <select name="payment_status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2">
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="partial">Partial</option>
                                <option value="overdue">Overdue</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Branch</label>
                            <input type="number" name="branch" value="1" min="1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter branch">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Notes</label>
                        <textarea name="notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter notes"></textarea>
                    </div>
                    <div class="flex justify-end mt-4">
                        <button type="button" onclick="savePurchase()" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium">
                            Save Purchase
                        </button>
                    </div>
                </form>
            <?php endif; ?>

            <!-- Purchases List -->
            <div class="mt-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-semibold text-gray-800">All Purchases</h2>
                    
                    <!-- Search and Filter -->
                    <div class="flex items-center space-x-4">
                        <div class="relative">
                            <input type="text" name="search" placeholder="Search purchases..." value="<?php echo htmlspecialchars($search); ?>" class="pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <select name="status" class="rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="partial" <?php echo $status_filter === 'partial' ? 'selected' : ''; ?>>Partial</option>
                            <option value="overdue" <?php echo $status_filter === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                        </select>
                        <button type="submit" class="ml-2 px-3 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Search</button>
                    </div>
                </div>

                <!-- Purchases Table -->
                <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Invoice #</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Supplier</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Quantity</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unit Price</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Purchase Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($purchases)): ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-4 text-center text-gray-500">No purchases found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($purchases as $purchase): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($purchase['invoice_number']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($purchase['supplier_name'] ?? 'N/A'); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($purchase['quantity']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">$<?php echo number_format($purchase['unit_price'], 2); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">$<?php echo number_format($purchase['total_amount'], 2); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($purchase['purchase_date']); ?></td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?php echo getPaymentStatusClass($purchase['payment_status']); ?>">
                                                <?php echo htmlspecialchars($purchase['payment_status']); ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <div class="flex items-center space-x-2">
                                                <button onclick="editPurchase(<?php echo $purchase['id']; ?>)" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Edit</button>
                                                <button onclick="deletePurchase(<?php echo $purchase['id']; ?>)" class="text-red-600 hover:text-red-800 text-sm font-medium">Delete</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        function savePurchase() {
            const form = document.getElementById('purchaseForm');
            const formData = new FormData(form);
            
            fetch('purchases_standalone.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    window.location.reload();
                } else {
                    alert('Failed to save purchase. Please check the form and try again.');
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }
        
        function editPurchase(id) {
            window.location.href = 'purchases_standalone.php?action=edit&id=' + id;
        }
        
        function deletePurchase(id) {
            if (confirm('Are you sure you want to delete this purchase?')) {
                fetch('purchases_standalone.php?action=delete&id=' + id, {
                    method: 'POST'
                })
                .then(response => {
                    if (response.ok) {
                        window.location.reload();
                    } else {
                        alert('Failed to delete purchase');
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
            }
        }
    </script>
</body>
</html>
