<?php
require_once __DIR__ . '/inti.php';
wajibLogin();
header('Location: ' . urlRekap(['jenis'=>'mingguan'] + $_GET));
exit;
