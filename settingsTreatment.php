<?php
session_start();

$playerNumber = isset($_POST['playerNumber']) ? (int)$_POST['playerNumber'] : 2;

$playerNumber = max(1, $playerNumber);
$roundsNumber = max(1, $roundsNumber);

$_SESSION['playerNumber'] = $playerNumber;
$_SESSION['playersPoint'] = array_fill(0, $playerNumber, 0);
$_SESSION['currentTurn'] = 0;

header('Location: test.php');
exit();
?>