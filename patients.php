<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('manage_patients')) {
    handleError('You do not have permission to manage patients');
}

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'add_patient':
            try {
                $errors = validateRequired([
                    'name' => $_POST['name'] ?? '',
                    'phone' => $_POST['phone'] ?? ''
                ]);
                
                if (empty($errors)) {
                    $patient_id = generateId('PAT');
                    $name = sanitize($_POST['name']);
                    $phone = sanitize($_POST['phone']);
                    $email = sanitize($_POST['email'] ?? '');
                    $address = sanitize($_POST['address'] ?? '');
                    $dob = sanitize($_POST['date_of_birth'] ?? '');
                    $gender = sanitize($_POST['gender'] ?? '');
                    $nhif = sanitize($_POST['nhif_number'] ?? '');
                    $insurance_provider = sanitize($_POST['insurance_provider'] ?? '');
                    $insurance_number = sanitize($_POST['insurance_number'] ?? '');
                    $allergies = sanitize($_POST['allergies'] ?? '');
                    $chronic_conditions = sanitize($_POST['chronic_conditions'] ?? '');
                    $emergency_contact_name = sanitize($_POST['emergency_contact_name'] ?? '');
                    $emergency_contact_phone = sanitize($_POST['emergency_contact_phone'] ?? '');
                    
                    $query = "INSERT INTO patients (id, name, phone, email, address, date_of_birth, gender, 
                            nhif_number, insurance_provider, insurance_number, allergies, chronic_conditions,
                            emergency_contact_name, emergency_contact_phone) 
                            VALUES (:id, :name, :phone, :email, :address, :dob, :gender, :nhif, :ins_provider,
                            :ins_number, :allergies, :chronic, :emergency_name, :emergency_phone)";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':id', $patient_id);
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':address', $address);
                    $stmt->bindParam(':dob', $dob);
                    $stmt->bindParam(':gender', $gender);
                    $stmt->bindParam(':nhif', $nhif);
                    $stmt->bindParam(':ins_provider', $insurance_provider);
                    $stmt->bindParam(':ins_number', $insurance_number);
                    $stmt->bindParam(':allergies', $allergies);
                    $stmt->bindParam(':chronic', $chronic_conditions);
                    $stmt->bindParam(':emergency_name', $emergency_contact_name);
                    $stmt->bindParam(':emergency_phone', $emergency_contact_phone);
                    
                    if ($stmt->execute()) {
                        $user = getCurrentUser();
                        $branch = $_SESSION['branch'] ?? 'HQ';
                        logActivity($user['id'], 'Patient Added', "New patient registered: $name", $branch);
                        echo json_encode(['success' => true, 'message' => 'Patient registered successfully', 'patient_id' => $patient_id]);
                    } else {
                        echo json_encode(['success' => false, 'error' => 'Failed to register patient: ' . implode(', ', $stmt->errorInfo())]);
                    }
                } else {
                    echo json_encode(['success' => false, 'error' => 'Please fill in all required fields: ' . implode(', ', $errors)]);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            }
            exit;
            break;
                
            case 'update_patient':
                try {
                    $patient_id = sanitize($_POST['patient_id'] ?? '');
                    if (empty($patient_id)) {
                        echo json_encode(['success' => false, 'error' => 'Patient ID is required']);
                        exit;
                    }
                    
                    $name = sanitize($_POST['name'] ?? '');
                    $phone = sanitize($_POST['phone'] ?? '');
                    $email = sanitize($_POST['email'] ?? '');
                    $address = sanitize($_POST['address'] ?? '');
                    $dob = sanitize($_POST['date_of_birth'] ?? '');
                    $gender = sanitize($_POST['gender'] ?? '');
                    $nhif = sanitize($_POST['nhif_number'] ?? '');
                    $insurance_provider = sanitize($_POST['insurance_provider'] ?? '');
                    $insurance_number = sanitize($_POST['insurance_number'] ?? '');
                    $allergies = sanitize($_POST['allergies'] ?? '');
                    $chronic_conditions = sanitize($_POST['chronic_conditions'] ?? '');
                    $emergency_contact_name = sanitize($_POST['emergency_contact_name'] ?? '');
                    $emergency_contact_phone = sanitize($_POST['emergency_contact_phone'] ?? '');
                    
                    $query = "UPDATE patients SET name = :name, phone = :phone, email = :email, address = :address,
                            date_of_birth = :dob, gender = :gender, nhif_number = :nhif, insurance_provider = :ins_provider,
                            insurance_number = :ins_number, allergies = :allergies, chronic_conditions = :chronic,
                            emergency_contact_name = :emergency_name, emergency_contact_phone = :emergency_phone
                            WHERE id = :id";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':address', $address);
                    $stmt->bindParam(':dob', $dob);
                    $stmt->bindParam(':gender', $gender);
                    $stmt->bindParam(':nhif', $nhif);
                    $stmt->bindParam(':ins_provider', $insurance_provider);
                    $stmt->bindParam(':ins_number', $insurance_number);
                    $stmt->bindParam(':allergies', $allergies);
                    $stmt->bindParam(':chronic', $chronic_conditions);
                    $stmt->bindParam(':emergency_name', $emergency_contact_name);
                    $stmt->bindParam(':emergency_phone', $emergency_contact_phone);
                    $stmt->bindParam(':id', $patient_id);
                    
                    if ($stmt->execute()) {
                        $user = getCurrentUser();
                        $branch = $_SESSION['branch'] ?? 'HQ';
                        logActivity($user['id'], 'Patient Updated', "Patient information updated: $name", $branch);
                        echo json_encode(['success' => true, 'message' => 'Patient information updated successfully']);
                    } else {
                        echo json_encode(['success' => false, 'error' => 'Failed to update patient information: ' . implode(', ', $stmt->errorInfo())]);
                    }
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
                }
                exit;
                break;
                
            case 'delete_patient':
                try {
                    $patient_id = sanitize($_POST['patient_id'] ?? '');
                    if (empty($patient_id)) {
                        echo json_encode(['success' => false, 'error' => 'Patient ID is required']);
                        exit;
                    }
                    
                    // Check if patient exists
                    $check_query = "SELECT name FROM patients WHERE id = :id";
                    $check_stmt = $db->prepare($check_query);
                    $check_stmt->bindParam(':id', $patient_id);
                    $check_stmt->execute();
                    $patient = $check_stmt->fetch();
                    
                    if (!$patient) {
                        echo json_encode(['success' => false, 'error' => 'Patient not found']);
                        exit;
                    }
                    
                    // Check if patient has any sales records
                    $sales_check = "SELECT COUNT(*) as count FROM sales WHERE patient_id = :patient_id";
                    $sales_stmt = $db->prepare($sales_check);
                    $sales_stmt->bindParam(':patient_id', $patient_id);
                    $sales_stmt->execute();
                    $sales_count = $sales_stmt->fetch()['count'];
                    
                    if ($sales_count > 0) {
                        echo json_encode(['success' => false, 'error' => 'Cannot delete patient with existing sales records']);
                        exit;
                    }
                    
                    // Delete the patient
                    $delete_query = "DELETE FROM patients WHERE id = :id";
                    $delete_stmt = $db->prepare($delete_query);
                    $delete_stmt->bindParam(':id', $patient_id);
                    
                    if ($delete_stmt->execute()) {
                        $user = getCurrentUser();
                        $branch = $_SESSION['branch'] ?? 'HQ';
                        logActivity($user['id'], 'Patient Deleted', "Patient deleted: " . $patient['name'], $branch);
                        echo json_encode(['success' => true, 'message' => 'Patient deleted successfully']);
                    } else {
                        echo json_encode(['success' => false, 'error' => 'Failed to delete patient: ' . implode(', ', $delete_stmt->errorInfo())]);
                    }
                } catch (Exception $e) {
                    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
                }
                exit;
                break;
        }
    }

// Handle GET requests for patient data
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'get_patient':
            $patient_id = sanitize($_GET['patient_id'] ?? '');
            if (empty($patient_id)) {
                handleError('Patient ID is required');
            }
            
            $query = "SELECT * FROM patients WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $patient_id);
            $stmt->execute();
            
            $patient = $stmt->fetch();
            if ($patient) {
                successResponse('Patient found', $patient);
            } else {
                handleError('Patient not found', 404);
            }
            break;
            
        case 'search_patients':
            $search = sanitize($_GET['search'] ?? '');
            $limit = intval($_GET['limit'] ?? 20);
            
            if (!empty($search)) {
                $query = "SELECT * FROM patients 
                         WHERE name LIKE :search OR phone LIKE :search OR id LIKE :search
                         ORDER BY created_at DESC LIMIT :limit";
                $stmt = $db->prepare($query);
                $search_param = "%$search%";
                $params = [
                    ['param' => ':search', 'value' => $search_param, 'type' => PDO::PARAM_STR],
                    ['param' => ':limit', 'value' => $limit, 'type' => PDO::PARAM_INT]
                ];
                foreach ($params as $param) {
                    $stmt->bindValue($param['param'], $param['value'], $param['type']);
                }
            } else {
                $query = "SELECT * FROM patients ORDER BY created_at DESC LIMIT :limit";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            }
            
            $stmt->execute();
            $patients = $stmt->fetchAll();
            
            successResponse('Patients retrieved', $patients);
            break;
    }
}

// Get all patients for display
$search = sanitize($_GET['search'] ?? '');
$patients_query = "SELECT p.* FROM patients p";

if (!empty($search)) {
    $patients_query .= " WHERE p.name LIKE :search_name OR p.phone LIKE :search_phone OR p.id LIKE :search_id";
}

$patients_query .= " ORDER BY p.created_at DESC";

$stmt = $db->prepare($patients_query);
if (!empty($search)) {
    $search_param = "%$search%";
    $stmt->bindValue(':search_name', $search_param, PDO::PARAM_STR);
    $stmt->bindValue(':search_phone', $search_param, PDO::PARAM_STR);
    $stmt->bindValue(':search_id', $search_param, PDO::PARAM_STR);
}
$stmt->execute();
$patients = $stmt->fetchAll();

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients - <?php echo APP_NAME; ?></title>
    <style>
        :root {
            --bg-primary: #ffffff;
            --bg-secondary: #f5f5f4;
            --text-primary: #1a1a1a;
            --text-secondary: #6b7280;
            --border: #e5e7eb;
            --green: #1D9E75;
            --green-dark: #0F6E56;
            --red: #A32D2D;
            --blue: #185FA5;
            --radius-sm: 6px;
            --radius-md: 8px;
            --radius-lg: 12px;
        }
        
        * { 
            box-sizing: border-box; 
            margin: 0; 
            padding: 0; 
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            color: var(--text-primary); 
            font-size: 13px; 
            background: var(--bg-secondary); 
        }
        
        .app { 
            display: flex; 
            min-height: 100vh; 
        }

        /* SIDEBAR - same as dashboard */
        .sidebar { 
            width: 195px; 
            min-width: 195px; 
            background: var(--bg-secondary); 
            border-right: 1px solid var(--border); 
            display: flex; 
            flex-direction: column; 
            position: fixed; 
            top: 0; 
            left: 0; 
            height: 100vh; 
            z-index: 10; 
            overflow-y: auto; 
        }
        
        .s-logo { 
            padding: 14px 16px; 
            border-bottom: 1px solid var(--border); 
        }
        
        .s-logo .brand { 
            font-size: 14px; 
            font-weight: 700; 
            color: var(--green); 
        }
        
        .s-logo .sub { 
            font-size: 10px; 
            color: var(--text-secondary); 
        }
        
        .s-user { 
            display: flex; 
            align-items: center; 
            gap: 7px; 
            padding: 8px 12px; 
            border-bottom: 1px solid var(--border); 
        }
        
        .av { 
            width: 28px; 
            height: 28px; 
            border-radius: 50%; 
            background: var(--green); 
            color: #fff; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 10px; 
            font-weight: 700; 
            flex-shrink: 0; 
        }
        
        .su-name { 
            font-size: 11px; 
            font-weight: 600; 
        }
        
        .su-role { 
            font-size: 10px; 
            color: var(--text-secondary); 
        }
        
        .nav-sep { 
            font-size: 10px; 
            color: var(--text-secondary); 
            padding: 9px 16px 3px; 
            text-transform: uppercase; 
            letter-spacing: .05em; 
            font-weight: 600; 
        }
        
        .nav-item { 
            display: flex; 
            align-items: center; 
            gap: 8px; 
            padding: 7px 16px; 
            font-size: 12px; 
            cursor: pointer; 
            color: var(--text-secondary); 
            border-left: 3px solid transparent; 
            transition: all 0.15s; 
            text-decoration: none;
        }
        
        .nav-item:hover { 
            background: var(--bg-primary); 
            color: var(--text-primary); 
        }
        
        .nav-item.active { 
            background: var(--bg-primary); 
            color: var(--green); 
            font-weight: 600; 
            border-left-color: var(--green); 
        }

        /* MAIN */
        .main { 
            flex: 1; 
            margin-left: 195px; 
            padding: 20px; 
            min-height: 100vh; 
        }
        
        .pg-title { 
            font-size: 18px; 
            font-weight: 700; 
            margin-bottom: 16px; 
        }

        /* FORMS */
        .form-group {
            margin-bottom: 16px;
        }
        
        .form-group label {
            display: block;
            font-size: 11px;
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 6px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px 12px;
            font-size: 12px;
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: border-color 0.15s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--green);
            box-shadow: 0 0 0 2px rgba(29,158,117,0.12);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        /* BUTTONS */
        .btn {
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            font-size: 12px;
            cursor: pointer;
            font-weight: 600;
            border: 1px solid var(--border);
            background: var(--bg-primary);
            color: var(--text-primary);
            transition: all 0.15s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn:hover {
            background: var(--bg-secondary);
        }
        
        .btn-primary {
            background: var(--green);
            color: #fff;
            border-color: var(--green);
        }
        
        .btn-primary:hover {
            background: var(--green-dark);
        }
        
        .btn-sm {
            padding: 4px 8px;
            font-size: 11px;
        }

        /* SEARCH BAR */
        .search-bar {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
        }
        
        .search-bar input {
            flex: 1;
        }

        /* PATIENT CARDS */
        .patient-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 16px;
        }
        
        .patient-card {
            background: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 16px;
            cursor: pointer;
            transition: all 0.15s;
        }
        
        .patient-card:hover {
            border-color: var(--green);
            box-shadow: 0 2px 8px rgba(29,158,117,0.1);
        }
        
        .patient-name {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
        }
        
        .patient-id {
            font-size: 11px;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }
        
        .patient-info {
            font-size: 12px;
            color: var(--text-secondary);
            margin-bottom: 4px;
        }
        
        .patient-stats {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--border);
            font-size: 11px;
            color: var(--text-secondary);
        }
        
        .patient-actions {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px solid var(--border);
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .patient-actions .btn {
            flex: 1;
            min-width: 80px;
            font-size: 11px;
            padding: 6px 8px;
            text-align: center;
        }
        
        .patient-actions .btn-danger {
            background: var(--red);
            color: white;
        }
        
        .patient-actions .btn-danger:hover {
            background: #8A2323;
        }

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
            border-radius: var(--radius-lg);
            padding: 24px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-title {
            font-size: 16px;
            font-weight: 700;
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: var(--text-secondary);
        }
        
        .modal-footer {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--border);
        }

        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-secondary);
            font-size: 12px;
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
                <a href="purchases.php" class="nav-item">↓ Purchases</a>
                <a href="expenses.php" class="nav-item">$ Expenses</a>
                
                <div class="nav-sep">Clinical</div>
                <a href="patients.php" class="nav-item active">♥ Patients</a>
                <a href="prescriptions.php" class="nav-item">Rx Prescriptions</a>
                
                <div class="nav-sep">Management</div>
                <a href="inventory.php" class="nav-item">▦ Inventory</a>
                <a href="expiry.php" class="nav-item">⚠ Expiry Alerts</a>
                <a href="suppliers.php" class="nav-item">◎ Suppliers</a>
                <a href="reports.php" class="nav-item">◫ Reports</a>
                <a href="history.php" class="nav-item">≡ History</a>
                <a href="branches.php" class="nav-item">⊞ Branches</a>
                
                <?php if ($user['can_admin']): ?>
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
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <div class="pg-title">Patient Records</div>
                <button class="btn btn-primary" onclick="openAddPatientModal()">+ New Patient</button>
            </div>
            
            <div class="search-bar">
                <input type="text" id="search-input" placeholder="Search by name, phone, or patient ID..." value="<?php echo htmlspecialchars($search); ?>">
                <button class="btn" onclick="searchPatients()">Search</button>
            </div>
            
            <div class="patient-grid">
                <?php if (!empty($patients)): ?>
                    <?php foreach ($patients as $patient): ?>
                        <div class="patient-card" onclick="viewPatient('<?php echo $patient['id']; ?>')">
                            <div class="patient-name"><?php echo htmlspecialchars($patient['name']); ?></div>
                            <div class="patient-id">ID: <?php echo htmlspecialchars($patient['id']); ?></div>
                            <div class="patient-info">📱 <?php echo htmlspecialchars($patient['phone'] ?: 'Not provided'); ?></div>
                            <?php if ($patient['email']): ?>
                                <div class="patient-info">✉️ <?php echo htmlspecialchars($patient['email']); ?></div>
                            <?php endif; ?>
                            <?php if ($patient['date_of_birth']): ?>
                                <div class="patient-info">🎂 DOB: <?php echo formatDate($patient['date_of_birth']); ?></div>
                            <?php endif; ?>
                            
                            <div class="patient-stats">
                                <div>Total Purchases: <?php echo $patient['total_purchases'] ?? 0; ?></div>
                                <div>Total Spent: <?php echo formatCurrency($patient['total_spent'] ?? 0); ?></div>
                                <?php if ($patient['last_purchase'] ?? null): ?>
                                    <div>Last Visit: <?php echo formatDate($patient['last_purchase'], 'd M Y'); ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="patient-actions">
                                <button class="btn btn-sm" onclick="event.stopPropagation(); viewPatient('<?php echo $patient['id']; ?>')">👁 View</button>
                                <button class="btn btn-sm btn-primary" onclick="event.stopPropagation(); editPatient('<?php echo $patient['id']; ?>')">✏ Edit</button>
                                <button class="btn btn-sm btn-danger" onclick="event.stopPropagation(); deletePatient('<?php echo $patient['id']; ?>', '<?php echo htmlspecialchars($patient['name']); ?>')">🗑 Delete</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state" style="grid-column: 1 / -1;">
                        <div style="font-size: 24px; margin-bottom: 8px;">👥</div>
                        <div>No patients found</div>
                        <div style="margin-top: 8px;">Click "+ New Patient" to register your first patient</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add/Edit Patient Modal -->
    <div id="patientModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title" id="modalTitle">Add New Patient</div>
                <button class="modal-close" onclick="closePatientModal()">&times;</button>
            </div>
            
            <form id="patientForm">
                <input type="hidden" id="patientId" name="patient_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email">
                    </div>
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth</label>
                        <input type="date" id="date_of_birth" name="date_of_birth">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="nhif_number">NHIF Number</label>
                        <input type="text" id="nhif_number" name="nhif_number">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" rows="2"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="insurance_provider">Insurance Provider</label>
                        <input type="text" id="insurance_provider" name="insurance_provider">
                    </div>
                    <div class="form-group">
                        <label for="insurance_number">Insurance Number</label>
                        <input type="text" id="insurance_number" name="insurance_number">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="allergies">Allergies</label>
                    <textarea id="allergies" name="allergies" rows="2" placeholder="List any known allergies..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="chronic_conditions">Chronic Conditions</label>
                    <textarea id="chronic_conditions" name="chronic_conditions" rows="2" placeholder="List any chronic conditions..."></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="emergency_contact_name">Emergency Contact Name</label>
                        <input type="text" id="emergency_contact_name" name="emergency_contact_name">
                    </div>
                    <div class="form-group">
                        <label for="emergency_contact_phone">Emergency Contact Phone</label>
                        <input type="tel" id="emergency_contact_phone" name="emergency_contact_phone">
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn" onclick="closePatientModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Patient</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal functions
        function openAddPatientModal() {
            document.getElementById('modalTitle').textContent = 'Add New Patient';
            document.getElementById('patientForm').reset();
            document.getElementById('patientId').value = '';
            document.getElementById('patientForm').setAttribute('action', 'patients.php');
            document.getElementById('patientModal').classList.add('open');
        }
        
        function closePatientModal() {
            document.getElementById('patientModal').classList.remove('open');
        }
        
        function viewPatient(patientId) {
            // Fetch patient data and open modal for editing
            fetch(`patients.php?action=get_patient&patient_id=${patientId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const patient = data.data;
                        document.getElementById('modalTitle').textContent = 'Edit Patient';
                        document.getElementById('patientId').value = patient.id;
                        document.getElementById('name').value = patient.name;
                        document.getElementById('phone').value = patient.phone;
                        document.getElementById('email').value = patient.email || '';
                        document.getElementById('address').value = patient.address || '';
                        document.getElementById('date_of_birth').value = patient.date_of_birth || '';
                        document.getElementById('gender').value = patient.gender || '';
                        document.getElementById('nhif_number').value = patient.nhif_number || '';
                        document.getElementById('insurance_provider').value = patient.insurance_provider || '';
                        document.getElementById('insurance_number').value = patient.insurance_number || '';
                        document.getElementById('allergies').value = patient.allergies || '';
                        document.getElementById('chronic_conditions').value = patient.chronic_conditions || '';
                        document.getElementById('emergency_contact_name').value = patient.emergency_contact_name || '';
                        document.getElementById('emergency_contact_phone').value = patient.emergency_contact_phone || '';
                        
                        document.getElementById('patientModal').classList.add('open');
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to fetch patient data');
                });
        }
        
        // Form submission
        document.getElementById('patientForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const patientId = document.getElementById('patientId').value;
            const action = patientId ? 'update_patient' : 'add_patient';
            
            formData.append('action', action);
            
            fetch('patients.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closePatientModal();
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to save patient');
            });
        });
        
        // Search functionality
        function searchPatients() {
            const searchTerm = document.getElementById('search-input').value;
            window.location.href = `patients.php?search=${encodeURIComponent(searchTerm)}`;
        }
        
        // Search on Enter key
        document.getElementById('search-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchPatients();
            }
        });
        
        // Logout
        function logout() {
            if (confirm('Are you sure you want to sign out?')) {
                window.location.href = 'logout.php';
            }
        }
        
        // Close modal on outside click
        document.getElementById('patientModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closePatientModal();
            }
        });
        
        // View patient function
        function viewPatient(patientId) {
            fetch(`patients.php?action=get_patient&patient_id=${patientId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const patient = data.data;
                        let details = `
                            Patient Details:
                            
                            ID: ${patient.id}
                            Name: ${patient.name}
                            Phone: ${patient.phone || 'Not provided'}
                            Email: ${patient.email || 'Not provided'}
                            Address: ${patient.address || 'Not provided'}
                            Date of Birth: ${patient.date_of_birth || 'Not provided'}
                            Gender: ${patient.gender || 'Not provided'}
                            NHIF Number: ${patient.nhif_number || 'Not provided'}
                            Insurance Provider: ${patient.insurance_provider || 'Not provided'}
                            Insurance Number: ${patient.insurance_number || 'Not provided'}
                            Allergies: ${patient.allergies || 'None'}
                            Chronic Conditions: ${patient.chronic_conditions || 'None'}
                            Emergency Contact: ${patient.emergency_contact_name || 'Not provided'} (${patient.emergency_contact_phone || 'Not provided'})
                            Registered: ${patient.created_at}
                        `;
                        alert(details);
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to fetch patient data');
                });
        }
        
        // Edit patient function
        function editPatient(patientId) {
            fetch(`patients.php?action=get_patient&patient_id=${patientId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const patient = data.data;
                        
                        // Fill form with patient data
                        document.getElementById('modalTitle').textContent = 'Edit Patient';
                        document.getElementById('patientId').value = patient.id;
                        document.getElementById('name').value = patient.name || '';
                        document.getElementById('phone').value = patient.phone || '';
                        document.getElementById('email').value = patient.email || '';
                        document.getElementById('address').value = patient.address || '';
                        document.getElementById('date_of_birth').value = patient.date_of_birth || '';
                        document.getElementById('gender').value = patient.gender || '';
                        document.getElementById('nhif_number').value = patient.nhif_number || '';
                        document.getElementById('insurance_provider').value = patient.insurance_provider || '';
                        document.getElementById('insurance_number').value = patient.insurance_number || '';
                        document.getElementById('allergies').value = patient.allergies || '';
                        document.getElementById('chronic_conditions').value = patient.chronic_conditions || '';
                        document.getElementById('emergency_contact_name').value = patient.emergency_contact_name || '';
                        document.getElementById('emergency_contact_phone').value = patient.emergency_contact_phone || '';
                        
                        document.getElementById('patientModal').classList.add('open');
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to fetch patient data');
                });
        }
        
        // Delete patient function
        function deletePatient(patientId, patientName) {
            if (confirm(`Are you sure you want to delete patient "${patientName}"?\n\nThis action cannot be undone.`)) {
                const formData = new FormData();
                formData.append('action', 'delete_patient');
                formData.append('patient_id', patientId);
                
                fetch('patients.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Failed to delete patient');
                });
            }
        }
    </script>
</body>
</html>
