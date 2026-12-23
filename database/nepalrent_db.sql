-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 23, 2026 at 03:56 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `nepalrent_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `AdminID` int(11) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`AdminID`, `Username`, `Password`, `CreatedAt`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '2026-09-10 12:50:46');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `BookingID` int(11) NOT NULL,
  `CustomerID` int(11) DEFAULT NULL,
  `CarID` int(11) DEFAULT NULL,
  `Start_Date` date NOT NULL,
  `End_Date` date NOT NULL,
  `Total_Days` int(11) DEFAULT NULL,
  `Total_Price` int(11) DEFAULT NULL,
  `Booking_Status` varchar(20) DEFAULT 'Pending',
  `Stripe_Session_ID` varchar(255) DEFAULT NULL,
  `Payment_Status` enum('Unpaid','Paid','Failed') DEFAULT 'Unpaid',
  `Booking_Date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`BookingID`, `CustomerID`, `CarID`, `Start_Date`, `End_Date`, `Total_Days`, `Total_Price`, `Booking_Status`, `Stripe_Session_ID`, `Payment_Status`, `Booking_Date`) VALUES
(1, 1, 1, '2026-09-10', '2026-09-13', 3, 15000, 'Pending', NULL, 'Unpaid', '2026-09-10 12:50:46'),
(2, 2, 1, '2026-10-01', '2026-10-03', 2, 10000, 'Pending', NULL, 'Unpaid', '2026-09-13 01:19:06'),
(3, 2, 1, '2026-10-08', '2026-10-11', 3, 15000, 'Confirmed', NULL, 'Unpaid', '2026-09-13 01:23:31'),
(4, 3, 1, '2026-09-28', '2026-09-30', 2, 10000, 'Completed', NULL, 'Unpaid', '2026-09-28 10:19:51'),
(5, 2, 2, '2026-10-02', '2026-10-04', 2, 6000, 'Pending', NULL, 'Unpaid', '2026-09-30 12:43:06'),
(6, 4, 1, '2026-12-23', '2026-12-26', 3, 15000, 'Confirmed', 'cs_test_a0rDwhw6FFfalmSPJrUvzQwQbONCVaFinfSeQQ46aiZtVXtba871Llc38F', 'Paid', '2026-12-21 04:36:53'),
(7, 4, 2, '2026-12-24', '2026-12-26', 2, 6000, 'Confirmed', 'cs_test_a0Ei8V7HEwYUakTLkeCCijJJN8ELKHj1L5lILbDKp31c7yP3Scy9qpSkYC', 'Paid', '2026-12-21 04:53:18'),
(8, 4, 3, '2026-12-22', '2026-12-24', 2, 5000, 'Completed', 'cs_test_a0e2T3OjW5iYtg51cMKhuvKnsb8LXMPdKhwmwLjNwL8VdPcTKkoMQnKDni', 'Paid', '2026-12-21 05:03:22'),
(9, 4, 4, '2026-12-24', '2026-12-25', 1, 4000, 'Cancelled', 'cs_test_a0NzWnr0EPat1Ft0mOQzIroAdP3VB2BxEDp48JoCW4FNJZyqVyIX5Vipce', 'Paid', '2026-12-21 05:05:12'),
(10, 5, 4, '2026-12-22', '2026-12-25', 3, 12000, 'Completed', 'cs_test_a09kXENLmEQuW7VV0t9oZdeWyVh0wi1x5ufTm1QIO1n8kegoPHV33KjBbr', 'Paid', '2026-12-21 12:59:20');

-- --------------------------------------------------------

--
-- Table structure for table `booking_updates`
--

CREATE TABLE `booking_updates` (
  `UpdateID` int(11) NOT NULL,
  `BookingID` int(11) DEFAULT NULL,
  `Updated_By` varchar(20) NOT NULL,
  `Update_Type` varchar(30) NOT NULL,
  `Old_Value` text DEFAULT NULL,
  `New_Value` text DEFAULT NULL,
  `Update_Date` timestamp NOT NULL DEFAULT current_timestamp(),
  `Reason` text DEFAULT NULL,
  `IP_Address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_updates`
--

INSERT INTO `booking_updates` (`UpdateID`, `BookingID`, `Updated_By`, `Update_Type`, `Old_Value`, `New_Value`, `Update_Date`, `Reason`, `IP_Address`) VALUES
(1, 9, 'Admin', 'Status_Change', 'Confirmed', 'Completed', '2026-12-21 05:46:06', 'Status updated by admin', NULL),
(2, 9, 'Admin', 'Status_Change', 'Completed', 'Confirmed', '2026-12-21 05:46:50', 'Status updated by admin', NULL),
(3, 9, 'Admin', 'Status_Change', 'Confirmed', 'Cancelled', '2026-12-21 06:11:53', 'Status updated by admin', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `cancellations`
--

CREATE TABLE `cancellations` (
  `CancellationID` int(11) NOT NULL,
  `BookingID` int(11) DEFAULT NULL,
  `Cancelled_By` varchar(20) NOT NULL,
  `Cancellation_Date` timestamp NOT NULL DEFAULT current_timestamp(),
  `Cancellation_Reason` text DEFAULT NULL,
  `Refund_Amount` int(11) DEFAULT 0,
  `Refund_Status` varchar(20) DEFAULT 'Pending',
  `IP_Address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cars`
--

CREATE TABLE `cars` (
  `CarID` int(11) NOT NULL,
  `Brand` varchar(50) NOT NULL,
  `Model` varchar(50) NOT NULL,
  `Car_Type` varchar(30) DEFAULT NULL,
  `Fuel_Type` varchar(20) DEFAULT NULL,
  `Seating_Capacity` int(11) DEFAULT NULL,
  `Price_Per_Day` int(11) NOT NULL,
  `Availability_Status` varchar(20) DEFAULT 'Available',
  `Image` varchar(255) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cars`
--

INSERT INTO `cars` (`CarID`, `Brand`, `Model`, `Car_Type`, `Fuel_Type`, `Seating_Capacity`, `Price_Per_Day`, `Availability_Status`, `Image`, `CreatedAt`) VALUES
(1, 'Toyota', 'Hiace', 'Van', 'Diesel', 7, 5000, 'Available', 'toyota-hiace.jpg', '2026-09-10 12:50:46'),
(2, 'Suzuki', 'Swift', 'Hatchback', 'Petrol', 4, 3000, 'Available', 'suzuki-swift.jpg', '2026-09-10 12:50:46'),
(3, 'Hyundai', 'i10', 'Hatchback', 'Petrol', 4, 2500, 'Available', 'hyundai-i10.jpg', '2026-09-10 12:50:46'),
(4, 'Toyota', 'Camry', 'Sedan', 'Petrol', 5, 4000, 'Available', 'toyota-camry.jpg', '2026-09-10 12:50:46'),
(5, 'Tata', 'Nexon', 'SUV', 'Diesel', 5, 4500, 'Available', 'tata-nexon.jpg', '2026-09-10 12:50:46'),
(6, 'Honda', 'City', 'Sedan', 'Petrol', 5, 3500, 'Available', 'honda-city.jpg', '2026-09-10 12:50:46'),
(7, 'Mahindra', 'Scorpio', 'SUV', 'Diesel', 7, 5500, 'Available', 'mahindra-scorpio.jpg', '2026-09-10 12:50:46'),
(8, 'Hyundai', 'Creta', 'SUV', 'Diesel', 5, 4800, 'Available', 'hyundai-creta.jpg', '2026-09-10 12:50:46');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `CustomerID` int(11) NOT NULL,
  `C_Name` varchar(100) NOT NULL,
  `C_Email` varchar(100) NOT NULL,
  `C_Password` varchar(255) NOT NULL,
  `C_Phone` varchar(15) DEFAULT NULL,
  `License_Image` varchar(255) DEFAULT NULL,
  `License_Status` varchar(20) DEFAULT 'Pending',
  `License_Verified_At` timestamp NULL DEFAULT NULL,
  `License_Verified_By` int(11) DEFAULT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`CustomerID`, `C_Name`, `C_Email`, `C_Password`, `C_Phone`, `License_Image`, `License_Status`, `License_Verified_At`, `License_Verified_By`, `CreatedAt`) VALUES
(1, 'Test Customer', 'test@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9841XXXXXX', NULL, 'Pending', NULL, NULL, '2026-09-10 12:50:46'),
(2, 'dam', 'dam@gmail.com', '$2y$10$.6v/LufYBFSCTOBWEXMXaOraOQdMWlv7pSXcUBVIlhyCDGJnG2uRm', '9883232322', '1789261651_Screenshot 2026-07-23 193645.png', 'Verified', '2026-09-13 01:16:17', 1, '2026-09-13 01:07:31'),
(3, 'fom', 'fom@gmail.com', '$2y$10$WefArjj2Plrk3Is0Iplr5eyD3dcKEcRxyzAaRSlPmjxkH1S6ldJfe', '23452354532', '1790590675_Picture2.png', 'Verified', '2026-09-28 10:18:50', 1, '2026-09-28 10:17:55'),
(4, 'sam', 'gautamsambook@gmail.com', '$2y$10$xwfM2hr7VakzTrtZmK8yZOU8Y2qQJynA7wNWTDoRpHh7In5JFYxEW', '9866267267', '1797827758_134337350371537361.jpg', 'Verified', '2026-12-21 04:36:37', 1, '2026-12-21 04:35:59'),
(5, 'hari', 'buffgautam22@gmail.com', '$2y$10$kWFQLTr/NFFs4w9HyNnul.iEAG/vor6jB9R8P1109GX/qDvL1BG66', '9866267267', '1797857847_Screenshot 2026-08-12 154249.png', 'Verified', '2026-12-21 12:58:34', 1, '2026-12-21 12:57:27');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `InvoiceNo` int(11) NOT NULL,
  `BookingID` int(11) DEFAULT NULL,
  `Issue_Date` date DEFAULT NULL,
  `Amount` int(11) DEFAULT NULL,
  `Note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `PaymentID` int(11) NOT NULL,
  `BookingID` int(11) DEFAULT NULL,
  `Amount` int(11) NOT NULL,
  `Payment_Type` varchar(20) NOT NULL,
  `Payment_Method` varchar(20) DEFAULT NULL,
  `Stripe_Session_ID` varchar(255) DEFAULT NULL,
  `Stripe_Payment_Intent` varchar(255) DEFAULT NULL,
  `Payment_Date` timestamp NOT NULL DEFAULT current_timestamp(),
  `Payment_Status` varchar(20) DEFAULT 'Pending',
  `Transaction_ID` varchar(50) DEFAULT NULL,
  `Note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`PaymentID`, `BookingID`, `Amount`, `Payment_Type`, `Payment_Method`, `Stripe_Session_ID`, `Stripe_Payment_Intent`, `Payment_Date`, `Payment_Status`, `Transaction_ID`, `Note`) VALUES
(1, 1, 3000, 'Advance', 'eSewa', NULL, NULL, '2026-09-10 12:50:46', 'Paid', NULL, NULL),
(2, 3, 3000, 'Advance', 'eSewa', NULL, NULL, '2026-09-13 01:30:25', 'Paid', NULL, NULL),
(3, 4, 2000, 'Advance', 'Bank Transfer', NULL, NULL, '2026-09-28 10:20:08', 'Paid', NULL, NULL),
(4, 6, 3000, 'Advance', 'Stripe', 'cs_test_a0rDwhw6FFfalmSPJrUvzQwQbONCVaFinfSeQQ46aiZtVXtba871Llc38F', 'pi_3UoyN3Fo3uR8gE9J11wdvIC0', '2026-12-21 04:37:00', 'Paid', NULL, NULL),
(5, 7, 1200, 'Advance', 'Stripe', 'cs_test_a0Ei8V7HEwYUakTLkeCCijJJN8ELKHj1L5lILbDKp31c7yP3Scy9qpSkYC', 'pi_3UoybYFo3uR8gE9J0x1vYdAq', '2026-12-21 04:53:20', 'Paid', NULL, NULL),
(6, 8, 1000, 'Advance', 'Stripe', 'cs_test_a0e2T3OjW5iYtg51cMKhuvKnsb8LXMPdKhwmwLjNwL8VdPcTKkoMQnKDni', 'pi_3UoylIFo3uR8gE9J0iE6QLJh', '2026-12-21 05:03:34', 'Paid', NULL, NULL),
(7, 9, 800, 'Advance', 'Stripe', 'cs_test_a0NzWnr0EPat1Ft0mOQzIroAdP3VB2BxEDp48JoCW4FNJZyqVyIX5Vipce', 'pi_3UoyoeFo3uR8gE9J16xexDZU', '2026-12-21 05:07:12', 'Paid', NULL, NULL),
(8, 9, 3200, 'Final', 'Cash', NULL, NULL, '2026-12-21 05:46:06', 'Paid', NULL, NULL),
(9, 8, 4000, 'Final', 'Cash', NULL, NULL, '2026-12-21 06:12:01', 'Paid', NULL, NULL),
(10, 4, 8000, 'Final', 'Cash', NULL, NULL, '2026-12-21 06:12:17', 'Paid', NULL, NULL),
(11, 10, 2400, 'Advance', 'Stripe', 'cs_test_a09kXENLmEQuW7VV0t9oZdeWyVh0wi1x5ufTm1QIO1n8kegoPHV33KjBbr', 'pi_3Up6C7Fo3uR8gE9J1np2MAhu', '2026-12-21 12:59:29', 'Paid', NULL, NULL),
(12, 10, 9600, 'Final', 'Cash', NULL, NULL, '2026-12-21 13:03:17', 'Paid', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `ReviewID` int(11) NOT NULL,
  `BookingID` int(11) DEFAULT NULL,
  `CustomerID` int(11) DEFAULT NULL,
  `CarID` int(11) DEFAULT NULL,
  `Rating` int(11) DEFAULT NULL CHECK (`Rating` >= 1 and `Rating` <= 5),
  `Comment` text DEFAULT NULL,
  `Review_Date` timestamp NOT NULL DEFAULT current_timestamp(),
  `Is_Approved` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`ReviewID`, `BookingID`, `CustomerID`, `CarID`, `Rating`, `Comment`, `Review_Date`, `Is_Approved`) VALUES
(1, 8, 4, 3, 3, 'very average:>', '2026-12-21 12:50:41', 0),
(2, 10, 5, 4, 4, 'khatra', '2026-12-21 13:04:00', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`AdminID`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`BookingID`),
  ADD KEY `CustomerID` (`CustomerID`),
  ADD KEY `CarID` (`CarID`);

--
-- Indexes for table `booking_updates`
--
ALTER TABLE `booking_updates`
  ADD PRIMARY KEY (`UpdateID`),
  ADD KEY `BookingID` (`BookingID`);

--
-- Indexes for table `cancellations`
--
ALTER TABLE `cancellations`
  ADD PRIMARY KEY (`CancellationID`),
  ADD KEY `BookingID` (`BookingID`);

--
-- Indexes for table `cars`
--
ALTER TABLE `cars`
  ADD PRIMARY KEY (`CarID`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`CustomerID`),
  ADD UNIQUE KEY `C_Email` (`C_Email`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`InvoiceNo`),
  ADD KEY `BookingID` (`BookingID`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`PaymentID`),
  ADD KEY `BookingID` (`BookingID`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`ReviewID`),
  ADD KEY `BookingID` (`BookingID`),
  ADD KEY `CustomerID` (`CustomerID`),
  ADD KEY `CarID` (`CarID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `AdminID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `BookingID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `booking_updates`
--
ALTER TABLE `booking_updates`
  MODIFY `UpdateID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `cancellations`
--
ALTER TABLE `cancellations`
  MODIFY `CancellationID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cars`
--
ALTER TABLE `cars`
  MODIFY `CarID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `CustomerID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `InvoiceNo` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `PaymentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `ReviewID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`CustomerID`) REFERENCES `customers` (`CustomerID`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`CarID`) REFERENCES `cars` (`CarID`) ON DELETE CASCADE;

--
-- Constraints for table `booking_updates`
--
ALTER TABLE `booking_updates`
  ADD CONSTRAINT `booking_updates_ibfk_1` FOREIGN KEY (`BookingID`) REFERENCES `bookings` (`BookingID`) ON DELETE CASCADE;

--
-- Constraints for table `cancellations`
--
ALTER TABLE `cancellations`
  ADD CONSTRAINT `cancellations_ibfk_1` FOREIGN KEY (`BookingID`) REFERENCES `bookings` (`BookingID`) ON DELETE CASCADE;

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`BookingID`) REFERENCES `bookings` (`BookingID`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`BookingID`) REFERENCES `bookings` (`BookingID`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`BookingID`) REFERENCES `bookings` (`BookingID`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`CustomerID`) REFERENCES `customers` (`CustomerID`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`CarID`) REFERENCES `cars` (`CarID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
