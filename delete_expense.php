<?php
/**
 * FinTrack — Delete Expense Record
 * Security: Accepts only POST requests with valid CSRF tokens.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Disallow GET requests for data deletion
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    setFlash('danger', 'Method Not Allowed. Deletions must be performed via POST.');
    header('Location: expenses.php');
    exit;
}

// Verify CSRF Token
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlash('danger', 'Security validation failed: Invalid or expired session token.');
    header('Location: expenses.php');
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    setFlash('danger', 'Invalid expense ID provided.');
    header('Location: expenses.php');
    exit;
}

try {
    $pdo = getDBConnection();

    // Check if record exists first to retrieve title for friendly flash message
    $checkStmt = $pdo->prepare("SELECT title, amount FROM expenses WHERE id = :id LIMIT 1");
    $checkStmt->execute([':id' => $id]);
    $record = $checkStmt->fetch();

    if (!$record) {
        setFlash('warning', "Expense #{$id} does not exist or has already been removed.");
        header('Location: expenses.php');
        exit;
    }

    // Delete record
    $delStmt = $pdo->prepare("DELETE FROM expenses WHERE id = :id LIMIT 1");
    $delStmt->execute([':id' => $id]);

    setFlash('success', "Expense #{$id} ('" . e($record['title']) . "', " . formatCurrency($record['amount']) . ") was permanently deleted.");

} catch (Throwable $e) {
    setFlash('danger', "Failed to delete expense: " . $e->getMessage());
}

header('Location: expenses.php');
exit;
