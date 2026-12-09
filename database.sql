-- =====================================================================
-- FinTrack — Smart Personal Expense Tracker
-- Database Schema & Sample Records
-- =====================================================================

-- 1. Create Database
CREATE DATABASE IF NOT EXISTS `fintrack`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `fintrack`;

-- 2. Create Expenses Table
DROP TABLE IF EXISTS `expenses`;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Create Settings Table (Key-Value pairs for configurable preferences like monthly budget)
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `setting_key` VARCHAR(50) PRIMARY KEY,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('monthly_budget', '30000.00'),
('app_currency', '₹')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- =====================================================================
-- 4. Sample Test Records (Optional - for testing visualizations & CRUD)
-- All amounts in Indian Rupees (₹) across realistic dates & categories
-- =====================================================================

INSERT INTO `expenses` (`title`, `amount`, `category`, `payment_method`, `expense_date`, `description`) VALUES
-- Current Month Expenses
('Monthly Grocery at Supermarket', 3450.00, 'Food & Dining', 'UPI', CURRENT_DATE(), 'Vegetables, milk, pulses, and pantry essentials'),
('Metro Card Monthly Recharge', 800.00, 'Transportation', 'UPI', CURRENT_DATE() - INTERVAL 1 DAY, 'Daily office transit via Delhi Metro'),
('Electricity Bill Payment', 2150.50, 'Bills & Utilities', 'Bank Transfer', CURRENT_DATE() - INTERVAL 2 DAY, 'Tata Power bill for current billing cycle'),
('Weekend Dinner with Friends', 1850.00, 'Food & Dining', 'Card', CURRENT_DATE() - INTERVAL 3 DAY, 'Barbeque Nation buffet dinner'),
('Online Python & Web Course', 1299.00, 'Education', 'Card', CURRENT_DATE() - INTERVAL 5 DAY, 'Udemy certificate course on Fullstack PHP'),
('Medicine and Health Checkup', 950.00, 'Healthcare', 'Cash', CURRENT_DATE() - INTERVAL 6 DAY, 'Vitamins, cough syrup, and doctor consultation fee'),
('Movie Tickets & Popcorn', 750.00, 'Entertainment', 'UPI', CURRENT_DATE() - INTERVAL 8 DAY, 'IMAX ticket at PVR Cinema'),
('New Formal Shoes', 2499.00, 'Shopping', 'Card', CURRENT_DATE() - INTERVAL 10 DAY, 'Woodland formal leather shoes for college/office'),
('Fuel Refill for Bike', 650.00, 'Transportation', 'UPI', CURRENT_DATE() - INTERVAL 12 DAY, 'Full tank petrol at Indian Oil pump'),

-- Previous Month Expenses (Month - 1)
('Broadband Fiber Internet Bill', 999.00, 'Bills & Utilities', 'UPI', CURRENT_DATE() - INTERVAL 1 MONTH - INTERVAL 2 DAY, 'Airtel Xstream Fiber 100 Mbps'),
('Weekly Vegetable Market', 1120.00, 'Food & Dining', 'Cash', CURRENT_DATE() - INTERVAL 1 MONTH - INTERVAL 5 DAY, 'Fresh organic vegetables from local mandi'),
('Train Tickets to Home', 1450.00, 'Travel', 'Bank Transfer', CURRENT_DATE() - INTERVAL 1 MONTH - INTERVAL 10 DAY, 'IRCTC Tatkal 3AC reservation'),
('Books & Stationery for Semester', 1650.00, 'Education', 'UPI', CURRENT_DATE() - INTERVAL 1 MONTH - INTERVAL 14 DAY, 'Database Management and Algorithms textbooks'),
('Dining Out at Haldirams', 680.00, 'Food & Dining', 'Cash', CURRENT_DATE() - INTERVAL 1 MONTH - INTERVAL 18 DAY, 'Chhole bhature and sweets'),
('Sneakers from Myntra', 1999.00, 'Shopping', 'UPI', CURRENT_DATE() - INTERVAL 1 MONTH - INTERVAL 22 DAY, 'Puma running sneakers during seasonal sale'),

-- Month - 2 Expenses
('Mobile Postpaid Bill', 499.00, 'Bills & Utilities', 'UPI', CURRENT_DATE() - INTERVAL 2 MONTH - INTERVAL 3 DAY, 'Jio postpaid family plan'),
('Ola / Uber Rides to Airport', 850.00, 'Transportation', 'Card', CURRENT_DATE() - INTERVAL 2 MONTH - INTERVAL 8 DAY, 'Cab fare to Indira Gandhi International Airport'),
('Weekend Getaway Hotel Stay', 4200.00, 'Travel', 'Bank Transfer', CURRENT_DATE() - INTERVAL 2 MONTH - INTERVAL 12 DAY, '2-night resort stay in Rishikesh'),
('Dental Cleaning & Scaling', 1200.00, 'Healthcare', 'UPI', CURRENT_DATE() - INTERVAL 2 MONTH - INTERVAL 16 DAY, 'Routine dental visit'),
('Concert & Music Fest Ticket', 1500.00, 'Entertainment', 'Card', CURRENT_DATE() - INTERVAL 2 MONTH - INTERVAL 20 DAY, 'Local acoustic live band night'),

-- Month - 3 Expenses
('Grocery & Household Cleaning', 2900.00, 'Food & Dining', 'UPI', CURRENT_DATE() - INTERVAL 3 MONTH - INTERVAL 4 DAY, 'D-Mart monthly shopping'),
('Annual Domain & Cloud Hosting', 3200.00, 'Bills & Utilities', 'Card', CURRENT_DATE() - INTERVAL 3 MONTH - INTERVAL 11 DAY, 'Hostinger cloud server annual renewal'),
('Bus Pass for College Commute', 600.00, 'Transportation', 'Cash', CURRENT_DATE() - INTERVAL 3 MONTH - INTERVAL 15 DAY, 'Monthly city transit pass'),
('New Wireless Earbuds', 2199.00, 'Shopping', 'UPI', CURRENT_DATE() - INTERVAL 3 MONTH - INTERVAL 25 DAY, 'boAt Airdopes with active noise cancellation'),

-- Month - 4 Expenses
('Electricity Bill (Summer Peak)', 3100.00, 'Bills & Utilities', 'Bank Transfer', CURRENT_DATE() - INTERVAL 4 MONTH - INTERVAL 5 DAY, 'AC usage during peak summer month'),
('Family Birthday Party Celebration', 3800.00, 'Food & Dining', 'Card', CURRENT_DATE() - INTERVAL 4 MONTH - INTERVAL 14 DAY, 'Catering and cake order'),
('Vehicle Service and Oil Change', 1750.00, 'Transportation', 'UPI', CURRENT_DATE() - INTERVAL 4 MONTH - INTERVAL 22 DAY, 'Annual bike servicing at authorized service center'),

-- Month - 5 Expenses
('Cookware and Kitchen Essentials', 1890.00, 'Shopping', 'UPI', CURRENT_DATE() - INTERVAL 5 MONTH - INTERVAL 7 DAY, 'Non-stick pan and kitchen knives set'),
('Pharmacy Medicines', 450.00, 'Healthcare', 'Cash', CURRENT_DATE() - INTERVAL 5 MONTH - INTERVAL 16 DAY, 'First aid kit and allergy medication'),
('OTT Subscription Bundle', 799.00, 'Entertainment', 'Card', CURRENT_DATE() - INTERVAL 5 MONTH - INTERVAL 24 DAY, 'Netflix and Hotstar monthly plans');
