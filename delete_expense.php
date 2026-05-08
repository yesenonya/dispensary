<?php
/**
 * Delete Expense
 * 
 * Handles deletion of expense transactions.
 */

require_once 'config.php';

// Check if user is logged in
requireLogin();

// Check permissions
if (!hasPermission('delete_expenses')) {
    jsonResponse(['success' => false, 'error' => 'You do not have permission to delete expenses']);
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Invalid request method']);
}

// Get expense ID
$expenseId = sanitize($_POST['expense_id'] ?? '');

if (empty($expenseId)) {
    jsonResponse(['success' => false, 'error' => 'Expense ID is required']);
}

// Initialize database connection
$database = new Database();
$pdo = $database->getConnection();

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // Get expense details for logging
    $expenseQuery = "SELECT * FROM expenses WHERE id = :expense_id";
    $stmt = $pdo->prepare($expenseQuery);
    $stmt->bindParam(':expense_id', $expenseId);
    $stmt->execute();
    $expenseData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (empty($expenseData)) {
        throw new Exception('Expense not found');
    }
    
    // Delete the expense
    $deleteExpense = "DELETE FROM expenses WHERE id = :expense_id";
    $stmt = $pdo->prepare($deleteExpense);
    $stmt->bindParam(':expense_id', $expenseId);
    $stmt->execute();
    
    // Log activity
    $user = getCurrentUser();
    logActivity($user['id'], 'Expense Deleted', "Expense EXP$expenseId deleted - {$expenseData['category']}: {$expenseData['description']} - " . formatCurrency($expenseData['amount']), $_SESSION['branch'] ?? 'HQ');
    
    // Commit transaction
    $pdo->commit();
    
    jsonResponse(['success' => true, 'message' => 'Expense deleted successfully']);
    
} catch (Exception $e) {
    // Rollback transaction
    $pdo->rollBack();
    
    jsonResponse(['success' => false, 'error' => 'Failed to delete expense: ' . $e->getMessage()]);
}
?>
