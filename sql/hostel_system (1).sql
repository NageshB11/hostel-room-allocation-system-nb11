-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 18, 2025 at 08:28 AM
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
-- Database: `hostel_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `allocated_beds`
--

CREATE TABLE `allocated_beds` (
  `id` int(11) NOT NULL,
  `bed_id` varchar(10) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','accepted','rejected') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `allocated_beds`
--

INSERT INTO `allocated_beds` (`id`, `bed_id`, `email`, `password`, `registered_at`, `status`) VALUES
(11, 'BH-G01A', 'sd23_ballurkar_nagesh@mgmcen.ac.in', 'Nagesh@007', '2025-06-12 13:41:29', 'accepted'),
(17, 'GH-G01A', 'sd23_vamika@mgmcen.ac.in', '123', '2025-06-12 16:57:31', 'pending'),
(18, 'BH-G01B', 'sd23_someshwar_shewalkar@mgmcen.ac.in', '123', '2025-06-13 05:34:54', 'accepted'),
(19, 'BH-G01C', 'sd23_atre_yash@mgmcen.ac.in', '123', '2025-06-18 06:34:07', 'accepted'),
(20, 'BH-G10A', 's22_buddhewad_advith@mgmcen.ac.in', '123', '2025-06-19 03:41:28', 'accepted'),
(21, 'BH-G02A', 'sd23_jiten@mgmcen.ac.in', '$2y$10$AggMPBllvSnxVd0Q.XWlgOS2tyd.UBVgNX/9TOTS4cx99T/tID156', '2025-07-18 05:04:24', 'accepted');

-- --------------------------------------------------------

--
-- Table structure for table `allocated_beds_girls`
--

CREATE TABLE `allocated_beds_girls` (
  `id` int(11) NOT NULL,
  `bed_id` varchar(10) NOT NULL,
  `student_name` varchar(100) NOT NULL,
  `student_email` varchar(100) NOT NULL,
  `allocated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `password` varchar(255) DEFAULT NULL,
  `status` enum('pending','accepted','rejected') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `allocated_beds_girls`
--

INSERT INTO `allocated_beds_girls` (`id`, `bed_id`, `student_name`, `student_email`, `allocated_at`, `password`, `status`) VALUES
(2, 'GH-G01A', 'Vamika', 'sd23_vamika@mgmcen.ac.in', '2025-06-12 17:16:50', '123', 'accepted'),
(3, 'GH-G07A', 'Radha', 'sd23_radha@mgmcen.ac.in', '2025-06-19 03:16:38', '123', 'accepted');

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` int(11) NOT NULL,
  `student_name` varchar(255) DEFAULT NULL,
  `student_email` varchar(255) DEFAULT NULL,
  `complaint` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `complaints`
--

INSERT INTO `complaints` (`id`, `student_name`, `student_email`, `complaint`, `submitted_at`) VALUES
(5, 'Radha', 'sd23_radha@mgmcen.ac.in', 'Thanks ', '2025-06-19 03:23:53');

-- --------------------------------------------------------

--
-- Table structure for table `hostel_admissions`
--

CREATE TABLE `hostel_admissions` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `caste` varchar(50) DEFAULT NULL,
  `mobile` varchar(15) DEFAULT NULL,
  `pmobile` varchar(15) DEFAULT NULL,
  `branch` varchar(50) DEFAULT NULL,
  `year` varchar(10) DEFAULT NULL,
  `roommate_preference` int(11) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `academic_year` varchar(255) NOT NULL,
  `parent_occupation` varchar(100) DEFAULT NULL,
  `submission_date` date DEFAULT NULL,
  `status` enum('pending','accepted','rejected') DEFAULT 'pending',
  `fee_receipt` varchar(255) DEFAULT NULL,
  `parents_occupation` varchar(255) NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `seat_status` varchar(20) DEFAULT 'Pending',
  `receipt_path` varchar(255) DEFAULT NULL,
  `receipt_file` varchar(255) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `room_number` varchar(10) DEFAULT NULL,
  `fee_status` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hostel_admissions`
--

INSERT INTO `hostel_admissions` (`id`, `email`, `full_name`, `address`, `gender`, `dob`, `caste`, `mobile`, `pmobile`, `branch`, `year`, `roommate_preference`, `photo`, `academic_year`, `parent_occupation`, `submission_date`, `status`, `fee_receipt`, `parents_occupation`, `photo_path`, `seat_status`, `receipt_path`, `receipt_file`, `transaction_id`, `room_number`, `fee_status`) VALUES
(11, 'sd23_ballurkar_nagesh@mgmcen.ac.in', 'Nagesh Ballurkar', 'Ballur', 'Male', '2025-06-12', 'OBC', '8329803246', '8329803246', 'CSE', 'SE', NULL, NULL, '2027-2028', NULL, '2025-06-12', 'accepted', NULL, 'Teacher', 'uploads/photo_684ad92c9f2555.06963352.png', 'Pending', NULL, NULL, NULL, NULL, NULL),
(16, 'sd23_vamika@mgmcen.ac.in', 'Vamika Sen', 'Nanded', 'Female', '2025-06-13', 'OBC', '8329803246', '8329803246', 'Entc', 'SE', NULL, NULL, '2025-2026', NULL, '2025-06-12', 'accepted', NULL, 'Teacher', 'uploads/photo_684b071d930979.36777405.png', 'Pending', NULL, NULL, NULL, NULL, NULL),
(17, 'sd23_someshwar_shewalkar@mgmcen.ac.in', 'Someshwar', 'Nanded', 'Male', '2025-06-11', 'OBC', '8329803246', '8329803246', 'CSE', 'TE', NULL, NULL, '2025-2026', NULL, '2025-06-13', 'accepted', NULL, 'Business', 'uploads/photo_684bb8c1b75276.52920770.png', 'Pending', NULL, NULL, NULL, NULL, NULL),
(18, 'sd23_atre_yash@mgmcen.ac.in', 'Atre Yash', 'Nanded', 'Male', '2025-05-04', 'Open', '8329803246', '8329803246', 'CSE', 'TE', NULL, NULL, '2025-2026', NULL, '2025-06-18', 'accepted', NULL, 'Business', 'uploads/photo_68525e2baee3d3.50229793.jpg', 'Pending', NULL, NULL, NULL, NULL, NULL),
(19, 'sd23_radha@mgmcen.ac.in', 'Radha ', 'Nanded', 'Female', '2025-06-01', 'OBC', '8329803246', '8329803246', 'CSE', 'TE', NULL, NULL, '2025-2026', NULL, '2025-06-19', 'accepted', NULL, 'Business', 'uploads/photo_68538202926893.44792273.jpg', 'Pending', NULL, NULL, NULL, NULL, NULL),
(20, 's22_buddhewad_advith@mgmcen.ac.in', 'Advith', 'Nanded', 'Male', '2025-06-01', 'OBC', '8329803246', '8329803246', 'CSE', 'TE', NULL, NULL, '2025-2026', NULL, '2025-06-19', 'accepted', NULL, 'Business', 'uploads/photo_6853871a194b80.79380693.jpg', 'Pending', NULL, NULL, NULL, NULL, NULL),
(21, 'sd23_jiten@mgmcen.ac.in', 'Jiten Koundinye', 'Parbhani Dist. Parbhani', 'Male', '2003-02-11', 'Open', '8329803246', '8329803246', 'Computer Science and Engineering', 'BE', NULL, NULL, '2025-2026', NULL, '2025-07-18', 'accepted', NULL, 'Business', 'uploads/photo_6879db40ac47c0.58921239.png', 'Pending', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `hostel_applications`
--

CREATE TABLE `hostel_applications` (
  `id` int(11) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `branch` varchar(50) DEFAULT NULL,
  `year` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `student_emails` varchar(255) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `amount` int(11) DEFAULT NULL,
  `status` enum('pending','verified') DEFAULT 'pending',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `name` varchar(255) DEFAULT NULL,
  `bank_name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `room_no` varchar(20) DEFAULT NULL,
  `installment` enum('full','first','second') DEFAULT 'full',
  `bed_id` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `student_emails`, `transaction_id`, `amount`, `status`, `submitted_at`, `name`, `bank_name`, `email`, `room_no`, `installment`, `bed_id`) VALUES
(22, NULL, 'TXN684AD9364B3EE', 17500, 'verified', '2025-06-12 13:42:14', 'Ballurkar Nagesh', NULL, 'sd23_ballurkar_nagesh@mgmcen.ac.in', NULL, 'first', NULL),
(26, NULL, 'TXN684B0148EAE8E', 17500, 'pending', '2025-06-12 16:33:12', 'Radha', NULL, 'sd23_radha@mgmcen.ac.in', NULL, 'first', NULL),
(27, NULL, 'TXN684B072E38E0F', 17500, 'verified', '2025-06-12 16:58:22', 'Vamika', NULL, 'sd23_vamika@mgmcen.ac.in', NULL, 'first', NULL),
(28, NULL, 'TXN684BB8D7A236F', 17500, 'verified', '2025-06-13 05:36:23', 'Someshwar', NULL, 'sd23_someshwar_shewalkar@mgmcen.ac.in', NULL, 'first', NULL),
(29, NULL, 'TXN68525E4680E32', 17500, 'verified', '2025-06-18 06:35:50', 'Atre Yash', NULL, 'sd23_atre_yash@mgmcen.ac.in', NULL, 'first', NULL),
(30, NULL, 'TXN6853821B8B204', 17500, 'verified', '2025-06-19 03:20:59', 'Radha', NULL, 'sd23_radha@mgmcen.ac.in', NULL, 'first', NULL),
(31, NULL, 'TXN6853872D369F0', 17500, 'verified', '2025-06-19 03:42:37', 'Advith', NULL, 's22_buddhewad_advith@mgmcen.ac.in', NULL, 'first', NULL),
(32, NULL, 'TXN6879E526485C0', 17500, 'verified', '2025-07-18 06:09:42', 'Jiten Koundinye', 'SBI', 'sd23_jiten@mgmcen.ac.in', NULL, 'first', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `room_allocation`
--

CREATE TABLE `room_allocation` (
  `id` int(11) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `room_no` varchar(10) DEFAULT NULL,
  `allocated` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `allocated_beds`
--
ALTER TABLE `allocated_beds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bed_id` (`bed_id`);

--
-- Indexes for table `allocated_beds_girls`
--
ALTER TABLE `allocated_beds_girls`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bed_id` (`bed_id`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hostel_admissions`
--
ALTER TABLE `hostel_admissions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hostel_applications`
--
ALTER TABLE `hostel_applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `room_allocation`
--
ALTER TABLE `room_allocation`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `allocated_beds`
--
ALTER TABLE `allocated_beds`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `allocated_beds_girls`
--
ALTER TABLE `allocated_beds_girls`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `hostel_admissions`
--
ALTER TABLE `hostel_admissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `hostel_applications`
--
ALTER TABLE `hostel_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `room_allocation`
--
ALTER TABLE `room_allocation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `room_allocation`
--
ALTER TABLE `room_allocation`
  ADD CONSTRAINT `room_allocation_ibfk_1` FOREIGN KEY (`email`) REFERENCES `hostel_applications` (`email`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
