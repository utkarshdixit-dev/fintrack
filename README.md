# FinTrack — Smart Personal Expense Tracker

[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.0%2B-4479A1?logo=mysql&logoColor=white)](https://mysql.com)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![Chart.js](https://img.shields.io/badge/Chart.js-4.4-FF6384?logo=chartdotjs&logoColor=white)](https://chartjs.org)

**FinTrack** is a clean, modern, and fully functional personal expense tracking web application built specifically for college-level demonstrations and practical daily personal finance management. It empowers users to record daily expenses, organize them into standard categories, monitor payment channels, track budget progress, and gain actionable insights through interactive data visualizations.

---

## 1. Project Overview & Features

### Core Features (100% Implemented & Functional)
- **Live Financial Dashboard (`index.php`)**:
  - Current Month spending total (₹)
  - Year-to-date cumulative total (₹)
  - Transaction count for current month
  - Average transaction amount & Peak (highest) transaction
  - Real-time **Monthly Budget Progress Bar** with color-coded alerts (Green &rarr; Warning &rarr; Exceeded)
  - Category spending breakdown doughnut chart
  - 6-Month spending trend hybrid chart (Bar + Trend line)
  - Recent transactions list with direct action shortcuts
- **Expense Recording — Add Expense (`add_expense.php`)**:
  - Validated input fields: Title, Amount (₹ with max 2 decimals), Category, Expense Date, Payment Method (Cash, UPI, Card, Bank Transfer), and Optional Description.
  - Server-side validation and client-side JavaScript validation.
  - Sticky inputs preserving user data if validation fails.
  - CSRF protection on form submission.
- **Full CRUD Management (`expenses.php`, `edit_expense.php`, `delete_expense.php`)**:
  - **Create**: Add new transaction to MySQL.
  - **Read**: View all transactions in a clean, responsive table sorted newest first.
  - **Update**: Edit existing expense with pre-populated form fields.
  - **Delete**: Secure deletion via POST request and interactive confirmation modal.
- **Search, Filtering, Sorting & Pagination (`expenses.php`)**:
  - Search by title or notes keyword.
  - Filter by Category, Payment Method, Date Range (`from_date` to `to_date`), and Amount Range (`min_amount` to `max_amount`).
  - Sort by: Date (Newest/Oldest), Amount (High to Low / Low to High), Title (A to Z).
  - Dynamically calculated **Filtered Sum (₹)** and record count banner.
  - Reset filters button.
  - Responsive pagination preserving active filter query parameters.
- **Advanced Reports & Visualizations (`reports.php`)**:
  - **Category Breakdown**: Interactive Chart.js doughnut chart showing category distribution and percentage share.
  - **Monthly Spending Trends**: Continuous 6-month historical timeline including zero-expense months.
  - **Payment Method Breakdown**: Doughnut chart visualizing cash, UPI, card, and bank transfer share.
  - **Category Summary Table**: Tabular breakdown with count, total spent (₹), share percentage, and visual progress bars.
  - **Print Spending Report**: Styled `@media print` layout triggered via "Print Report" button.
- **Bonus Feature: Export to CSV (`export_csv.php`)**:
  - One-click export of currently filtered expense records into a UTF-8 CSV file compatible with Microsoft Excel and Google Sheets.
- **Configurable Settings & Diagnostics (`settings.php`)**:
  - Configure monthly spending budget limit.
  - Live system diagnostics: PHP version, MySQL PDO connection status, table record count.
  - Sample test data seeding and table clearing utilities.
- **One-Click Database Setup (`setup_db.php`)**:
  - Graphical web installer to verify database connectivity, create MySQL schema, and seed realistic test data in 1 click.

---

## 2. Technology Stack & Role Explanation

| Technology | Purpose & Implementation in FinTrack |
| :--- | :--- |
| **HTML5** | Semantic structure for layouts, accessible form elements (`<input type="date">`, `<input type="number">`), and responsive modal dialogs. |
| **CSS3** | Custom design identity using a minimal Green/White/Light-Gray color palette, CSS variables, card shadows, clean tables, and `@media print` styling. |
| **JavaScript (ES6)** | Form validation, auto-dismissing alerts, delete confirmation modal binding, and Chart.js initialization logic. |
| **Bootstrap 5.3** | Responsive grid system, flex utilities, mobile navigation toggling, buttons, badges, and modals. |
| **PHP 8+** | Backend business logic, session management, input validation, SQL query generation, CSRF token handling, and dynamic calculations. |
| **PDO (PHP Data Objects)** | Secure, object-oriented database layer using parameterized prepared statements for 100% of dynamic queries to eliminate SQL injection risks. |
| **MySQL 8+ / MariaDB** | Relational storage for transactions with indexed fields (`expense_date`, `category`, `payment_method`) for fast filtering. |
| **Chart.js 4.4** | Modern canvas-based charts rendering interactive category distributions, monthly trends, and payment breakdowns with Indian Rupee formatting. |
| **Apache / XAMPP** | Local HTTP server and execution runtime. |

---

## 3. Project Directory Structure

```
fintrack/
├── index.php                 # Live Dashboard with summary cards & charts
├── expenses.php              # All Expenses CRUD, filters, search & pagination
├── add_expense.php           # Add new expense form with validation
├── edit_expense.php          # Edit existing expense form
├── delete_expense.php        # Secure POST-only deletion handler
├── reports.php               # Detailed analytics, Chart.js visualizations & print view
├── export_csv.php            # Streams filtered transactions to CSV file
├── settings.php              # Monthly budget configuration & system diagnostics
├── setup_db.php              # Web installer & database setup diagnostic tool
├── config.php                # App constants, categories, payment methods & DB config
├── db.php                    # Singleton PDO database connection wrapper
├── functions.php             # Query helpers, sanitization, CSRF & currency formatters
├── database.sql              # MySQL schema creation and realistic sample data
├── assets/
│   ├── css/
│   │   └── style.css         # Custom green/white/gray minimal stylesheet
│   └── js/
│       └── script.js         # Mobile sidebar, validation & chart utilities
├── includes/
│   ├── header.php            # HTML head, styles, topbar & flash notifications
│   ├── sidebar.php           # Desktop/mobile navigation & monthly budget widget
│   └── footer.php            # Delete confirmation modal, scripts & closing tags
└── api/
    ├── category_stats.php    # JSON API endpoint for category aggregates
    ├── monthly_stats.php     # JSON API endpoint for 6-month trends
    └── payment_stats.php     # JSON API endpoint for payment method aggregates
```

---

## 4. XAMPP Installation & Setup Instructions

### Step 1: Ensure Apache and MySQL are Running
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.

### Step 2: Project Location
Copy the `fintrack` folder to your XAMPP web root directory:
```
C:\xampp\htdocs\fintrack\
```

### Step 3: Database Setup (Two Easy Methods)

#### Option A: 1-Click Web Setup (Recommended & Fastest)
1. Open your web browser and visit:
   ```
   http://localhost/fintrack/setup_db.php
   ```
2. Leave the default settings (Host: `127.0.0.1`, Port: `3306`, Database: `fintrack`, User: `root`, Password: *blank*).
3. Ensure **"Insert sample expense records"** is checked.
4. Click **"Initialize Database Now"**.
5. Once complete, click **"Open Dashboard"**!

#### Option B: Manual Import via phpMyAdmin
1. Open your web browser and navigate to:
   ```
   http://localhost/phpmyadmin/
   ```
2. Click on the **"Import"** tab in the top navigation bar.
3. Click **"Choose File"** (or Browse) and select:
   ```
   C:\xampp\htdocs\fintrack\database.sql
   ```
4. Click the **"Import"** button at the bottom of the page.
5. The database `fintrack` and all sample records will be created automatically.

### Step 4: Open FinTrack
Open your browser and navigate to:
```
http://localhost/fintrack/
```

---

## 5. Database Schema & Design

### `expenses` Table
```sql
CREATE TABLE `expenses` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(100) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `payment_method` VARCHAR(30) NOT NULL,
  `expense_date` DATE NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_expense_date` (`expense_date`),
  INDEX `idx_category` (`category`),
  INDEX `idx_payment_method` (`payment_method`)
);
```

### `settings` Table
Key-value configuration store for monthly budget target and preferences:
```sql
CREATE TABLE `settings` (
  `setting_key` VARCHAR(50) PRIMARY KEY,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

---

## 6. Security Features Implemented

1. **Prepared Statements with PDO**: 100% of user-provided query parameters (search strings, dates, amounts, categories, and IDs) are bound using PDO prepared statements to defend against SQL Injection.
2. **Cross-Site Request Forgery (CSRF) Protection**: Cryptographically secure 256-bit random tokens are stored in `$_SESSION` and checked on every POST submission (adding, editing, and deleting expenses).
3. **Cross-Site Scripting (XSS) Sanitization**: All database values and user inputs rendered in HTML or form attributes are sanitized using `htmlspecialchars($string, ENT_QUOTES, 'UTF-8')`.
4. **Strict HTTP Method Enforcement**: Deletions and updates cannot be executed via `GET` requests; direct URL manipulation returns HTTP 405 Method Not Allowed.
5. **Server-Side Type and Range Validation**: Positive monetary values with maximum two decimal places, valid calendar dates, and strict category/payment method whitelist checks.

---

## 7. College Project Demonstration & Test Cases

| Scenario | Steps to Test | Expected Result |
| :--- | :--- | :--- |
| **Add Expense** | Navigate to *Add Expense*, enter "Textbooks", ₹1,450.00, Category: *Education*, Date: Today, Method: *UPI*. Click *Save Expense*. | Successfully redirects to `expenses.php` with a green success alert. The record appears at the top. |
| **Form Validation** | Leave title empty or enter negative amount (e.g. `-50`). Submit form. | Submission is blocked with helpful feedback; valid fields remain pre-filled without data loss. |
| **Live Dashboard** | Return to *Dashboard*. Check *This Month* and *Monthly Count*. | Monthly spending total increases by ₹1,450.00 and transaction count increments by 1. |
| **Edit Expense** | On `expenses.php`, click the edit pencil icon on any record. Change amount and title. Click *Update Expense*. | Record updates in MySQL and reflects across all pages. |
| **Delete Expense** | Click the trash icon on a record. A confirmation modal displays the title and amount. Click *Confirm Delete*. | Modal submits a POST request with CSRF token; the record is permanently removed from the table. |
| **Filtering & Totals** | On `expenses.php`, select Category: *Food & Dining* and click *Apply Filters*. | Only Food & Dining expenses are listed; the banner dynamically computes the exact sum for those records. |
| **Export CSV** | With filters active, click *Export CSV*. | A `.csv` file downloads immediately with the filtered records formatted in UTF-8. |
| **Budget Warning** | Go to *Settings & About*, set Monthly Budget to ₹5,000. Return to Dashboard. | Budget progress bar turns red (100%+) and a prominent budget exceeded alert appears. |
| **Reports & Charts** | Navigate to *Reports & Analytics*. Switch period from *All Time* to *This Month*. | Doughnut and Bar charts re-render dynamically to reflect the selected period. |
| **Print Report** | Click *Print Report* on `reports.php`. | Print preview opens cleanly with navigation, sidebar, and buttons hidden automatically. |

---

## 8. Common Errors & Troubleshooting

1. **"Access denied for user 'root'@'localhost'"**:
   - In standard XAMPP, the default MySQL user is `root` with **no password** (empty).
   - If you set a custom root password during MySQL installation, open `config.php` and set your password in `DB_PASS`.
2. **"Database 'fintrack' does not exist"**:
   - Run the automatic installer at `http://localhost/fintrack/setup_db.php` or import `database.sql` in phpMyAdmin.
3. **Port 3306 Conflict**:
   - If another service (such as standalone MySQL Server 8.0) is already using port 3306, you can either stop that service via `services.msc` or configure XAMPP MySQL to run on port 3307 and update `DB_PORT` in `config.php`.
4. **Blank Page or PHP not executing**:
   - Make sure you are accessing the project via `http://localhost/fintrack/` through Apache, not opening the files directly as `file:///C:/xampp/...`.

---

## 9. Feature Completeness Checklist

- [x] Dashboard with MySQL calculations (Month total, Year total, Transaction count, Avg/Peak)
- [x] Full CRUD operations (Create, Read, Update, Delete)
- [x] Search by title or notes
- [x] Multi-parameter filtering (Category, Method, Dates, Min/Max Amount)
- [x] Server-side SQL sorting and pagination
- [x] Filtered sum dynamic calculation banner
- [x] Chart.js Category Breakdown (Doughnut chart)
- [x] Chart.js 6-Month Continuous Spending Trend (Hybrid Bar + Trendline)
- [x] Chart.js Payment Method Breakdown
- [x] Category Details summary table with progress bars
- [x] CSRF protection and prepared statement SQL injection defense
- [x] Responsive sidebar (collapsible on mobile, fixed on desktop)
- [x] Green, white, and light-gray modern UI palette
- [x] Export filtered expenses to CSV
- [x] Print spending report stylesheet
- [x] Monthly budget configuration and warning alert system
- [x] 1-Click web installer and database schema with sample test data
