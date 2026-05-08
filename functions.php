<?php
require_once 'config.php';

// Format date for display
function formatDate($date) {
    return date('M j, Y H:i', strtotime($date));
}

// Format currency for display
function formatCurrency($amount) {
    return CURRENCY . ' ' . number_format($amount, 2);
}

// Generate unique ID with timestamp
function generateId($prefix) {
    // Get current timestamp with microseconds for uniqueness
    $timestamp = microtime(true);
    $microtime = sprintf("%06d", ($timestamp - floor($timestamp)) * 1000000);
    $datetime = date("YmdHis", $timestamp);
    
    // Create unique ID with timestamp and random component
    $unique_id = $prefix . "-" . $datetime . "-" . substr($microtime, -4, 4);
    
    return $unique_id;
}

// Generate patient ID
function generatePatientId() {
    return generateId('PAT');
}

// Generate prescription ID
function generatePrescriptionId() {
    return generateId('RX');
}

// Generate purchase ID
function generatePurchaseId() {
    return generateId('PUR');
}

// Generate supplier ID
function generateSupplierId() {
    return generateId('SUP');
}

// Get current user from session
function getCurrentUser() {
    return $_SESSION['user'] ?? ['id' => 1, 'username' => 'admin'];
}

// Sanitize input data
function sanitize($data) {
    return htmlspecialchars(trim($data));
}

// Validate required fields
function validateRequired($fields) {
    $errors = [];
    foreach ($fields as $field => $value) {
        if (empty($value)) {
            $errors[$field] = "This field is required";
        }
    }
    return empty($errors) ? false : $errors;
}

// Check if user has permission
function hasPermission($permission) {
    return true; // For now, allow all permissions
}

// Handle error display
function handleError($message) {
    $_SESSION['error'] = $message;
    header('Location: error.php');
    exit;
}

// Database connection class
class Database {
    private $db;
    
    public function getConnection() {
        if (!$this->db) {
            try {
                $this->db = new PDO("mysql:host=sql208.infinityfree.com;dbname=if0_41859620_dispensary;charset=utf8mb4", "if0_41859620", "Steel661");
                $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                return $this->db;
            } catch (Exception $e) {
                error_log("Database connection failed: " . $e->getMessage());
                return null;
            }
        }
        return $this->db;
    }
}
?>
