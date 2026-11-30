<?php
// Shared helpers, included at the top of every page.
// Starting the session here (before any output) avoids "headers already sent" problems.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const MIN_PLAYERS = 2;
const MAX_PLAYERS = 4;
const MAX_ROUNDS  = 10;
const RPS_ELEMENTS = ['pierre', 'papier', 'ciseau', 'bombe'];

/* ------------------------------------------------------------------ */
/* Small utilities                                                     */
/* ------------------------------------------------------------------ */

/** Escape a value for safe output in HTML (prevents XSS from player names). */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit();
}

/* ------------------------------------------------------------------ */
/* Game state                                                          */
/*                                                                     */
/* $_SESSION['game'] = [                                               */
/*   'players' => [names...],  'rounds' => dice rounds,                */
/*   'dice'    => [...],       'pps'    => [...]                       */
/* ]                                                                   */
/* One game = dice game, then Pierre-Papier-Ciseau-Bombe, then the     */
/* scoreboard adds both scores together.                               */
/* ------------------------------------------------------------------ */

function newDiceState($playerCount)
{
    return [
        'round'   => 0,                              // current round (0-based)
        'turn'    => 0,                              // current player (0-based)
        'phase'   => 'roll',                         // roll -> reroll -> done
        'first'   => [],                             // first roll of this turn
        'final'   => [],                             // dice after the optional re-roll
        'changed' => [],                             // positions that were re-rolled
        'points'  => array_fill(0, $playerCount, []), // points[player][round]
        'over'    => false,
    ];
}

function newPpsState($playerCount)
{
    return [
        'used'   => array_fill(0, $playerCount, []), // elements already played, per player
        'scores' => array_fill(0, $playerCount, 0),
        'last'   => null,                            // result of the last round
    ];
}

function newGame(array $names, $rounds)
{
    $count = count($names);
    $_SESSION['game'] = [
        'players' => array_values($names),
        'rounds'  => (int)$rounds,
        'dice'    => newDiceState($count),
        'pps'     => newPpsState($count),
    ];
}

/** Send people to the menu if there is no valid game in the session. */
function requireGame()
{
    if (empty($_SESSION['game']['players'])
        || !isset($_SESSION['game']['dice'], $_SESSION['game']['pps'], $_SESSION['game']['rounds'])) {
        redirect('index.php');
    }
}

function ppsOver(array $pps)
{
    return count($pps['used'][0]) >= count(RPS_ELEMENTS);
}

/**
 * Overall ranking: dice points + Pierre-Papier-Ciseau-Bombe points.
 * Tie on total -> higher dice score ranks first. Still equal -> same rank (joint winners).
 */
function ranking(array $game)
{
    $rows = [];
    foreach ($game['players'] as $i => $name) {
        $dice = array_sum($game['dice']['points'][$i]);
        $pps  = (int)$game['pps']['scores'][$i];
        $rows[] = ['name' => $name, 'dice' => $dice, 'pps' => $pps, 'total' => $dice + $pps];
    }

    usort($rows, function ($a, $b) {
        if ($a['total'] !== $b['total']) {
            return $b['total'] - $a['total'];
        }
        return $b['dice'] - $a['dice'];
    });

    $rank = 0;
    foreach ($rows as $i => $row) {
        if ($i === 0
            || $row['total'] !== $rows[$i - 1]['total']
            || $row['dice'] !== $rows[$i - 1]['dice']) {
            $rank = $i + 1;
        }
        $rows[$i]['rank'] = $rank;
    }
    return $rows;
}

/* ------------------------------------------------------------------ */
/* Graphics: drawn in code, so there are no image files to go missing  */
/* ------------------------------------------------------------------ */

function svgFrame()
{
    return '<rect x="4" y="4" width="92" height="92" rx="16" fill="#fff" stroke="#007bff" stroke-width="3"/>';
}

function diceSvg($value, $class = '')
{
    $value = max(1, min(6, (int)$value));
    $spots = [
        1 => [[50, 50]],
        2 => [[27, 27], [73, 73]],
        3 => [[27, 27], [50, 50], [73, 73]],
        4 => [[27, 27], [73, 27], [27, 73], [73, 73]],
        5 => [[27, 27], [73, 27], [50, 50], [27, 73], [73, 73]],
        6 => [[27, 27], [73, 27], [27, 50], [73, 50], [27, 73], [73, 73]],
    ];

    $svg = '<svg class="die ' . e($class) . '" viewBox="0 0 100 100" role="img" aria-label="Dice ' . $value . '">' . svgFrame();
    foreach ($spots[$value] as $spot) {
        $svg .= '<circle cx="' . $spot[0] . '" cy="' . $spot[1] . '" r="8" fill="#201b1b"/>';
    }
    return $svg . '</svg>';
}

function rpsSvg($element, $class = '')
{
    $icons = [
        'pierre' =>
            '<path d="M24 66 L30 44 L46 32 L66 34 L78 50 L80 66 L68 76 L36 76 Z" fill="#9aa0a6" stroke="#5f6368" stroke-width="4" stroke-linejoin="round"/>'
          . '<path d="M40 44 L52 40 M58 56 L70 60" stroke="#5f6368" stroke-width="3" stroke-linecap="round"/>',
        'papier' =>
            '<path d="M30 20 H58 L72 34 V80 H30 Z" fill="#fff" stroke="#5f6368" stroke-width="4" stroke-linejoin="round"/>'
          . '<path d="M58 20 V34 H72" fill="#e8eaed" stroke="#5f6368" stroke-width="4" stroke-linejoin="round"/>'
          . '<path d="M38 50 H64 M38 60 H64 M38 70 H56" stroke="#9aa0a6" stroke-width="3" stroke-linecap="round"/>',
        'ciseau' =>
            '<path d="M34 18 L62 70 M66 18 L38 70" stroke="#5f6368" stroke-width="7" stroke-linecap="round"/>'
          . '<circle cx="65" cy="77" r="7" fill="none" stroke="#d93025" stroke-width="5"/>'
          . '<circle cx="35" cy="77" r="7" fill="none" stroke="#d93025" stroke-width="5"/>'
          . '<circle cx="50" cy="48" r="4" fill="#201b1b"/>',
        'bombe' =>
            '<circle cx="45" cy="58" r="24" fill="#201b1b"/>'
          . '<circle cx="36" cy="49" r="5" fill="#5f6368"/>'
          . '<path d="M58 40 Q66 30 72 26" fill="none" stroke="#8d6e63" stroke-width="5" stroke-linecap="round"/>'
          . '<path d="M75 14 V30 M67 22 H83 M69 16 L81 28 M81 16 L69 28" stroke="#f9a825" stroke-width="3" stroke-linecap="round"/>',
    ];
    if (!isset($icons[$element])) {
        return '';
    }
    return '<svg class="rps-icon ' . e($class) . '" viewBox="0 0 100 100" role="img" aria-label="' . e($element) . '">'
         . svgFrame() . $icons[$element] . '</svg>';
}

/* ------------------------------------------------------------------ */
/* Your own images, with the drawn versions above as a fallback         */
/*   dice_image/dice1 ... dice6      pps_image/pps1 ... pps4            */
/* The file extension can be png, jpg, jpeg, gif, webp or svg.         */
/* ------------------------------------------------------------------ */

const DICE_IMAGE_DIR = 'dice_image';
const PPS_IMAGE_DIR  = 'pps_image';

/** Returns a path like "dice_image/dice4.png" or null if no such file exists. */
function findImage($dir, $name)
{
    foreach (['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'] as $ext) {
        if (is_file(__DIR__ . '/' . $dir . '/' . $name . '.' . $ext)) {
            return $dir . '/' . $name . '.' . $ext;
        }
    }
    return null;
}

function diceImage($value, $class = '')
{
    $value = max(1, min(6, (int)$value));
    $file  = findImage(DICE_IMAGE_DIR, 'dice' . $value);
    if ($file === null) {
        return diceSvg($value, $class);
    }
    return '<img class="die ' . e($class) . '" src="' . e($file) . '" alt="Dice ' . $value . '">';
}

function rpsImage($element, $class = '')
{
    $files = ['pierre' => 'pps1', 'papier' => 'pps2', 'ciseau' => 'pps3', 'bombe' => 'pps4'];
    if (!isset($files[$element])) {
        return '';
    }
    $file = findImage(PPS_IMAGE_DIR, $files[$element]);
    if ($file === null) {
        return rpsSvg($element, $class);
    }
    return '<img class="rps-icon ' . e($class) . '" src="' . e($file) . '" alt="' . e($element) . '">';
}