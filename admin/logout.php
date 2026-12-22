<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session variables
$_SESSION = [];

// Remove the session cookie when applicable
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'] ?: '/plant-ecommerce-main1/admin/',
        $params['domain'] ?: '',
        (bool)$params['secure'],
        (bool)$params['httponly']
    );
}

// Destroy the active PHP session
session_destroy();

// Prevent browser caching of post-logout state
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

// Redirect to existing admin login page inside /plant-ecommerce-main1/admin/
header('Location: login.php');
exit();