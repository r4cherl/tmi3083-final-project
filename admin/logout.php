<?php

require __DIR__ . '/core.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('dashboard.php');
}

// 1. Clear the saved login before opening the login page.
$_SESSION = [];
session_destroy();

redirectTo('login.php');
