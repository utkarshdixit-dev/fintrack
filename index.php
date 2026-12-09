<?php
/**
 * FinTrack — Main Dashboard
 * Retrieves and presents dynamic analytics from MySQL via PDO
 */

$pageTitle = 'Dashboard';

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$dbError = null;
$totalCurrentMonth = 0.0;
$totalCurrentYear = 0.0;
$countCurrentMonth = 0;
$highestCurrentMonth = 0.0;
$averageCurrentMonth = 0.0;
$recentExpenses = [];
$categoryBreakdown = ['grand_total' => 0, 'categories' => []];
$monthlyTrend = ['labels' => [], 'totals' => [], 'counts' => []];
$monthlyBudget = getMonthlyBudget();

try {
    $pdo = getDBConnection();

    // Check if tables exist
    if (!isDatabaseReady()) {
        header('Location: setup_db.php');
        exit;
    }

    // 1. Metric Card Calculations
    $totalCurrentMonth   = getTotalCurrentMonth($pdo);
    $totalCurrentYear    = getTotalCurrentYear($pdo);
    $countCurrentMonth   = getTransactionCountCurrentMonth($pdo);
    $highestCurrentMonth = getHighestExpenseCurrentMonth($pdo);
    $averageCurrentMonth = getAverageExpenseCurrentMonth($pdo);

    // 2. Recent Transactions (latest 6)
    $recentExpenses = getRecentExpenses($pdo, 6);

    // 3. Category Breakdown for current month or all time
    $categoryBreakdown = getCategoryBreakdown($pdo);

    // 4. Monthly Trend (last 6 months)
    $monthlyTrend = getMonthlySpendingTrend($pdo, 6);

} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

// Budget Calculation
$budgetUsedPct = $monthlyBudget > 0 ? min(100, round(($totalCurrentMonth / $monthlyBudget) * 100)) : 0;
$isBudgetExceeded = $totalCurrentMonth > $monthlyBudget;

include __DIR__ . '/includes/header.php';
?>

<!-- Dashboard Header Section -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Financial Dashboard</h2>
        <p class="text-muted small mb-0">Overview of your personal spending, monthly trends, and budget health.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="expenses.php" class="btn btn-outline-custom">
            <i class="bi bi-list-ul me-1"></i> View All
        </a>
        <a href="add_expense.php" class="btn btn-primary-custom">
            <i class="bi bi-plus-lg me-1"></i> Add Expense
        </a>
    </div>
</div>

<?php if ($dbError): ?>
    <div class="alert alert-danger p-4 mb-4">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-exclamation-octagon-fill fs-2 text-danger"></i>
            <div>
                <h5 class="fw-bold mb-1">Database Connection Error</h5>
                <p class="mb-2"><?= e($dbError) ?></p>
                <a href="setup_db.php" class="btn btn-sm btn-danger">Run Database Setup</a>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Budget Notification Banner if Exceeded or Close -->
<?php if ($isBudgetExceeded): ?>
    <div class="alert alert-danger d-flex align-items-center justify-content-between mb-4 border-danger shadow-sm">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
            <span><strong>Budget Alert:</strong> You have exceeded your monthly budget of <strong><?= formatCurrency($monthlyBudget) ?></strong> by <strong><?= formatCurrency($totalCurrentMonth - $monthlyBudget) ?></strong>!</span>
        </div>
        <a href="settings.php" class="btn btn-sm btn-outline-danger">Adjust Budget</a>
    </div>
<?php elseif ($budgetUsedPct >= 85): ?>
    <div class="alert alert-warning d-flex align-items-center justify-content-between mb-4 border-warning shadow-sm">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-shield-exclamation fs-5 text-warning"></i>
            <span><strong>Caution:</strong> You have used <strong><?= $budgetUsedPct ?>%</strong> of your monthly budget (<?= formatCurrency($totalCurrentMonth) ?> of <?= formatCurrency($monthlyBudget) ?>).</span>
        </div>
        <a href="settings.php" class="btn btn-sm btn-outline-warning">View Budget</a>
    </div>
<?php endif; ?>

<!-- Metric Summary Cards Grid -->
<div class="row g-3 g-xl-4 mb-4">
    <!-- Card 1: This Month -->
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-header">
                <span class="metric-title">This Month</span>
                <div class="metric-icon-wrap" style="background: #ecfdf5; color: #059669;">
                    <i class="bi bi-calendar-event"></i>
                </div>
            </div>
            <div class="metric-value"><?= formatCurrency($totalCurrentMonth) ?></div>
            <div class="metric-sub d-flex justify-content-between">
                <span><?= date('F Y') ?></span>
                <span class="text-<?= $isBudgetExceeded ? 'danger' : 'success' ?> fw-semibold"><?= $budgetUsedPct ?>% of budget</span>
            </div>
        </div>
    </div>

    <!-- Card 2: This Year -->
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card accent-blue">
            <div class="metric-header">
                <span class="metric-title">This Year</span>
                <div class="metric-icon-wrap" style="background: #eff6ff; color: #2563eb;">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
            </div>
            <div class="metric-value"><?= formatCurrency($totalCurrentYear) ?></div>
            <div class="metric-sub">
                <span>Year <?= date('Y') ?> cumulative</span>
            </div>
        </div>
    </div>

    <!-- Card 3: Monthly Transactions -->
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card accent-purple">
            <div class="metric-header">
                <span class="metric-title">Monthly Count</span>
                <div class="metric-icon-wrap" style="background: #f5f3ff; color: #7c3aed;">
                    <i class="bi bi-receipt"></i>
                </div>
            </div>
            <div class="metric-value"><?= number_format($countCurrentMonth) ?></div>
            <div class="metric-sub">
                <span>Transactions in <?= date('M') ?></span>
            </div>
        </div>
    </div>

    <!-- Card 4: Avg & Highest Transaction -->
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card accent-amber">
            <div class="metric-header">
                <span class="metric-title">Average / Peak</span>
                <div class="metric-icon-wrap" style="background: #fffbeb; color: #d97706;">
                    <i class="bi bi-cash-coin"></i>
                </div>
            </div>
            <div class="metric-value" style="font-size: 1.4rem;"><?= formatCurrency($averageCurrentMonth) ?></div>
            <div class="metric-sub d-flex justify-content-between">
                <span>Average per expense</span>
                <span title="Highest expense this month" class="text-dark fw-semibold">Max: <?= formatCurrency($highestCurrentMonth) ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-4 mb-4">
    <!-- Category Doughnut Chart -->
    <div class="col-lg-5">
        <div class="card-clean h-100">
            <div class="card-header-clean">
                <h5 class="card-title-clean">
                    <i class="bi bi-pie-chart-fill text-success me-2"></i>Expenses by Category
                </h5>
                <a href="reports.php" class="btn btn-link btn-sm p-0 text-decoration-none">Full Report &rarr;</a>
            </div>
            <div class="card-body p-3">
                <?php if (empty($categoryBreakdown['categories'])): ?>
                    <div class="empty-state py-4">
                        <div class="empty-state-icon" style="width: 48px; height: 48px; font-size: 1.5rem;">
                            <i class="bi bi-pie-chart"></i>
                        </div>
                        <h6 class="fw-semibold">No Expenses Recorded Yet</h6>
                        <p class="text-muted small mb-3">Add expenses to see your spending distribution by category.</p>
                        <a href="add_expense.php" class="btn btn-sm btn-primary-custom">Add First Expense</a>
                    </div>
                <?php else: ?>
                    <div style="position: relative; height: 260px;">
                        <canvas id="categoryChart"></canvas>
                    </div>
                    <div class="mt-3">
                        <div class="d-flex flex-wrap gap-2 justify-content-center">
                            <?php foreach (array_slice($categoryBreakdown['categories'], 0, 4) as $cat): ?>
                                <span class="badge border bg-light text-dark px-2 py-1 small fw-normal">
                                    <span class="d-inline-block rounded-circle me-1" style="width: 8px; height: 8px; background: <?= e($cat['color']) ?>;"></span>
                                    <?= e($cat['category']) ?>: <?= $cat['percentage'] ?>%
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Monthly Spending Trend (Bar / Line) -->
    <div class="col-lg-7">
        <div class="card-clean h-100">
            <div class="card-header-clean">
                <h5 class="card-title-clean">
                    <i class="bi bi-bar-chart-line-fill text-primary me-2"></i>6-Month Spending Trend
                </h5>
                <span class="badge bg-light text-muted border">Last 6 Months</span>
            </div>
            <div class="card-body p-3">
                <div style="position: relative; height: 285px;">
                    <canvas id="monthlyTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Transactions Table Section -->
<div class="card-clean mb-4">
    <div class="card-header-clean">
        <h5 class="card-title-clean">
            <i class="bi bi-clock-history text-secondary me-2"></i>Recent Transactions
        </h5>
        <div class="d-flex align-items-center gap-2">
            <a href="expenses.php" class="btn btn-sm btn-outline-custom">
                View All Transactions (<?= number_format($countCurrentMonth) ?>)
            </a>
            <a href="add_expense.php" class="btn btn-sm btn-primary-custom">
                <i class="bi bi-plus-lg"></i> Add New
            </a>
        </div>
    </div>
    
    <div class="table-responsive">
        <?php if (empty($recentExpenses)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="bi bi-inbox"></i>
                </div>
                <h5 class="empty-state-title">No transactions recorded yet</h5>
                <p class="empty-state-text">Start keeping track of your daily spendings by recording your first transaction.</p>
                <a href="add_expense.php" class="btn btn-primary-custom">
                    <i class="bi bi-plus-circle me-1"></i> Record Your First Expense
                </a>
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
                        <th class="text-center" style="width: 110px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentExpenses as $expense): ?>
                        <tr>
                            <td class="text-muted small">#<?= (int)$expense['id'] ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($expense['title']) ?></div>
                                <?php if (!empty($expense['description'])): ?>
                                    <div class="text-muted small text-truncate" style="max-width: 320px;">
                                        <?= e($expense['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="category-badge" style="background-color: <?= getCategoryBg($expense['category']) ?>; color: <?= getCategoryColor($expense['category']) ?>;">
                                    <i class="bi <?= getCategoryIcon($expense['category']) ?>"></i>
                                    <?= e($expense['category']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="payment-badge">
                                    <i class="bi <?= getPaymentIcon($expense['payment_method']) ?>"></i>
                                    <?= e($expense['payment_method']) ?>
                                </span>
                            </td>
                            <td class="text-nowrap small text-muted">
                                <?= formatDate($expense['expense_date']) ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <span class="amount-display text-dark fs-6"><?= formatCurrency($expense['amount']) ?></span>
                            </td>
                            <td class="text-center text-nowrap">
                                <a href="edit_expense.php?id=<?= (int)$expense['id'] ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Edit Expense">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <button type="button" 
                                        class="btn btn-sm btn-outline-danger py-1 px-2" 
                                        title="Delete Expense"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#deleteExpenseModal"
                                        data-id="<?= (int)$expense['id'] ?>"
                                        data-title="<?= e($expense['title']) ?>"
                                        data-amount="<?= formatCurrency($expense['amount']) ?>">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- Dynamic Chart Initialization Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Category Doughnut Chart
    <?php if (!empty($categoryBreakdown['categories'])): ?>
    const catLabels = <?= json_encode(array_column($categoryBreakdown['categories'], 'category')) ?>;
    const catTotals = <?= json_encode(array_column($categoryBreakdown['categories'], 'total')) ?>;
    const catColors = <?= json_encode(array_column($categoryBreakdown['categories'], 'color')) ?>;

    const catCtx = document.getElementById('categoryChart').getContext('2d');
    new Chart(catCtx, {
        type: 'doughnut',
        data: {
            labels: catLabels,
            datasets: [{
                data: catTotals,
                backgroundColor: catColors,
                borderWidth: 2,
                borderColor: '#ffffff',
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const value = context.parsed;
                            const total = catTotals.reduce((a, b) => a + b, 0);
                            const pct = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return ' ' + context.label + ': ' + window.FinTrackCharts.formatCurrency(value) + ' (' + pct + '%)';
                        }
                    }
                }
            }
        }
    });
    <?php endif; ?>

    // 2. Monthly Trend Chart (Bar & Line Hybrid)
    const trendLabels = <?= json_encode($monthlyTrend['labels']) ?>;
    const trendTotals = <?= json_encode($monthlyTrend['totals']) ?>;

    const trendCtx = document.getElementById('monthlyTrendChart').getContext('2d');
    new Chart(trendCtx, {
        type: 'bar',
        data: {
            labels: trendLabels,
            datasets: [
                {
                    type: 'line',
                    label: 'Trend',
                    data: trendTotals,
                    borderColor: '#059669',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 2,
                    tension: 0.35,
                    fill: false,
                    pointBackgroundColor: '#059669',
                    pointRadius: 4
                },
                {
                    type: 'bar',
                    label: 'Monthly Spending (₹)',
                    data: trendTotals,
                    backgroundColor: 'rgba(16, 185, 129, 0.75)',
                    hoverBackgroundColor: '#059669',
                    borderRadius: 6,
                    barPercentage: 0.55
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        callback: function(value) {
                            return '₹ ' + (value >= 1000 ? (value / 1000) + 'k' : value);
                        },
                        font: { family: "'Inter', sans-serif", size: 11 }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { family: "'Inter', sans-serif", size: 11 } }
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8,
                        font: { family: "'Inter', sans-serif", size: 12 }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' ' + context.dataset.label + ': ' + window.FinTrackCharts.formatCurrency(context.parsed.y);
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
