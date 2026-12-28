<?php
require_once __DIR__ . '/inti.php';
$admin = wajibLogin()['peran'] === 'admin';
try {
    [$p,$filter,$dari,$sampai,$periode] = parameterRekap($_GET);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    kepala('Rekap Absensi Dokter');
    echo '<p class="pesan gagal">'.h($e->getMessage()).'</p><a href="rekap.php">Kembali ke rekap hari ini</a>';
    kaki();
    exit;
}
$pilihanDokter = array_column(jalankan('SELECT id, nama, aktif FROM dokter ORDER BY aktif DESC, nama, id'), null, 'id');
$filter = pilihDokterRekap($filter, $pilihanDokter);
$params = $p + $filter;
$jenis = $p['jenis'];
$detail = $filter['detail'] !== '';
$rincian = $detail || $jenis === 'harian';
$sekarang = new DateTimeImmutable();
$polis = array_column(jalankan('SELECT DISTINCT poli FROM jadwal ORDER BY poli'), 'poli');
$namaDetail = $pilihanDokter[$filter['detail']] ?? null;
if ($detail && !$namaDetail) tolak(404, 'Dokter tidak ditemukan.');
[$baris,$dokter] = transaksi(function () use ($dari,$sampai,$sekarang,$filter,$rincian,$jenis) {
    $data = dataRekap($dari,$sampai,$sekarang,$filter);
    if ($rincian) {
        $baris = iterator_to_array($data, false);
        return [$baris, ringkasDokter($baris, false)];
    }
    return [[], ringkasDokter($data, $jenis === 'mingguan')];
});
$total = totalDokter($dokter);
$aktif = array_filter([$filter['dokter'], $filter['poli'], statusRekap()[$filter['status']] ?? ''], fn($v) => $v !== '');
kepala('Rekap Absensi Dokter');
bilahRekap($p,$filter,$dari,$sampai,$polis,$pilihanDokter);
require __DIR__.'/inc/laporan.php';
kaki();
