-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 11, 2026 at 05:35 AM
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
-- Database: `room_rental`
--

-- --------------------------------------------------------

--
-- Table structure for table `image`
--

CREATE TABLE `image` (
  `Imageid` int(11) NOT NULL,
  `Locationid` int(11) NOT NULL,
  `Imageurl` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `image`
--

INSERT INTO `image` (`Imageid`, `Locationid`, `Imageurl`) VALUES
(1, 1, 'https://img.staticmb.com/mbimages/interiorDesignerCMS/decorPartner/227/projectImage/latest%20simple%20bedroom%20design%20%2014.jpg.webp'),
(2, 1, 'https://www.trulia.com/pictures/thumbs_4/zillowstatic/fp/ed786da9aae8bd1f4ac432a2433382ee-full.jpg'),
(3, 1, 'https://www.ikea.com/ext/ingkadam/m/16ff1bbff37c1562/original/PH208715.jpg?f=s'),
(4, 2, 'https://i.pinimg.com/236x/27/ab/aa/27abaaacaf91629adc46797b0fc0bf14.jpg?nii=t'),
(5, 2, 'https://media.istockphoto.com/id/1398814566/photo/interior-of-small-apartment-living-room-for-home-office.jpg?s=612x612&w=0&k=20&c=8clwg8hTpvoEwL7253aKdYAUuAp1-usFOacNR5qX-Rg='),
(6, 3, 'https://media.istockphoto.com/id/1039616694/photo/modern-scandinavian-living-room-interior-3d-render.jpg?s=612x612&w=0&k=20&c=fexdb0CZTOXhbFEzigvfCOrXOwC4N6cBgrE1-0MrBJ0='),
(7, 3, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT-jcxH4jj9ztHMJDWfFxLBjORSbANsuK1ZzKZLeThdZw&s=10'),
(8, 4, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQIXiAeajBpve94NTIwU9rb-xZi1baieRAtBOJEIkdijQ&s=10'),
(9, 5, 'https://www.irvinecompanyapartments.com/rental-living/wp-content/uploads/2018/07/apartment-dyi-hacks.jpg'),
(10, 5, 'https://imagecdn.99acres.com//microsite/wp-content/blogs.dir/6161/files/2024/06/Embrace-Multi-Functional-Furniture-Small-Rented-House.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `roomdetails`
--

CREATE TABLE `roomdetails` (
  `Title` varchar(255) NOT NULL,
  `Description` varchar(255) NOT NULL,
  `Facilities` varchar(255) NOT NULL,
  `Rent` int(11) NOT NULL,
  `RoomType` int(11) NOT NULL,
  `Size` int(11) NOT NULL,
  `Floor` int(11) NOT NULL,
  `Securitydeposit` int(11) NOT NULL,
  `Availablefrom` int(11) NOT NULL,
  `Latitude` int(11) NOT NULL,
  `Longitude` int(11) NOT NULL,
  `District` varchar(255) NOT NULL,
  `Localarea` varchar(255) NOT NULL,
  `Nearestlandmark` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roomdetails`
--

INSERT INTO `roomdetails` (`Title`, `Description`, `Facilities`, `Rent`, `RoomType`, `Size`, `Floor`, `Securitydeposit`, `Availablefrom`, `Latitude`, `Longitude`, `District`, `Localarea`, `Nearestlandmark`) VALUES
('Modern 1BHK Apartment', 'Cozy and well-maintained apartment suitable for a small family.', 'Parking, WiFi, 24/7 Water, Kitchen', 18000, 1, 650, 2, 36000, 2026, 28, 85, 'Kathmandu', 'Putalisadak', 'Shanker Dev Campus'),
('Spacious 2BHK Flat', 'Bright and spacious apartment located near schools and markets.', 'Parking, 24/7 Water, Electricity', 28000, 2, 1100, 4, 56000, 2026, 28, 85, 'Kathmandu', 'Thamel', 'Thamel Chowk'),
('Luxury 3BHK Apartment', 'Premium apartment with modern interiors and excellent views.', 'Kitchen, Parking, 24/7 Water, WiFi, Attached Bathroom', 45000, 3, 1800, 7, 90000, 2026, 28, 85, 'Kathmandu', 'Baluwatar', 'Prime Minister Residence'),
('Furnished Studio Room', 'Fully furnished studio ideal for students and working professionals.', 'WiFi, Attached Bathroom, Kitchen, 24/7 Water, Parking', 14000, 0, 450, 3, 28000, 2026, 28, 85, 'Kathmandu', 'Dillibazar', 'Dillibazar Chowk'),
('Affordable 1BHK Flat', 'Affordable and peaceful apartment in a residential area.', 'Parking, 24/7 Water, WiFi', 16000, 1, 600, 1, 32000, 2026, 28, 85, 'Kathmandu', 'Kalanki', 'Kalanki Chowk'),
('Family 2BHK Apartment', 'Comfortable family apartment with good ventilation and natural light.', '24/7 Water, Kitchen, Attached Bathroom', 25000, 2, 1000, 5, 50000, 2026, 28, 85, 'Kathmandu', 'Maharajgunj', 'Teaching Hospital'),
('Executive 2BHK Flat', 'Modern apartment suitable for professionals and small families.', 'WiFi, Parking, Electricity', 32000, 2, 1250, 8, 64000, 2026, 28, 85, 'Kathmandu', 'Chabahil', 'Chabahil Stupa'),
('Premium 3BHK Flat', 'Spacious premium apartment with excellent facilities and city views.', 'Parking, WiFi, Attached Bathroom', 50000, 3, 2000, 10, 100000, 2026, 28, 85, 'Kathmandu', 'Budhanilkantha', 'Budhanilkantha Temple'),
('Student-Friendly Room', 'Affordable private room close to colleges and public transportation.', 'WiFi, 24/7 Water, Kitchen', 10000, 1, 350, 2, 20000, 2026, 28, 85, 'Kathmandu', 'Baneshwor', 'New Baneshwor Chowk');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `User_ID` int(11) NOT NULL,
  `Full_Name` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `User_Type` varchar(50) NOT NULL,
  `Registration_Date` date NOT NULL,
  `Profile_Image` varchar(255) DEFAULT NULL,
  `Gender` enum('Male','Female','Other') DEFAULT NULL,
  `DOB` date DEFAULT NULL,
  `Account_Status` enum('Active','Inactive','Suspended') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`User_ID`, `Full_Name`, `Email`, `password`, `User_Type`, `Registration_Date`, `Profile_Image`, `Gender`, `DOB`, `Account_Status`) VALUES
(1, 'riyatamang', 'tamangriya720@gmail.com', '12345678', 'Room Owner', '2026-07-31', NULL, NULL, NULL, 'Active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`User_ID`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `User_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
