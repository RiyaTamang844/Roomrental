<?php
/* Database connection */

$host = "localhost";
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
