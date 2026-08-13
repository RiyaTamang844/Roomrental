<?php
/* Database connection */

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
?>
