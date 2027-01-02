<?php
/**
 * Email configuration for Fusion by Wazzaabi.
 * Do NOT commit or submit this file with real API keys or App Passwords.
 *
 * Option A (Recommended for free hosting): Brevo REST API
 *  - Fill in 'brevo_api_key' and 'from_email' (verified sender in Brevo).
 *
 * Option B (Works on local XAMPP / paid hosts): Gmail SMTP (port 465 SSL)
 *  - Leave 'brevo_api_key' empty (''), then fill in 'smtp_username' and
 *    your 16-character Google App Password in 'smtp_password'.
 */
return [
    // Option A: Brevo API
    'brevo_api_key' => '',
    'from_email'    => 'ezadfazlan@gmail.com',
    'from_name'     => 'Fusion by Wazzaabi',

    // Option B: Gmail SMTP fallback (used automatically if brevo_api_key is empty)
    'smtp_host'     => 'smtp.gmail.com',
    'smtp_port'     => 465,
    'smtp_username' => 'ezadfazlan@gmail.com',
    'smtp_password' => 'rkpp pflz fdeo cydq',
];