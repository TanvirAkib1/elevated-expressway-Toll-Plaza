-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 16, 2025 at 02:10 AM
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
-- Database: `toll_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_user`
--

CREATE TABLE `admin_user` (
  `AdminID` int(11) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `PasswordHash` varchar(200) NOT NULL,
  `Role` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_user`
--

INSERT INTO `admin_user` (`AdminID`, `Name`, `Username`, `PasswordHash`, `Role`) VALUES
(1, 'Super Admin', 'admin', '$2y$10$UVcWsSnHHaMAILR58ylV8ekyfCwWKu5EiVxT7.Od2EtgxmBB1PJXq', 'Super Admin');

-- --------------------------------------------------------

--
-- Table structure for table `operator`
--

CREATE TABLE `operator` (
  `OperatorID` int(11) NOT NULL,
  `Password` varchar(200) DEFAULT NULL,
  `Name` varchar(100) NOT NULL,
  `Shift` varchar(50) DEFAULT NULL,
  `Contact` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `operator`
--

INSERT INTO `operator` (`OperatorID`, `Password`, `Name`, `Shift`, `Contact`) VALUES
(2, '$2y$10$0ZSvLgraFeS8.8lVFVQJEeh/1rgbWQTPqGCfxMkfMAYfwo4Duqx3i', 'Test Operator', 'Morning (6AM-2PM)', '+880 1700-000001');

-- --------------------------------------------------------

--
-- Table structure for table `toll_rate`
--

CREATE TABLE `toll_rate` (
  `RateID` int(11) NOT NULL,
  `VehicleType` varchar(50) NOT NULL,
  `Amount` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `toll_rate`
--

INSERT INTO `toll_rate` (`RateID`, `VehicleType`, `Amount`) VALUES
(1, 'motorcycle', 30),
(2, 'car', 120),
(3, 'microbus', 200),
(4, 'bus', 200),
(5, 'truck', 300),
(6, 'trailer', 500);

-- --------------------------------------------------------

--
-- Table structure for table `toll_transaction`
--

CREATE TABLE `toll_transaction` (
  `TransactionID` int(11) NOT NULL,
  `VehicleID` int(11) NOT NULL,
  `RateID` int(11) NOT NULL,
  `OperatorID` int(11) NOT NULL,
  `PaymentMethod` varchar(50) DEFAULT NULL,
  `TxnDateTime` datetime DEFAULT current_timestamp(),
  `Amount` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `toll_transaction`
--

INSERT INTO `toll_transaction` (`TransactionID`, `VehicleID`, `RateID`, `OperatorID`, `PaymentMethod`, `TxnDateTime`, `Amount`) VALUES
(1, 1, 2, 2, 'Cash', '2025-09-16 04:17:17', 120),
(2, 2, 6, 2, 'Mobile Banking', '2025-09-16 04:18:27', 500),
(3, 2, 6, 2, 'Mobile Banking', '2025-09-16 04:18:48', 500),
(4, 2, 6, 2, 'Mobile Banking', '2025-09-16 04:18:59', 500);

-- --------------------------------------------------------

--
-- Table structure for table `vehicle`
--

CREATE TABLE `vehicle` (
  `VehicleID` int(11) NOT NULL,
  `VehicleNumber` varchar(20) NOT NULL,
  `Type` varchar(50) NOT NULL,
  `OwnerName` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicle`
--

INSERT INTO `vehicle` (`VehicleID`, `VehicleNumber`, `Type`, `OwnerName`) VALUES
(1, 'DHA-GA-1131', 'car', 'Saki'),
(2, 'NET-GA-1221', 'trailer', 'Rahman');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_user`
--
ALTER TABLE `admin_user`
  ADD PRIMARY KEY (`AdminID`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- Indexes for table `operator`
--
ALTER TABLE `operator`
  ADD PRIMARY KEY (`OperatorID`);

--
-- Indexes for table `toll_rate`
--
ALTER TABLE `toll_rate`
  ADD PRIMARY KEY (`RateID`);

--
-- Indexes for table `toll_transaction`
--
ALTER TABLE `toll_transaction`
  ADD PRIMARY KEY (`TransactionID`),
  ADD KEY `fk_vehicle` (`VehicleID`),
  ADD KEY `fk_rate` (`RateID`),
  ADD KEY `fk_operator` (`OperatorID`);

--
-- Indexes for table `vehicle`
--
ALTER TABLE `vehicle`
  ADD PRIMARY KEY (`VehicleID`),
  ADD UNIQUE KEY `VehicleNumber` (`VehicleNumber`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_user`
--
ALTER TABLE `admin_user`
  MODIFY `AdminID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `operator`
--
ALTER TABLE `operator`
  MODIFY `OperatorID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `toll_rate`
--
ALTER TABLE `toll_rate`
  MODIFY `RateID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `toll_transaction`
--
ALTER TABLE `toll_transaction`
  MODIFY `TransactionID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `vehicle`
--
ALTER TABLE `vehicle`
  MODIFY `VehicleID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `toll_transaction`
--
ALTER TABLE `toll_transaction`
  ADD CONSTRAINT `fk_operator` FOREIGN KEY (`OperatorID`) REFERENCES `operator` (`OperatorID`),
  ADD CONSTRAINT `fk_rate` FOREIGN KEY (`RateID`) REFERENCES `toll_rate` (`RateID`),
  ADD CONSTRAINT `fk_vehicle` FOREIGN KEY (`VehicleID`) REFERENCES `vehicle` (`VehicleID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
