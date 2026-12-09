<?php
/**
 * FinTrack — Add New Expense
 * Handles validation, CSRF verification, and database insertion via PDO.
 */

$pageTitle = 'Add Expense';

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$errors = [];
$formData = [
    'title'          => '',
    'amount'         => '',
    'category'       => '',
    'payment_method' => 'UPI', // Default common method
    'expense_date'   => date('Y-m-d'),
    'description'    => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verify CSRF Token
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid or expired session token. Please refresh and try again.';
    } else {
        // Collect form data
        $formData = [
            'title'          => trim($_POST['title'] ?? ''),
            'amount'         => trim($_POST['amount'] ?? ''),
            'category'       => trim($_POST['category'] ?? ''),
            'payment_method' => trim($_POST['payment_method'] ?? ''),
            'expense_date'   => trim($_POST['expense_date'] ?? ''),
            'description'    => trim($_POST['description'] ?? '')
        ];

        // 2. Validate input
        $errors = validateExpenseInput($formData);

        // 3. If no errors, persist to MySQL
        if (empty($errors)) {
            try {
                $pdo = getDBConnection();

                $stmt = $pdo->prepare("
                    INSERT INTO expenses (title, amount, category, payment_method, expense_date, description)
                    VALUES (:title, :amount, :category, :payment_method, :expense_date, :description)
                ");

                $stmt->execute([
                    ':title'          => $formData['title'],
                    ':amount'         => (float)$formData['amount'],
                    ':category'       => $formData['category'],
                    ':payment_method' => $formData['payment_method'],
                    ':expense_date'   => $formData['expense_date'],
                    ':description'    => !empty($formData['description']) ? $formData['description'] : null
                ]);

                setFlash('success', "Expense of " . formatCurrency($formData['amount']) . " ('" . e($formData['title']) . "') added successfully!");
                header('Location: expenses.php');
                exit;

            } catch (Throwable $e) {
                $errors['general'] = "Failed to save expense: " . $e->getMessage();
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        <!-- Breadcrumb / Header -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <a href="expenses.php" class="text-decoration-none small text-muted mb-1 d-inline-block">
                    &larr; Back to All Expenses
                </a>
                <h3 class="fw-bold text-dark mb-0">Record New Expense</h3>
            </div>
            <a href="expenses.php" class="btn btn-outline-custom btn-sm">
                <i class="bi bi-x-lg me-1"></i> Cancel
            </a>
        </div>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= e($errors['general']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Expense Form Card -->
        <div class="card-clean p-4 p-md-5">
            <form method="POST" action="add_expense.php" class="expense-form" novalidate>
                <?= csrfInput() ?>

                <div class="row g-4">
                    <!-- Title -->
                    <div class="col-12">
                        <label for="title" class="form-label fw-semibold text-dark">
                            Expense Title <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted">
                                <i class="bi bi-tag"></i>
                            </span>
                            <input type="text" 
                                   name="title" 
                                   id="title" 
                                   class="form-control border-start-0 ps-0 <?= isset($errors['title']) ? 'is-invalid' : '' ?>" 
                                   placeholder="e.g. Monthly Grocery, Metro Card Recharge, Coffee" 
                                   value="<?= e($formData['title']) ?>" 
                                   maxlength="100" 
                                   required 
                                   autofocus>
                            <?php if (isset($errors['title'])): ?>
                                <div class="invalid-feedback d-block"><?= e($errors['title']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Amount & Date -->
                    <div class="col-md-6">
                        <label for="amount" class="form-label fw-semibold text-dark">
                            Amount (<?= APP_CURRENCY ?>) <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 fw-bold text-dark">
                                <?= APP_CURRENCY ?>
                            </span>
                            <input type="number" 
                                   name="amount" 
                                   id="amount" 
                                   step="0.01" 
                                   min="0.01" 
                                   class="form-control border-start-0 ps-0 <?= isset($errors['amount']) ? 'is-invalid' : '' ?>" 
                                   placeholder="0.00" 
                                   value="<?= e($formData['amount']) ?>" 
                                   required>
                            <?php if (isset($errors['amount'])): ?>
                                <div class="invalid-feedback d-block"><?= e($errors['amount']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="form-text">Enter positive amount in Indian Rupees (up to 2 decimals).</div>
                    </div>

                    <div class="col-md-6">
                        <label for="expense_date" class="form-label fw-semibold text-dark">
                            Expense Date <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted">
                                <i class="bi bi-calendar3"></i>
                            </span>
                            <input type="date" 
                                   name="expense_date" 
                                   id="expense_date" 
                                   class="form-control border-start-0 ps-0 <?= isset($errors['expense_date']) ? 'is-invalid' : '' ?>" 
                                   value="<?= e($formData['expense_date']) ?>" 
                                   required>
                            <?php if (isset($errors['expense_date'])): ?>
                                <div class="invalid-feedback d-block"><?= e($errors['expense_date']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Category & Payment Method -->
                    <div class="col-md-6">
                        <label for="category" class="form-label fw-semibold text-dark">
                            Category <span class="text-danger">*</span>
                        </label>
                        <select name="category" 
                                id="category" 
                                class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>" 
                                required>
                            <option value="">-- Select Category --</option>
                            <?php foreach (EXPENSE_CATEGORIES as $catName => $meta): ?>
                                <option value="<?= e($catName) ?>" <?= ($formData['category'] === $catName) ? 'selected' : '' ?>>
                                    <?= e($catName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['category'])): ?>
                            <div class="invalid-feedback d-block"><?= e($errors['category']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label for="payment_method" class="form-label fw-semibold text-dark">
                            Payment Method <span class="text-danger">*</span>
                        </label>
                        <select name="payment_method" 
                                id="payment_method" 
                                class="form-select <?= isset($errors['payment_method']) ? 'is-invalid' : '' ?>" 
                                required>
                            <option value="">-- Select Method --</option>
                            <?php foreach (PAYMENT_METHODS as $methodName => $meta): ?>
                                <option value="<?= e($methodName) ?>" <?= ($formData['payment_method'] === $methodName) ? 'selected' : '' ?>>
                                    <?= e($methodName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['payment_method'])): ?>
                            <div class="invalid-feedback d-block"><?= e($errors['payment_method']) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- Optional Description -->
                    <div class="col-12">
                        <label for="description" class="form-label fw-semibold text-dark">
                            Description / Notes <span class="text-muted small fw-normal">(Optional)</span>
                        </label>
                        <textarea name="description" 
                                  id="description" 
                                  rows="3" 
                                  class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>" 
                                  placeholder="Add details, merchant name, receipt notes..." 
                                  maxlength="255"><?= e($formData['description']) ?></textarea>
                        <?php if (isset($errors['description'])): ?>
                            <div class="invalid-feedback d-block"><?= e($errors['description']) ?></div>
                        <?php endif; ?>
                        <div class="form-text">Maximum 255 characters.</div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="col-12 pt-2">
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary-custom px-4 py-2">
                                <i class="bi bi-check2-circle fs-5 me-1"></i> Save Expense
                            </button>
                            <a href="expenses.php" class="btn btn-outline-custom px-4 py-2">
                                Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
