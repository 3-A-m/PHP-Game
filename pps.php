<?php
require __DIR__ . '/helpers.php';
requireGame();

// This game comes after the dice game.
if (!$_SESSION['game']['dice']['over']) {
    redirect('test.php');
}

// ---- Rules (edit here) -----------------------------------------------------
// Every round, each player is compared with every other player:
const WIN_POINTS       = 2;
const DRAW_POINTS      = 1; // each, on a normal draw
const BOMB_DRAW_POINTS = 0; // each, when both play the bomb

$elements = RPS_ELEMENTS;
// What each element beats.
$beats = [
    'pierre' => ['ciseau'],
    'papier' => ['pierre'],
    'ciseau' => ['papier'],
    'bombe'  => ['pierre', 'papier', 'ciseau'],
];

$players = $_SESSION['game']['players'];
$n       = count($players);
$pps     = $_SESSION['game']['pps'];

function determineWinner($a, $b, $beats)
{
    if ($a === $b) {
        return 'draw';
    }
    if (in_array($b, $beats[$a], true)) {
        return 'first';
    }
    if (in_array($a, $beats[$b], true)) {
        return 'second';
    }
    return 'draw';
}

// ---- Handle a round, then redirect (Post/Redirect/Get) -----------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reset'])) {
        $pps = newPpsState($n);
    } elseif (!ppsOver($pps)) {
        $choices = $_POST['choice'] ?? [];
        $picked  = [];
        $valid   = is_array($choices);

        for ($i = 0; $valid && $i < $n; $i++) {
            $c = $choices[$i] ?? null;
            if (!is_string($c)
                || !in_array($c, $elements, true)
                || in_array($c, $pps['used'][$i], true)) {
                $valid = false;
            } else {
                $picked[$i] = $c;
            }
        }

        if ($valid) {
            $gains = array_fill(0, $n, 0);

            for ($i = 0; $i < $n; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $result = determineWinner($picked[$i], $picked[$j], $beats);
                    if ($result === 'first') {
                        $gains[$i] += WIN_POINTS;
                    } elseif ($result === 'second') {
                        $gains[$j] += WIN_POINTS;
                    } else {
                        $draw = ($picked[$i] === 'bombe') ? BOMB_DRAW_POINTS : DRAW_POINTS;
                        $gains[$i] += $draw;
                        $gains[$j] += $draw;
                    }
                }
            }

            for ($i = 0; $i < $n; $i++) {
                $pps['used'][$i][]  = $picked[$i];
                $pps['scores'][$i] += $gains[$i];
            }
            $pps['last'] = ['choices' => $picked, 'gains' => $gains];
        } else {
            $_SESSION['pps_error'] = 'Choix invalide ou déjà utilisé. Réessayez.';
        }
    }

    $_SESSION['game']['pps'] = $pps;
    redirect('pps.php');
}

// ---- View data -----------------------------------------------------------------
$error = $_SESSION['pps_error'] ?? '';
unset($_SESSION['pps_error']);

$last     = $pps['last'];
$gameOver = ppsOver($pps);
$roundNo  = count($pps['used'][0]) + 1;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pierre-Papier-Ciseau-Bombe</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Pierre-Papier-Ciseau-Bombe</h1>

    <?php if ($error !== ''): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($last): ?>
        <h4>Dernière manche</h4>
        <div class="table-wrap">
            <table>
                <tr><th>Joueur</th><th>Choix</th><th>Points</th></tr>
                <?php foreach ($players as $i => $name): ?>
                    <tr>
                        <td><?= e($name) ?></td>
                        <td><?= rpsImage($last['choices'][$i]) ?></td>
                        <td>+<?= (int)$last['gains'][$i] ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($gameOver): ?>
        <h2>Jeu terminé !</h2>
    <?php else: ?>
        <h3>Manche <?= $roundNo ?> sur <?= count($elements) ?></h3>
        <form method="post" class="card">
            <?php foreach ($players as $i => $name): ?>
                <h4><?= e($name) ?>, choisissez :</h4>
                <div class="choices">
                    <?php foreach ($elements as $element): ?>
                        <?php if (!in_array($element, $pps['used'][$i], true)): ?>
                            <label class="choice-label">
                                <input type="radio" name="choice[<?= $i ?>]" value="<?= e($element) ?>" required>
                                <?= rpsImage($element) ?>
                                <span><?= e(ucfirst($element)) ?></span>
                            </label>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <button type="submit">Valider</button>
        </form>
    <?php endif; ?>

    <h4>Scores de ce jeu</h4>
    <div class="table-wrap">
        <table>
            <tr><th>Joueur</th><th>Points</th></tr>
            <?php foreach ($players as $i => $name): ?>
                <tr>
                    <td><?= e($name) ?></td>
                    <td><?= (int)$pps['scores'][$i] ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>

    <div class="button-container">
        <?php if ($gameOver): ?>
            <a class="btn" href="index.php">Retour au menu principal</a>
            <a class="btn" href="scoreboard.php">Voir le tableau des scores</a>
        <?php else: ?>
            <form method="post">
                <button type="submit" name="reset">Recommencer</button>
            </form>
            <a class="btn" href="index.php">Menu principal</a>
        <?php endif; ?>
    </div>
</body>
</html>