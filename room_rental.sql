-- Room Rental Database Schema & Seed Data
-- Database: room_rental

CREATE DATABASE IF NOT EXISTS `room_rental`;
USE `room_rental`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `image`;
DROP TABLE IF EXISTS `roomdetails`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

CREATE TABLE `users` (
  `User_ID` INT(11) NOT NULL AUTO_INCREMENT,
  `Full_Name` VARCHAR(100) NOT NULL,
  `Email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `User_Type` VARCHAR(50) NOT NULL DEFAULT 'User',
  `Registration_Date` DATE NOT NULL,
  `Profile_Image` VARCHAR(255) DEFAULT NULL,
  `Gender` ENUM('Male','Female','Other') DEFAULT NULL,
  `DOB` DATE DEFAULT NULL,
  `Account_Status` ENUM('Active','Inactive','Suspended') DEFAULT 'Active',
  `Phone` VARCHAR(20) DEFAULT '+977-9803114478',
  PRIMARY KEY (`User_ID`),
  UNIQUE KEY `Email` (`Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `users`
INSERT INTO `users` (`User_ID`, `Full_Name`, `Email`, `password`, `User_Type`, `Registration_Date`, `Profile_Image`, `Gender`, `DOB`, `Account_Status`, `Phone`) VALUES
(1, 'Riya Tamang', 'tamangriya720@gmail.com', '12345678', 'User', '2026-07-31', NULL, 'Female', '2002-05-15', 'Active', '+977-9803114478'),
(2, 'Anita Yolmo', 'anita.yolmo@gmail.com', '12345678', 'User', '2026-06-10', NULL, 'Female', '1995-09-20', 'Active', '+977-9841234567');

-- --------------------------------------------------------
-- Table structure for table `roomdetails`
-- --------------------------------------------------------

CREATE TABLE `roomdetails` (
  `RoomID` INT(11) NOT NULL AUTO_INCREMENT,
  `User_ID` INT(11) DEFAULT 1,
  `Title` VARCHAR(255) NOT NULL,
  `Description` TEXT NOT NULL,
  `Facilities` VARCHAR(255) NOT NULL,
  `Rent` INT(11) NOT NULL,
  `RoomType` VARCHAR(50) NOT NULL,
  `Size` INT(11) NOT NULL,
  `Floor` INT(11) NOT NULL,
  `Securitydeposit` INT(11) NOT NULL,
  `Availablefrom` VARCHAR(50) NOT NULL DEFAULT 'Immediate',
  `Available` VARCHAR(10) NOT NULL DEFAULT 'yes',
  `Latitude` DECIMAL(10,8) DEFAULT 27.7172,
  `Longitude` DECIMAL(11,8) DEFAULT 85.3240,
  `District` VARCHAR(255) NOT NULL,
  `Localarea` VARCHAR(255) NOT NULL,
  `Nearestlandmark` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`RoomID`),
  KEY `User_ID` (`User_ID`),
  CONSTRAINT `fk_room_user` FOREIGN KEY (`User_ID`) REFERENCES `users` (`User_ID`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `roomdetails`
INSERT INTO `roomdetails` (`RoomID`, `User_ID`, `Title`, `Description`, `Facilities`, `Rent`, `RoomType`, `Size`, `Floor`, `Securitydeposit`, `Availablefrom`, `Available`, `Latitude`, `Longitude`, `District`, `Localarea`, `Nearestlandmark`) VALUES
(1, 1, 'Modern 1BHK Apartment', 'Cozy and well-maintained apartment with private balcony, great sunlight, suitable for a small family or working couple.', 'Parking, WiFi, 24/7 Water, Kitchen', 18000, '1BHK Flat', 650, 2, 36000, 'Immediate', 'yes', 27.7052, 85.3205, 'Kathmandu', 'Putalisadak', 'Shanker Dev Campus'),
(2, 1, 'Spacious 2BHK Flat', 'Bright and spacious apartment located near major schools, hospital, and markets with dedicated parking spot.', 'Parking, 24/7 Water, Electricity', 28000, '2BHK Flat', 1100, 4, 56000, 'Immediate', 'yes', 27.7154, 85.3123, 'Kathmandu', 'Thamel', 'Thamel Chowk'),
(3, 2, 'Luxury 3BHK Apartment', 'Premium luxury apartment with modern interiors, elevator service, 24/7 security, and breathtaking valley views.', 'Kitchen, Parking, 24/7 Water, WiFi, Attached Bathroom', 45000, '3BHK Flat', 1800, 7, 90000, '2026-09-01', 'yes', 27.7289, 85.3332, 'Kathmandu', 'Baluwatar', 'Prime Minister Residence'),
(4, 2, 'Furnished Studio Room', 'Fully furnished studio room ideal for students and working professionals. Features high-speed fiber internet and attached bath.', 'WiFi, Attached Bathroom, Kitchen, 24/7 Water, Parking', 14000, 'Studio Apartment', 450, 3, 28000, 'Immediate', 'yes', 27.7032, 85.3298, 'Kathmandu', 'Dillibazar', 'Dillibazar Chowk'),
(5, 1, 'Affordable 1BHK Flat', 'Peaceful single bedroom flat in a calm residential neighborhood with constant water supply.', 'Parking, 24/7 Water, WiFi', 16000, '1BHK Flat', 600, 1, 32000, 'Immediate', 'yes', 27.6934, 85.2812, 'Kathmandu', 'Kalanki', 'Kalanki Chowk'),
(6, 2, 'Family 2BHK Apartment', 'Comfortable family apartment with good cross ventilation, natural sunlight, and wide staircase.', '24/7 Water, Kitchen, Attached Bathroom', 25000, '2BHK Flat', 1000, 5, 50000, 'Immediate', 'no', 27.7378, 85.3311, 'Kathmandu', 'Maharajgunj', 'Teaching Hospital'),
(7, 1, 'Comfortable Double Room', 'Cozy double bedroom located in Lagankhel, close to Patan hospital and shopping hubs.', 'WiFi, 24/7 Water, Parking', 15000, 'Double Room', 400, 2, 30000, 'Immediate', 'yes', 27.6667, 85.3250, 'Lalitpur', 'Lagankhel', 'Lagankhel Bus Park'),
(8, 2, 'Peaceful Single Room', 'Affordable quiet single room suitable for students preparing for exams. Clean environment.', 'WiFi, 24/7 Water, Kitchen', 10000, 'Single Room', 350, 2, 20000, 'Immediate', 'yes', 27.6744, 85.3222, 'Lalitpur', 'Patan', 'Patan Durbar Square');

-- --------------------------------------------------------
-- Table structure for table `image`
-- --------------------------------------------------------

CREATE TABLE `image` (
  `Imageid` INT(11) NOT NULL AUTO_INCREMENT,
  `RoomID` INT(11) NOT NULL,
  `Imageurl` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`Imageid`),
  KEY `RoomID` (`RoomID`),
  CONSTRAINT `fk_image_room` FOREIGN KEY (`RoomID`) REFERENCES `roomdetails` (`RoomID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `image`
INSERT INTO `image` (`Imageid`, `RoomID`, `Imageurl`) VALUES
(1, 1, 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=800&q=80'),
(2, 1, 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=800&q=80'),
(3, 2, 'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=800&q=80'),
(4, 2, 'https://images.unsplash.com/photo-1484154218962-a197022b5858?auto=format&fit=crop&w=800&q=80'),
(5, 3, 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=800&q=80'),
(6, 4, 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?auto=format&fit=crop&w=800&q=80'),
(7, 5, 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?auto=format&fit=crop&w=800&q=80'),
(8, 6, 'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=800&q=80'),
(9, 7, 'https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf?auto=format&fit=crop&w=800&q=80'),
(10, 8, 'https://images.unsplash.com/photo-1540518614846-7ede433c5172?auto=format&fit=crop&w=800&q=80');

-- --------------------------------------------------------
-- Table structure for table `bookings`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
  `BookingID` INT(11) NOT NULL AUTO_INCREMENT,
  `RoomID` INT(11) NOT NULL,
  `User_ID` INT(11) NOT NULL,
  `FullName` VARCHAR(100) NOT NULL,
  `Phone` VARCHAR(20) NOT NULL,
  `MoveInDate` VARCHAR(50) NOT NULL,
  `Duration` VARCHAR(50) DEFAULT NULL,
  `Message` TEXT DEFAULT NULL,
  `BookingDate` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `Status` VARCHAR(50) NOT NULL DEFAULT 'Pending',
  PRIMARY KEY (`BookingID`),
  KEY `RoomID` (`RoomID`),
  KEY `User_ID` (`User_ID`),
  CONSTRAINT `fk_booking_room` FOREIGN KEY (`RoomID`) REFERENCES `roomdetails` (`RoomID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_booking_user` FOREIGN KEY (`User_ID`) REFERENCES `users` (`User_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `notifications`
-- --------------------------------------------------------

CREATE TABLE `notifications` (
  `NotificationID` INT(11) NOT NULL AUTO_INCREMENT,
  `User_ID` INT(11) NOT NULL,
  `BookingID` INT(11) DEFAULT NULL,
  `RoomID` INT(11) DEFAULT NULL,
  `Title` VARCHAR(150) NOT NULL,
  `Message` TEXT NOT NULL,
  `Type` VARCHAR(40) NOT NULL DEFAULT 'info',
  `IsRead` TINYINT(1) NOT NULL DEFAULT 0,
  `CreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`NotificationID`),
  KEY `User_ID` (`User_ID`),
  KEY `BookingID` (`BookingID`),
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`User_ID`) REFERENCES `users` (`User_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notification_booking` FOREIGN KEY (`BookingID`) REFERENCES `bookings` (`BookingID`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notification_room` FOREIGN KEY (`RoomID`) REFERENCES `roomdetails` (`RoomID`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Sample Admin User Seed
INSERT INTO `users` (`User_ID`, `Full_Name`, `Email`, `password`, `User_Type`, `Registration_Date`, `Profile_Image`, `Gender`, `DOB`, `Account_Status`, `Phone`) VALUES
(3, 'System Admin', 'admin@roommate.com', 'admin123', 'Admin', '2026-08-01', NULL, 'Other', '1995-01-01', 'Active', '+977-9800000000')
ON DUPLICATE KEY UPDATE `User_Type` = 'Admin';


