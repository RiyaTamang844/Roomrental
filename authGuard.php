<?php
session_start();
include 'constants.php';
$currentPage = basename($_SERVER['PHP_SELF']);
$publicPages = [
    "login.php",
    "signup.php",
];

if (isset($_SESSION['isLogged_in']) and $_SESSION['isLogged_in'] == true) {
    if (in_array($currentPage,["login.php", "signup.php"])) {
        header("location: " . BASEURL);
    }
} else {
    if (!in_array($currentPage,$publicPages)) {
        header("location: " . BASEURL . "login.php");
    }

}

?>