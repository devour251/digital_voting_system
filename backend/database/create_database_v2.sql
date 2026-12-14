-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Oct 21, 2025 at 08:54 PM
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
-- Database: `uvce_voting_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `admin_name` varchar(100) NOT NULL,
  `admin_email` varchar(100) NOT NULL,
  `admin_password` varchar(255) NOT NULL,
  `role` enum('super_admin','admin') DEFAULT 'admin',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `admin_name`, `admin_email`, `admin_password`, `role`, `is_active`, `created_at`, `last_login`) VALUES
(1, 'System Administrator', 'admin@uvce.ac.in', '$2y$10$NrK.WMrlsNLl8pnf8Gk1suKTD453.tEQyVRy2ITIQhH7uLpTqqugy', 'super_admin', 1, '2025-10-18 08:44:04', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `candidate`
--

CREATE TABLE `candidate` (
  `candidate_id` int(11) NOT NULL,
  `candidate_name` varchar(100) NOT NULL,
  `candidate_position` varchar(100) DEFAULT NULL,
  `symbol` varchar(50) DEFAULT NULL,
  `election_id` int(11) NOT NULL,
  `manifesto` text DEFAULT NULL,
  `vote_count` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `candidate_performance_view`
-- (See below for the actual view)
--
CREATE TABLE `candidate_performance_view` (
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `department_participation_view`
-- (See below for the actual view)
--
CREATE TABLE `department_participation_view` (
);

-- --------------------------------------------------------

--
-- Table structure for table `election`
--

CREATE TABLE `election` (
  `election_id` int(11) NOT NULL,
  `election_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `status` enum('upcoming','ongoing','completed') DEFAULT 'upcoming',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `election_results_view`
-- (See below for the actual view)
--
CREATE TABLE `election_results_view` (
`election_id` int(11)
,`election_name` varchar(100)
,`status` enum('upcoming','ongoing','completed')
,`start_date` datetime
,`end_date` datetime
,`total_candidates` bigint(21)
,`total_votes` bigint(21)
,`total_voters` bigint(21)
,`voter_turnout_percentage` decimal(26,2)
,`created_by_admin` varchar(100)
);

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL,
  `voter_id` int(11) NOT NULL,
  `election_id` int(11) DEFAULT NULL,
  `feedback_rating` int(11) DEFAULT NULL CHECK (`feedback_rating` >= 1 and `feedback_rating` <= 5),
  `comments` text NOT NULL,
  `feedback_type` enum('general','election_specific','system_issue','suggestion') DEFAULT 'general',
  `status` enum('pending','reviewed','responded') DEFAULT 'pending',
  `admin_response` text DEFAULT NULL,
  `responded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `responded_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `feedback_summary_view`
-- (See below for the actual view)
--
CREATE TABLE `feedback_summary_view` (
`feedback_id` int(11)
,`voter_name` varchar(100)
,`usn` varchar(14)
,`department` enum('CSE','ECE','EEE','Mech','ISE','AI/ML','Civil','Other')
,`election_name` varchar(100)
,`feedback_rating` int(11)
,`comments` text
,`status` enum('pending','reviewed','responded')
,`responded_by_admin` varchar(100)
,`created_at` timestamp
,`responded_at` timestamp
);

-- --------------------------------------------------------

--
-- Table structure for table `voter`
--

CREATE TABLE `voter` (
  `voter_id` int(11) NOT NULL,
  `voter_name` varchar(100) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `voter_email` varchar(100) NOT NULL,
  `usn` varchar(14) NOT NULL,
  `voter_phone` varchar(15) NOT NULL,
  `department` enum('CSE','ECE','EEE','Mech','ISE','AI/ML','Civil','Other') NOT NULL,
  `voter_password` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `voter`
--

INSERT INTO `voter` (`voter_id`, `voter_name`, `first_name`, `last_name`, `voter_email`, `usn`, `voter_phone`, `department`, `voter_password`, `is_active`, `created_at`, `updated_at`) VALUES
(1001, 'Pavan S', 'Pavan', 'S', 'pavan2502.s@gmail.com', 'U25UV24T029131', '9972852136', 'CSE', '$2y$10$dUtgFwxIJS4yDGxXoVdSqO4kG7CvxAGWkfygMJFmmDGRkNA3oQ5bK', 1, '2025-10-21 18:16:00', '2025-10-21 18:16:00');

-- --------------------------------------------------------

--
-- Table structure for table `votes`
--

CREATE TABLE `votes` (
  `vote_id` int(11) NOT NULL,
  `election_id` int(11) NOT NULL,
  `voter_id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `voted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure for view `candidate_performance_view`
--
DROP TABLE IF EXISTS `candidate_performance_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `candidate_performance_view`  AS SELECT `c`.`candidate_id` AS `candidate_id`, `c`.`candidate_name` AS `candidate_name`, `c`.`candidate_position` AS `candidate_position`, `v`.`voter_name` AS `voter_name`, `v`.`usn` AS `usn`, `v`.`department` AS `department`, `e`.`election_name` AS `election_name`, `c`.`vote_count` AS `vote_count`, rank() over ( partition by `c`.`election_id` order by `c`.`vote_count` desc) AS `ranking`, round(`c`.`vote_count` * 100.0 / nullif((select sum(`candidate`.`vote_count`) from `candidate` where `candidate`.`election_id` = `c`.`election_id`),0),2) AS `vote_percentage` FROM ((`candidate` `c` join `voter` `v` on(`c`.`voter_id` = `v`.`voter_id`)) join `election` `e` on(`c`.`election_id` = `e`.`election_id`)) WHERE `c`.`is_active` = 1 ;

-- --------------------------------------------------------

--
-- Structure for view `department_participation_view`
--
DROP TABLE IF EXISTS `department_participation_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `department_participation_view`  AS SELECT `v`.`department` AS `department`, count(distinct `v`.`voter_id`) AS `total_students`, count(distinct `vt`.`voter_id`) AS `students_voted`, round(count(distinct `vt`.`voter_id`) * 100.0 / count(distinct `v`.`voter_id`),2) AS `participation_rate`, count(distinct `c`.`candidate_id`) AS `students_as_candidates`, avg(`f`.`feedback_rating`) AS `avg_feedback_rating` FROM (((`voter` `v` left join `votes` `vt` on(`v`.`voter_id` = `vt`.`voter_id`)) left join `candidate` `c` on(`v`.`voter_id` = `c`.`voter_id` and `c`.`is_active` = 1)) left join `feedback` `f` on(`v`.`voter_id` = `f`.`voter_id`)) WHERE `v`.`is_active` = 1 GROUP BY `v`.`department` ORDER BY round(count(distinct `vt`.`voter_id`) * 100.0 / count(distinct `v`.`voter_id`),2) DESC ;

-- --------------------------------------------------------

--
-- Structure for view `election_results_view`
--
DROP TABLE IF EXISTS `election_results_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `election_results_view`  AS SELECT `e`.`election_id` AS `election_id`, `e`.`election_name` AS `election_name`, `e`.`status` AS `status`, `e`.`start_date` AS `start_date`, `e`.`end_date` AS `end_date`, count(distinct `c`.`candidate_id`) AS `total_candidates`, count(distinct `v`.`vote_id`) AS `total_votes`, count(distinct `v`.`voter_id`) AS `total_voters`, round(count(distinct `v`.`voter_id`) * 100.0 / (select count(0) from `voter` where `voter`.`is_active` = 1),2) AS `voter_turnout_percentage`, `a`.`admin_name` AS `created_by_admin` FROM (((`election` `e` left join `candidate` `c` on(`e`.`election_id` = `c`.`election_id` and `c`.`is_active` = 1)) left join `votes` `v` on(`e`.`election_id` = `v`.`election_id`)) join `admin` `a` on(`e`.`created_by` = `a`.`admin_id`)) GROUP BY `e`.`election_id`, `e`.`election_name`, `e`.`status`, `e`.`start_date`, `e`.`end_date`, `a`.`admin_name` ;

-- --------------------------------------------------------

--
-- Structure for view `feedback_summary_view`
--
DROP TABLE IF EXISTS `feedback_summary_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `feedback_summary_view`  AS SELECT `f`.`feedback_id` AS `feedback_id`, `v`.`voter_name` AS `voter_name`, `v`.`usn` AS `usn`, `v`.`department` AS `department`, `e`.`election_name` AS `election_name`, `f`.`feedback_rating` AS `feedback_rating`, `f`.`comments` AS `comments`, `f`.`status` AS `status`, `a`.`admin_name` AS `responded_by_admin`, `f`.`created_at` AS `created_at`, `f`.`responded_at` AS `responded_at` FROM (((`feedback` `f` join `voter` `v` on(`f`.`voter_id` = `v`.`voter_id`)) left join `election` `e` on(`f`.`election_id` = `e`.`election_id`)) left join `admin` `a` on(`f`.`responded_by` = `a`.`admin_id`)) ORDER BY `f`.`created_at` DESC ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `admin_email` (`admin_email`),
  ADD KEY `idx_email` (`admin_email`);

--
-- Indexes for table `candidate`
--
ALTER TABLE `candidate`
  ADD PRIMARY KEY (`candidate_id`),
  ADD UNIQUE KEY `unique_candidate_per_election` (`candidate_name`,`election_id`),
  ADD KEY `idx_election` (`election_id`),
  ADD KEY `idx_vote_count` (`vote_count`),
  ADD KEY `idx_candidate_election_active` (`election_id`,`is_active`);

--
-- Indexes for table `election`
--
ALTER TABLE `election`
  ADD PRIMARY KEY (`election_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_dates` (`start_date`,`end_date`),
  ADD KEY `idx_election_status_dates` (`status`,`start_date`,`end_date`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD KEY `election_id` (`election_id`),
  ADD KEY `responded_by` (`responded_by`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_rating` (`feedback_rating`),
  ADD KEY `idx_feedback_voter_status` (`voter_id`,`status`);

--
-- Indexes for table `voter`
--
ALTER TABLE `voter`
  ADD PRIMARY KEY (`voter_id`),
  ADD UNIQUE KEY `voter_email` (`voter_email`),
  ADD UNIQUE KEY `usn` (`usn`),
  ADD KEY `idx_email` (`voter_email`),
  ADD KEY `idx_usn` (`usn`),
  ADD KEY `idx_department` (`department`),
  ADD KEY `idx_voter_active` (`is_active`);

--
-- Indexes for table `votes`
--
ALTER TABLE `votes`
  ADD PRIMARY KEY (`vote_id`),
  ADD UNIQUE KEY `unique_vote_per_election` (`election_id`,`voter_id`),
  ADD KEY `candidate_id` (`candidate_id`),
  ADD KEY `idx_election` (`election_id`),
  ADD KEY `idx_voter` (`voter_id`),
  ADD KEY `idx_votes_election_candidate` (`election_id`,`candidate_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5001;

--
-- AUTO_INCREMENT for table `candidate`
--
ALTER TABLE `candidate`
  MODIFY `candidate_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1001;

--
-- AUTO_INCREMENT for table `election`
--
ALTER TABLE `election`
  MODIFY `election_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2002;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4001;

--
-- AUTO_INCREMENT for table `voter`
--
ALTER TABLE `voter`
  MODIFY `voter_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1002;

--
-- AUTO_INCREMENT for table `votes`
--
ALTER TABLE `votes`
  MODIFY `vote_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3001;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `candidate`
--
ALTER TABLE `candidate`
  ADD CONSTRAINT `candidate_ibfk_1` FOREIGN KEY (`election_id`) REFERENCES `election` (`election_id`) ON DELETE CASCADE;

--
-- Constraints for table `election`
--
ALTER TABLE `election`
  ADD CONSTRAINT `election_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `admin` (`admin_id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`voter_id`) REFERENCES `voter` (`voter_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`election_id`) REFERENCES `election` (`election_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `feedback_ibfk_3` FOREIGN KEY (`responded_by`) REFERENCES `admin` (`admin_id`) ON DELETE SET NULL;

--
-- Constraints for table `votes`
--
ALTER TABLE `votes`
  ADD CONSTRAINT `votes_ibfk_1` FOREIGN KEY (`election_id`) REFERENCES `election` (`election_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `votes_ibfk_2` FOREIGN KEY (`voter_id`) REFERENCES `voter` (`voter_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `votes_ibfk_3` FOREIGN KEY (`candidate_id`) REFERENCES `candidate` (`candidate_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
