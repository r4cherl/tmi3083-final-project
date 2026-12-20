<?php

require __DIR__ . '/core.php';

$name = requireAdmin();

// Both pages use the same totals. Reports show the full order list.
$report = false;

require __DIR__ . '/sales.php';
