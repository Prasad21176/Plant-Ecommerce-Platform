<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function aranoz_customer_verify_csrf(?string $token): bool
{
    if (empty($_SESSION['aranoz_customer_csrf']) || !is_string($_SESSION['aranoz_customer_csrf'])) {
        return false;
    }
    if (!is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['aranoz_customer_csrf'], $token);
}

function aranoz_customer_no_cache(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');
    header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
}

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $submittedToken = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : '';
    if (!aranoz_customer_verify_csrf($submittedToken)) {
        aranoz_customer_no_cache();
        header('Location: login.php?error=csrf');
        exit();
    }
}

// Clear only customer session keys; keep any active admin session untouched
unset(
    $_SESSION['email'],
    $_SESSION['user_id'],
    $_SESSION['user_name'],
    $_SESSION['id'],
    $_SESSION['aranoz_customer_csrf']
);

session_regenerate_id(true);

aranoz_customer_no_cache();
header('Location: index.php?customer_logged_out=1');
exit();