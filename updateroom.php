<?php
// Alias redirect to update.php
$queryString = $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '';
header("Location: update.php" . $queryString);
exit();
?>
