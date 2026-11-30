<?php
session_start();

$_SESSION['table'] = [];
$_SESSION['playersPoint'] = array_fill(0, $_SESSION['playerNumber'], []); // Reset player points
$_SESSION['currentTurn'] = 0; 

header('Location: test.php');
exit();
?>