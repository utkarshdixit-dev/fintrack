<?php
/**
 * FinTrack — Reports & Financial Analytics
 * Visualizes category distributions, monthly trends, and payment breakdowns via Chart.js
 */

$pageTitle = 'Reports & Analytics';

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

// Date range filter
$period = trim($_GET['period'] ?? 'all');
$fromDate = trim($_GET['from_date'] ?? '');
$toDate = trim($_GET['to_date'] ?? '');

// Compute effective date range based on period
switch ($period) {
    case 'this_month':
        $fromDate = date('Y-m-01');
        $toDate = date('Y-m-t');
        break;
    case 'last_month':
        $fromDate = date('Y-m-01', strtotime('first day of last month'));
        $toDate = date('Y-m-t', strtotime('last day of last month'));
        break;
    case 'this_year':
        $fromDate = date('Y-01-01');
        $toDate = date('Y-12-31');
        break;
    case 'custom':
        // Keep entered fromDate & toDate
        break;
    case 'all':
    default:
        $period = 'all';
        $fromDate = '';
        $toDate = '';
        break;
}

$categoryStats = ['grand_total' => 0, 'categories' => []];
$paymentStats = ['grand_total' => 0, 'methods' => []];
$monthlyTrend = ['labels' => [], 'totals' => [], 'counts' => []];
$dbError = null;

try {
    $pdo = getDBConnection();

    if (!isDatabaseReady()) {
        header('Location: setup_db.php');
        exit;
    }

    // 1. Category Breakdown
    $categoryStats = getCategoryBreakdown($pdo, $fromDate ?: null, $toDate ?: null);

    // 2. Payment Method Breakdown
    $paymentStats = getPaymentMethodBreakdown($pdo, $fromDate ?: null, $toDate ?: null);

    // 3. Monthly Trend (last 6 months)
    $monthlyTrend = getMonthlySpendingTrend($pdo, 6);

} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

include __DIR__ . '/includes/header.php';
?>

<!-- Reports Header -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Reports & Analytics</h2>
        <p class="text-muted small mb-0">Detailed spending breakdown, category distribution, and historical trends.</p>
    </div>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-custom">
            <i class="bi bi-printer me-1"></i> Print Report
        </button>
        <a href="expenses.php" class="btn btn-primary-custom">
            <i class="bi bi-receipt me-1"></i> View Transactions
        </a>
    </div>
</div>

<?php if ($dbError): ?>
    <div class="alert alert-danger mb-4">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($dbError) ?>
    </div>
<?php endif; ?>

<!-- Period Filter Card (Hidden in Print) -->
<div class="card-clean mb-4 no-print">
    <div class="p-3 p-md-4">
        <form method="GET" action="reports.php" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary mb-1">Select Period</label>
                <select name="period" id="periodSelect" class="form-select" onchange="toggleCustomDates(this.value)">
                    <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>All Time</option>
                    <option value="this_month" <?= $period === 'this_month' ? 'selected' : '' ?>>This Month (<?= date('M Y') ?>)</option>
                    <option value="last_month" <?= $period === 'last_month' ? 'selected' : '' ?>>Last Month</option>
                    <option value="this_year" <?= $period === 'this_year' ? 'selected' : '' ?>>This Year (<?= date('Y') ?>)</option>
                    <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Custom Date Range</option>
                </select>
            </div>

            <div class="col-sm-6 col-md-3" id="customFromCol" style="<?= $period === 'custom' ? '' : 'display:none;' ?>">
                <label class="form-label small fw-semibold text-secondary mb-1">From Date</label>
                <input type="date" name="from_date" class="form-control" value="<?= e($fromDate) ?>">
            </div>

            <div class="col-sm-6 col-md-3" id="customToCol" style="<?= $period === 'custom' ? '' : 'display:none;' ?>">
                <label class="form-label small fw-semibold text-secondary mb-1">To Date</label>
                <input type="date" name="to_date" class="form-control" value="<?= e($toDate) ?>">
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary-custom">
                    <i class="bi bi-funnel-fill me-1"></i> Filter Analytics
                </button>
                <?php if ($period !== 'all'): ?>
                    <a href="reports.php" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Period Summary Highlights -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-4">
        <div class="metric-card">
            <span class="metric-title">Total Spending (Selected Period)</span>
            <div class="metric-value mt-2"><?= formatCurrency($categoryStats['grand_total']) ?></div>
            <div class="metric-sub">
                <?php if (!empty($fromDate) && !empty($toDate)): ?>
                    From <?= formatDate($fromDate) ?> to <?= formatDate($toDate) ?>
                <?php else: ?>
                    All recorded expenses to date
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-lg-4">
        <div class="metric-card accent-blue">
            <span class="metric-title">Active Categories</span>
            <div class="metric-value mt-2"><?= count($categoryStats['categories']) ?> of <?= count(EXPENSE_CATEGORIES) ?></div>
            <div class="metric-sub">Categories with recorded expenses</div>
        </div>
    </div>

    <div class="col-sm-12 col-lg-4">
        <div class="metric-card accent-amber">
            <span class="metric-title">Top Spending Category</span>
            <?php if (!empty($categoryStats['categories'])): ?>
                <?php $topCat = $categoryStats['categories'][0]; ?>
                <div class="metric-value mt-2" style="font-size: 1.4rem;">
                    <?= e($topCat['category']) ?>
                </div>
                <div class="metric-sub d-flex justify-content-between">
                    <span><?= formatCurrency($topCat['total']) ?></span>
                    <span class="fw-semibold text-dark"><?= $topCat['percentage'] ?>% of period total</span>
                </div>
            <?php else: ?>
                <div class="metric-value mt-2 fs-5 text-muted">No Data</div>
                <div class="metric-sub">No expenses for this period</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Charts Grid -->
<div class="row g-4 mb-4">
    <!-- Chart A: Category Breakdown Doughnut -->
    <div class="col-lg-6">
        <div class="card-clean h-100">
            <div class="card-header-clean">
                <h5 class="card-title-clean">
                    <i class="bi bi-pie-chart-fill text-success me-2"></i>A. Category Breakdown
                </h5>
                <span class="badge bg-light text-muted border">Share %</span>
            </div>
            <div class="card-body p-4">
                <?php if (empty($categoryStats['categories'])): ?>
                    <div class="empty-state py-5">
                        <i class="bi bi-pie-chart fs-1 text-muted"></i>
                        <p class="text-muted small mt-2 mb-0">No expenses recorded for this date range.</p>
                    </div>
                <?php else: ?>
                    <div style="position: relative; height: 300px;">
                        <canvas id="reportCategoryChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Chart C: Payment Method Breakdown -->
    <div class="col-lg-6">
        <div class="card-clean h-100">
            <div class="card-header-clean">
                <h5 class="card-title-clean">
                    <i class="bi bi-wallet2 text-info me-2"></i>C. Payment Method Breakdown
                </h5>
                <span class="badge bg-light text-muted border">By Channel</span>
            </div>
            <div class="card-body p-4">
                <?php if (empty($paymentStats['methods'])): ?>
                    <div class="empty-state py-5">
                        <i class="bi bi-credit-card fs-1 text-muted"></i>
                        <p class="text-muted small mt-2 mb-0">No expenses recorded for this date range.</p>
                    </div>
                <?php else: ?>
                    <div style="position: relative; height: 300px;">
                        <canvas id="reportPaymentChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Chart B: Monthly Spending Trends (Full width) -->
    <div class="col-12">
        <div class="card-clean">
            <div class="card-header-clean">
                <h5 class="card-title-clean">
                    <i class="bi bi-graph-up text-primary me-2"></i>B. Monthly Spending Trends (Last 6 Months)
                </h5>
                <span class="badge bg-light text-muted border">Continuous Timeline</span>
            </div>
            <div class="card-body p-4">
                <div style="position: relative; height: 320px;">
                    <canvas id="reportTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- D. Category Details Breakdown Table -->
<div class="card-clean mb-4">
    <div class="card-header-clean">
        <h5 class="card-title-clean">
            <i class="bi bi-table text-secondary me-2"></i>D. Category Details & Share
        </h5>
        <span class="text-muted small">Total: <strong><?= formatCurrency($categoryStats['grand_total']) ?></strong></span>
    </div>
    <div class="table-responsive">
        <?php if (empty($categoryStats['categories'])): ?>
            <div class="empty-state py-4">
                <p class="text-muted small mb-0">No categories found for this period.</p>
            </div>
        <?php else: ?>
            <table class="table-fintrack align-middle">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th class="text-center">Transactions</th>
                        <th class="text-end">Total Spent</th>
                        <th style="width: 25%;">Share of Spending</th>
                        <th class="text-end" style="width: 80px;">%</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categoryStats['categories'] as $cat): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="category-badge" style="background-color: <?= e($cat['bg']) ?>; color: <?= e($cat['color']) ?>;">
                                        <i class="bi <?= e($cat['icon']) ?>"></i>
                                        <?= e($cat['category']) ?>
                                    </span>
                                </div>
                            </td>
                            <td class="text-center text-muted"><?= number_format($cat['count']) ?></td>
                            <td class="text-end fw-semibold text-dark"><?= formatCurrency($cat['total']) ?></td>
                            <td>
                                <div class="progress" style="height: 8px; border-radius: 4px;">
                                    <div class="progress-bar" role="progressbar" style="width: <?= $cat['percentage'] ?>%; background-color: <?= e($cat['color']) ?>;" aria-valuenow="<?= $cat['percentage'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </td>
                            <td class="text-end fw-bold text-dark"><?= $cat['percentage'] ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleCustomDates(val) {
    const fromCol = document.getElementById('customFromCol');
    const toCol = document.getElementById('customToCol');
    if (val === 'custom') {
        fromCol.style.display = 'block';
        toCol.style.display = 'block';
    } else {
        fromCol.style.display = 'none';
        toCol.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Chart A: Category Doughnut
    <?php if (!empty($categoryStats['categories'])): ?>
    const catLabels = <?= json_encode(array_column($categoryStats['categories'], 'category')) ?>;
    const catTotals = <?= json_encode(array_column($categoryStats['categories'], 'total')) ?>;
    const catColors = <?= json_encode(array_column($categoryStats['categories'], 'color')) ?>;

    new Chart(document.getElementById('reportCategoryChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: catLabels,
            datasets: [{
                data: catTotals,
                backgroundColor: catColors,
                borderWidth: 2,
                borderColor: '#ffffff',
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        font: { family: "'Inter', sans-serif", size: 12 }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function (context) {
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

    // Chart C: Payment Method Doughnut / Polar
    <?php if (!empty($paymentStats['methods'])): ?>
    const payLabels = <?= json_encode(array_column($paymentStats['methods'], 'payment_method')) ?>;
    const payTotals = <?= json_encode(array_column($paymentStats['methods'], 'total')) ?>;
    const payColors = ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6'];

    new Chart(document.getElementById('reportPaymentChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: payLabels,
            datasets: [{
                data: payTotals,
                backgroundColor: payColors.slice(0, payLabels.length),
                borderWidth: 2,
                borderColor: '#ffffff',
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '55%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        font: { family: "'Inter', sans-serif", size: 12 }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function (context) {
                            const value = context.parsed;
                            const total = payTotals.reduce((a, b) => a + b, 0);
                            const pct = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return ' ' + context.label + ': ' + window.FinTrackCharts.formatCurrency(value) + ' (' + pct + '%)';
                        }
                    }
                }
            }
        }
    });
    <?php endif; ?>

    // Chart B: Monthly Trend
    const trendLabels = <?= json_encode($monthlyTrend['labels']) ?>;
    const trendTotals = <?= json_encode($monthlyTrend['totals']) ?>;

    new Chart(document.getElementById('reportTrendChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: trendLabels,
            datasets: [
                {
                    type: 'line',
                    label: 'Trend Line',
                    data: trendTotals,
                    borderColor: '#059669',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 3,
                    tension: 0.35,
                    fill: false,
                    pointBackgroundColor: '#059669',
                    pointRadius: 5
                },
                {
                    type: 'bar',
                    label: 'Total Expenses (₹)',
                    data: trendTotals,
                    backgroundColor: 'rgba(16, 185, 129, 0.7)',
                    hoverBackgroundColor: '#059669',
                    borderRadius: 6,
                    barPercentage: 0.5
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
                        callback: function(v) { return '₹ ' + (v >= 1000 ? (v/1000) + 'k' : v); },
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
                    labels: { usePointStyle: true, boxWidth: 8, font: { family: "'Inter', sans-serif", size: 12 } }
                },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ' ' + ctx.dataset.label + ': ' + window.FinTrackCharts.formatCurrency(ctx.parsed.y);
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
