-- FINDIT – University Lost & Found Management System Database Schema
CREATE DATABASE IF NOT EXISTS `findit_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `findit_db`;

-- 1. Categories Table
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Users Table
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Items Table
CREATE TABLE IF NOT EXISTS `items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `type` ENUM('lost', 'found') NOT NULL,
  `category_id` INT NOT NULL,
  `location` VARCHAR(150) NOT NULL,
  `date_lost_found` DATE NOT NULL,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `contact_info` VARCHAR(255) NOT NULL,
  `status` ENUM('active', 'returned') DEFAULT 'active',
  `user_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Messages Table
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `item_id` INT NOT NULL,
  `sender_id` INT NOT NULL,
  `receiver_id` INT NOT NULL,
  `message_text` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`item_id`) REFERENCES `items`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Admin Table
CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- INDEXES FOR PERFORMANCE
CREATE INDEX idx_items_type ON items(type);
CREATE INDEX idx_items_status ON items(status);
CREATE INDEX idx_items_category ON items(category_id);

-- SEED DATA
-- Seed Categories
INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Mobile Phones'),
(2, 'Watches'),
(3, 'Wallets'),
(4, 'ID Cards'),
(5, 'Keys'),
(6, 'Bags'),
(7, 'Laptops'),
(8, 'Earbuds'),
(9, 'Others')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Seed Users (Password is 'password' for all sample users)
-- bcrypt hash for 'password': $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`) VALUES
(1, 'Alex Mercer', 'alex.mercer@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '555-0199'),
(2, 'Sarah Connor', 'sarah.connor@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '555-0142'),
(3, 'Bruce Wayne', 'bruce.wayne@university.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '555-1939')
ON DUPLICATE KEY UPDATE email=VALUES(email);

-- Seed Admins (Password is 'password' for admin)
INSERT INTO `admin` (`id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE username=VALUES(username);

-- Seed Items
INSERT INTO `items` (`id`, `title`, `description`, `type`, `category_id`, `location`, `date_lost_found`, `image_path`, `contact_info`, `status`, `user_id`) VALUES
(1, 'iPhone 13 Pro Max', 'Space Grey iPhone 13 Pro Max with a black silicone case. Lost near the Library study area.', 'lost', 1, 'Main Library, 2nd Floor', '2026-06-10', NULL, 'Contact via internal messages or call 555-0199', 'active', 1),
(2, 'Leather Wallet', 'Brown leather Tommy Hilfiger wallet. Contains student ID card, some cash, and bus pass.', 'lost', 3, 'Student Union Cafeteria', '2026-06-12', NULL, 'Email alex.mercer@university.edu', 'active', 1),
(3, 'Sony WF-1000XM4 Earbuds', 'Found a pair of black Sony wireless earbuds inside their charging case on a desk in Hall C.', 'found', 8, 'Lecture Hall C', '2026-06-13', NULL, 'Sarah Connor, Hall C Lab Assistant', 'active', 2),
(4, 'Dell XPS 13 Laptop', 'Found a silver Dell laptop left on the table. Handed over to security desk.', 'found', 7, 'Engineering Building Block B', '2026-06-14', NULL, 'Call 555-0142 or visit Block B Security', 'returned', 2),
(5, 'Keys with Red Keychain', 'Found a set of 3 keys with a red Ferrari keychain near the basketball court.', 'found', 5, 'Sports Complex Gymnasium', '2026-06-14', NULL, 'Find me at the gym office', 'active', 3)
ON DUPLICATE KEY UPDATE title=VALUES(title);

-- Seed Messages
INSERT INTO `messages` (`id`, `item_id`, `sender_id`, `receiver_id`, `message_text`) VALUES
(1, 3, 1, 2, 'Hi Sarah, I think those Sony earbuds are mine! I lost them in Hall C on Friday afternoon. Can we meet so I can verify? Thanks!'),
(2, 3, 2, 1, 'Sure Alex. I will be at the Hall C Lab from 10 AM to 2 PM tomorrow. Please bring your phone to show that it pairs with them!')
ON DUPLICATE KEY UPDATE message_text=VALUES(message_text);
