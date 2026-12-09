<?php
/**
 * FinTrack — Export Filtered Expenses to CSV
 * Streams a standard UTF-8 CSV file matching user search and filter criteria.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Filter inputs
$search       = trim($_GET['search'] ?? '');
$category     = trim($_GET['category'] ?? '');
$paymentMethod= trim($_GET['payment_method'] ?? '');
$fromDate     = trim($_GET['from_date'] ?? '');
$toDate       = trim($_GET['to_date'] ?? '');
$minAmount    = trim($_GET['min_amount'] ?? '');
$maxAmount    = trim($_GET['max_amount'] ?? '');
$sortBy       = trim($_GET['sort_by'] ?? 'date_desc');

try {
    $pdo = getDBConnection();

    $whereClauses = ['1=1'];
    $params = [];

    if ($search !== '') {
        $whereClauses[] = "(title LIKE :search OR description LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
    if ($category !== '' && array_key_exists($category, EXPENSE_CATEGORIES)) {
        $whereClauses[] = "category = :category";
        $params[':category'] = $category;
    }
    if ($paymentMethod !== '' && array_key_exists($paymentMethod, PAYMENT_METHODS)) {
        $whereClauses[] = "payment_method = :payment_method";
        $params[':payment_method'] = $paymentMethod;
    }
    if ($fromDate !== '') {
        $whereClauses[] = "expense_date >= :from_date";
        $params[':from_date'] = $fromDate;
    }
    if ($toDate !== '') {
        $whereClauses[] = "expense_date <= :to_date";
        $params[':to_date'] = $toDate;
    }
    if ($minAmount !== '' && is_numeric($minAmount)) {
        $whereClauses[] = "amount >= :min_amount";
        $params[':min_amount'] = (float)$minAmount;
    }
    if ($maxAmount !== '' && is_numeric($maxAmount)) {
        $whereClauses[] = "amount <= :max_amount";
        $params[':max_amount'] = (float)$maxAmount;
    }

    $whereSql = implode(' AND ', $whereClauses);

    $orderBy = 'expense_date DESC, id DESC';
    switch ($sortBy) {
        case 'date_asc':
            $orderBy = 'expense_date ASC, id ASC';
            break;
        case 'amount_desc':
            $orderBy = 'amount DESC, expense_date DESC';
            break;
        case 'amount_asc':
            $orderBy = 'amount ASC, expense_date DESC';
            break;
        case 'title_asc':
            $orderBy = 'title ASC';
            break;
        default:
            $orderBy = 'expense_date DESC, id DESC';
            break;
    }

    $stmt = $pdo->prepare("SELECT id, title, amount, category, payment_method, expense_date, description, created_at FROM expenses WHERE {$whereSql} ORDER BY {$orderBy}");
    $stmt->execute($params);

    $filename = 'fintrack_expenses_' . date('Ymd_His') . '.csv';

    // HTTP Headers for download
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // UTF-8 BOM for Microsoft Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // CSV Header row
    fputcsv($output, [
        'Expense ID',
        'Title',
        'Amount (INR)',
        'Category',
        'Payment Method',
        'Expense Date',
        'Description',
        'Created At'
    ]);

    // Rows
    while ($row = $stmt->fetch()) {
        fputcsv($output, [
            $row['id'],
            $row['title'],
            number_format((float)$row['amount'], 2, '.', ''),
            $row['category'],
            $row['payment_method'],
            $row['expense_date'],
            $row['description'] ?? '',
            $row['created_at']
        ]);
    }

    fclose($output);
    exit;

} catch (Throwable $e) {
    echo "Failed to generate CSV export: " . htmlspecialchars($e->getMessage());
    exit;
}
