<?php
/**
 * FinTrack — All Expenses Management
 * Searchable, filterable, sortable, and paginated expense table.
 */

$pageTitle = 'All Expenses';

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
$page         = max(1, (int)($_GET['page'] ?? 1));
$perPage      = PER_PAGE;

$expenses = [];
$totalFilteredCount = 0;
$totalFilteredAmount = 0.0;
$totalPages = 1;
$dbError = null;

try {
    $pdo = getDBConnection();

    if (!isDatabaseReady()) {
        header('Location: setup_db.php');
        exit;
    }

    // Build SQL Query with Prepared Statements
    $whereClauses = ['1=1'];
    $params = [];

    // Search filter
    if ($search !== '') {
        $whereClauses[] = "(title LIKE :search OR description LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    // Category filter
    if ($category !== '' && array_key_exists($category, EXPENSE_CATEGORIES)) {
        $whereClauses[] = "category = :category";
        $params[':category'] = $category;
    }

    // Payment method filter
    if ($paymentMethod !== '' && array_key_exists($paymentMethod, PAYMENT_METHODS)) {
        $whereClauses[] = "payment_method = :payment_method";
        $params[':payment_method'] = $paymentMethod;
    }

    // Date filters
    if ($fromDate !== '') {
        $whereClauses[] = "expense_date >= :from_date";
        $params[':from_date'] = $fromDate;
    }
    if ($toDate !== '') {
        $whereClauses[] = "expense_date <= :to_date";
        $params[':to_date'] = $toDate;
    }

    // Amount range filters
    if ($minAmount !== '' && is_numeric($minAmount)) {
        $whereClauses[] = "amount >= :min_amount";
        $params[':min_amount'] = (float)$minAmount;
    }
    if ($maxAmount !== '' && is_numeric($maxAmount)) {
        $whereClauses[] = "amount <= :max_amount";
        $params[':max_amount'] = (float)$maxAmount;
    }

    $whereSql = implode(' AND ', $whereClauses);

    // 1. Calculate Aggregate Totals for Filtered Set
    $countStmt = $pdo->prepare("SELECT COUNT(*) AS total_count, COALESCE(SUM(amount), 0) AS total_sum FROM expenses WHERE {$whereSql}");
    $countStmt->execute($params);
    $aggregate = $countStmt->fetch();
    $totalFilteredCount = (int)$aggregate['total_count'];
    $totalFilteredAmount = (float)$aggregate['total_sum'];

    $totalPages = max(1, (int)ceil($totalFilteredCount / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    // 2. Sorting Logic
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
        case 'date_desc':
        default:
            $orderBy = 'expense_date DESC, id DESC';
            break;
    }

    // 3. Fetch Paginated Records
    $sql = "SELECT * FROM expenses WHERE {$whereSql} ORDER BY {$orderBy} LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);

    // Bind existing filter parameters
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    // Bind pagination parameters as integers
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $expenses = $stmt->fetchAll();

} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

// Helper to preserve active query string for pagination & exports
function buildQueryString(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    return http_build_query($params);
}

// Check if any filter is active
$hasActiveFilters = ($search !== '' || $category !== '' || $paymentMethod !== '' || $fromDate !== '' || $toDate !== '' || $minAmount !== '' || $maxAmount !== '' || $sortBy !== 'date_desc');

include __DIR__ . '/includes/header.php';
?>

<!-- Page Header -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">All Expenses</h2>
        <p class="text-muted small mb-0">Search, filter, edit, and organize all your expense transactions.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="export_csv.php?<?= e(buildQueryString()) ?>" class="btn btn-outline-custom" title="Export currently filtered expenses to CSV">
            <i class="bi bi-file-earmark-spreadsheet me-1 text-success"></i> Export CSV
        </a>
        <a href="add_expense.php" class="btn btn-primary-custom">
            <i class="bi bi-plus-lg me-1"></i> Add Expense
        </a>
    </div>
</div>

<?php if ($dbError): ?>
    <div class="alert alert-danger mb-4">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($dbError) ?>
    </div>
<?php endif; ?>

<!-- Filter & Search Panel -->
<div class="card-clean mb-4">
    <div class="p-3 p-md-4">
        <form method="GET" action="expenses.php" id="filterForm">
            <div class="row g-3">
                <!-- Search Keyword -->
                <div class="col-md-4 col-lg-3">
                    <label class="form-label small fw-semibold text-secondary mb-1">Search</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Title or notes..." value="<?= e($search) ?>">
                    </div>
                </div>

                <!-- Category -->
                <div class="col-md-4 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Category</label>
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php foreach (EXPENSE_CATEGORIES as $catName => $meta): ?>
                            <option value="<?= e($catName) ?>" <?= ($category === $catName) ? 'selected' : '' ?>>
                                <?= e($catName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Payment Method -->
                <div class="col-md-4 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Payment Method</label>
                    <select name="payment_method" class="form-select">
                        <option value="">All Methods</option>
                        <?php foreach (PAYMENT_METHODS as $methodName => $meta): ?>
                            <option value="<?= e($methodName) ?>" <?= ($paymentMethod === $methodName) ? 'selected' : '' ?>>
                                <?= e($methodName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Date Range (From - To) -->
                <div class="col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">From Date</label>
                    <input type="date" name="from_date" class="form-control" value="<?= e($fromDate) ?>">
                </div>

                <div class="col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">To Date</label>
                    <input type="date" name="to_date" class="form-control" value="<?= e($toDate) ?>">
                </div>

                <!-- Sort By -->
                <div class="col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Sort By</label>
                    <select name="sort_by" class="form-select">
                        <option value="date_desc" <?= $sortBy === 'date_desc' ? 'selected' : '' ?>>Date: Newest First</option>
                        <option value="date_asc" <?= $sortBy === 'date_asc' ? 'selected' : '' ?>>Date: Oldest First</option>
                        <option value="amount_desc" <?= $sortBy === 'amount_desc' ? 'selected' : '' ?>>Amount: High to Low</option>
                        <option value="amount_asc" <?= $sortBy === 'amount_asc' ? 'selected' : '' ?>>Amount: Low to High</option>
                        <option value="title_asc" <?= $sortBy === 'title_asc' ? 'selected' : '' ?>>Title: A to Z</option>
                    </select>
                </div>

                <!-- Min / Max Amount -->
                <div class="col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Min (<?= APP_CURRENCY ?>)</label>
                    <input type="number" step="0.01" name="min_amount" class="form-control" placeholder="Min" value="<?= e($minAmount) ?>">
                </div>

                <div class="col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label small fw-semibold text-secondary mb-1">Max (<?= APP_CURRENCY ?>)</label>
                    <input type="number" step="0.01" name="max_amount" class="form-control" placeholder="Max" value="<?= e($maxAmount) ?>">
                </div>

                <!-- Filter Actions -->
                <div class="col-lg-6 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary-custom flex-grow-1 flex-md-grow-0">
                        <i class="bi bi-funnel-fill me-1"></i> Apply Filters
                    </button>
                    <?php if ($hasActiveFilters): ?>
                        <a href="expenses.php" class="btn btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i> Reset Filters
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Filtered Results Summary Banner -->
    <div class="bg-light border-top px-3 py-2 px-md-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center small text-secondary">
        <div>
            Showing <strong class="text-dark"><?= count($expenses) ?></strong> of <strong class="text-dark"><?= number_format($totalFilteredCount) ?></strong> transactions
            <?php if ($hasActiveFilters): ?>
                <span class="badge bg-success-subtle text-success ms-2">Filters Active</span>
            <?php endif; ?>
        </div>
        <div class="mt-1 mt-sm-0">
            Total for filtered results: <strong class="text-dark fs-6 ms-1"><?= formatCurrency($totalFilteredAmount) ?></strong>
        </div>
    </div>
</div>

<!-- Expenses Table Card -->
<div class="card-clean mb-4">
    <div class="table-responsive">
        <?php if (empty($expenses)): ?>
            <div class="empty-state py-5">
                <div class="empty-state-icon">
                    <i class="bi bi-search"></i>
                </div>
                <h5 class="empty-state-title">No matching expenses found</h5>
                <p class="empty-state-text">
                    <?= $hasActiveFilters ? 'No expense records matched your active filter criteria. Try clearing or relaxing the filters.' : 'You have not added any expenses yet.' ?>
                </p>
                <div class="d-flex justify-content-center gap-2">
                    <?php if ($hasActiveFilters): ?>
                        <a href="expenses.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filters
                        </a>
                    <?php endif; ?>
                    <a href="add_expense.php" class="btn btn-primary-custom">
                        <i class="bi bi-plus-lg me-1"></i> Add New Expense
                    </a>
                </div>
            </div>
        <?php else: ?>
            <table class="table-fintrack align-middle">
                <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Title & Description</th>
                        <th>Category</th>
                        <th>Payment Method</th>
                        <th>Date</th>
                        <th class="text-end">Amount</th>
                        <th class="text-center" style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expenses as $item): ?>
                        <tr>
                            <td class="text-muted small">#<?= (int)$item['id'] ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($item['title']) ?></div>
                                <?php if (!empty($item['description'])): ?>
                                    <div class="text-muted small text-truncate" style="max-width: 320px;" title="<?= e($item['description']) ?>">
                                        <?= e($item['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="category-badge" style="background-color: <?= getCategoryBg($item['category']) ?>; color: <?= getCategoryColor($item['category']) ?>;">
                                    <i class="bi <?= getCategoryIcon($item['category']) ?>"></i>
                                    <?= e($item['category']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="payment-badge">
                                    <i class="bi <?= getPaymentIcon($item['payment_method']) ?>"></i>
                                    <?= e($item['payment_method']) ?>
                                </span>
                            </td>
                            <td class="text-nowrap small text-muted">
                                <?= formatDate($item['expense_date']) ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <span class="amount-display text-dark fs-6"><?= formatCurrency($item['amount']) ?></span>
                            </td>
                            <td class="text-center text-nowrap">
                                <a href="edit_expense.php?id=<?= (int)$item['id'] ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Edit Expense">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <button type="button" 
                                        class="btn btn-sm btn-outline-danger py-1 px-2" 
                                        title="Delete Expense"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#deleteExpenseModal"
                                        data-id="<?= (int)$item['id'] ?>"
                                        data-title="<?= e($item['title']) ?>"
                                        data-amount="<?= formatCurrency($item['amount']) ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Pagination Footer -->
    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white border-top p-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3">
            <div class="small text-muted">
                Showing page <strong><?= $page ?></strong> of <strong><?= $totalPages ?></strong>
            </div>
            <nav aria-label="Expenses pagination">
                <ul class="pagination pagination-custom mb-0">
                    <!-- First & Previous -->
                    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= e(buildQueryString(['page' => 1])) ?>" aria-label="First">&laquo;</a>
                    </li>
                    <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= e(buildQueryString(['page' => $page - 1])) ?>" aria-label="Previous">&lsaquo;</a>
                    </li>

                    <!-- Page Numbers Window (up to 5 pages around current) -->
                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage   = min($totalPages, $page + 2);
                    for ($p = $startPage; $p <= $endPage; $p++):
                    ?>
                        <li class="page-item <?= ($p === $page) ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= e(buildQueryString(['page' => $p])) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>

                    <!-- Next & Last -->
                    <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= e(buildQueryString(['page' => $page + 1])) ?>" aria-label="Next">&rsaquo;</a>
                    </li>
                    <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= e(buildQueryString(['page' => $totalPages])) ?>" aria-label="Last">&raquo;</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
