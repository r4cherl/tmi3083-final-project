<?php
// Form validation helpers. Each function returns null if the value is OK,
// or an error message if it is not.

function clean_text(string $value): string {
    return trim($value);
}

// Full name: letters only uppercase, lowercase, mixed, single spaces between words allowed.
function validate_full_name(string $name): ?string {
    if ($name === '') {
        return 'Full name is required.';
    }
    if (strlen($name) > 100) {
        return 'Full name must be 100 characters or fewer.';
    }
    if (!preg_match('/^[A-Za-z]+(?: [A-Za-z]+)*$/', $name)) {
        return 'Full name can only contain letters.';
    }
    return null;
}

function validate_email_address(string $email): ?string {
    if ($email === '') {
        return 'Email is required.';
    }
    if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }
    return null;
}

// Password rules
// 6-8 characters, one uppercase, one number, one special character, no spaces.
function validate_password(string $password): ?string {
    if (strlen($password) < 6 || strlen($password) > 8) {
        return 'Password must be 6 to 8 characters long.';
    }
    if (preg_match('/\s/', $password)) {
        return 'Password must not contain spaces.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one number.';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'Password must contain at least one special character.';
    }
    return null;
}

// Store passwords as a one-way hash
function hash_password(string $password): string {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Used at login to compare what the user typed with the stored hash.
function check_password(string $password, string $hash): bool {
    return password_verify($password, $hash);
}