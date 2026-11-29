<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/functions.php';

if (isLoggedIn()) {
    logActivity($pdo, 'user_logout', 'User logged out: ' . ($_SESSION['username'] ?? ''));
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();
header('Location: /AutoSupply/pages/login.html');
exit;
