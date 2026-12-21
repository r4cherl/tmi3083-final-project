<?php
// Safe file inclusion and path helpers.

// Only pages listed here can ever be loaded by name.
// Add pages to list as they are created.
const ALLOWED_PAGES = [
    'home'     => 'home.php',
    'menu'     => 'menu.php',
    'cart'     => 'cart.php',
    'login'    => 'login.php',
    'register' => 'register.php',
];

// Turns a page name from the URL (e.g. ?page=menu) into a real file path.
// Returns null if the name is not on the allowed list.
function resolve_page(string $name): ?string {
    if (!array_key_exists($name, ALLOWED_PAGES)) {
        return null;
    }
    $path = dirname(__DIR__) . '/' . ALLOWED_PAGES[$name];
    return is_file($path) ? $path : null;
}

// Makes sure a file path stays inside a base folder
// Returns the full safe path, or null if it is outside the folder or missing.
function safe_path(string $baseDir, string $userPath): ?string {
    $base = realpath($baseDir);
    if ($base === false) {
        return null;
    }
    $full = realpath($base . DIRECTORY_SEPARATOR . $userPath);
    if ($full === false) {
        return null;
    }
    if (strpos($full, $base . DIRECTORY_SEPARATOR) !== 0) {
        return null;
    }
    return $full;
}