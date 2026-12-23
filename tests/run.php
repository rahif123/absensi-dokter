<?php
if (PHP_SAPI !== 'cli') exit;
const ABSENSI_UJI = true;
const BUKA_ABSEN = 30;
const TOLERANSI_TERLAMBAT = 15;
set_exception_handler(function (Throwable $e) {
    fwrite(STDERR, $e->getMessage()." di ".$e->getFile().":".$e->getLine()."\n");
    exit(1);
});
set_error_handler(function ($kode, $pesan, $file, $baris) {
    if (error_reporting() & $kode) throw new ErrorException($pesan, 0, $kode, $file, $baris);
    return false;
});
require_once __DIR__ . '/../inti.php';
$n = 0;
function cek($hasil, string $nama) {
    global $n;
    if (!$hasil) throw new RuntimeException("Gagal: $nama");
    ++$n;
}
foreach (glob(__DIR__ . '/*_test.php') as $file) require $file;
echo "$n pemeriksaan lulus.\n";
