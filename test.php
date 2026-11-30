<?php
require __DIR__ . '/helpers.php';
requireGame();

const NUM_DICE = 5;

$players = $_SESSION['game']['players'];
$n       = count($players);
$rounds  = (int)$_SESSION['game']['rounds'];
$d       = $_SESSION['game']['dice'];

$cur     = (int)$d['turn'];
$round   = (int)$d['round'];
$isLastTurn = ($round === $rounds - 1 && $cur === $n - 1);

function rollDice($count)
{
    $results = [];
    for ($i = 0; $i < $count; $i++) {
        $results[] = random_int(1, 6);
    }
    return $results;
}

// ---- Handle actions, then redirect (Post/Redirect/Get) --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target = 'test.php';

    if (isset($_POST['reset'])) {
        $d = newDiceState($n);
        $_SESSION['game']['pps'] = newPpsState($n); // scores are linked: start both over
    } elseif (!$d['over']) {

        if (isset($_POST['roll']) && $d['phase'] === 'roll') {
            $d['first']   = rollDice(NUM_DICE);
            $d['final']   = $d['first'];
            $d['changed'] = [];
            $d['points'][$cur][$round] = array_sum($d['final']);
            $d['phase']   = 'reroll';

        } elseif (isset($_POST['reroll']) && $d['phase'] === 'reroll') {
            $selected = $_POST['dice'] ?? [];
            if (!is_array($selected)) {
                $selected = [];
            }

            $final   = $d['first'];
            $changed = [];
            foreach (array_unique($selected) as $index) {
                // Only accept real dice positions, ignore anything else.
                if (is_string($index) && ctype_digit($index) && isset($final[(int)$index])) {
                    $final[(int)$index] = random_int(1, 6);
                    $changed[] = (int)$index;
                }
            }

            $d['final']   = $final;
            $d['changed'] = $changed;
            $d['points'][$cur][$round] = array_sum($final);
            $d['phase']   = 'done';

        } elseif (isset($_POST['skipReroll']) && $d['phase'] === 'reroll') {
            $d['phase'] = 'done'; // points were saved when the dice were rolled

        } elseif (isset($_POST['next']) && $d['phase'] === 'done' && !$isLastTurn) {
            $d['phase']   = 'roll';
            $d['first']   = [];
            $d['final']   = [];
            $d['changed'] = [];
            $d['turn']++;
            if ($d['turn'] >= $n) {
                $d['turn'] = 0;
                $d['round']++;
            }

        } elseif (isset($_POST['finish']) && $d['phase'] === 'done' && $isLastTurn) {
            $d['over'] = true;
            $target = 'pps.php'; // straight on to the next game
        }
    }

    $_SESSION['game']['dice'] = $d;
    redirect($target);
}

// ---- View data -----------------------------------------------------------
$phase  = $d['phase'];
$over   = $d['over'];
$points = $d['points'];

$nextLabel = ($cur + 1 < $n)
    ? 'Next player: ' . $players[$cur + 1]
    : 'Next round';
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

<?php if ($over): ?>
    <h3>Dice game finished!</h3>
    <p>Next up: Pierre-Papier-Ciseau-Bombe. Your dice points carry over.</p>

<?php else: ?>
    <h3>Round <?= $round + 1 ?> of <?= $rounds ?>: <?= e($players[$cur]) ?>'s turn</h3>

    <?php if ($phase === 'roll'): ?>
        <form method="POST">
            <button type="submit" name="roll">Roll dice</button>
        </form>

    <?php elseif ($phase === 'reroll'): ?>
        <form method="POST">
            <p>Your dice. Tick the ones you want to re-roll, or keep them all.</p>
            <div class="dice-container">
                <?php foreach ($d['final'] as $index => $value): ?>
                    <label class="dice-pick">
                        <input type="checkbox" name="dice[]" value="<?= (int)$index ?>">
                        <?= diceImage($value) ?>
                        <span>Re-roll</span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="button-container">
                <button type="submit" name="reroll">Re-roll selected dice</button>
                <button type="submit" name="skipReroll">Keep these dice</button>
            </div>
        </form>

    <?php else: /* done */ ?>
        <p><?= $d['changed'] ? 'First roll:' : 'You kept your dice:' ?></p>
        <div class="dice-container">
            <?php foreach ($d['first'] as $value): ?>
                <?= diceImage($value) ?>
            <?php endforeach; ?>
        </div>

        <?php if ($d['changed']): ?>
            <p>After re-roll:</p>
            <div class="dice-container">
                <?php foreach ($d['final'] as $index => $value): ?>
                    <?= diceImage($value, in_array($index, $d['changed'], true) ? 'changed' : '') ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p class="winner-message"><?= (int)$points[$cur][$round] ?> points this turn</p>

        <form method="POST">
            <?php if ($isLastTurn): ?>
                <button type="submit" name="finish">Next game</button>
            <?php else: ?>
                <button type="submit" name="next"><?= e($nextLabel) ?></button>
            <?php endif; ?>
        </form>
    <?php endif; ?>
<?php endif; ?>

<h4>Dice points</h4>
<div class="table-wrap">
    <table>
        <tr>
            <th>Player</th>
            <?php for ($r = 0; $r < $rounds; $r++): ?>
                <th>R<?= $r + 1 ?></th>
            <?php endfor; ?>
            <th>Total</th>
        </tr>
        <?php foreach ($players as $p => $name): ?>
            <tr class="<?= (!$over && $p === $cur) ? 'current' : '' ?>">
                <td><?= e($name) ?></td>
                <?php for ($r = 0; $r < $rounds; $r++): ?>
                    <td><?= isset($points[$p][$r]) ? (int)$points[$p][$r] : '–' ?></td>
                <?php endfor; ?>
                <td><strong><?= (int)array_sum($points[$p]) ?></strong></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<div class="button-container">
    <?php if ($over): ?>
        <a class="btn" href="pps.php">Next game</a>
    <?php else: ?>
        <form method="POST">
            <button type="submit" name="reset">Restart dice game</button>
        </form>
    <?php endif; ?>
    <a class="btn" href="index.php">Main menu</a>
</div>

</body>
</html>