<?php
require_once __DIR__ . '/inti.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $cookie['path'], $cookie['domain'], $cookie['secure'], true);
    session_destroy();
}
header('Location: login.php');
