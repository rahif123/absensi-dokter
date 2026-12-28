<?php
if (PHP_SAPI !== 'cli') exit;
cek(h('<"&>') === '&lt;&quot;&amp;&gt;', 'HTML');
cek(h("\xff") !== '', 'UTF8 rusak');
cek(isian(['x'=>[]], 'x') === '', 'isian array');
cek(strlen(tokenCsrf()) === 64, 'panjang token');
cek(str_contains(inputCsrf(), tokenCsrf()), 'token form');
$_POST['csrf'] = tokenCsrf();
wajibCsrf();
unset($_POST['csrf']);
foreach (['sinkron','pengguna','dokter','jadwal','izin','koreksi','belum-keluar','akun','export','index','rekap-harian','rekap-mingguan','rekap-bulanan','login','logout'] as $i=>$halaman) {
    $kode = file_get_contents(__DIR__ . "/../$halaman.php");
    if ($i < 13) cek(str_contains($kode, $i < 7 ? 'wajibAdmin()' : 'wajibLogin()'), "akses $halaman");
    if (str_contains($kode, "'POST'")) cek(str_contains($kode, 'wajibCsrf()'), "CSRF $halaman");
}
