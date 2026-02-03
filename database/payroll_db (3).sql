-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 03, 2026 at 08:20 AM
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
-- Database: `payroll_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `applicants`
--

CREATE TABLE `applicants` (
  `Applicant_ID` int(11) NOT NULL,
  `First_Name` varchar(50) NOT NULL,
  `Middle_Name` varchar(50) DEFAULT NULL,
  `Last_Name` varchar(50) NOT NULL,
  `Name_Extension` varchar(10) DEFAULT NULL,
  `Email` varchar(100) NOT NULL,
  `Phone_Number` varchar(20) NOT NULL,
  `Position` varchar(50) NOT NULL,
  `Preferred_Location` varchar(50) DEFAULT NULL,
  `Resume_Path` varchar(255) NOT NULL,
  `Additional_Info` text DEFAULT NULL,
  `Application_Date` timestamp NOT NULL DEFAULT current_timestamp(),
  `Status` enum('New','Contacted','Interview Scheduled','Hired','Not Qualified') NOT NULL DEFAULT 'New',
  `Reviewed` tinyint(1) NOT NULL DEFAULT 0,
  `Last_Modified` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applicants`
--

INSERT INTO `applicants` (`Applicant_ID`, `First_Name`, `Middle_Name`, `Last_Name`, `Name_Extension`, `Email`, `Phone_Number`, `Position`, `Preferred_Location`, `Resume_Path`, `Additional_Info`, `Application_Date`, `Status`, `Reviewed`, `Last_Modified`) VALUES
(1, 'Test', 'Test', 'Test', 'Jr.', 'test@gmail.com', '09565288450', 'Security Guard', 'Laguna', 'uploads/resumes/1766035175_Test_Test_resume.pdf', 'TEST', '2025-12-18 05:19:35', 'New', 0, '2025-12-18 05:19:35');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `phone`, `subject`, `message`, `status`, `created_at`) VALUES
(1, 'test name', 'test@gmail.com', '09565299475', 'test subject', 'test message', 0, '2025-12-18 06:07:45');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `employee_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `location_rate_id` int(10) UNSIGNED DEFAULT NULL,
  `employee_code` varchar(20) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `name_extension` varchar(10) DEFAULT NULL,
  `sex` enum('Male','Female') DEFAULT NULL,
  `civil_status` enum('Single','Married','Widowed','Separated') DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `date_hired` date DEFAULT NULL,
  `employee_type` enum('GUARD','HR','ACCOUNTING','OIC') NOT NULL,
  `base_rate` decimal(10,2) DEFAULT NULL,
  `sss_no` varchar(50) DEFAULT NULL,
  `philhealth_no` varchar(50) DEFAULT NULL,
  `pagibig_no` varchar(50) DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `profile_pic` varchar(255) DEFAULT NULL,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`employee_id`, `user_id`, `location_rate_id`, `employee_code`, `full_name`, `first_name`, `middle_name`, `last_name`, `name_extension`, `sex`, `civil_status`, `birthday`, `contact_number`, `email`, `address`, `date_hired`, `employee_type`, `base_rate`, `sss_no`, `philhealth_no`, `pagibig_no`, `status`, `profile_pic`, `is_archived`, `created_at`, `updated_at`) VALUES
(1, NULL, 10, 'EMP-001', 'Ian Amir Veneracion III', 'Ian', 'Amir', 'Veneracion', 'III', 'Male', 'Married', '1983-02-14', '09565299470', 'ianveneracion@gmail.com', '345 Backstreet Boys, Cubao Avenue, Manila City', '2020-06-29', 'GUARD', 645.00, '12', '07-123456789-0', '1234-5678-9012', 'Active', NULL, 0, '2026-02-03 06:31:06', '2026-02-03 06:38:24'),
(2, NULL, 10, 'EMP-002', 'Dio Joestar Brando Sr.', 'Dio', 'Joestar', 'Brando', 'Sr.', 'Male', 'Single', '1977-03-10', '09565299471', 'dio@gmail.com', 'diyan lang sa kwatro kanto', '2026-02-03', 'GUARD', 645.00, '12', '06-151651651-5', '1231-2312-3123', '', NULL, 0, '2026-02-03 06:48:36', '2026-02-03 07:10:59');

-- --------------------------------------------------------

--
-- Table structure for table `location_rates`
--

CREATE TABLE `location_rates` (
  `location_rate_id` int(10) UNSIGNED NOT NULL,
  `location_name` varchar(100) NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `last_updated_by` int(10) UNSIGNED DEFAULT NULL,
  `last_update_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `location_rates`
--

INSERT INTO `location_rates` (`location_rate_id`, `location_name`, `daily_rate`, `is_archived`, `last_updated_by`, `last_update_reason`, `created_at`, `updated_at`) VALUES
(1, 'Naga', 415.00, 0, NULL, NULL, '2026-02-03 02:30:29', NULL),
(2, 'Pangasinan', 435.00, 0, NULL, NULL, '2026-02-03 02:30:29', NULL),
(3, 'Bulacan', 525.00, 0, NULL, NULL, '2026-02-03 02:30:29', NULL),
(4, 'Pampanga', 540.00, 0, NULL, NULL, '2026-02-03 02:30:29', NULL),
(5, 'Laguna', 540.00, 0, NULL, NULL, '2026-02-03 02:30:29', NULL),
(6, 'Cavite', 540.00, 0, NULL, NULL, '2026-02-03 02:30:29', NULL),
(7, 'Biñan', 540.00, 0, NULL, NULL, '2026-02-03 02:30:29', NULL),
(8, 'Batangas', 540.00, 0, NULL, NULL, '2026-02-03 02:30:29', NULL),
(9, 'San Pedro', 560.00, 0, NULL, NULL, '2026-02-03 02:30:29', NULL),
(10, 'Manila', 645.00, 0, NULL, NULL, '2026-02-03 02:30:29', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_otps`
--

CREATE TABLE `password_reset_otps` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_reset_otps`
--

INSERT INTO `password_reset_otps` (`id`, `user_id`, `email`, `otp_code`, `expires_at`, `used`, `created_at`) VALUES
(1, 2, 'jdque@ccc.edu.ph', '250970', '2026-02-03 02:33:02', 1, '2026-02-03 01:23:08'),
(2, 2, 'jdque@ccc.edu.ph', '992739', '2026-02-03 09:47:47', 1, '2026-02-03 01:37:53'),
(3, 2, 'jdque@ccc.edu.ph', '035750', '2026-02-03 09:52:37', 1, '2026-02-03 01:42:43'),
(4, 2, 'jdque@ccc.edu.ph', '528004', '2026-02-03 09:54:32', 1, '2026-02-03 01:44:38'),
(5, 2, 'jdque@ccc.edu.ph', '095061', '2026-02-03 10:00:18', 1, '2026-02-03 01:50:28'),
(6, 2, 'jdque@ccc.edu.ph', '218531', '2026-02-03 10:02:58', 1, '2026-02-03 01:53:03'),
(7, 2, 'jdque@ccc.edu.ph', '412468', '2026-02-03 10:05:39', 1, '2026-02-03 01:55:45');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` int(10) UNSIGNED NOT NULL,
  `role_name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`, `created_at`) VALUES
(1, 'hr', '2025-12-18 04:00:02'),
(2, 'accounting', '2025-12-18 04:00:02');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) NOT NULL,
  `name_extension` varchar(10) DEFAULT NULL COMMENT 'e.g. Jr., III, Sr.',
  `phone_number` varchar(20) DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `sex` enum('Male','Female') DEFAULT NULL,
  `civil_status` enum('Single','Married','Widowed','Separated') DEFAULT NULL,
  `address` text DEFAULT NULL,
  `profile_pic` varchar(255) DEFAULT NULL,
  `role_id` int(10) UNSIGNED NOT NULL,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `email`, `password_hash`, `first_name`, `middle_name`, `last_name`, `name_extension`, `phone_number`, `birthday`, `sex`, `civil_status`, `address`, `profile_pic`, `role_id`, `is_archived`, `created_at`, `updated_at`) VALUES
(1, 'hr@gmail.com', '$2y$10$Bj6XAA933BHRZRhpBVvG9OEHKngrw2JdcHW6Byso/XcfIvqRQWTJm', 'Juan', 'Reyes', 'Dela Cruz', NULL, '09171234567', '1990-05-15', 'Male', 'Married', '123 Mahogany St., Calamba City, Laguna', 'user_1_1768983378.jpg', 1, 0, '2025-12-18 04:45:19', '2026-01-21 08:16:18'),
(2, 'jdque@ccc.edu.ph', '$2y$10$fNzTDxLpMF6B95J0oqTBrO9ZkNKxbLtBHx5WWW0Up.UCGNAjmAwbS', 'Maria', 'Clara', 'Santos', NULL, '09187654321', '1995-10-22', 'Female', 'Single', 'Block 5 Lot 12, Golden Village, Biñan, Laguna', 'user_2_1768983030.jpg', 2, 0, '2025-12-18 04:45:19', '2026-02-03 01:56:25');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `applicants`
--
ALTER TABLE `applicants`
  ADD PRIMARY KEY (`Applicant_ID`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`employee_id`),
  ADD UNIQUE KEY `employee_code` (`employee_code`),
  ADD KEY `fk_employee_user` (`user_id`),
  ADD KEY `fk_employee_location_rate` (`location_rate_id`),
  ADD KEY `idx_employee_type` (`employee_type`),
  ADD KEY `idx_employee_status` (`status`),
  ADD KEY `idx_employee_name` (`last_name`,`first_name`);

--
-- Indexes for table `location_rates`
--
ALTER TABLE `location_rates`
  ADD PRIMARY KEY (`location_rate_id`),
  ADD UNIQUE KEY `location_name` (`location_name`),
  ADD KEY `fk_location_rates_user` (`last_updated_by`),
  ADD KEY `idx_location_rates_archived` (`is_archived`,`location_name`);

--
-- Indexes for table `password_reset_otps`
--
ALTER TABLE `password_reset_otps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_expires` (`email`,`expires_at`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_role_id` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `applicants`
--
ALTER TABLE `applicants`
  MODIFY `Applicant_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `employee_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `location_rates`
--
ALTER TABLE `location_rates`
  MODIFY `location_rate_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `password_reset_otps`
--
ALTER TABLE `password_reset_otps`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `fk_employee_location_rate` FOREIGN KEY (`location_rate_id`) REFERENCES `location_rates` (`location_rate_id`),
  ADD CONSTRAINT `fk_employee_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `location_rates`
--
ALTER TABLE `location_rates`
  ADD CONSTRAINT `fk_location_rates_user` FOREIGN KEY (`last_updated_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role_id` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
