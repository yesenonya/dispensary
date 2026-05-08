<?php
require_once 'config.php';

// Check if user is logged in
requireLogin();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    // Initialize database connection
    $database = new Database();
    $db = $database->getConnection();
    
    switch ($_POST['action']) {
        case 'add_prescription':
            try {
                $errors = validateRequired([
                    'patient_id' => $_POST['patient_id'] ?? '',
                    'doctor_name' => $_POST['doctor_name'] ?? '',
                    'medicines' => $_POST['medicines'] ?? ''
                ]);
                
                if (empty($errors)) {
                    $prescription_id = generateId('RX');
                    $patient_id = sanitize($_POST['patient_id']);
                    $doctor_name = sanitize($_POST['doctor_name']);
                    $diagnosis = sanitize($_POST['diagnosis'] ?? '');
                    $medicines = sanitize($_POST['medicines']);
                    $instructions = sanitize($_POST['instructions'] ?? '');
                    $notes = sanitize($_POST['notes'] ?? '');
                    
                    // Temporarily remove medicines, diagnosis and instructions until database columns are added
                    $query = "INSERT INTO prescriptions (id, patient_id, doctor_name, status, prescription_date) 
                            VALUES (:id, :patient_id, :doctor_name, 'Pending', CURRENT_DATE)";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':id', $prescription_id);
                    $stmt->bindParam(':patient_id', $patient_id);
                    $stmt->bindParam(':doctor_name', $doctor_name);
                    // Temporarily disabled until database columns are added
                    // $stmt->bindParam(':diagnosis', $diagnosis);
                    // $stmt->bindParam(':medicines', $medicines);
                    // $stmt->bindParam(':instructions', $instructions);
                    // $stmt->bindParam(':notes', $notes);
                    
                    if ($stmt->execute()) {
                        $user = getCurrentUser();
                        $branch = $_SESSION['branch'] ?? 'HQ';
                        logActivity($user['id'], 'Prescription Created', "New prescription: $prescription_id", $branch);
                        echo json_encode(['success' => true, 'message' => 'Prescription created successfully', 'prescription_id' => $prescription_id]);
                    } else {
                        echo json_encode(['success' => false, 'error' => 'Failed to create prescription: ' . implode(', ', $stmt->errorInfo())]);
                    }
                } else {
                    echo json_encode(['success' => false, 'error' => 'Please fill in all required fields: ' . implode(', ', $errors)]);
                }
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
            }
            exit;
    }
}

// Initialize database connection for page load
$database = new Database();
$db = $database->getConnection();

// Get prescriptions
$prescriptions_query = "SELECT p.*, pat.name as patient_name FROM prescriptions p 
                       LEFT JOIN patients pat ON p.patient_id = pat.id 
                       ORDER BY p.prescription_date DESC LIMIT 10";
$prescriptions_stmt = $db->prepare($prescriptions_query);
$prescriptions_stmt->execute();
$prescriptions = $prescriptions_stmt->fetchAll();

// Get counts
$pending_query = "SELECT COUNT(*) as count FROM prescriptions WHERE status = 'Pending'";
$pending_stmt = $db->prepare($pending_query);
$pending_stmt->execute();
$pending_count = $pending_stmt->fetch()['count'];

$user = getCurrentUser();
$branch = $_SESSION['branch'] ?? 'HQ';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescriptions - <?php echo APP_NAME; ?></title>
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
            --purple: #534AB7;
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

        /* HEADER */
        .header-controls { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }

        /* METRICS */
        .metric-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 20px; }
        .mc { background: var(--bg-primary); border-radius: var(--radius-md); padding: 16px; border: 1px solid var(--border); }
        .mc-label { font-size: 10px; color: var(--text-secondary); margin-bottom: 6px; font-weight: 500; text-transform: uppercase; letter-spacing: .04em; }
        .mc-val { font-size: 20px; font-weight: 700; }
        .purple { color: var(--purple); }
        .green { color: var(--green); }

        /* BUTTONS */
        .btn { padding: 8px 16px; border-radius: var(--radius-sm); font-size: 12px; cursor: pointer; font-weight: 600; border: 1px solid var(--border); background: var(--bg-primary); color: var(--text-primary); transition: all 0.15s; text-decoration: none; display: inline-block; }
        .btn:hover { background: var(--bg-secondary); }
        .btn-primary { background: var(--green); color: #fff; border-color: var(--green); }
        .btn-primary:hover { background: var(--green-dark); }

        /* CARD */
        .card { background: var(--bg-primary); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 20px; margin-bottom: 20px; }
        .card-title { font-size: 12px; font-weight: 700; color: var(--text-secondary); margin-bottom: 16px; text-transform: uppercase; letter-spacing: .05em; }

        /* TABLE */
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th { text-align: left; padding: 8px; font-size: 10px; font-weight: 700; color: var(--text-secondary); border-bottom: 1px solid var(--border); text-transform: uppercase; letter-spacing: 0.04em; }
        td { padding: 8px; border-bottom: 1px solid var(--border); }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f9f9f8; }

        /* BADGES */
        .badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 10px; font-weight: 600; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-dispensed { background: #dcfce7; color: #166534; }
        .badge-cancelled { background: #fee2e2; color: #991b1b; }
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
                <a href="patients.php" class="nav-item">♥ Patients</a>
                <a href="prescriptions.php" class="nav-item active">Rx Prescriptions</a>
                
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
            <div class="header-controls">
                <div class="pg-title">Prescription & Dispensing Log</div>
                <button class="btn btn-primary">+ New Prescription</button>
            </div>
            
            <div class="metric-grid">
                <div class="mc">
                    <div class="mc-label">Pending Prescriptions</div>
                    <div class="mc-val purple"><?php echo $pending_count; ?></div>
                </div>
                <div class="mc">
                    <div class="mc-label">Total Prescriptions</div>
                    <div class="mc-val green"><?php echo count($prescriptions); ?></div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-title">Recent Prescriptions</div>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 85px;">Rx #</th>
                            <th style="width: 120px;">Patient</th>
                            <th style="width: 100px;">Doctor</th>
                            <th>Medicines</th>
                            <th style="width: 75px;">Date</th>
                            <th style="width: 80px;">Status</th>
                            <th style="width: 70px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($prescriptions)): ?>
                            <?php foreach ($prescriptions as $prescription): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($prescription['id']); ?></td>
                                    <td><?php echo htmlspecialchars($prescription['patient_name'] ?? 'Unknown'); ?></td>
                                    <td><?php echo htmlspecialchars($prescription['doctor_name'] ?? 'Not specified'); ?></td>
                                    <td><?php echo htmlspecialchars($prescription['medicines'] ?? 'See details'); ?></td>
                                    <td><?php echo formatDate($prescription['prescription_date']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo strtolower($prescription['status']); ?>">
                                            <?php echo htmlspecialchars($prescription['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm" onclick="viewPrescription('<?php echo $prescription['id']; ?>')">View</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: var(--text-secondary); padding: 20px;">
                                    No prescriptions recorded yet
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Prescription Modal -->
    <div id="prescriptionModal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3>New Prescription</h3>
                <span class="close" onclick="closePrescriptionModal()">&times;</span>
            </div>
            <form id="prescriptionForm">
                <div class="form-grid">
                    <div>
                        <label>Patient *</label>
                        <select id="patient_id" name="patient_id" required>
                            <option value="">Select Patient</option>
                            <?php
                            $patients_query = "SELECT id, name FROM patients ORDER BY name";
                            $patients_stmt = $db->prepare($patients_query);
                            $patients_stmt->execute();
                            while ($patient = $patients_stmt->fetch()) {
                                echo "<option value='" . htmlspecialchars($patient['id']) . "'>" . htmlspecialchars($patient['name']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div>
                        <label>Doctor Name *</label>
                        <input type="text" id="doctor_name" name="doctor_name" required>
                    </div>
                    <div>
                        <label>Diagnosis</label>
                        <input type="text" id="diagnosis" name="diagnosis">
                    </div>
                    <div>
                        <label>Medicines *</label>
                        <textarea id="medicines" name="medicines" rows="3" required placeholder="List medicines and dosages..."></textarea>
                    </div>
                    <div>
                        <label>Instructions</label>
                        <textarea id="instructions" name="instructions" rows="2" placeholder="Dosage instructions..."></textarea>
                    </div>
                    <div>
                        <label>Notes</label>
                        <textarea id="notes" name="notes" rows="2" placeholder="Additional notes..."></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn" onclick="closePrescriptionModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Prescription</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        
        .modal-content {
            background: white;
            border-radius: var(--radius-lg);
            padding: 0;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid var(--border);
        }
        
        .modal-header h3 {
            margin: 0;
            color: var(--text-primary);
        }
        
        .close {
            font-size: 24px;
            cursor: pointer;
            color: var(--text-secondary);
        }
        
        .close:hover {
            color: var(--text-primary);
        }
        
        .form-grid {
            display: grid;
            gap: 15px;
            padding: 20px;
        }
        
        .form-grid > div {
            display: flex;
            flex-direction: column;
        }
        
        .form-grid label {
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--text-primary);
        }
        
        .form-grid input,
        .form-grid select,
        .form-grid textarea {
            padding: 10px;
            border: 1px solid var(--border);
            border-radius: var(--radius-sm);
            font-size: 14px;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            padding: 20px;
            border-top: 1px solid var(--border);
        }
    </style>

    <script>
        // New prescription button
        document.querySelector('.btn-primary').addEventListener('click', function() {
            document.getElementById('prescriptionModal').style.display = 'flex';
        });
        
        // Close modal
        function closePrescriptionModal() {
            document.getElementById('prescriptionModal').style.display = 'none';
            document.getElementById('prescriptionForm').reset();
        }
        
        // Handle prescription form submission
        document.getElementById('prescriptionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'add_prescription');
            
            fetch('prescriptions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    closePrescriptionModal();
                    location.reload();
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to create prescription');
            });
        });
        
        // View prescription
        function viewPrescription(prescriptionId) {
            alert('View prescription: ' + prescriptionId + '\n(Detailed view feature coming soon)');
        }
        
        // Logout
        function logout() {
            if (confirm('Are you sure you want to sign out?')) {
                window.location.href = 'logout.php';
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('prescriptionModal');
            if (event.target == modal) {
                closePrescriptionModal();
            }
        }
    </script>
</body>
</html>
