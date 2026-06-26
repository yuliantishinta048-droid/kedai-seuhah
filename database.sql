-- Kedai Seuhah Database Schema & Seed Data
-- For use with XAMPP MySQL

CREATE DATABASE IF NOT EXISTS `kedai_seuhah`;
USE `kedai_seuhah`;

-- 1. USERS
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. CATEGORIES
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL,
  `slug` VARCHAR(50) UNIQUE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. MENUS
CREATE TABLE IF NOT EXISTS `menus` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `category_id` INT DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `image` VARCHAR(255) DEFAULT 'default-menu.jpg',
  `is_available` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. DINING_TABLES
CREATE TABLE IF NOT EXISTS `dining_tables` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `table_number` VARCHAR(10) UNIQUE NOT NULL,
  `status` ENUM('empty', 'occupied') DEFAULT 'empty',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. ORDERS
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(25) UNIQUE NOT NULL,
  `table_id` INT DEFAULT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `total_price` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Menunggu', 'Diproses', 'Siap Diambil', 'Selesai') DEFAULT 'Menunggu',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`table_id`) REFERENCES `dining_tables` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. ORDER_ITEMS
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `menu_id` INT DEFAULT NULL,
  `quantity` INT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. PAYMENTS
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `method` ENUM('QRIS', 'Cash') NOT NULL,
  `status` ENUM('Pending', 'Success', 'Failed') DEFAULT 'Pending',
  `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. SETTINGS
CREATE TABLE IF NOT EXISTS `settings` (
  `key_name` VARCHAR(50) PRIMARY KEY,
  `value_text` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ==========================================
-- SEED DATA
-- ==========================================

-- Seed Admin User (username: admin, password: password123)
INSERT INTO `users` (`id`, `username`, `password`, `name`) VALUES
(1, 'admin', '$2y$10$n3SFoY.evvSKIoqruTnFaeUdRTwvoqOXmOuQP0x4m6POsa3X1ENM2', 'Administrator Kedai Seuhah')
ON DUPLICATE KEY UPDATE `username`=`username`;

-- Seed Categories
INSERT INTO `categories` (`id`, `name`, `slug`) VALUES
(1, 'Makanan', 'makanan'),
(2, 'Minuman', 'minuman'),
(3, 'Snack', 'snack')
ON DUPLICATE KEY UPDATE `slug`=`slug`;

-- Seed Menus
INSERT INTO `menus` (`id`, `category_id`, `name`, `description`, `price`, `image`, `is_available`) VALUES
-- Makanan
(1, 1, 'Ayam Geprek Seuhah Lvl 5', 'Ayam goreng renyah krispi digeprek kasar dengan cabai rawit merah segar level 5 mampus.', 18000.00, 'ayam_geprek.png', 1),
(2, 1, 'Mie Goreng Seuhah Rempah', 'Mie goreng tebal dengan bumbu rempah pedas rahasia, daun jeruk, dan taburan cabai rawit.', 15000.00, 'mie_goreng.png', 1),
(3, 1, 'Bakso Mercon Seuhah', 'Bakso sapi urat premium diisi cabai rawit ulek pedas, disajikan dengan kuah kaldu hangat.', 20000.00, 'bakso_mercon.png', 1),
(4, 1, 'Nasi Goreng Cabe Ijo', 'Nasi goreng aromatik dengan bumbu cabai hijau pedas gurih ditambah telur ceplok dan kerupuk.', 17000.00, 'nasi_goreng_ijo.png', 1),
-- Minuman
(5, 2, 'Es Teh Manis Selasih', 'Es teh manis dingin menyegarkan dengan tambahan biji selasih untuk meredakan seuhah.', 5000.00, 'es_teh_selasih.png', 1),
(6, 2, 'Es Jeruk Peras Murni', 'Perasan jeruk nipis dan jeruk manis segar murni dengan gula pasir asli dan es batu.', 8000.00, 'es_jeruk.png', 1),
(7, 2, 'Soda Gembira Seuhah', 'Soda Fanta merah segar dipadu susu kental manis putih yang legit dan es kristal.', 12000.00, 'soda_gembira.png', 1),
(8, 2, 'Es Liang Teh Herbal', 'Teh herbal tradisional Tiongkok dingin, meredakan panas dalam akibat makanan pedas.', 7000.00, 'es_liang_teh.png', 1),
-- Snack
(9, 3, 'Cireng Rujak Gila', 'Cireng kenyal garing diluar dicocol dengan kuah saus bumbu rujak pedas manis kental.', 10000.00, 'cireng_rujak.png', 1),
(10, 3, 'Kentang Goreng Keju Pedas', 'Kentang goreng renyah potongan besar dengan taburan bubuk keju gurih dan bubuk cabai.', 12000.00, 'kentang_goreng.png', 1),
(11, 3, 'Tahu Cabe Garam', 'Tahu sutra digoreng tepung renyah ditumis kering dengan cabai rawit, bawang putih, dan garam.', 11000.00, 'tahu_cabe_garam.png', 1)
ON DUPLICATE KEY UPDATE `name`=`name`;

-- Seed Dining Tables
INSERT INTO `dining_tables` (`id`, `table_number`, `status`) VALUES
(1, '1', 'empty'),
(2, '2', 'empty'),
(3, '3', 'empty'),
(4, '4', 'empty'),
(5, '5', 'empty')
ON DUPLICATE KEY UPDATE `table_number`=`table_number`;

-- Seed Default Settings
INSERT INTO `settings` (`key_name`, `value_text`) VALUES
('restaurant_name', 'Kedai Seuhah'),
('restaurant_address', 'Jl. Pedas Gila No. 66, Bandung'),
('qris_image', 'uploads/qris/qris-current.png')
ON DUPLICATE KEY UPDATE `value_text`=`value_text`;
