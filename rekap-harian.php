<?php
require_once __DIR__ . '/inti.php';
wajibLogin();
header('Location: ' . urlRekap(['jenis'=>'harian'] + $_GET));
exit;
