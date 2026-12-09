<?php
/**
 * FinTrack — Helper Functions & Database Query Utilities
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Escapes HTML entities for safe output to prevent XSS.
 *
 * @param mixed $value
 * @return string
 */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Formats a numeric amount in Indian Rupee currency format (₹).
 *
 * @param float|int|string $amount
 * @param bool $includeSymbol
 * @return string
 */
function formatCurrency($amount, bool $includeSymbol = true): string
{
    $num = (float)$amount;
    $symbol = $includeSymbol ? (APP_CURRENCY . ' ') : '';
    return $symbol . number_format($num, 2, '.', ',');
}

/**
 * Formats a date string safely.
 *
 * @param string|null $dateStr
 * @param string $format
 * @return string
 */
function formatDate(?string $dateStr, string $format = 'd M Y'): string
{
    if (empty($dateStr)) {
        return '—';
    }
    $timestamp = strtotime($dateStr);
    return $timestamp ? date($format, $timestamp) : '—';
}

/**
 * Generates or retrieves current CSRF token from session.
 *
 * @return string
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Returns HTML hidden input field containing CSRF token.
 *
 * @return string
 */
function csrfInput(): string
{
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

/**
 * Verifies the submitted CSRF token against session token.
 *
 * @param string|null $token
 * @return bool
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sets a flash message to display on the next request.
 *
 * @param string $type success|danger|warning|info
 * @param string $message
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message
    ];
}

/**
 * Retrieves and clears the flash message.
 *
 * @return array|null
 */
function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Returns Bootstrap icon class for a category.
 *
 * @param string $category
 * @return string
 */
function getCategoryIcon(string $category): string
{
    return EXPENSE_CATEGORIES[$category]['icon'] ?? 'bi-tag-fill';
}

/**
 * Returns color code for a category.
 *
 * @param string $category
 * @return string
 */
function getCategoryColor(string $category): string
{
    return EXPENSE_CATEGORIES[$category]['color'] ?? '#64748b';
}

/**
 * Returns background color code for category badge.
 *
 * @param string $category
 * @return string
 */
function getCategoryBg(string $category): string
{
    return EXPENSE_CATEGORIES[$category]['bg'] ?? '#f1f5f9';
}

/**
 * Returns Bootstrap icon class for a payment method.
 *
 * @param string $method
 * @return string
 */
function getPaymentIcon(string $method): string
{
    return PAYMENT_METHODS[$method]['icon'] ?? 'bi-wallet2';
}

/**
 * Gets configured monthly budget.
 *
 * @return float
 */
function getMonthlyBudget(): float
{
    if (isset($_SESSION['monthly_budget']) && (float)$_SESSION['monthly_budget'] > 0) {
        return (float)$_SESSION['monthly_budget'];
    }

    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'monthly_budget' LIMIT 1");
        $stmt->execute();
        $val = $stmt->fetchColumn();
        if ($val !== false && is_numeric($val)) {
            $_SESSION['monthly_budget'] = (float)$val;
            return (float)$val;
        }
    } catch (Throwable $e) {
        // Fallback to default
    }

    return DEFAULT_MONTHLY_BUDGET;
}

/**
 * Sets monthly budget in settings table and session.
 *
 * @param float $budget
 * @return bool
 */
function setMonthlyBudget(float $budget): bool
{
    $_SESSION['monthly_budget'] = $budget;
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("
            INSERT INTO settings (setting_key, setting_value) 
            VALUES ('monthly_budget', :val) 
            ON DUPLICATE KEY UPDATE setting_value = :val2
        ");
        return $stmt->execute([':val' => (string)$budget, ':val2' => (string)$budget]);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Validates expense form submission data.
 *
 * @param array $data
 * @return array Array of validation errors (empty if valid)
 */
function validateExpenseInput(array $data): array
{
    $errors = [];

    // Title validation
    $title = trim($data['title'] ?? '');
    if (empty($title)) {
        $errors['title'] = 'Expense title is required.';
    } elseif (mb_strlen($title) > 100) {
        $errors['title'] = 'Expense title must not exceed 100 characters.';
    }

    // Amount validation
    $amount = trim($data['amount'] ?? '');
    if ($amount === '') {
        $errors['amount'] = 'Amount is required.';
    } elseif (!is_numeric($amount) || (float)$amount <= 0) {
        $errors['amount'] = 'Please enter a valid positive monetary amount.';
    } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $amount)) {
        $errors['amount'] = 'Amount can have at most two decimal places.';
    }

    // Category validation
    $category = trim($data['category'] ?? '');
    if (empty($category)) {
        $errors['category'] = 'Please select a category.';
    } elseif (!array_key_exists($category, EXPENSE_CATEGORIES)) {
        $errors['category'] = 'Invalid category selected.';
    }

    // Payment method validation
    $paymentMethod = trim($data['payment_method'] ?? '');
    if (empty($paymentMethod)) {
        $errors['payment_method'] = 'Please select a payment method.';
    } elseif (!array_key_exists($paymentMethod, PAYMENT_METHODS)) {
        $errors['payment_method'] = 'Invalid payment method selected.';
    }

    // Expense date validation
    $expenseDate = trim($data['expense_date'] ?? '');
    if (empty($expenseDate)) {
        $errors['expense_date'] = 'Expense date is required.';
    } else {
        $d = DateTime::createFromFormat('Y-m-d', $expenseDate);
        if (!$d || $d->format('Y-m-d') !== $expenseDate) {
            $errors['expense_date'] = 'Please enter a valid date in YYYY-MM-DD format.';
        }
    }

    // Description validation (optional, max 255 chars)
    $description = trim($data['description'] ?? '');
    if (mb_strlen($description) > 255) {
        $errors['description'] = 'Description must not exceed 255 characters.';
    }

    return $errors;
}

// =========================================================================
// Aggregation & Reporting Queries
// =========================================================================

/**
 * Gets total expenses for the current month.
 *
 * @param PDO $pdo
 * @return float
 */
function getTotalCurrentMonth(PDO $pdo): float
{
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0) AS total 
        FROM expenses 
        WHERE YEAR(expense_date) = YEAR(CURRENT_DATE()) 
          AND MONTH(expense_date) = MONTH(CURRENT_DATE())
    ");
    $stmt->execute();
    return (float)$stmt->fetchColumn();
}

/**
 * Gets total expenses for the current year.
 *
 * @param PDO $pdo
 * @return float
 */
function getTotalCurrentYear(PDO $pdo): float
{
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(amount), 0) AS total 
        FROM expenses 
        WHERE YEAR(expense_date) = YEAR(CURRENT_DATE())
    ");
    $stmt->execute();
    return (float)$stmt->fetchColumn();
}

/**
 * Gets total count of transactions in the current month.
 *
 * @param PDO $pdo
 * @return int
 */
function getTransactionCountCurrentMonth(PDO $pdo): int
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS count 
        FROM expenses 
        WHERE YEAR(expense_date) = YEAR(CURRENT_DATE()) 
          AND MONTH(expense_date) = MONTH(CURRENT_DATE())
    ");
    $stmt->execute();
    return (int)$stmt->fetchColumn();
}

/**
 * Gets the highest expense amount recorded in the current month.
 *
 * @param PDO $pdo
 * @return float
 */
function getHighestExpenseCurrentMonth(PDO $pdo): float
{
    $stmt = $pdo->prepare("
        SELECT COALESCE(MAX(amount), 0) AS max_amount 
        FROM expenses 
        WHERE YEAR(expense_date) = YEAR(CURRENT_DATE()) 
          AND MONTH(expense_date) = MONTH(CURRENT_DATE())
    ");
    $stmt->execute();
    return (float)$stmt->fetchColumn();
}

/**
 * Gets the average expense transaction amount for the current month.
 *
 * @param PDO $pdo
 * @return float
 */
function getAverageExpenseCurrentMonth(PDO $pdo): float
{
    $stmt = $pdo->prepare("
        SELECT COALESCE(AVG(amount), 0) AS avg_amount 
        FROM expenses 
        WHERE YEAR(expense_date) = YEAR(CURRENT_DATE()) 
          AND MONTH(expense_date) = MONTH(CURRENT_DATE())
    ");
    $stmt->execute();
    return (float)$stmt->fetchColumn();
}

/**
 * Gets recent expense records.
 *
 * @param PDO $pdo
 * @param int $limit
 * @return array
 */
function getRecentExpenses(PDO $pdo, int $limit = 6): array
{
    $stmt = $pdo->prepare("
        SELECT id, title, amount, category, payment_method, expense_date, description 
        FROM expenses 
        ORDER BY expense_date DESC, id DESC 
        LIMIT :limit
    ");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Gets category spending aggregates and percentage share.
 *
 * @param PDO $pdo
 * @param string|null $startDate
 * @param string|null $endDate
 * @return array
 */
function getCategoryBreakdown(PDO $pdo, ?string $startDate = null, ?string $endDate = null): array
{
    $sql = "SELECT category, SUM(amount) AS total, COUNT(*) as count FROM expenses WHERE 1=1";
    $params = [];

    if (!empty($startDate)) {
        $sql .= " AND expense_date >= :start_date";
        $params[':start_date'] = $startDate;
    }
    if (!empty($endDate)) {
        $sql .= " AND expense_date <= :end_date";
        $params[':end_date'] = $endDate;
    }

    $sql .= " GROUP BY category ORDER BY total DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();

    $grandTotal = array_sum(array_column($results, 'total'));

    foreach ($results as &$item) {
        $item['total'] = (float)$item['total'];
        $item['count'] = (int)$item['count'];
        $item['percentage'] = $grandTotal > 0 ? round(($item['total'] / $grandTotal) * 100, 1) : 0;
        $item['icon'] = getCategoryIcon($item['category']);
        $item['color'] = getCategoryColor($item['category']);
        $item['bg'] = getCategoryBg($item['category']);
    }

    return [
        'grand_total' => $grandTotal,
        'categories'  => $results
    ];
}

/**
 * Gets monthly spending trend for the last N months (including 0 months).
 *
 * @param PDO $pdo
 * @param int $monthsCount
 * @return array
 */
function getMonthlySpendingTrend(PDO $pdo, int $monthsCount = 6): array
{
    // Generate chronological list of last N months (e.g. ['2026-05', '2026-06', ...])
    $months = [];
    $current = new DateTime('first day of this month');
    for ($i = $monthsCount - 1; $i >= 0; $i--) {
        $dt = (clone $current)->modify("-{$i} month");
        $key = $dt->format('Y-m');
        $label = $dt->format('M Y');
        $months[$key] = [
            'label' => $label,
            'total' => 0.0,
            'count' => 0
        ];
    }

    $keys = array_keys($months);
    $earliestMonth = reset($keys);
    $latestMonth = end($keys);

    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(expense_date, '%Y-%m') AS ym, 
            SUM(amount) AS total, 
            COUNT(*) AS count 
        FROM expenses 
        WHERE expense_date >= :start_date AND expense_date <= LAST_DAY(STR_TO_DATE(:end_date, '%Y-%m'))
        GROUP BY ym
        ORDER BY ym ASC
    ");
    $stmt->execute([
        ':start_date' => $earliestMonth . '-01',
        ':end_date'   => $latestMonth
    ]);

    while ($row = $stmt->fetch()) {
        $ym = $row['ym'];
        if (isset($months[$ym])) {
            $months[$ym]['total'] = (float)$row['total'];
            $months[$ym]['count'] = (int)$row['count'];
        }
    }

    return [
        'labels' => array_column($months, 'label'),
        'totals' => array_column($months, 'total'),
        'counts' => array_column($months, 'count')
    ];
}

/**
 * Gets payment method spending aggregates.
 *
 * @param PDO $pdo
 * @param string|null $startDate
 * @param string|null $endDate
 * @return array
 */
function getPaymentMethodBreakdown(PDO $pdo, ?string $startDate = null, ?string $endDate = null): array
{
    $sql = "SELECT payment_method, SUM(amount) AS total, COUNT(*) AS count FROM expenses WHERE 1=1";
    $params = [];

    if (!empty($startDate)) {
        $sql .= " AND expense_date >= :start_date";
        $params[':start_date'] = $startDate;
    }
    if (!empty($endDate)) {
        $sql .= " AND expense_date <= :end_date";
        $params[':end_date'] = $endDate;
    }

    $sql .= " GROUP BY payment_method ORDER BY total DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();

    $grandTotal = array_sum(array_column($results, 'total'));

    foreach ($results as &$item) {
        $item['total'] = (float)$item['total'];
        $item['count'] = (int)$item['count'];
        $item['percentage'] = $grandTotal > 0 ? round(($item['total'] / $grandTotal) * 100, 1) : 0;
        $item['icon'] = getPaymentIcon($item['payment_method']);
    }

    return [
        'grand_total' => $grandTotal,
        'methods'     => $results
    ];
}
