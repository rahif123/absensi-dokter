<?php
require_once __DIR__ . '/inti.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $_SESSION = [];
    session_regenerate_id(true);
}
header('Location: login.php');
