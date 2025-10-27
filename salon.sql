-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Apr 01, 2025 at 10:01 AM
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
-- Database: `salon`
--

-- --------------------------------------------------------

--
-- Table structure for table `availability`
--

CREATE TABLE `availability` (
  `id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `month` varchar(50) NOT NULL,
  `day` int(11) NOT NULL,
  `time` varchar(50) NOT NULL,
  `available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `availability`
--

INSERT INTO `availability` (`id`, `staff_id`, `month`, `day`, `time`, `available`, `created_at`) VALUES
(5, 14, 'March', 23, '9:00 AM', 1, '2025-03-24 00:35:57'),
(9, 3, 'March', 29, '9:00 AM', 1, '2025-03-29 16:41:37'),
(10, 3, 'March', 29, '3:00 PM', 1, '2025-03-29 16:41:46'),
(11, 21, 'March', 29, '9:00 AM', 0, '2025-03-29 16:43:30'),
(12, 21, 'March', 29, '2:00 PM', 1, '2025-03-29 16:43:36'),
(13, 23, 'March', 31, '9:00 AM', 1, '2025-03-31 15:19:08'),
(14, 23, 'April', 1, '2:30 PM', 1, '2025-03-31 15:19:25'),
(15, 22, 'March', 31, '9:30 AM', 0, '2025-03-31 15:29:06'),
(16, 22, 'March', 31, '3:00 PM', 0, '2025-03-31 15:29:13'),
(17, 21, 'April', 1, '10:30 AM', 0, '2025-03-31 22:50:28');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `booking_date` datetime NOT NULL,
  `status` enum('pending','confirmed','cancelled') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `service_id`, `staff_id`, `booking_date`, `status`, `notes`, `created_at`) VALUES
(31, 3, 6, 21, '2025-03-29 14:00:00', 'confirmed', NULL, '2025-03-29 16:45:27'),
(32, 21, 6, 21, '2025-03-29 09:00:00', 'cancelled', NULL, '2025-03-29 16:51:21'),
(33, 3, 7, 22, '2025-03-31 15:00:00', 'confirmed', NULL, '2025-03-31 19:24:27'),
(34, 3, 7, 22, '2025-03-31 09:30:00', 'pending', NULL, '2025-03-31 19:58:50'),
(35, 3, 6, 21, '2025-05-01 10:30:00', 'pending', NULL, '2025-03-31 22:51:13');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `token`, `expires_at`) VALUES
(1, 'cjfrancisco816@gmail.com', '939ccf7fe3d63e0b707827a79c90a0d1', '2025-03-27 07:48:32'),
(2, 'cjfrancisco816@gmail.com', '29285e0b1a1afabfebdd6a893410e4c6', '2025-03-27 07:51:12'),
(3, 'cjfrancisco816@gmail.com', 'edd178d91f329a5c690daefa1806096d', '2025-03-27 08:00:17'),
(4, 'cjfrancisco816@gmail.com', '432f96b83a6519a74a048f21ad8187c2', '2025-03-27 08:00:49'),
(5, 'cjfrancisco816@gmail.com', '7fee94c846c50fb217999d229ca9a4ae', '2025-03-27 08:01:10'),
(6, 'cjfrancisco816@gmail.com', 'e97cf77dc050aa9bd5167bc40f300e69', '2025-03-27 08:01:17'),
(7, 'cjfrancisco816@gmail.com', '2542ab430f56cc8af69636039dc39906', '2025-03-27 08:02:27'),
(8, 'cjfrancisco816@gmail.com', '6ba014daee06255fdf30658179f0b9de', '2025-03-27 08:03:34'),
(9, 'cjfrancisco816@gmail.com', 'fbad450d1b8450d0a9e4f4e4de48b875', '2025-03-27 08:03:44');

-- --------------------------------------------------------

--
-- Table structure for table `resources`
--

CREATE TABLE `resources` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `available_days` varchar(255) NOT NULL,
  `available_time` varchar(255) NOT NULL,
  `staff` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `price` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resources`
--

INSERT INTO `resources` (`id`, `name`, `available_days`, `available_time`, `staff`, `created_at`, `price`) VALUES
(6, 'Pedicure', 'Mon-Thu', '9am-4pm', 'Pauline', '2025-03-24 14:21:57', 180.00),
(7, 'Haircut', 'Mon-Wed', '8am-3pm', 'Russel', '2025-03-24 14:22:30', 50.00),
(9, 'Waxing', 'Mon-Thu', '4pm', 'Carl', '2025-03-29 15:22:11', 150.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff','client') NOT NULL DEFAULT 'client',
  `created_at` datetime DEFAULT current_timestamp(),
  `blocked` tinyint(1) NOT NULL DEFAULT 0,
  `bio` text DEFAULT '',
  `expertise` varchar(255) DEFAULT '',
  `status` enum('active','inactive') DEFAULT 'active',
  `reset_token_hash` varchar(64) DEFAULT NULL,
  `reset_token_expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `password`, `role`, `created_at`, `blocked`, `bio`, `expertise`, `status`, `reset_token_hash`, `reset_token_expires_at`) VALUES
(3, 'John Russel', 'client@gmail.com', '$2y$10$4gmzs2RjN7ofRXKoYyYimOtA25nh6C0FFDc9A3tDK/05lgHd4idIS', 'client', '2025-03-23 15:01:38', 0, '', '', 'active', NULL, NULL),
(14, 'hisandher', 'hisandhersalons@gmail.com', '$2y$10$fXphJIbNCjo7x/muYo0GLOVWH7WBkQr/mHIJ8aibCFGkTatb5HrVS', 'admin', '2025-03-23 16:40:12', 0, '', '', 'active', NULL, NULL),
(18, 'cj', 'cj@gmail.com', '$2y$10$HG4JuYNHZPKPMOVAKSTKoud5C5uIcUfWA2yBac9cduECHRTwhepXC', 'client', '2025-03-24 15:08:33', 1, '', '', 'active', NULL, NULL),
(21, 'Pauline Joy', 'pauline@gmail.com', '$2y$10$2s.GdxCfq0B31zH2CErY/.FQLQx8YWUmXnqeLqxdKVU75JGbXNXmu', 'staff', '2025-03-29 15:40:52', 0, '', 'Pedicure', 'active', NULL, NULL),
(22, 'John Russel', 'russel@gmail.com', '$2y$10$nYKTe87OEgPB5UHOCfOZFuoWUR3mCyioK8e8U69WXRb2orRmhV4Y.', 'staff', '2025-03-29 15:47:41', 0, '', 'Haircut', 'active', NULL, NULL),
(23, 'Carl joseph', 'carl@gmail.com', '$2y$10$0N8Y1IZva8qJ.yDf67wPPeakKc3G334fb64kXroh.bx3IJ4a6Bt1e', 'staff', '2025-03-31 14:41:52', 0, '', 'Waxing', 'active', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `availability`
--
ALTER TABLE `availability`
  ADD PRIMARY KEY (`id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_bookings_date` (`booking_date`),
  ADD KEY `bookings_ibfk_3` (`staff_id`),
  ADD KEY `fk_bookings_resources` (`service_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resources`
--
ALTER TABLE `resources`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `reset_token_hash` (`reset_token_hash`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `availability`
--
ALTER TABLE `availability`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `resources`
--
ALTER TABLE `resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `availability`
--
ALTER TABLE `availability`
  ADD CONSTRAINT `availability_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_bookings_resources` FOREIGN KEY (`service_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;