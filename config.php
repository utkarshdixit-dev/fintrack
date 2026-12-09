<?php
/**
 * FinTrack — Smart Personal Expense Tracker
 * Application Configuration & Settings
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting (development mode: display errors; production: log errors)
error_reporting(E_ALL);
ini_set('display_errors', '0'); // Safe error handling; custom handler below

// Database configuration
define('DB_HOST', getenv('FINTRACK_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('FINTRACK_DB_PORT') ?: '3306');
define('DB_NAME', getenv('FINTRACK_DB_NAME') ?: 'fintrack');
define('DB_USER', getenv('FINTRACK_DB_USER') ?: 'root');
define('DB_PASS', getenv('FINTRACK_DB_PASS') !== false ? getenv('FINTRACK_DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// Application constants
define('APP_NAME', 'FinTrack');
define('APP_TAGLINE', 'Smart Personal Expense Tracker');
define('APP_CURRENCY', '₹');
define('APP_VERSION', '1.0.0');

// Default pagination limit
define('PER_PAGE', 10);

// Default monthly budget in INR (can be overridden in settings)
define('DEFAULT_MONTHLY_BUDGET', 25000.00);

// Standard expense categories with Bootstrap icon classes and badge colors
const EXPENSE_CATEGORIES = [
    'Food & Dining'     => ['icon' => 'bi-cup-hot-fill',       'color' => '#f59e0b', 'bg' => '#fef3c7'],
    'Transportation'    => ['icon' => 'bi-car-front-fill',     'color' => '#3b82f6', 'bg' => '#dbeafe'],
    'Shopping'          => ['icon' => 'bi-bag-check-fill',     'color' => '#ec4899', 'bg' => '#fce7f3'],
    'Education'         => ['icon' => 'bi-book-fill',          'color' => '#8b5cf6', 'bg' => '#ede9fe'],
    'Bills & Utilities' => ['icon' => 'bi-lightning-charge-fill', 'color' => '#ef4444', 'bg' => '#fee2e2'],
    'Entertainment'     => ['icon' => 'bi-film',               'color' => '#14b8a6', 'bg' => '#ccfbf1'],
    'Healthcare'        => ['icon' => 'bi-heart-pulse-fill',   'color' => '#e11d48', 'bg' => '#ffe4e6'],
    'Travel'            => ['icon' => 'bi-airplane-fill',      'color' => '#06b6d4', 'bg' => '#cffafe'],
    'Other'             => ['icon' => 'bi-three-dots',         'color' => '#64748b', 'bg' => '#f1f5f9']
];

// Standard payment methods with Bootstrap icon classes
const PAYMENT_METHODS = [
    'Cash'          => ['icon' => 'bi-cash-stack'],
    'UPI'           => ['icon' => 'bi-qr-code-scan'],
    'Card'          => ['icon' => 'bi-credit-card-2-front-fill'],
    'Bank Transfer' => ['icon' => 'bi-bank']
];
