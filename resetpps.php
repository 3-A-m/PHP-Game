<?php
require __DIR__ . '/helpers.php';

// Only reset on a POST (a plain link/prefetch shouldn't wipe the game).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    resetPps(); // clears used elements AND scores
}

redirect('pps.php');