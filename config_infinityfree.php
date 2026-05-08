<?php
// Database configuration for Ebenezer Dispensary Management System - InfinityFree Hosting

// InfinityFree Database settings - UPDATE THESE WITH YOUR ACTUAL CREDENTIALS
define('DB_HOST', 'YOUR_INFINITYFREE_DB_HOST');  // e.g., sqlXXX.epizy.com
define('DB_NAME', 'YOUR_DATABASE_NAME');        // e.g., epiz_XXXXXXX_database_name
define('DB_USER', 'YOUR_DB_USERNAME');          // e.g., epiz_XXXXXXX
define('DB_PASS', 'YOUR_DB_PASSWORD');          // Your InfinityFree database password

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
    public $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            if (defined('PRODUCTION') && PRODUCTION) {
                // Log error in production
                error_log("Database connection failed: " . $exception->getMessage());
                die("Database connection failed. Please contact administrator.");
            } else {
                // Show error in development
                die("Database connection failed: " . $exception->getMessage());
            }
        }

        return $this->conn;
    }
}

// Helper functions
function sanitize($input) {
    global $db;
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generateId($prefix, $length = 8) {
    return $prefix . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, $length));
}

function getCurrentUser() {
    if (isset($_SESSION['user'])) {
        return $_SESSION['user'];
    }
    return null;
}

function hasPermission($permission) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    // Admin has all permissions
    if ($user['role'] === 'Administrator' || $user['can_admin']) {
        return true;
    }
    
    // Define role permissions
    $permissions = [
        'Administrator' => ['manage_users', 'manage_products', 'manage_sales', 'manage_purchases', 'manage_expenses', 'manage_patients', 'manage_suppliers', 'view_reports'],
        'Pharmacist' => ['manage_products', 'manage_sales', 'manage_patients', 'view_reports'],
        'Reception' => ['manage_sales', 'manage_patients'],
        'Medical Representative' => ['manage_products', 'view_reports']
    ];
    
    $userPermissions = $permissions[$user['role']] ?? [];
    return in_array($permission, $userPermissions);
}

function requireLogin() {
    if (!getCurrentUser()) {
        header('Location: login.php');
        exit;
    }
}

function logActivity($user_id, $action, $details = '', $branch = 'HQ') {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "INSERT INTO activity_log (user_id, action, details, branch, created_at) 
                  VALUES (:user_id, :action, :details, :branch, CURRENT_TIMESTAMP)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':action', $action);
        $stmt->bindParam(':details', $details);
        $stmt->bindParam(':branch', $branch);
        $stmt->execute();
    } catch (Exception $e) {
        // Log error but don't break the application
        error_log("Activity log failed: " . $e->getMessage());
    }
}

function successResponse($message, $data = null) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

function handleError($message, $statusCode = 400) {
    header('Content-Type: application/json');
    http_response_code($statusCode);
    echo json_encode([
        'success' => false,
        'message' => $message
    ]);
    exit;
}
?>
