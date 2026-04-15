-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 10, 2026 at 07:59 AM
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
-- Database: `2`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `clock_in_time` time DEFAULT NULL,
  `clock_in_photo` varchar(255) DEFAULT NULL,
  `clock_out_time` time DEFAULT NULL,
  `clock_out_photo` varchar(255) DEFAULT NULL,
  `status` enum('present','absent','late','half_day') NOT NULL DEFAULT 'absent',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `user_id`, `date`, `clock_in_time`, `clock_in_photo`, `clock_out_time`, `clock_out_photo`, `status`, `created_at`) VALUES
(1, 2, '2026-01-28', '08:00:00', NULL, '17:00:00', NULL, 'present', '2026-01-28 08:00:00'),
(2, 2, '2026-01-27', '08:30:00', NULL, '17:00:00', NULL, 'present', '2026-01-27 08:30:00'),
(3, 2, '2026-01-26', '09:15:00', NULL, '17:00:00', NULL, 'late', '2026-01-26 09:15:00'),
(4, 2, '2026-01-25', '08:00:00', NULL, '17:00:00', NULL, 'present', '2026-01-25 08:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `leave_applications`
--

CREATE TABLE `leave_applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `leave_type` varchar(50) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `leave_document` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leave_applications`
--

INSERT INTO `leave_applications` (`id`, `user_id`, `leave_type`, `start_date`, `end_date`, `reason`, `status`, `applied_at`, `approved_by`, `approved_at`, `leave_document`) VALUES
(1, 2, 'Annual Leave', '2026-02-15', '2026-02-17', 'Family vacation to Bali', 'approved', '2026-01-29 10:30:00', 1, '2026-02-10 06:35:36', NULL),
(2, 3, 'Sick Leave', '2026-01-30', '2026-01-30', 'Flu and fever', 'approved', '2026-01-29 09:15:00', 1, '2026-01-29 10:00:00', NULL),
(3, 2, 'Casual Leave', '2026-02-01', '2026-02-01', 'Personal appointment', 'rejected', '2026-01-28 14:20:00', 1, '2026-01-29 09:45:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `payroll`
--

CREATE TABLE `payroll` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `month_year` varchar(7) NOT NULL,
  `basic_salary` decimal(10,2) NOT NULL,
  `allowances` decimal(10,2) DEFAULT 0.00,
  `commission` decimal(10,2) DEFAULT 0.00,
  `deductions` decimal(10,2) DEFAULT 0.00,
  `net_salary` decimal(10,2) NOT NULL,
  `worked_days` int(11) DEFAULT 0,
  `total_leave_days` int(11) DEFAULT 0,
  `status` enum('draft','processed','paid') NOT NULL DEFAULT 'draft',
  `processed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll`
--

INSERT INTO `payroll` (`id`, `user_id`, `month_year`, `basic_salary`, `allowances`, `commission`, `deductions`, `net_salary`, `worked_days`, `total_leave_days`, `status`, `processed_at`) VALUES
(3, 2, '2026-02', 1700.00, 500.00, 4000.00, 170.00, 6030.00, 16, 0, 'paid', '2026-02-10 06:17:37');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `position` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `role` enum('admin','employee') NOT NULL DEFAULT 'employee',
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `full_name`, `position`, `department`, `avatar`, `role`, `reset_token`, `reset_expires`, `created_at`) VALUES
(1, 'admin', '$2y$10$CZ9r.kHp4oPTLfIsjxttPOLYZRfmCbhF8tsSiREDW9tpyDUduz7cW', 'admin@company.com', 'Admin User', 'Administrator', 'Management', NULL, 'admin', NULL, NULL, '2026-01-29 10:00:00'),
(2, 'employee', '$2y$10$SrzvEZUzbgyKBkqNdjNVTeLu7jOaJ9N39K4Uf3IxDDQGbf5kvFVuq', 'employee@company.com', 'John Employee', 'Software Engineer', 'IT', NULL, 'employee', NULL, NULL, '2026-01-29 10:00:00'),
(3, 'manager', '$2y$10$lk2VqtmVJ9.Fz/zQJ5uLHOe8F6aRz2q.Xy4qXp0.yG2kq3Q3p3n7O', 'manager@company.com', 'Sarah Manager', 'Team Lead', 'IT', NULL, 'employee', NULL, NULL, '2026-01-29 10:05:00'),
(4, 'user', '$2y$10$4h4md2nuXFlC9Z6dMAxHUuX.KlFVPQACVMhVb61lTUdb80fDoybCq', 'user@gmail.com', '123', '12', '121212', NULL, 'employee', NULL, NULL, '2026-02-10 06:21:13');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `leave_applications`
--
ALTER TABLE `leave_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_leave_user_id` (`user_id`),
  ADD KEY `idx_approved_by` (`approved_by`);

--
-- Indexes for table `payroll`
--
ALTER TABLE `payroll`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payroll_user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_username` (`username`),
  ADD UNIQUE KEY `idx_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `leave_applications`
--
ALTER TABLE `leave_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payroll`
--
ALTER TABLE `payroll`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_attendance_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leave_applications`
--
ALTER TABLE `leave_applications`
  ADD CONSTRAINT `fk_leave_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_leave_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payroll`
--
ALTER TABLE `payroll`
  ADD CONSTRAINT `fk_payroll_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
