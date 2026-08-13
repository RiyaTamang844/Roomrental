<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once 'constants.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$publicPages = [
    "index.php",
    "room.php",
    "view.php",
    "contact.php",
    "login.php",
    "signup.php"
];

if (isset($_SESSION['isLogged_in']) && $_SESSION['isLogged_in'] === true) {
    if (in_array($currentPage, ["login.php", "signup.php"])) {
        header("Location: " . BASEURL . "index.php");
        exit();
    }
} else {
    if (!in_array($currentPage, $publicPages)) {
        header("Location: " . BASEURL . "login.php");
        exit();
    }
}
?>