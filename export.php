<?php
require_once __DIR__ . '/inti.php';
require_once __DIR__ . '/xlsx.php';
wajibLogin();

$jenis = isian($_GET, 'jenis');
if ($jenis === 'harian') {
    $dari = $sampai = tanggalDari(isian($_GET, 'tanggal'));
    $periode = NAMA_HARI[(int)$dari->format('N')] . ', ' . tanggalIndo($dari);
    $nama = $dari->format('Y-m-d');
} elseif ($jenis === 'mingguan') {
    [$dari, $sampai] = rentangMinggu(tanggalDari(isian($_GET, 'tanggal')));
    $periode = tanggalIndo($dari) . ' – ' . tanggalIndo($sampai);
    $nama = $dari->format('Y-m-d') . '-sampai-' . $sampai->format('Y-m-d');
} elseif ($jenis === 'bulanan') {
    [$dari, $sampai] = rentangBulan(isian($_GET, 'bulan'));
    $periode = NAMA_BULAN[(int)$dari->format('n')] . ' ' . $dari->format('Y');
    $nama = $dari->format('Y-m');
} else {
    tolak(400, 'Jenis rekap tidak dikenal.');
}

session_write_close();
$sekarang = new DateTimeImmutable();
$judul  = 'Rekap ' . ucfirst($jenis) . ' Absensi Dokter - ' . NAMA_RS . " - $periode";
$isi = transaksi(function () use ($dari, $sampai, $sekarang, $jenis, $judul) {
    // Baca per minggu. Ringkasan dan rincian memakai snapshot dan jam acuan yang sama.
    $baris = function () use ($dari, $sampai, $sekarang) {
        for ($t = $dari; $t <= $sampai; $t = $t->modify('+7 days')) {
            yield from iterasiAbsensi($t, min($t->modify('+6 days'), $sampai), $sekarang);
        }
    };
    $lembar = [];

    if ($jenis !== 'harian') {
        $dokter = ringkasDokter($baris(), false);
        $jenisIzin = [...JENIS_IZIN, 'Libur'];
        $susun = fn($d, $gaya) => array_map(fn($v) => [$v, $gaya], [$d['nama'], $d['jadwal'], $d['hadir'], $d['telat'], $d['menit_telat'],
                  ...array_map(fn($x) => $d['per_izin'][$x], $jenisIzin), $d['absen'], $d['lupa']]);
        $total = totalDokter($dokter);
        $lembar[] = [
            'nama' => 'Ringkasan', 'judul' => $judul,
            'kepala' => ['Dokter', 'Jadwal', 'Hadir', 'Terlambat', 'Menit terlambat', ...$jenisIzin, 'Tidak hadir', 'Belum absen keluar', 'Total praktik (jam:menit)'],
            'baris' => array_map(fn($d) => [...$susun($d, 'biasa'), [$d['menit'] / 1440, 'lama']], $dokter),
            'total' => $dokter ? [...$susun($total, 'total'), [$total['menit'] / 1440, 'total_lama']] : [],
            'lebar' => [34, 9, 9, 11, 16, ...array_fill(0, count($jenisIzin), 11), 12, 19, 25],
        ];
    }
    $lembar[] = [
        'nama' => 'Rincian', 'judul' => $judul,
        'kepala' => ['Tanggal', 'Hari', 'Dokter', 'Poliklinik', 'Jam mulai', 'Jam selesai', 'Masuk', 'Keluar', 'Lama praktik', 'Menit terlambat', 'Status', 'Keterangan izin', 'Dicatat masuk', 'Dicatat keluar', 'Dikoreksi oleh', 'Alasan koreksi'],
        'baris' => (function () use ($baris) {
            foreach ($baris() as $b) yield [
                [serialXlsx($b['tanggal']), 'tanggal'], NAMA_HARI[(int)$b['mulai']->format('N')], $b['nama'], $b['poli'],
                [serialXlsx($b['mulai']), 'jam'], [serialXlsx($b['selesai']), 'jam'], [serialXlsx($b['masuk']), 'waktu'], [serialXlsx($b['keluar']), 'waktu'],
                [$b['lama'] === null ? null : $b['lama'] / 1440, 'lama'], $b['telat'] ?: null, $b['label'], $b['ket_izin'],
                $b['nama_masuk'], $b['nama_keluar'], $b['nama_koreksi'], $b['nama_koreksi'] ? $b['catatan'] : null,
            ];
        })(),
        'lebar' => [12, 9, 34, 22, 11, 11, 20, 20, 13, 16, 19, 26, 20, 20, 20, 30],
    ];

    return streamXlsx($lembar);
});
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"rekap-$jenis-dokter-$nama.xlsx\"");
header('Content-Length: ' . fstat($isi)['size']);
header('Cache-Control: private, no-store');
fpassthru($isi);
fclose($isi);
