<?php
require_once __DIR__.'/inti.php';
wajibAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') tolak(405,'Gunakan POST.');
wajibCsrf();
if (!modeSimrs()) tolak(403,'Mode SIMRS tidak aktif.');
$asal = isian($_POST,'asal') === 'dokter.php' ? 'dokter.php' : 'jadwal.php';
$aksi = isian($_POST,'aksi');
if (!in_array($aksi,['cek','terapkan'],true)) tolak(400,'Aksi tidak valid.');
try {
    $hasil = sinkronSimrs(konfigurasiSimrs(),$aksi === 'cek');
    pindah($asal, ($aksi === 'cek' ? 'Pratinjau tanpa menyimpan. ' : 'Berhasil. ').$hasil);
} catch (Throwable $e) {
    pindah($asal,pesanSimrs($e),'gagal');
}
