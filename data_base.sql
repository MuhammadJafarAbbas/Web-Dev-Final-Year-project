-- Create database
CREATE DATABASE IF NOT EXISTS `visakh_db`;
USE `visakh_db`;

-- Users table (customers, staff, admin)
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text,
  `user_type` enum('admin','staff','customer') NOT NULL DEFAULT 'customer',
  `loyalty_points` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
);

-- Staff permissions table
CREATE TABLE `staff_permissions` (
  `user_id` int(11) NOT NULL,
  `can_manage_menu` tinyint(1) DEFAULT 0,
  `can_manage_inventory` tinyint(1) DEFAULT 0,
  `can_manage_expenses` tinyint(1) DEFAULT 0,
  `can_view_reports` tinyint(1) DEFAULT 0,
  `can_manage_orders` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- Menu items table
CREATE TABLE `menu_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `stock_quantity` int(11) DEFAULT 50,
  `low_stock_alert` int(11) DEFAULT 5,
  `status` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);

-- Orders table
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `assigned_staff_id` int(11) DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('Pending','Preparing','Ready','Completed','Cancelled') DEFAULT 'Pending',
  `payment_method` enum('Cash','JazzCash','EasyPaisa') NOT NULL,
  `payment_status` enum('Pending','Paid') DEFAULT 'Pending',
  `invoice_number` varchar(50) UNIQUE,
  `loyalty_points_earned` int(11) DEFAULT 0,
  `loyalty_points_used` int(11) DEFAULT 0,
  `delivery_address` text,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`customer_id`) REFERENCES `users`(`id`),
  FOREIGN KEY (`assigned_staff_id`) REFERENCES `users`(`id`)
);

-- Order items table
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `menu_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`menu_id`) REFERENCES `menu_items`(`id`)
);

-- Feedback table
CREATE TABLE `feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `rating` int(11) CHECK (`rating` >= 1 AND `rating` <= 5),
  `comment` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`customer_id`) REFERENCES `users`(`id`)
);

-- Expenses table
CREATE TABLE `expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `expense_date` date NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text,
  `amount` decimal(10,2) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
);

-- Insert default admin account
INSERT INTO `users` (`username`, `email`, `password`, `full_name`, `phone`, `user_type`) VALUES
('admin', 'admin@visakh.com', '$2y$10$YourHashedPasswordHere', 'Admin User', '03001234567', 'admin');

-- Insert sample staff account
INSERT INTO `users` (`username`, `email`, `password`, `full_name`, `phone`, `user_type`) VALUES
('staff', 'staff@visakh.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Staff Member', '03111234567', 'staff');

-- Set staff permissions
INSERT INTO `staff_permissions` (`user_id`, `can_manage_menu`, `can_manage_inventory`, `can_manage_expenses`, `can_view_reports`, `can_manage_orders`) VALUES
(2, 0, 0, 0, 1, 1);

-- Insert menu items (all provided items)
INSERT INTO `menu_items` (`name`, `category`, `description`, `price`, `stock_quantity`) VALUES
('Samosa (Aloo)', 'Chaat', 'Crispy samosa filled with spiced potatoes', 60.00, 100),
('Chicken Samosa', 'Chaat', 'Crispy samosa with chicken filling', 70.00, 100),
('Golgappy (6pcs)', 'Chaat', 'Traditional golgappa with spicy water', 160.00, 80),
('Dahi Bhally', 'Chaat', 'Lentil dumplings in yogurt sauce', 160.00, 75),
('Chicken Karahi (Half)', 'Karahi', 'Half portion of spicy chicken karahi', 1050.00, 50),
('Chicken Karahi (Full)', 'Karahi', 'Full portion of spicy chicken karahi', 2000.00, 40),
('Mutton Karahi (Half)', 'Karahi', 'Half portion of tender mutton karahi', 2350.00, 30),
('Tikka Boti (4pcs)', 'BBQ', '4 pieces of grilled chicken tikka boti', 350.00, 60),
('Malai Boti (4pcs)', 'BBQ', '4 pieces of creamy malai boti', 450.00, 60),
('Reshmi Kebab (4pcs)', 'BBQ', '4 pieces of soft reshmi kebab', 420.00, 55),
('BBQ Platter 1', 'BBQ', 'Assorted BBQ platter including various items', 2800.00, 30),
('Visakh Riwayati Sobat', 'Sobat', 'Traditional Visakh special sobat', 600.00, 45),
('Premium Sobat', 'Sobat', 'Premium quality sobat with special ingredients', 4500.00, 20);
