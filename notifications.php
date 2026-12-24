<?php
include 'conn.php';
include 'authGuard.php';

if (isAdminSession()) {
    header("Location: admin.php");
    exit();
}

header("Location: mybookings.php?tab=received");
exit();
?>
