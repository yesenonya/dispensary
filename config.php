<?php
// Database configuration for Ebenezer Dispensary Management System

// Database settings - InfinityFree Hosting
define('DB_HOST', 'sql208.infinityfree.com');
define('DB_NAME', 'if0_41859620_dispensary');
define('DB_USER', 'if0_41859620');
define('DB_PASS', 'Steel661');

// Production mode
define('PRODUCTION', true);

// Application settings
define('APP_NAME', 'Ebenezer Dispensary Management System');
define('APP_VERSION', '3.0');
define('TIMEZONE', 'Africa/Dar_es_Salaam');

// Security settings
define('HASH_ALGO', 'sha256');
define('SESSION_LIFETIME', 86400); // 24 hours in seconds

// Currency and localization
define('CURRENCY', 'TZS');
define('CURRENCY_SYMBOL', 'TZS');
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');

// Pagination
define('ITEMS_PER_PAGE', 25);

// File upload settings
define('MAX_FILE_SIZE', 5242880); // 5MB in bytes
define('UPLOAD_PATH', 'uploads/');

// Error reporting (disable in production)
if (defined('PRODUCTION') && PRODUCTION) {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/error.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Set timezone
date_default_timezone_set(TIMEZONE);

// Start secure session
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
    session_start();
}

// Database connection class
class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }

        return $this->conn;
    }
}

// Helper functions
function formatCurrency($amount) {
    if ($amount === null || $amount === '') {
        return CURRENCY_SYMBOL . ' 0';
    }
    return CURRENCY_SYMBOL . ' ' . number_format((float)$amount, 0, '.', ',');
}

function formatDate($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

function generateId($prefix) {
    return $prefix . '-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function validateRequired($fields) {
    $errors = [];
    foreach ($fields as $field => $value) {
        if (empty($value)) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }
    return $errors;
}

function logActivity($userId, $action, $details = '', $branch = 'HQ') {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO activity_log (user_id, action, details, branch, ip_address) 
              VALUES (:user_id, :action, :details, :branch, :ip_address)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':action', $action);
    $stmt->bindParam(':details', $details);
    $stmt->bindParam(':branch', $branch);
    $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
    
    $stmt->execute();
}

function getCurrentUser() {
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}

function isLoggedIn() {
    return isset($_SESSION['user']) && !empty($_SESSION['user']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function hasPermission($permission) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    $role = $user['role'];
    
    // Define permissions for each role
    $permissions = [
        'Admin' => [
            'view_dashboard' => true,
            'view_sales' => true,
            'create_sales' => true,
            'edit_sales' => true,
            'delete_sales' => true,
            'view_purchases' => true,
            'create_purchases' => true,
            'edit_purchases' => true,
            'delete_purchases' => true,
            'view_expenses' => true,
            'create_expenses' => true,
            'edit_expenses' => true,
            'delete_expenses' => true,
            'view_patients' => true,
            'create_patients' => true,
            'edit_patients' => true,
            'delete_patients' => true,
            'view_prescriptions' => true,
            'create_prescriptions' => true,
            'edit_prescriptions' => true,
            'delete_prescriptions' => true,
            'view_inventory' => true,
            'manage_inventory' => true,
            'view_suppliers' => true,
            'manage_suppliers' => true,
            'view_reports' => true,
            'create_reports' => true,
            'view_history' => true,
            'manage_branches' => true,
            'manage_staff' => true,
            'system_settings' => true,
            'view_expiry' => true,
            'manage_sales' => true,
            'manage_patients' => true,
            'manage_prescriptions' => true,
            'manage_purchases' => true,
            'manage_expenses' => true
        ],
        
        'Pharmacist' => [
            'view_dashboard' => true,
            'view_sales' => true,
            'create_sales' => true,
            'edit_sales' => false,
            'delete_sales' => false,
            'view_purchases' => true,
            'create_purchases' => false,
            'edit_purchases' => false,
            'delete_purchases' => false,
            'view_expenses' => true,
            'create_expenses' => false,
            'edit_expenses' => false,
            'delete_expenses' => false,
            'view_patients' => true,
            'create_patients' => true,
            'edit_patients' => true,
            'delete_patients' => false,
            'view_prescriptions' => true,
            'create_prescriptions' => true,
            'edit_prescriptions' => true,
            'delete_prescriptions' => false,
            'view_inventory' => true,
            'manage_inventory' => true,
            'view_suppliers' => true,
            'manage_suppliers' => false,
            'view_reports' => true,
            'create_reports' => false,
            'view_history' => true,
            'manage_branches' => false,
            'manage_staff' => false,
            'system_settings' => false,
            'view_expiry' => true,
            'manage_sales' => false,
            'manage_patients' => true,
            'manage_prescriptions' => true,
            'manage_purchases' => false,
            'manage_expenses' => false
        ],
        
        'Reception' => [
            'view_dashboard' => true,
            'view_sales' => true,
            'create_sales' => true,
            'edit_sales' => false,
            'delete_sales' => false,
            'view_purchases' => false,
            'create_purchases' => false,
            'edit_purchases' => false,
            'delete_purchases' => false,
            'view_expenses' => false,
            'create_expenses' => false,
            'edit_expenses' => false,
            'delete_expenses' => false,
            'view_patients' => true,
            'create_patients' => true,
            'edit_patients' => true,
            'delete_patients' => false,
            'view_prescriptions' => true,
            'create_prescriptions' => false,
            'edit_prescriptions' => false,
            'delete_prescriptions' => false,
            'view_inventory' => true,
            'manage_inventory' => false,
            'view_suppliers' => false,
            'manage_suppliers' => false,
            'view_reports' => true,
            'create_reports' => false,
            'view_history' => true,
            'manage_branches' => false,
            'manage_staff' => false,
            'system_settings' => false,
            'view_expiry' => false,
            'manage_sales' => false,
            'manage_patients' => true,
            'manage_prescriptions' => false,
            'manage_purchases' => false,
            'manage_expenses' => false
        ],
        
        'Medical Representative' => [
            'view_dashboard' => true,
            'view_sales' => true,
            'create_sales' => true,
            'edit_sales' => false,
            'delete_sales' => false,
            'view_purchases' => true,
            'create_purchases' => false,
            'edit_purchases' => false,
            'delete_purchases' => false,
            'view_expenses' => false,
            'create_expenses' => false,
            'edit_expenses' => false,
            'delete_expenses' => false,
            'view_patients' => true,
            'create_patients' => true,
            'edit_patients' => true,
            'delete_patients' => false,
            'view_prescriptions' => true,
            'create_prescriptions' => false,
            'edit_prescriptions' => false,
            'delete_prescriptions' => false,
            'view_inventory' => true,
            'manage_inventory' => false,
            'view_suppliers' => true,
            'manage_suppliers' => false,
            'view_reports' => true,
            'create_reports' => false,
            'view_history' => true,
            'manage_branches' => false,
            'manage_staff' => false,
            'system_settings' => false,
            'view_expiry' => false,
            'manage_sales' => false,
            'manage_patients' => true,
            'manage_prescriptions' => false,
            'manage_purchases' => false,
            'manage_expenses' => false
        ]
    ];
    
    return isset($permissions[$role][$permission]) ? $permissions[$role][$permission] : false;
}

// API response helper
function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

// Error handler
function handleError($message, $code = 400) {
    jsonResponse(['error' => $message], $code);
}

// Success response
function successResponse($message, $data = []) {
    jsonResponse(['success' => true, 'message' => $message, 'data' => $data]);
}
?>
