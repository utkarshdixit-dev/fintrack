<?php
/**
 * FinTrack — Settings & About FinTrack
 * Allows budget configuration, system diagnostics, and project architecture review.
 */

$pageTitle = 'Settings & About';

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$currentBudget = getMonthlyBudget();
$message = '';
$messageType = '';
$totalRecords = 0;
$dbConnected = false;

try {
    $pdo = getDBConnection();
    $dbConnected = true;
    if (isDatabaseReady()) {
        $totalRecords = (int)$pdo->query("SELECT COUNT(*) FROM expenses")->fetchColumn();
    }
} catch (Throwable $e) {
    $dbConnected = false;
}

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Invalid or expired session token.');
        header('Location: settings.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_budget') {
        $budgetInput = trim($_POST['monthly_budget'] ?? '');
        if (!is_numeric($budgetInput) || (float)$budgetInput <= 0) {
            setFlash('danger', 'Please enter a valid positive amount for monthly budget.');
        } else {
            setMonthlyBudget((float)$budgetInput);
            setFlash('success', 'Monthly budget updated successfully to ' . formatCurrency($budgetInput) . '!');
        }
        header('Location: settings.php');
        exit;
    } elseif ($action === 'clear_data') {
        try {
            $pdo = getDBConnection();
            $pdo->exec("TRUNCATE TABLE expenses;");
            setFlash('warning', 'All expense records were cleared.');
        } catch (Throwable $e) {
            setFlash('danger', 'Failed to clear expenses: ' . $e->getMessage());
        }
        header('Location: settings.php');
        exit;
    }
}

include __DIR__ . '/includes/header.php';
?>

<!-- Header -->
<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Settings & About FinTrack</h2>
    <p class="text-muted small mb-0">Manage your monthly budget, view system diagnostics, and project documentation.</p>
</div>

<div class="row g-4">
    <!-- Left Column: Settings & Budget -->
    <div class="col-lg-6">
        <!-- Monthly Budget Card -->
        <div class="card-clean mb-4">
            <div class="card-header-clean">
                <h5 class="card-title-clean">
                    <i class="bi bi-piggy-bank text-success me-2"></i>Monthly Budget Target
                </h5>
                <span class="badge bg-success-subtle text-success">Active</span>
            </div>
            <div class="card-body p-4">
                <p class="text-muted small mb-3">
                    Set your monthly spending ceiling in Indian Rupees (₹). FinTrack will monitor your transactions in real-time, show budget progress on the dashboard and sidebar, and warn you if your expenses exceed this limit.
                </p>

                <form method="POST" action="settings.php">
                    <?= csrfInput() ?>
                    <input type="hidden" name="action" value="update_budget">

                    <label class="form-label fw-semibold text-dark">Monthly Budget (<?= APP_CURRENCY ?>)</label>
                    <div class="input-group mb-3">
                        <span class="input-group-text bg-light fw-bold"><?= APP_CURRENCY ?></span>
                        <input type="number" 
                               step="500" 
                               min="1000" 
                               name="monthly_budget" 
                               class="form-control" 
                               value="<?= e($currentBudget) ?>" 
                               required>
                        <button type="submit" class="btn btn-primary-custom">
                            <i class="bi bi-save me-1"></i> Update Budget
                        </button>
                    </div>
                    <div class="form-text small">Current budget: <strong><?= formatCurrency($currentBudget) ?></strong> per month.</div>
                </form>
            </div>
        </div>

        <!-- System & Database Diagnostics -->
        <div class="card-clean mb-4">
            <div class="card-header-clean">
                <h5 class="card-title-clean">
                    <i class="bi bi-hdd-network text-primary me-2"></i>System & Environment Info
                </h5>
                <span class="badge <?= $dbConnected ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                    <?= $dbConnected ? 'Connected' : 'Offline' ?>
                </span>
            </div>
            <div class="card-body p-4">
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">PHP Version</span>
                        <span class="fw-semibold text-dark"><?= PHP_VERSION ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Database Engine</span>
                        <span class="fw-semibold text-dark">MySQL via PDO</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Database Name</span>
                        <span class="fw-semibold text-dark"><?= DB_NAME ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Host & Port</span>
                        <span class="fw-semibold text-dark"><?= DB_HOST ?>:<?= DB_PORT ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Total Expense Records</span>
                        <span class="fw-semibold text-dark"><?= number_format($totalRecords) ?> records</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Default Currency</span>
                        <span class="fw-semibold text-dark">Indian Rupee (<?= APP_CURRENCY ?>)</span>
                    </li>
                </ul>

                <div class="mt-3 pt-3 border-top d-flex gap-2">
                    <a href="setup_db.php" class="btn btn-sm btn-outline-custom">
                        <i class="bi bi-tools me-1"></i> Database Setup Tool
                    </a>
                    <form method="POST" action="settings.php" onsubmit="return confirm('Are you sure you want to delete ALL expense records? This cannot be undone!');">
                        <?= csrfInput() ?>
                        <input type="hidden" name="action" value="clear_data">
                        <button type="submit" class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-trash me-1"></i> Clear All Data
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Project Documentation & Architecture -->
    <div class="col-lg-6">
        <div class="card-clean mb-4">
            <div class="card-header-clean">
                <h5 class="card-title-clean">
                    <i class="bi bi-mortarboard-fill text-warning me-2"></i>About FinTrack
                </h5>
                <span class="badge bg-light text-muted border">College Project</span>
            </div>
            <div class="card-body p-4">
                <h6 class="fw-bold text-dark mb-2">Project Overview</h6>
                <p class="text-muted small mb-3">
                    <strong>FinTrack — Smart Personal Expense Tracker</strong> is an end-to-end web application developed to record, categorize, manage, and analyze daily expenses. It provides a real-time dashboard with metrics, responsive data visualizations using Chart.js, search/filter functionality, and full CRUD operations on persistent MySQL storage.
                </p>

                <h6 class="fw-bold text-dark mb-2">Technology Stack</h6>
                <div class="row g-2 mb-3 small">
                    <div class="col-sm-6">
                        <div class="p-2 border rounded bg-light">
                            <strong>Frontend:</strong> HTML5, CSS3, JavaScript, Bootstrap 5.3
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-2 border rounded bg-light">
                            <strong>Backend:</strong> PHP 8+ with Object-Oriented PDO
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-2 border rounded bg-light">
                            <strong>Database:</strong> MySQL 8+ / MariaDB
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-2 border rounded bg-light">
                            <strong>Visualizations:</strong> Chart.js 4.4 CDN
                        </div>
                    </div>
                </div>

                <h6 class="fw-bold text-dark mb-2">Security & Architectural Standards</h6>
                <ul class="text-muted small ps-3 mb-0">
                    <li><strong>PDO Prepared Statements:</strong> All dynamic SQL queries use bound parameters to prevent SQL injection vulnerabilities.</li>
                    <li><strong>CSRF Protection:</strong> All state-changing operations (Create, Update, Delete) require cryptographic tokens verified on the server.</li>
                    <li><strong>XSS Defense:</strong> All user-supplied output is safely sanitized using UTF-8 HTML entity escaping (`htmlspecialchars`).</li>
                    <li><strong>Server-Side Validation:</strong> Form input is rigorously validated on the server for positive monetary values, valid categories, and correct date formats.</li>
                    <li><strong>State Management:</strong> Responsive UI with empty states, loading indicators, and informative flash messages.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
