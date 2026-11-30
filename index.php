<?php
require __DIR__ . '/helpers.php';
 
$error    = '';
$count    = 0;
$names    = [];
$previous = $_SESSION['game']['players'] ?? [];
$rounds   = (int)($_SESSION['game']['rounds'] ?? 3);
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Step 2 submitted: names + number of rounds
    $count  = (int)($_POST['playerCount'] ?? 0);
    $rounds = (int)($_POST['rounds'] ?? 0);
    $rawNames = $_POST['names'] ?? [];
    if (!is_array($rawNames)) {
        $rawNames = [];
    }
 
    for ($i = 0; $i < $count; $i++) {
        $names[] = (isset($rawNames[$i]) && is_string($rawNames[$i])) ? trim($rawNames[$i]) : '';
    }
 
    $lower = array_map('strtolower', $names);
 
    if ($count < MIN_PLAYERS || $count > MAX_PLAYERS) {
        $error = 'Choose between ' . MIN_PLAYERS . ' and ' . MAX_PLAYERS . ' players.';
        $count = 0;
    } elseif (in_array('', $names, true)) {
        $error = 'Every player needs a name.';
    } elseif (max(array_map('strlen', $names)) > 40) {
        $error = 'Names must be 40 characters or fewer.';
    } elseif (count(array_unique($lower)) !== count($lower)) {
        $error = 'Please pick different names for each player.';
    } elseif ($rounds < 1 || $rounds > MAX_ROUNDS) {
        $error = 'Rounds must be between 1 and ' . MAX_ROUNDS . '.';
    } else {
        session_regenerate_id(true);
        newGame($names, $rounds); // replaces any game in progress
        redirect('test.php');
    }
} else {
    // Step 1 done: ?players=N
    $count = (int)($_GET['players'] ?? 0);
    if ($count >= MIN_PLAYERS && $count <= MAX_PLAYERS) {
        for ($i = 0; $i < $count; $i++) {
            $names[] = $previous[$i] ?? '';
        }
    }
}
 
$validCount = ($count >= MIN_PLAYERS && $count <= MAX_PLAYERS);
$rounds = max(1, min(MAX_ROUNDS, $rounds));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dice Game</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Dice Game</h1>
 
    <?php if ($error !== ''): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>
 
    <?php if (!$validCount): ?>
        <h2>How many players?</h2>
        <div class="button-container">
            <?php for ($i = MIN_PLAYERS; $i <= MAX_PLAYERS; $i++): ?>
                <a class="btn" href="index.php?players=<?= $i ?>"><?= $i ?> players</a>
            <?php endfor; ?>
        </div>
    <?php else: ?>
        <h2>Who's playing?</h2>
        <form method="POST" action="index.php" class="card">
            <input type="hidden" name="playerCount" value="<?= $count ?>">
 
            <?php for ($i = 0; $i < $count; $i++): ?>
                <label for="name<?= $i ?>">Player <?= $i + 1 ?> name</label>
                <input type="text" id="name<?= $i ?>" name="names[]" maxlength="40"
                       value="<?= e($names[$i] ?? '') ?>" required <?= $i === 0 ? 'autofocus' : '' ?>>
            <?php endfor; ?>
 
            <label for="rounds">Rounds in the dice game</label>
            <input type="number" id="rounds" name="rounds" min="1" max="<?= MAX_ROUNDS ?>" value="<?= $rounds ?>" required>
            <p class="note">Each player rolls once per round.</p>
 
            <button type="submit">Start game</button>
        </form>
        <div class="button-container">
            <a class="btn" href="index.php">Change number of players</a>
        </div>
    <?php endif; ?>
</body>
</html>
 
