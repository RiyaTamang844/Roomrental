<?php

$host = "127.0.0.1";
$username = "root";
$db_password = "";
$database = "room_rental";

$conn = mysqli_connect(
    $host,
    $username,
    $db_password,
    $database
);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Auto-create bookings table if not exists
$createBookingsTable = "CREATE TABLE IF NOT EXISTS `bookings` (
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
  PRIMARY KEY (`BookingID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
@mysqli_query($conn, $createBookingsTable);
?>

