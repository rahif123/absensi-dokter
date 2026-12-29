<?php
require_once __DIR__ . '/inti.php';
require_once __DIR__ . '/xlsx.php';
wajibLogin();

try {
    [$p, $filter, $dari, $sampai, $periode] = parameterRekap($_GET);
} catch (InvalidArgumentException $e) {
    tolak(400, $e->getMessage());
}
$jenis = $p['jenis'];
$nama = $p['bulan'] ?? ($jenis === 'harian' ? $p['tanggal'] : $dari->format('Y-m-d').'-sampai-'.$sampai->format('Y-m-d'));
session_write_close();
$sekarang = new DateTimeImmutable();
$judul  = 'Rekap ' . ucfirst($jenis) . ' Absensi Dokter - ' . NAMA_RS . " - $periode";
$isi = transaksi(function () use ($dari, $sampai, $sekarang, $jenis, $judul, $filter) {
    $baris = fn() => dataRekap($dari, $sampai, $sekarang, $filter);
    $lembar = [];

    if ($jenis !== 'harian') {
        $dokter = ringkasDokter($baris(), false);
        $susun = fn($d, $gaya) => array_map(fn($v) => [$v, $gaya], [$d['nama'], $d['jadwal'], $d['hadir'], $d['tepat'], $d['telat'], $d['menit_telat'], $d['cepat'], $d['menit_cepat'], $d['absen'], $d['lupa']]);
        $total = totalDokter($dokter);
        $lembar[] = [
            'nama' => 'Ringkasan', 'judul' => $judul,
            'kepala' => ['Dokter', 'Jadwal', 'Hadir', 'Tepat waktu', 'Terlambat', 'Menit terlambat', 'Pulang cepat', 'Menit pulang cepat', 'Tidak hadir', 'Belum absen keluar', 'Total praktik (jam:menit)'],
            'baris' => array_map(fn($d) => [...$susun($d, 'biasa'), [$d['menit'] / 1440, 'lama']], $dokter),
            'total' => $dokter ? [...$susun($total, 'total'), [$total['menit'] / 1440, 'total_lama']] : [],
            'lebar' => [34, 9, 9, 15, 13, 18, 14, 21, 12, 19, 25],
        ];
    }
    $lembar[] = [
        'nama' => 'Rincian', 'judul' => $judul,
        'kepala' => ['Tanggal', 'Hari', 'Dokter', 'Poliklinik', 'Jadwal masuk', 'Jam selesai', 'Masuk aktual', 'Keluar', 'Lama praktik', 'Menit terlambat', 'Menit pulang cepat', 'Ketepatan masuk', 'Dicatat masuk', 'Dicatat keluar', 'Dikoreksi oleh', 'Alasan koreksi'],
        'baris' => (function () use ($baris) {
            foreach ($baris() as $b) yield [
                [serialXlsx($b['tanggal']), 'tanggal'], NAMA_HARI[(int)$b['mulai']->format('N')], $b['nama'], $b['poli'],
                [serialXlsx($b['mulai']), 'jam'], [serialXlsx($b['selesai']), 'jam'], [serialXlsx($b['masuk']), 'waktu'], [serialXlsx($b['keluar']), 'waktu'],
                [$b['lama'] === null ? null : $b['lama'] / 1440, 'lama'], $b['telat'] ?: null, $b['cepat'] ?: null, statusRekap()[statusMasuk($b)],
                $b['nama_masuk'], $b['nama_keluar'], $b['nama_koreksi'], $b['nama_koreksi'] ? $b['catatan'] : null,
            ];
        })(),
        'lebar' => [12, 9, 34, 22, 16, 14, 20, 20, 13, 18, 21, 20, 20, 20, 20, 30],
    ];

    return streamXlsx($lembar);
});
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"rekap-$jenis-dokter-$nama.xlsx\"");
header('Content-Length: ' . fstat($isi)['size']);
header('Cache-Control: private, no-store');
fpassthru($isi);
fclose($isi);
