<?php
require_once __DIR__ . '/inti.php';
wajibLogin();
header('Location: ' . urlRekap(['jenis'=>'bulanan'] + $_GET));
exit;
