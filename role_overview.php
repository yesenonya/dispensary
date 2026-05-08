<?php
/**
 * Role Overview System
 * 
 * Shows what each role can access in the dispensary system.
 */

require_once 'config.php';
require_once 'role_permissions.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Role Permissions - Dispensary Management</title>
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
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: var(--bg-primary);
            padding: 30px;
            border-radius: var(--radius-lg);
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .title {
            font-size: 28px;
            font-weight: 700;
            color: var(--green);
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: var(--text-secondary);
            font-size: 16px;
        }
        
        .roles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .role-card {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 5px solid;
        }
        
        .role-card.admin { border-left-color: var(--green); }
        .role-card.pharmacist { border-left-color: var(--blue); }
        .role-card.reception { border-left-color: var(--amber); }
        .role-card.mr { border-left-color: var(--purple); }
        
        .role-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .role-icon {
            font-size: 32px;
            margin-right: 12px;
        }
        
        .role-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 2px;
        }
        
        .role-username {
            color: var(--text-secondary);
            font-size: 12px;
            font-family: monospace;
            background: var(--bg-secondary);
            padding: 2px 6px;
            border-radius: 4px;
        }
        
        .role-description {
            color: var(--text-secondary);
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        .permissions-section {
            margin-bottom: 15px;
        }
        
        .section-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--text-secondary);
            margin-bottom: 8px;
        }
        
        .permission-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        
        .permission-tag {
            background: var(--bg-secondary);
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            border: 1px solid var(--border);
        }
        
        .permission-tag.yes {
            background: #d4edda;
            color: #155724;
            border-color: #c3e6cb;
        }
        
        .permission-tag.no {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }
        
        .admin .permission-tag.yes { background: #d4edda; border-color: #c3e6cb; }
        .pharmacist .permission-tag.yes { background: #e3f2fd; border-color: #bbdefb; color: #1565c0; }
        .reception .permission-tag.yes { background: #fff3e0; border-color: #ffe0b2; color: #e65100; }
        .mr .permission-tag.yes { background: #f3e5f5; border-color: #e1bee7; color: #6a1b9a; }
        
        .comparison-table {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        .comparison-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--text-primary);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }
        
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        th {
            background: var(--bg-secondary);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            font-size: 11px;
        }
        
        .check-yes { color: var(--green); font-weight: 700; }
        .check-no { color: var(--red); }
        .check-partial { color: var(--amber); }
        
        .footer {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .btn {
            background: var(--green);
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            display: inline-block;
            margin: 5px;
            transition: background 0.15s;
        }
        
        .btn:hover {
            background: var(--green-dark);
        }
        
        .btn-secondary {
            background: var(--text-secondary);
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <div class='title'>🏥 Dispensary Role Permissions</div>
            <div class='subtitle'>Clear role distribution without interference between user access levels</div>
        </div>
        
        <div class='roles-grid'>
            <!-- Admin Role -->
            <div class='role-card admin'>
                <div class='role-header'>
                    <div class='role-icon'>👨‍💼</div>
                    <div>
                        <div class='role-title'>Administrator</div>
                        <div class='role-username'>admin</div>
                    </div>
                </div>
                <div class='role-description'>
                    Full system access including user management, settings, and all operations
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Operations</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Dashboard</span>
                        <span class='permission-tag yes'>✓ Sales</span>
                        <span class='permission-tag yes'>✓ Purchases</span>
                        <span class='permission-tag yes'>✓ Expenses</span>
                    </div>
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Clinical</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Patients</span>
                        <span class='permission-tag yes'>✓ Prescriptions</span>
                    </div>
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Management</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Inventory</span>
                        <span class='permission-tag yes'>✓ Suppliers</span>
                        <span class='permission-tag yes'>✓ Reports</span>
                        <span class='permission-tag yes'>✓ History</span>
                        <span class='permission-tag yes'>✓ Branches</span>
                        <span class='permission-tag yes'>✓ Staff</span>
                    </div>
                </div>
            </div>
            
            <!-- Pharmacist Role -->
            <div class='role-card pharmacist'>
                <div class='role-header'>
                    <div class='role-icon'>👨‍⚕️</div>
                    <div>
                        <div class='role-title'>Pharmacist</div>
                        <div class='role-username'>pharmacist</div>
                    </div>
                </div>
                <div class='role-description'>
                    Can manage prescriptions, inventory, sales, and view clinical data
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Operations</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Dashboard</span>
                        <span class='permission-tag yes'>✓ Sales</span>
                        <span class='permission-tag no'>✗ Purchases</span>
                        <span class='permission-tag no'>✗ Expenses</span>
                    </div>
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Clinical</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Patients</span>
                        <span class='permission-tag yes'>✓ Prescriptions</span>
                    </div>
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Management</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Inventory</span>
                        <span class='permission-tag yes'>✓ Suppliers</span>
                        <span class='permission-tag yes'>✓ Reports</span>
                        <span class='permission-tag yes'>✓ History</span>
                        <span class='permission-tag no'>✗ Branches</span>
                        <span class='permission-tag no'>✗ Staff</span>
                    </div>
                </div>
            </div>
            
            <!-- Reception Role -->
            <div class='role-card reception'>
                <div class='role-header'>
                    <div class='role-icon'>👩‍💼</div>
                    <div>
                        <div class='role-title'>Reception</div>
                        <div class='role-username'>reception</div>
                    </div>
                </div>
                <div class='role-description'>
                    Can handle patient registration, sales, and basic operations
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Operations</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Dashboard</span>
                        <span class='permission-tag yes'>✓ Sales</span>
                        <span class='permission-tag no'>✗ Purchases</span>
                        <span class='permission-tag no'>✗ Expenses</span>
                    </div>
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Clinical</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Patients</span>
                        <span class='permission-tag no'>✗ Prescriptions</span>
                    </div>
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Management</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Inventory</span>
                        <span class='permission-tag no'>✗ Suppliers</span>
                        <span class='permission-tag yes'>✓ Reports</span>
                        <span class='permission-tag yes'>✓ History</span>
                        <span class='permission-tag no'>✗ Branches</span>
                        <span class='permission-tag no'>✗ Staff</span>
                    </div>
                </div>
            </div>
            
            <!-- Medical Representative Role -->
            <div class='role-card mr'>
                <div class='role-header'>
                    <div class='role-icon'>🏥</div>
                    <div>
                        <div class='role-title'>Medical Representative</div>
                        <div class='role-username'>mr</div>
                    </div>
                </div>
                <div class='role-description'>
                    Can manage sales, view purchases, and handle customer relations
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Operations</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Dashboard</span>
                        <span class='permission-tag yes'>✓ Sales</span>
                        <span class='permission-tag yes'>✓ Purchases</span>
                        <span class='permission-tag no'>✗ Expenses</span>
                    </div>
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Clinical</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Patients</span>
                        <span class='permission-tag no'>✗ Prescriptions</span>
                    </div>
                </div>
                
                <div class='permissions-section'>
                    <div class='section-title'>Management</div>
                    <div class='permission-list'>
                        <span class='permission-tag yes'>✓ Inventory</span>
                        <span class='permission-tag yes'>✓ Suppliers</span>
                        <span class='permission-tag yes'>✓ Reports</span>
                        <span class='permission-tag yes'>✓ History</span>
                        <span class='permission-tag no'>✗ Branches</span>
                        <span class='permission-tag no'>✗ Staff</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class='comparison-table'>
            <div class='comparison-title'>📊 Role Comparison Matrix</div>
            <table>
                <thead>
                    <tr>
                        <th>Feature</th>
                        <th>👨‍💼 Admin</th>
                        <th>👨‍⚕️ Pharmacist</th>
                        <th>👩‍💼 Reception</th>
                        <th>🏥 Med Rep</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Dashboard</strong></td>
                        <td class='check-yes'>✓ Full</td>
                        <td class='check-yes'>✓ Full</td>
                        <td class='check-yes'>✓ Full</td>
                        <td class='check-yes'>✓ Full</td>
                    </tr>
                    <tr>
                        <td><strong>Sales (POS)</strong></td>
                        <td class='check-yes'>✓ Create/Edit/Delete</td>
                        <td class='check-yes'>✓ Create Only</td>
                        <td class='check-yes'>✓ Create Only</td>
                        <td class='check-yes'>✓ Create Only</td>
                    </tr>
                    <tr>
                        <td><strong>Purchases</strong></td>
                        <td class='check-yes'>✓ Full Control</td>
                        <td class='check-no'>✗ View Only</td>
                        <td class='check-no'>✗ No Access</td>
                        <td class='check-yes'>✓ View Only</td>
                    </tr>
                    <tr>
                        <td><strong>Expenses</strong></td>
                        <td class='check-yes'>✓ Full Control</td>
                        <td class='check-no'>✗ View Only</td>
                        <td class='check-no'>✗ No Access</td>
                        <td class='check-no'>✗ No Access</td>
                    </tr>
                    <tr>
                        <td><strong>Patients</strong></td>
                        <td class='check-yes'>✓ Full Control</td>
                        <td class='check-yes'>✓ Create/Edit</td>
                        <td class='check-yes'>✓ Create/Edit</td>
                        <td class='check-yes'>✓ Create/Edit</td>
                    </tr>
                    <tr>
                        <td><strong>Prescriptions</strong></td>
                        <td class='check-yes'>✓ Full Control</td>
                        <td class='check-yes'>✓ Create/Edit</td>
                        <td class='check-no'>✗ View Only</td>
                        <td class='check-no'>✗ View Only</td>
                    </tr>
                    <tr>
                        <td><strong>Inventory</strong></td>
                        <td class='check-yes'>✓ Full Control</td>
                        <td class='check-yes'>✓ Manage Stock</td>
                        <td class='check-no'>✗ View Only</td>
                        <td class='check-no'>✗ View Only</td>
                    </tr>
                    <tr>
                        <td><strong>Suppliers</strong></td>
                        <td class='check-yes'>✓ Full Control</td>
                        <td class='check-no'>✗ View Only</td>
                        <td class='check-no'>✗ No Access</td>
                        <td class='check-yes'>✓ View Only</td>
                    </tr>
                    <tr>
                        <td><strong>Reports</strong></td>
                        <td class='check-yes'>✓ Full Control</td>
                        <td class='check-yes'>✓ View Only</td>
                        <td class='check-yes'>✓ View Only</td>
                        <td class='check-yes'>✓ View Only</td>
                    </tr>
                    <tr>
                        <td><strong>Branch Management</strong></td>
                        <td class='check-yes'>✓ Full Control</td>
                        <td class='check-no'>✗ No Access</td>
                        <td class='check-no'>✗ No Access</td>
                        <td class='check-no'>✗ No Access</td>
                    </tr>
                    <tr>
                        <td><strong>Staff Management</strong></td>
                        <td class='check-yes'>✓ Full Control</td>
                        <td class='check-no'>✗ No Access</td>
                        <td class='check-no'>✗ No Access</td>
                        <td class='check-no'>✗ No Access</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class='footer'>
            <div style='margin-bottom: 15px;'>
                <strong>🔑 Login Credentials (All PIN = 1234):</strong><br>
                👨‍💼 Admin: <code>admin</code> | 
                👨‍⚕️ Pharmacist: <code>pharmacist</code> | 
                👩‍💼 Reception: <code>reception</code> | 
                🏥 Med Rep: <code>mr</code>
            </div>
            
            <a href='login.php' class='btn'>🔐 Go to Login</a>
            <a href='index.php' class='btn btn-secondary'>🏠 Dashboard</a>
            <a href='fix_login_credentials.php' class='btn btn-secondary'>🔧 Fix Credentials</a>
        </div>
    </div>
</body>
</html>";
?>
