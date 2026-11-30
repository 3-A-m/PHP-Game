<?php
require __DIR__ . '/helpers.php';
requireGame();

$game = $_SESSION['game'];

// The scoreboard only makes sense once both games are finished.
if (!$game['dice']['over']) {
    redirect('test.php');
}
if (!ppsOver($game['pps'])) {
    redirect('pps.php');
}

// "Play again" keeps the same players and number of rounds.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['again'])) {
    newGame($game['players'], $game['rounds']);
    redirect('test.php');
}

$rows    = ranking($game);
$topRows = array_filter($rows, function ($r) { return $r['rank'] === 1; });
$topNames = array_map(function ($r) { return $r['name']; }, $topRows);
$topTotal = $rows[0]['total'];

// Was the win decided by the dice tie-break?
$tiedOnTotal = count(array_filter($rows, function ($r) use ($topTotal) { return $r['total'] === $topTotal; }));
$usedTiebreak = (count($topNames) === 1 && $tiedOnTotal > 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scoreboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Scoreboard</h1>

    <?php if (count($topNames) === 1): ?>
        <h2 class="winner-message"><?= e($topNames[0]) ?> wins with <?= (int)$topTotal ?> points!</h2>
        <?php if ($usedTiebreak): ?>
            <p class="note">Tied on total points, decided by the dice game score.</p>
        <?php endif; ?>
    <?php else: ?>
        <h2 class="winner-message">It's a tie between <?= e(implode(' and ', $topNames)) ?>, on <?= (int)$topTotal ?> points each!</h2>
    <?php endif; ?>

    <div class="table-wrap">
        <table>
            <tr>
                <th>Rank</th>
                <th>Player</th>
                <th>Dice game</th>
                <th>Pierre-Papier-Ciseau-Bombe</th>
                <th>Total</th>
            </tr>
            <?php foreach ($rows as $row): ?>
                <tr class="<?= $row['rank'] === 1 ? 'winner-row' : '' ?>">
                    <td><?= (int)$row['rank'] ?></td>
                    <td><?= e($row['name']) ?></td>
                    <td><?= (int)$row['dice'] ?></td>
                    <td><?= (int)$row['pps'] ?></td>
                    <td><strong><?= (int)$row['total'] ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="button-container">
        <form method="POST">
            <button type="submit" name="again">Play again (same players)</button>
        </form>
        <a class="btn" href="index.php">Main menu</a>
    </div>
</body>
</html>