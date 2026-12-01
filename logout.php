<?php
session_start();
include 'db_connector.php';
include 'audit_helper.php';

if (!empty($_SESSION['user_id'])) {
    audit_log($conn, $_SESSION['user_id'], 'User logged out');
}

// Clear all session data
$_SESSION = [];

// Destroy the session cookie if it exists
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// Destroy the session
session_destroy();

// Redirect to login page or homepage after logout
header('Location: login.php');
exit();
