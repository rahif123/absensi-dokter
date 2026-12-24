<?php
if (PHP_SAPI !== 'cli' || !defined('ABSENSI_UJI')) require_once __DIR__ . '/conf/conf.php';
require_once __DIR__ . '/inc/bootstrap.php';
require_once __DIR__ . '/inc/helper.php';
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/csrf.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/waktu.php';
require_once __DIR__ . '/inc/rekap.php';
require_once __DIR__ . '/inc/backup.php';
require_once __DIR__ . '/inc/ui.php';
require_once __DIR__ . '/inc/absensi.php';
require_once __DIR__ . '/inc/jadwal.php';
require_once __DIR__ . '/inc/koreksi.php';
require_once __DIR__ . '/inc/rekap-ui.php';
require_once __DIR__ . '/inc/simrs.php';
