<?php
session_start();
session_unset();
session_destroy();
include_once 'constants.php';
header("Location: " . BASEURL . "login.php");
exit();
?>
