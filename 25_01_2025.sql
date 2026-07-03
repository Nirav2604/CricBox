-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 25, 2025 at 03:02 PM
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
-- Database: `cricket_booking`
--

-- --------------------------------------------------------

--
-- Table structure for table `booking_details_tbl`
--

CREATE TABLE `booking_details_tbl` (
  `Booking_id` int(3) NOT NULL,
  `User_ID` int(3) DEFAULT NULL,
  `Box_id` int(3) DEFAULT NULL,
  `Current_DateTime` datetime NOT NULL,
  `DateofBooking` date NOT NULL,
  `Booking_status` tinyint(1) NOT NULL DEFAULT 1,
  `Start_Hour` time NOT NULL,
  `End_hour` time NOT NULL,
  `Duration` int(2) NOT NULL CHECK (`Duration` <= 12)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `box_details_tbl`
--

CREATE TABLE `box_details_tbl` (
  `Box_id` int(3) NOT NULL,
  `Venue_id` int(3) DEFAULT NULL,
  `Size_id` int(3) DEFAULT NULL,
  `BName` varchar(40) NOT NULL,
  `B_Picture` varchar(255) DEFAULT NULL,
  `Price` decimal(6,2) NOT NULL,
  `Description` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `box_details_tbl`
--

INSERT INTO `box_details_tbl` (`Box_id`, `Venue_id`, `Size_id`, `BName`, `B_Picture`, `Price`, `Description`) VALUES
(1, 1, 1, 'Premium Box 1', NULL, 1000.00, 'High-quality cricket practice box with bowling machine'),
(2, 1, 2, 'Premium Box 2', NULL, 1200.00, 'Spacious box with advanced bowling machine'),
(3, 2, 1, 'Standard Box 1', NULL, 800.00, 'Standard practice box with basic amenities'),
(4, 2, 2, 'Standard Box 2', NULL, 900.00, 'Standard box with additional space');

-- --------------------------------------------------------

--
-- Table structure for table `box_size_tbl`
--

CREATE TABLE `box_size_tbl` (
  `Size_ID` int(3) NOT NULL,
  `Height` int(3) NOT NULL,
  `Width` int(3) NOT NULL,
  `Length` int(3) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `box_size_tbl`
--

INSERT INTO `box_size_tbl` (`Size_ID`, `Height`, `Width`, `Length`) VALUES
(1, 15, 10, 20),
(2, 20, 15, 25);

-- --------------------------------------------------------

--
-- Table structure for table `feedback_details_tbl`
--

CREATE TABLE `feedback_details_tbl` (
  `Feedback_id` int(5) NOT NULL,
  `User_ID` int(3) DEFAULT NULL,
  `Box_id` int(3) DEFAULT NULL,
  `Rating` int(1) NOT NULL,
  `Review` varchar(255) NOT NULL,
  `Feedback_datetime` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_details_tbl`
--

CREATE TABLE `payment_details_tbl` (
  `Payment_id` int(3) NOT NULL,
  `User_ID` int(3) DEFAULT NULL,
  `Booking_id` int(3) DEFAULT NULL,
  `Transaction_id` varchar(20) NOT NULL,
  `Payment_mode` varchar(20) NOT NULL,
  `Payment_Amount` decimal(7,2) NOT NULL,
  `Payment_Datetime` datetime NOT NULL,
  `Payment_Status` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `refund_tbl`
--

CREATE TABLE `refund_tbl` (
  `Refund_id` int(3) NOT NULL,
  `Payment_id` int(3) DEFAULT NULL,
  `Refund_reason` varchar(255) NOT NULL,
  `Refund_Mode` varchar(20) NOT NULL,
  `R_Transaction_id` varchar(20) NOT NULL,
  `Refund_Amount` decimal(7,2) NOT NULL,
  `Refund_Datetime` datetime NOT NULL,
  `Refund_status` varchar(20) NOT NULL CHECK (`Refund_status` in ('Requested','Refunded','Rejected'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_details_tbl`
--

CREATE TABLE `user_details_tbl` (
  `User_ID` int(3) NOT NULL,
  `Email` varchar(50) NOT NULL,
  `Fname` varchar(30) NOT NULL,
  `Lname` varchar(30) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `Mobile_No` varchar(10) NOT NULL,
  `Gender` varchar(20) NOT NULL CHECK (`Gender` in ('Male','Female')),
  `Profile_Picture` varchar(255) DEFAULT NULL,
  `Acc_Status` tinyint(1) NOT NULL DEFAULT 1,
  `IsAdmin` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_details_tbl`
--

INSERT INTO `user_details_tbl` (`User_ID`, `Email`, `Fname`, `Lname`, `Password`, `Mobile_No`, `Gender`, `Profile_Picture`, `Acc_Status`, `IsAdmin`) VALUES
(1, 'admin@cricbox.com', 'Admin', 'User', '$2y$10$zMItq81xFbreFksedDDgF.rnXJCJkZr/HD/cWCjJ/6zUXvIq.oZCu', '9999999999', 'Male', 'assets/images/users/profile_1_1737811964.jpg', 1, 1),
(2, 'user1@gmail.com', 'John1', 'Doe', '$2y$10$dwu47a2swjEeHUm09xhpt.gEKL1QntEZygjF.eNw3kUUyUoqFy5xu', '8888884800', 'Male', NULL, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `venue_details_tbl`
--

CREATE TABLE `venue_details_tbl` (
  `Venue_id` int(3) NOT NULL,
  `VName` varchar(40) NOT NULL,
  `Description` varchar(255) NOT NULL,
  `Address` varchar(255) NOT NULL,
  `V_Picture` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venue_details_tbl`
--

INSERT INTO `venue_details_tbl` (`Venue_id`, `VName`, `Description`, `Address`, `V_Picture`) VALUES
(1, 'CricBox Arena', 'Premier cricket facility with modern amenities', '123 Sports Complex, Mumbai', 'assets/images/venues/default.jpg'),
(2, 'Cricket Zone 1', 'Indoor cricket facility with multiple boxes', '456 Play Area, Delhi', 'assets/images/venues/venue1.jpg'),
(3, 'Cricket War', 'you should play here too', 'ahmedabad', 'assets/images/venues/6758529cad557.jpg'),
(5, 'CricBox Arena 2', '3214aegeaegaegsesh', '3525srhrsh', 'assets/images/venues/cricket-bg.jpg'),
(11, 'Cricket War', 'rhhhsrhsr', 'hsrhsrhsrh', 'assets/images/venues/default.jpg');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `booking_details_tbl`
--
ALTER TABLE `booking_details_tbl`
  ADD PRIMARY KEY (`Booking_id`),
  ADD KEY `User_ID` (`User_ID`),
  ADD KEY `Box_id` (`Box_id`);

--
-- Indexes for table `box_details_tbl`
--
ALTER TABLE `box_details_tbl`
  ADD PRIMARY KEY (`Box_id`),
  ADD KEY `Venue_id` (`Venue_id`),
  ADD KEY `Size_id` (`Size_id`);

--
-- Indexes for table `box_size_tbl`
--
ALTER TABLE `box_size_tbl`
  ADD PRIMARY KEY (`Size_ID`);

--
-- Indexes for table `feedback_details_tbl`
--
ALTER TABLE `feedback_details_tbl`
  ADD PRIMARY KEY (`Feedback_id`),
  ADD KEY `User_ID` (`User_ID`),
  ADD KEY `Box_id` (`Box_id`);

--
-- Indexes for table `payment_details_tbl`
--
ALTER TABLE `payment_details_tbl`
  ADD PRIMARY KEY (`Payment_id`),
  ADD KEY `User_ID` (`User_ID`),
  ADD KEY `Booking_id` (`Booking_id`);

--
-- Indexes for table `refund_tbl`
--
ALTER TABLE `refund_tbl`
  ADD PRIMARY KEY (`Refund_id`),
  ADD KEY `Payment_id` (`Payment_id`);

--
-- Indexes for table `user_details_tbl`
--
ALTER TABLE `user_details_tbl`
  ADD PRIMARY KEY (`User_ID`),
  ADD UNIQUE KEY `Email` (`Email`),
  ADD UNIQUE KEY `Mobile_No` (`Mobile_No`);

--
-- Indexes for table `venue_details_tbl`
--
ALTER TABLE `venue_details_tbl`
  ADD PRIMARY KEY (`Venue_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `booking_details_tbl`
--
ALTER TABLE `booking_details_tbl`
  MODIFY `Booking_id` int(3) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `box_details_tbl`
--
ALTER TABLE `box_details_tbl`
  MODIFY `Box_id` int(3) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `box_size_tbl`
--
ALTER TABLE `box_size_tbl`
  MODIFY `Size_ID` int(3) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `feedback_details_tbl`
--
ALTER TABLE `feedback_details_tbl`
  MODIFY `Feedback_id` int(5) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_details_tbl`
--
ALTER TABLE `payment_details_tbl`
  MODIFY `Payment_id` int(3) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `refund_tbl`
--
ALTER TABLE `refund_tbl`
  MODIFY `Refund_id` int(3) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_details_tbl`
--
ALTER TABLE `user_details_tbl`
  MODIFY `User_ID` int(3) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `venue_details_tbl`
--
ALTER TABLE `venue_details_tbl`
  MODIFY `Venue_id` int(3) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `booking_details_tbl`
--
ALTER TABLE `booking_details_tbl`
  ADD CONSTRAINT `booking_details_tbl_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `user_details_tbl` (`User_ID`),
  ADD CONSTRAINT `booking_details_tbl_ibfk_2` FOREIGN KEY (`Box_id`) REFERENCES `box_details_tbl` (`Box_id`);

--
-- Constraints for table `box_details_tbl`
--
ALTER TABLE `box_details_tbl`
  ADD CONSTRAINT `box_details_tbl_ibfk_1` FOREIGN KEY (`Venue_id`) REFERENCES `venue_details_tbl` (`Venue_id`),
  ADD CONSTRAINT `box_details_tbl_ibfk_2` FOREIGN KEY (`Size_id`) REFERENCES `box_size_tbl` (`Size_ID`);

--
-- Constraints for table `feedback_details_tbl`
--
ALTER TABLE `feedback_details_tbl`
  ADD CONSTRAINT `feedback_details_tbl_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `user_details_tbl` (`User_ID`),
  ADD CONSTRAINT `feedback_details_tbl_ibfk_2` FOREIGN KEY (`Box_id`) REFERENCES `box_details_tbl` (`Box_id`);

--
-- Constraints for table `payment_details_tbl`
--
ALTER TABLE `payment_details_tbl`
  ADD CONSTRAINT `payment_details_tbl_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `user_details_tbl` (`User_ID`),
  ADD CONSTRAINT `payment_details_tbl_ibfk_2` FOREIGN KEY (`Booking_id`) REFERENCES `booking_details_tbl` (`Booking_id`);

--
-- Constraints for table `refund_tbl`
--
ALTER TABLE `refund_tbl`
  ADD CONSTRAINT `refund_tbl_ibfk_1` FOREIGN KEY (`Payment_id`) REFERENCES `payment_details_tbl` (`Payment_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
