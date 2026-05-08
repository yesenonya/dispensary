<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('manage_suppliers')) {
    handleError('You do not have permission to manage suppliers');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_supplier') {
            try {
                $name = sanitize($_POST['name'] ?? '');
                $contact_person = sanitize($_POST['contact_person'] ?? '');
                $phone = sanitize($_POST['phone'] ?? '');
                $email = sanitize($_POST['email'] ?? '');
                $address = sanitize($_POST['address'] ?? '');
                $products_specialized = sanitize($_POST['products_specialized'] ?? '');
                $payment_terms = sanitize($_POST['payment_terms'] ?? '');
                $notes = sanitize($_POST['notes'] ?? '');
                
                // Validation
                $errors = [];
                if (empty($name)) $errors[] = "Supplier name is required";
                if (empty($phone)) $errors[] = "Phone number is required";
                
                if (!empty($errors)) {
                    $_SESSION['error'] = implode(', ', $errors);
                    header('Location: suppliers_final.php');
                    exit;
                }
                
                // Check for duplicate supplier
                $checkQuery = "SELECT id FROM suppliers WHERE name = :name AND id != :exclude_id";
                $checkStmt = $db->prepare($checkQuery);
                $checkStmt->bindParam(':name', $name);
                $checkStmt->bindValue(':exclude_id', 0, PDO::PARAM_INT);
                $checkStmt->execute();
                
                $existingSupplier = $checkStmt->fetch();
                
                if ($existingSupplier) {
                    // Update existing supplier instead of blocking
                    $updateQuery = "UPDATE suppliers SET contact_person = :contact_person, phone = :phone, email = :email, address = :address, products_specialized = :products_specialized, payment_terms = :payment_terms, notes = :notes WHERE id = :id";
                    $updateStmt = $db->prepare($updateQuery);
                    $updateResult = $updateStmt->execute([
                        ':contact_person' => $contact_person,
                        ':phone' => $phone,
                        ':email' => $email,
                        ':address' => $address,
                        ':products_specialized' => $products_specialized,
                        ':payment_terms' => $payment_terms,
                        ':notes' => $notes,
                        ':id' => $existingSupplier['id']
                    ]);
                    
                    if ($updateResult) {
                        $_SESSION['success'] = 'Supplier information updated successfully';
                    } else {
                        $_SESSION['error'] = 'Failed to update supplier information';
                    }
                    header('Location: suppliers_final.php');
                    exit;
                }
                
                // Insert supplier
                $query = "INSERT INTO suppliers (name, contact_person, phone, email, address, products_specialized, payment_terms, notes, is_active) 
                         VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
                
                $stmt = $db->prepare($query);
                $result = $stmt->execute([
                    $name,
                    $contact_person,
                    $phone,
                    $email,
                    $address,
                    $products_specialized,
                    $payment_terms,
                    $notes
                ]);
                
                if ($result) {
                    $_SESSION['success'] = 'Supplier added successfully';
                } else {
                    $_SESSION['error'] = 'Failed to save supplier. Please check the form and try again.';
                }
                header('Location: suppliers_final.php');
                exit;
            } catch (Exception $e) {
                $_SESSION['error'] = 'Database error: ' . $e->getMessage();
                header('Location: suppliers_final.php');
                exit;
            }
        }
    }
}

// Get search and filter parameters
$search = sanitize($_GET['search'] ?? '');
$status_filter = sanitize($_GET['status'] ?? 'all');

// Build suppliers query (simple without purchases join)
$suppliers_query = "SELECT s.* FROM suppliers s WHERE 1=1";

$params = [];

if (!empty($search)) {
    $suppliers_query .= " AND (s.name LIKE :search OR s.contact_person LIKE :search OR s.phone LIKE :search OR s.email LIKE :search)";
    $search_param = "%$search%";
    $params[] = ['param' => ':search', 'value' => $search_param, 'type' => PDO::PARAM_STR];
}

if ($status_filter !== 'all') {
    $suppliers_query .= " AND s.is_active = :status";
    $params[] = ['param' => ':status', 'value' => ($status_filter === 'active' ? 1 : 0), 'type' => PDO::PARAM_INT];
}

$suppliers_query .= " ORDER BY s.name";

$suppliers_stmt = $db->prepare($suppliers_query);
foreach ($params as $param) {
    $suppliers_stmt->bindValue($param['param'], $param['value'], $param['type']);
}
$suppliers_stmt->execute();

// Fetch suppliers
$suppliers = $suppliers_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier Management - Ebenezer Dispensary</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <style>
        [x-cloak] {
            display: none;
        }
    </style>
</head>
<body class="bg-gray-50 font-sans antialiased" x-data="{ 'sidebarOpen': false }">
    <?php include 'includes/header.php'; ?>

    <main class="flex-1 overflow-hidden">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Content -->
        <div class="flex-1 flex-col overflow-hidden">
            <!-- Top bar -->
            <div class="bg-white shadow-sm border-b border-gray-200 px-4 py-3">
                <div class="flex-1 justify-between items-center px-4">
                    <h1 class="text-xl font-semibold text-gray-800">Supplier Management</h1>
                    <div class="flex items-center space-x-2">
                        <a href="suppliers_final.php" class="text-blue-600 hover:text-blue-800 font-medium">All Suppliers</a>
                        <a href="suppliers_final.php?action=add" class="bg-blue-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-blue-700">Add Supplier</a>
                    </div>
                </div>
            </div>

            <!-- Supplier Form -->
            <div class="bg-white shadow-lg rounded-lg p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">
                    <?php echo isset($_GET['action']) && $_GET['action'] === 'add' ? 'Add New Supplier' : 'Edit Supplier'; ?>
                </h2>

                <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
                    <!-- Add Supplier Form -->
                    <form id="supplierForm" method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="add_supplier">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Supplier Name *</label>
                                <input type="text" name="name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter supplier name">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Contact Person</label>
                                <input type="text" name="contact_person" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter contact person name">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Phone Number *</label>
                                <input type="tel" name="phone" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter phone number">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Email</label>
                                <input type="email" name="email" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter email address">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Address</label>
                                <textarea name="address" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter address"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Products Specialized</label>
                                <textarea name="products_specialized" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter specialized products"></textarea>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Payment Terms</label>
                                <input type="text" name="payment_terms" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter payment terms">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Notes</label>
                                <textarea name="notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2" placeholder="Enter notes"></textarea>
                            </div>
                        </div>
                        <div class="flex justify-end mt-4">
                            <button type="button" onclick="saveSupplier()" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 font-medium">
                                Save Supplier
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <!-- Suppliers List -->
                <div class="mt-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">All Suppliers</h2>
                        
                        <!-- Search and Filter -->
                        <div class="flex items-center space-x-4">
                            <div class="relative">
                                <input type="text" name="search" placeholder="Search suppliers..." value="<?php echo htmlspecialchars($search); ?>" class="pl-10 pr-4 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <select name="status" class="rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All</option>
                                <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                            <button type="submit" class="ml-2 px-3 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Search</button>
                        </div>
                    </div>

                    <!-- Suppliers Table -->
                    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Supplier Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact Person</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Address</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Terms</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (empty($suppliers)): ?>
                                    <tr>
                                        <td colspan="9" class="px-6 py-4 text-center text-gray-500">No suppliers found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($suppliers as $supplier): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?php echo htmlspecialchars($supplier['name']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($supplier['contact_person']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($supplier['phone']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($supplier['email']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($supplier['address']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($supplier['payment_terms']); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?php echo $supplier['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                    <?php echo $supplier['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                <div class="flex items-center space-x-2">
                                                    <button onclick="editSupplier(<?php echo $supplier['id']; ?>)" class="text-blue-600 hover:text-blue-800 text-sm font-medium">Edit</button>
                                                    <button onclick="deleteSupplier(<?php echo $supplier['id']; ?>)" class="text-red-600 hover:text-red-800 text-sm font-medium">Delete</button>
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
        </div>
    </main>

    <script>
        function saveSupplier() {
            const form = document.getElementById('supplierForm');
            const formData = new FormData(form);
            
            fetch('suppliers_final.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    window.location.reload();
                } else {
                    alert('Failed to save supplier. Please check the form and try again.');
                }
            })
            .catch(error => {
                alert('Error: ' + error.message);
            });
        }
        
        function editSupplier(id) {
            window.location.href = 'suppliers_final.php?action=edit&id=' + id;
        }
        
        function deleteSupplier(id) {
            if (confirm('Are you sure you want to delete this supplier?')) {
                fetch('suppliers_final.php?action=delete&id=' + id, {
                    method: 'POST'
                })
                .then(response => {
                    if (response.ok) {
                        window.location.reload();
                    } else {
                        alert('Failed to delete supplier');
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
            }
        }
    </script>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
