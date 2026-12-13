-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- ============================================================
-- TERRA STRIDES DATABASE (terra_strides_db)
-- This file is the backup / export of the whole database.
-- Tables: inquiries, orders, products, users
-- Import this file in phpMyAdmin to recreate the database.
-- ============================================================
--
-- Host: 127.0.0.1
-- Generation Time: Dec 11, 2026 at 07:41 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `terra_strides_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `inquiries`
-- Stores every message sent through the "Send us an inquiry" form.
--
CREATE TABLE `inquiries` (
  `inquiry_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
-- One row per checkout. Links a user to a product.
-- user_id becomes NULL if the user account is deleted (ON DELETE SET NULL).
--
CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `address` text NOT NULL,
  `selected_color` varchar(30) NOT NULL,
  `selected_size` varchar(10) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `card_last4` varchar(4) NOT NULL,
  `order_status` enum('Pending','Payment Confirming','Processing','Out for Delivery','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
-- The one existing test order (customer "fred", product 6, size 42).
--
INSERT INTO `orders` (`order_id`, `user_id`, `product_id`, `customer_name`, `phone`, `address`, `selected_color`, `selected_size`, `total_amount`, `card_last4`, `order_status`, `created_at`) VALUES
(1, NULL, 6, 'fred', '+63 96767676767', '28 Nenita', 'black', '42', 150.00, '0000', 'Pending', '2026-11-29 20:42:18');

-- --------------------------------------------------------

--
-- Table structure for table `products`
-- One row per sneaker. Two colors per product, and each color has its own image path.
--
CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text NOT NULL,
  `color1_code` varchar(30) NOT NULL,
  `color1_img` varchar(255) NOT NULL,
  `color2_code` varchar(30) NOT NULL,
  `color2_img` varchar(255) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 20
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
-- The six sample sneakers shown on the website.
--
INSERT INTO `products` (`product_id`, `title`, `price`, `description`, `color1_code`, `color1_img`, `color2_code`, `color2_img`, `stock`) VALUES
(1, 'AIR JORDAN', 180.00, 'A classic leather high-top with a supportive ankle.', 'red', './img/Jordan.png', 'black', './img/Jordan2.png', 15),
(2, 'LEBRON', 200.00, 'A knit upper and plush cushioning give this signature basketball shoe a secure, comfortable feel.', 'black', './img/Lebron.png', 'white', './img/Lebron2.png', 12),
(3, 'KOBE', 180.00, 'A close-fitting signature design made for lightweight comfort and controlled movement on court.', 'purple', './img/Kobe.png', 'black', './img/Kobe2.png', 10),
(4, 'KYRIE', 130.00, 'A secure midfoot fit and grippy outsole support quick cuts and changes of direction.', 'pink', './img/Kyrie.png', 'yellow', './img/Kyrie2.png', 18),
(5, 'CURRY', 160.00, 'A breathable, lightweight basketball shoe with a grippy outsole for court movement.', 'blue', './img/Curry.png', 'white', './img/Curry2.png', 14),
(6, 'DURANT', 150.00, 'A versatile signature basketball shoe with a supportive fit and responsive court feel.', 'black', './img/Durant.png', 'red', './img/Durant2.png', 15);

-- --------------------------------------------------------

--
-- Table structure for table `users`
-- One row per account. password_hash stores the secure hash, never the plain password.
-- is_admin: 0 = normal customer, 1 = admin (can open admin.php).
--
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_admin` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
-- User 1 and 2 are normal customers.
-- User 3 is the admin account: admin@terrastrides.com / admin123
--
INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `created_at`, `is_admin`) VALUES
(1, 'Pogi Wow', 'example@gmail.com', '$2y$10$wTqIrlrsMYwFZjdUKs3eUeBjpgSWr1IRgWO.UfFDCJKVRhzHbjgzu', '2026-11-29 20:44:00', 0),
(2, 'fred', 'wow@gmail.com', '$2y$10$i1.q47O2wwpu1JyoOOXtNujBNWQam589kxStF./a0n9U3sxQwKhKm', '2026-12-11 18:14:23', 0),
(3, 'Terra Admin', 'admin@terrastrides.com', '$2y$10$7boFtl6eO9QInskR5WtC.e8AfzOhZDRWppMBdaRXzuRTsqXhEa/Pe', '2026-12-11 18:35:33', 1);

--
-- Indexes for dumped tables
-- Primary keys uniquely identify each row.
-- The users email index is UNIQUE, so two accounts cannot share an email.
--

--
-- Indexes for table `inquiries`
--
ALTER TABLE `inquiries`
  ADD PRIMARY KEY (`inquiry_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
-- Tells MySQL the next ID number to give to a new row.
--

--
-- AUTO_INCREMENT for table `inquiries`
--
ALTER TABLE `inquiries`
  MODIFY `inquiry_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
-- Foreign keys connect orders to users and products.
-- Deleting a user keeps their orders (user_id becomes NULL).
-- Deleting a product that has orders is BLOCKED by orders_ibfk_2.
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
