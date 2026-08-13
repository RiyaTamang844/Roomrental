<?php
// Alias redirect to delete.php
$queryString = $_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '';
header("Location: delete.php" . $queryString);
exit();
?>
