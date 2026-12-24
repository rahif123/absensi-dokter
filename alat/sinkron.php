<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../inti.php';
$opsi = $argv[1] ?? '--cek';
if (!in_array($opsi,['--cek','--cek-aktif','--terapkan'],true) || ($opsi !== '--cek' && !modeSimrs())) {
    fwrite(STDERR,"Gunakan --cek atau aktifkan SIMRS sebelum --terapkan.\n");
    exit(2);
}
try {
    $hasil = sinkronSimrs(konfigurasiSimrs(), $opsi !== '--terapkan');
    echo ($opsi !== '--terapkan' ? 'Pratinjau. ' : 'Berhasil. ').$hasil.PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR,pesanSimrs($e).PHP_EOL);
    exit(1);
}
