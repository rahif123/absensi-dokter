<?php
// Tautan lama tetap dapat dibuka tanpa memproses perubahan data.
require_once __DIR__ . '/inti.php';
wajibAdmin();
header('Location: rekap.php', true, 303);
exit;
