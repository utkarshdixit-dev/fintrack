<?php
/**
 * FinTrack — Database Installer & Diagnostics Tool
 * Easily initializes MySQL database and seeds sample data.
 */

require_once __DIR__ . '/config.php';

$message = '';
$messageType = '';
$isInstalled = false;

// Check existing status
try {
    $testDsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    $pdo = new PDO($testDsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $check = $pdo->query("SHOW TABLES LIKE 'expenses'");
    if ($check->rowCount() > 0) {
        $count = $pdo->query("SELECT COUNT(*) FROM expenses")->fetchColumn();
        $isInstalled = true;
    }
} catch (Throwable $e) {
    $isInstalled = false;
}

// Handle Form Action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    $dbHost = trim($_POST['db_host'] ?? DB_HOST);
    $dbPort = trim($_POST['db_port'] ?? DB_PORT);
    $dbName = trim($_POST['db_name'] ?? DB_NAME);
    $dbUser = trim($_POST['db_user'] ?? DB_USER);
    $dbPass = $_POST['db_pass'] ?? DB_PASS;
    $seedData = isset($_POST['seed_data']);

    try {
        // Connect to MySQL server (without selecting database first)
        $serverDsn = sprintf('mysql:host=%s;port=%s;charset=%s', $dbHost, $dbPort, DB_CHARSET);
        $pdoServer = new PDO($serverDsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);

        if ($action === 'install' || $action === 'reset') {
            // Read database.sql
            $sqlFile = __DIR__ . '/database.sql';
            if (!file_exists($sqlFile)) {
                throw new Exception("File 'database.sql' was not found in the project root.");
            }

            $sqlContent = file_get_contents($sqlFile);

            // If not seeding data, remove the sample records section
            if (!$seedData && $action === 'install') {
                $pos = strpos($sqlContent, '-- 4. Sample Test Records');
                if ($pos !== false) {
                    $sqlContent = substr($sqlContent, 0, $pos);
                }
            }

            // Execute queries
            $pdoServer->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
            $pdoServer->exec("USE `{$dbName}`;");

            // Split and run SQL statements safely
            $statements = array_filter(array_map('trim', explode(';', $sqlContent)));
            foreach ($statements as $stmt) {
                if (!empty($stmt)) {
                    $pdoServer->exec($stmt);
                }
            }

            $message = "Database '{$dbName}' and tables successfully initialized!" . ($seedData ? " Sample expense records were added." : "");
            $messageType = "success";
            $isInstalled = true;
        } elseif ($action === 'seed_only') {
            $pdoServer->exec("USE `{$dbName}`;");
            $sqlFile = __DIR__ . '/database.sql';
            $sqlContent = file_get_contents($sqlFile);
            $pos = strpos($sqlContent, 'INSERT INTO `expenses`');
            if ($pos !== false) {
                $seedSql = substr($sqlContent, $pos);
                $statements = array_filter(array_map('trim', explode(';', $seedSql)));
                foreach ($statements as $stmt) {
                    if (!empty($stmt)) {
                        $pdoServer->exec($stmt);
                    }
                }
                $message = "Sample expense records were added successfully!";
                $messageType = "success";
            }
        }
    } catch (Throwable $e) {
        $message = "Database Setup Error: " . $e->getMessage();
        $messageType = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup & Diagnostics — FinTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; }
        .setup-card { max-width: 650px; margin: 40px auto; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05); background: #ffffff; }
        .brand-icon { width: 52px; height: 52px; border-radius: 12px; background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; }
        .btn-success-custom { background: #10b981; border-color: #10b981; color: #ffffff; font-weight: 500; }
        .btn-success-custom:hover { background: #059669; border-color: #059669; }
    </style>
</head>
<body>
<div class="container py-4">
    <div class="setup-card p-4 p-md-5">
        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="brand-icon">
                <i class="bi bi-wallet2"></i>
            </div>
            <div>
                <h3 class="fw-bold mb-0 text-dark">FinTrack Database Setup</h3>
                <p class="text-muted small mb-0">Automatic MySQL Configuration & Table Installer</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?> alert-dismissible fade show" role="alert">
                <i class="bi <?= $messageType === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-2"></i>
                <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($isInstalled): ?>
            <div class="card bg-success-subtle border-success mb-4">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-success fw-bold mb-1"><i class="bi bi-check-circle-fill me-2"></i>Database is Connected & Ready!</h6>
                        <p class="small text-secondary mb-0">
                            Database: <strong><?= htmlspecialchars(DB_NAME) ?></strong> on <strong><?= htmlspecialchars(DB_HOST . ':' . DB_PORT) ?></strong>
                        </p>
                    </div>
                    <a href="index.php" class="btn btn-success-custom px-4">
                        <i class="bi bi-speedometer2 me-1"></i> Open Dashboard
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning mb-4">
                <i class="bi bi-info-circle me-1"></i>
                The database <code><?= htmlspecialchars(DB_NAME) ?></code> has not been created yet or MySQL is not connected. Use the one-click form below to create it.
            </div>
        <?php endif; ?>

        <form method="POST" action="setup_db.php">
            <div class="row g-3 mb-3">
                <div class="col-sm-8">
                    <label class="form-label small fw-semibold text-secondary">MySQL Host</label>
                    <input type="text" name="db_host" class="form-control" value="<?= htmlspecialchars(DB_HOST) ?>" required>
                </div>
                <div class="col-sm-4">
                    <label class="form-label small fw-semibold text-secondary">Port</label>
                    <input type="text" name="db_port" class="form-control" value="<?= htmlspecialchars(DB_PORT) ?>" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label small fw-semibold text-secondary">Database Name</label>
                    <input type="text" name="db_name" class="form-control" value="<?= htmlspecialchars(DB_NAME) ?>" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label small fw-semibold text-secondary">MySQL Username</label>
                    <input type="text" name="db_user" class="form-control" value="<?= htmlspecialchars(DB_USER) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold text-secondary">MySQL Password</label>
                    <input type="password" name="db_pass" class="form-control" placeholder="Leave blank if default XAMPP (no password)" value="<?= htmlspecialchars(DB_PASS) ?>">
                    <div class="form-text">Default XAMPP password is empty (blank).</div>
                </div>
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="seed_data" id="seedData" checked>
                <label class="form-check-label small" for="seedData">
                    <strong>Insert sample expense records</strong> (Recommended for college demo & immediate chart visualization)
                </label>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" name="action" value="install" class="btn btn-success-custom flex-grow-1 py-2">
                    <i class="bi bi-database-fill-gear me-1"></i> <?= $isInstalled ? 'Re-install / Reset Database' : 'Initialize Database Now' ?>
                </button>
                <?php if ($isInstalled): ?>
                    <button type="submit" name="action" value="seed_only" class="btn btn-outline-secondary py-2">
                        <i class="bi bi-plus-circle me-1"></i> Seed More Records
                    </button>
                    <a href="index.php" class="btn btn-outline-dark py-2">
                        Go to FinTrack
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <hr class="my-4">

        <div class="small text-muted">
            <h6 class="fw-bold text-dark mb-2">Alternative: Manual Setup via phpMyAdmin</h6>
            <ol class="ps-3 mb-0">
                <li>Open XAMPP Control Panel and start Apache and MySQL.</li>
                <li>Go to <a href="http://localhost/phpmyadmin/" target="_blank">http://localhost/phpmyadmin/</a>.</li>
                <li>Click <strong>Import</strong> tab at the top.</li>
                <li>Choose the file <code>database.sql</code> from the <code>fintrack/</code> folder and click <strong>Import</strong>.</li>
            </ol>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
