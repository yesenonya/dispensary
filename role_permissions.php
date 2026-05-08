<?php
/**
 * Role Permissions System
 * 
 * Additional role-based functions for the dispensary system.
 * Main hasPermission() function is now in config.php
 */

// Get role-specific menu items
function getRoleMenuItems() {
    $user = getCurrentUser();
    if (!$user) return [];
    
    $role = $user['role'];
    
    $menu_items = [
        'Admin' => [
            'operations' => [
                ['url' => 'index.php', 'label' => '◈ Dashboard', 'permission' => 'view_dashboard'],
                ['url' => 'sales.php', 'label' => '↑ Sales (POS)', 'permission' => 'view_sales'],
                ['url' => 'purchases.php', 'label' => '↓ Purchases', 'permission' => 'view_purchases'],
                ['url' => 'expenses.php', 'label' => '$ Expenses', 'permission' => 'view_expenses']
            ],
            'clinical' => [
                ['url' => 'patients.php', 'label' => '♥ Patients', 'permission' => 'view_patients'],
                ['url' => 'prescriptions.php', 'label' => 'Rx Prescriptions', 'permission' => 'view_prescriptions']
            ],
            'management' => [
                ['url' => 'inventory.php', 'label' => '▦ Inventory', 'permission' => 'view_inventory'],
                ['url' => 'expiry.php', 'label' => '⚠ Expiry Alerts', 'permission' => 'view_inventory'],
                ['url' => 'suppliers.php', 'label' => '◎ Suppliers', 'permission' => 'view_suppliers'],
                ['url' => 'reports.php', 'label' => '◫ Reports', 'permission' => 'view_reports'],
                ['url' => 'history.php', 'label' => '≡ History', 'permission' => 'view_history'],
                ['url' => 'branches.php', 'label' => '⊞ Branches', 'permission' => 'manage_branches']
            ],
            'admin' => [
                ['url' => 'staff.php', 'label' => '♟ Staff Accounts', 'permission' => 'manage_staff']
            ]
        ],
        
        'Pharmacist' => [
            'operations' => [
                ['url' => 'index.php', 'label' => '◈ Dashboard', 'permission' => 'view_dashboard'],
                ['url' => 'sales.php', 'label' => '↑ Sales (POS)', 'permission' => 'view_sales']
            ],
            'clinical' => [
                ['url' => 'patients.php', 'label' => '♥ Patients', 'permission' => 'view_patients'],
                ['url' => 'prescriptions.php', 'label' => 'Rx Prescriptions', 'permission' => 'view_prescriptions']
            ],
            'management' => [
                ['url' => 'inventory.php', 'label' => '▦ Inventory', 'permission' => 'view_inventory'],
                ['url' => 'expiry.php', 'label' => '⚠ Expiry Alerts', 'permission' => 'view_inventory'],
                ['url' => 'suppliers.php', 'label' => '◎ Suppliers', 'permission' => 'view_suppliers'],
                ['url' => 'reports.php', 'label' => '◫ Reports', 'permission' => 'view_reports'],
                ['url' => 'history.php', 'label' => '≡ History', 'permission' => 'view_history']
            ]
        ],
        
        'Reception' => [
            'operations' => [
                ['url' => 'index.php', 'label' => '◈ Dashboard', 'permission' => 'view_dashboard'],
                ['url' => 'sales.php', 'label' => '↑ Sales (POS)', 'permission' => 'view_sales']
            ],
            'clinical' => [
                ['url' => 'patients.php', 'label' => '♥ Patients', 'permission' => 'view_patients'],
                ['url' => 'prescriptions.php', 'label' => 'Rx Prescriptions', 'permission' => 'view_prescriptions']
            ],
            'management' => [
                ['url' => 'inventory.php', 'label' => '▦ Inventory', 'permission' => 'view_inventory'],
                ['url' => 'reports.php', 'label' => '◫ Reports', 'permission' => 'view_reports'],
                ['url' => 'history.php', 'label' => '≡ History', 'permission' => 'view_history']
            ]
        ],
        
        'Medical Representative' => [
            'operations' => [
                ['url' => 'index.php', 'label' => '◈ Dashboard', 'permission' => 'view_dashboard'],
                ['url' => 'sales.php', 'label' => '↑ Sales (POS)', 'permission' => 'view_sales'],
                ['url' => 'purchases.php', 'label' => '↓ Purchases', 'permission' => 'view_purchases']
            ],
            'clinical' => [
                ['url' => 'patients.php', 'label' => '♥ Patients', 'permission' => 'view_patients'],
                ['url' => 'prescriptions.php', 'label' => 'Rx Prescriptions', 'permission' => 'view_prescriptions']
            ],
            'management' => [
                ['url' => 'inventory.php', 'label' => '▦ Inventory', 'permission' => 'view_inventory'],
                ['url' => 'suppliers.php', 'label' => '◎ Suppliers', 'permission' => 'view_suppliers'],
                ['url' => 'reports.php', 'label' => '◫ Reports', 'permission' => 'view_reports'],
                ['url' => 'history.php', 'label' => '≡ History', 'permission' => 'view_history']
            ]
        ]
    ];
    
    return $menu_items[$role] ?? [];
}

// Get role description
function getRoleDescription($role) {
    $descriptions = [
        'Admin' => 'Full system access including user management, settings, and all operations',
        'Pharmacist' => 'Can manage prescriptions, inventory, sales, and view clinical data',
        'Reception' => 'Can handle patient registration, sales, and basic operations',
        'Medical Representative' => 'Can manage sales, view purchases, and handle customer relations'
    ];
    
    return $descriptions[$role] ?? 'Unknown role';
}
?>
