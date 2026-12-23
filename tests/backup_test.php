<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../alat/arsip.php';
$dir = sys_get_temp_dir() . '/uji arsip ' . bin2hex(random_bytes(8));
mkdir($dir, 0700);
$path = $dir . '/berkas uji.sql.gz';
try {
    $sql = '';
    foreach (tabelWajib() as $t) $sql .= "CREATE TABLE `$t` (id int);\n";
    $valid = gzencode($sql . "-- Dump completed on 2026-12-23\n");
    file_put_contents($path, $valid);
    $fp = periksaDump($path);
    cek(str_starts_with(stream_get_contents($fp),'CREATE TABLE'), 'dump utuh');
    fclose($fp);
    foreach (['', substr($valid,0,-4), $valid.'x', gzencode($sql), gzencode("-- Dump completed\n")] as $rusak) {
        file_put_contents($path,$rusak);
        $tolak = false;
        try { periksaDump($path); } catch (RuntimeException $e) { $tolak = true; }
        cek($tolak, 'backup rusak');
    }
} finally {
    if (is_file($path)) unlink($path);
    rmdir($dir);
}
