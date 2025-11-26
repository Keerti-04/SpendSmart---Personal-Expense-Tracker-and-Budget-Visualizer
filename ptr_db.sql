-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 26, 2025 at 07:47 AM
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
-- Database: `ptr_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `budgets`
--

CREATE TABLE `budgets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT 0,
  `period` enum('week','month','year') DEFAULT 'month',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `month` int(11) NOT NULL,
  `budget_amount` decimal(10,2) NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `budgets`
--

INSERT INTO `budgets` (`id`, `user_id`, `category_id`, `period`, `start_date`, `end_date`, `month`, `budget_amount`, `is_default`) VALUES
(4, 1, 3, 'month', '2025-11-01', '2025-11-30', 11, 7000.00, 0),
(5, 1, 4, 'month', '2025-11-01', '2025-11-30', 11, 5000.00, 0),
(6, 1, 10, 'month', '2025-11-01', '2025-11-30', 11, 5000.00, 0),
(7, 1, 13, 'month', '2025-11-01', '2025-11-30', 11, 3000.00, 0);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `type` enum('income','expense') NOT NULL DEFAULT 'expense'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `user_id`, `category_name`, `type`) VALUES
(2, 1, 'Salary', 'income'),
(3, 1, 'Travel', 'expense'),
(4, 1, 'Shopping', 'expense'),
(5, 1, 'Food', 'expense'),
(6, 1, 'Rent', 'expense'),
(8, 1, 'Freelance', 'income'),
(10, 1, 'Entertainment', 'expense'),
(11, 1, 'Groceries', 'expense'),
(12, 1, 'Freelance Project', 'income'),
(13, 1, 'Utilities', 'expense'),
(14, 1, 'Transportation', 'expense'),
(15, 1, 'Healthcare', 'expense'),
(16, 1, 'Education', 'expense');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `type` enum('income','expense') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `user_id`, `category_id`, `type`, `amount`, `date`, `note`) VALUES
(1, 1, 2, 'income', 50000.00, '2025-11-18', ''),
(2, 1, 3, 'expense', 200.00, '2025-11-18', ''),
(3, 1, 4, 'expense', 1500.00, '2025-11-02', ''),
(4, 1, 6, 'expense', 15000.00, '2025-11-25', ''),
(5, 1, 10, 'expense', 3500.00, '2025-11-25', 'Hangout with Friends'),
(6, 1, 4, 'expense', 2500.00, '2025-11-23', 'For the fest'),
(7, 1, 11, 'expense', 500.00, '2024-11-25', 'Weekly shopping'),
(8, 1, 2, 'income', 50000.00, '2024-11-01', 'Monthly salary'),
(9, 1, 10, 'expense', 1500.00, '2024-11-20', 'Movie and dinner'),
(10, 1, 12, 'income', 10000.00, '2024-11-18', 'Freelance work'),
(11, 1, 13, 'expense', 2000.00, '2024-11-15', 'Electricity and water'),
(12, 1, 11, 'expense', 500.00, '2025-11-25', 'Weekly shopping'),
(13, 1, 2, 'income', 50000.00, '2025-11-01', 'Monthly salary'),
(14, 1, 10, 'expense', 1500.00, '2025-11-20', 'Movie and dinner'),
(15, 1, 12, 'income', 10000.00, '2025-11-18', 'Freelance work'),
(18, 1, 6, 'expense', 2500.00, '2025-10-26', ''),
(19, 1, 11, 'expense', 2500.00, '2025-10-01', 'Weekly grocery shopping'),
(20, 1, 14, 'expense', 800.00, '2025-10-05', 'Fuel and parking'),
(21, 1, 10, 'expense', 1200.00, '2025-10-10', 'Movie tickets and dinner'),
(22, 1, 13, 'expense', 3500.00, '2025-10-15', 'Electricity and water bill'),
(23, 1, 15, 'expense', 1500.00, '2025-10-20', 'Medical checkup'),
(24, 1, 4, 'expense', 3000.00, '2025-10-25', 'Clothing and accessories'),
(25, 1, 5, 'expense', 1800.00, '2025-10-08', 'Restaurant meals'),
(26, 1, 16, 'expense', 2500.00, '2025-10-12', 'Online course fees'),
(27, 1, 13, 'expense', 2000.00, '2025-11-26', '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `alert_threshold` int(11) DEFAULT 80
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `alert_threshold`) VALUES
(1, 'kruthi@gmail.com', '$2y$10$FGOzluJsW6wGxVN9AxNT.OHbZboUSxqBwXJ2oBhhYyPPjytwHoaHe', 75);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `budgets`
--
ALTER TABLE `budgets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_month_category_unique` (`user_id`,`category_id`,`month`),
  ADD KEY `idx_user_cat_period` (`user_id`,`category_id`,`period`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_cat_unique` (`user_id`,`category_name`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `budgets`
--
ALTER TABLE `budgets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
