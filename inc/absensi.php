<?php
const LABEL_STATUS = [
    'akan' => 'Akan praktik',
    'belum' => 'Belum absen',
    'praktik' => 'Sedang praktik',
    'selesai' => 'Selesai',
    'lupa' => 'Belum absen keluar',
    'absen' => 'Tidak hadir',
];

function hitungBaris(array $j, $tgl, array $a, DateTimeImmutable $sekarang)
{
    $mulai   = new DateTimeImmutable("$tgl {$j['jam_mulai']}");
    $selesai = new DateTimeImmutable("$tgl {$j['jam_selesai']}");
    if ($selesai <= $mulai) $selesai = $selesai->modify('+1 day'); // lewat tengah malam
    $masuk  = $a['masuk'] ?? null;
    $keluar = $a['keluar'] ?? null;

    if ($masuk && $keluar)         $status = 'selesai';
    elseif ($masuk)                $status = $sekarang <= $selesai ? 'praktik' : 'lupa';
    elseif ($sekarang < $mulai)    $status = 'akan';
    elseif ($sekarang <= $selesai) $status = 'belum';
    else                           $status = 'absen';

    // Selisih dihitung per menit penuh, sesuai jam yang tampil di layar.
    $menit = fn($x) => intdiv((new DateTimeImmutable($x))->getTimestamp(), 60);
    $telat = $masuk ? $menit($masuk) - intdiv($mulai->getTimestamp(), 60) : 0;
    // Hanya menit di dalam jam praktik yang dihitung, walau absen keluar sebelum jam mulai.
    $cepat = $masuk && $keluar ? intdiv($selesai->getTimestamp() - max($mulai->getTimestamp(), $menit($keluar) * 60), 60) : 0;

    $buka  = $mulai->modify('-' . BUKA_ABSEN . ' minutes');
    $batas = $selesai->modify('+' . BATAS_KELUAR_JAM . ' hours');

    return [
        'buka' => $buka,
        'batas_keluar' => $batas,
        'boleh_masuk'  => !$masuk && $sekarang >= $buka && $sekarang <= $selesai,
        'boleh_keluar' => $masuk && !$keluar && new DateTimeImmutable($masuk) <= $sekarang && $sekarang <= $batas,
        'id_jadwal' => (int)$j['id'],
        'id_dokter' => (int)$j['id_dokter'],
        'tanggal' => $tgl,
        'nama' => $j['nama'],
        'poli' => $j['poli'],
        'mulai' => $mulai,
        'selesai' => $selesai,
        'masuk' => $masuk,
        'keluar' => $keluar,
        'status' => $status,
        'label' => LABEL_STATUS[$status],
        'telat' => max(0, $telat),
        'cepat' => max(0, $cepat),
        'lama' => $masuk && $keluar ? $menit($keluar) - $menit($masuk) : null,
        'nama_masuk' => $a['nama_masuk'] ?? null,
        'nama_keluar' => $a['nama_keluar'] ?? null,
        'nama_koreksi' => $a['nama_koreksi'] ?? null,
        'catatan' => $a['catatan'] ?? null,
    ];
}

// Praktik yang bisa diabsen sekarang: semua jadwal hari ini, ditambah praktik kemarin yang
// belum selesai (lewat tengah malam) atau baru selesai tetapi belum diabsen keluar, dan praktik
// besok yang absennya sudah dibuka (mulai sesaat setelah tengah malam).
function daftarAbsen(DateTimeImmutable $sekarang)
{
    $hariIni = $sekarang->setTime(0, 0);
    return array_values(array_filter(
        barisAbsensi($hariIni->modify('-1 day'), $hariIni->modify('+1 day'), $sekarang),
        fn($b) => $b['tanggal'] === $hariIni->format('Y-m-d')
            || $b['boleh_masuk'] || $b['boleh_keluar']
    ));
}

// Yang harus dikerjakan petugas sekarang tampil paling atas. Urutan jam di dalam kelompok tetap.
function kelompokAbsen(array $daftar, DateTimeImmutable $sekarang): array
{
    $kelompok = ['Perlu diabsen' => [], 'Sedang praktik' => [], 'Nanti' => [], 'Sudah lewat' => []];
    foreach ($daftar as $b) {
        if ($b['status'] === 'praktik') $nama = 'Sedang praktik';
        elseif ($b['boleh_masuk'] || $b['boleh_keluar']) $nama = 'Perlu diabsen';
        else $nama = $sekarang < $b['buka'] && !$b['masuk'] ? 'Nanti' : 'Sudah lewat';
        $kelompok[$nama][] = $b;
    }
    return array_filter($kelompok);
}

function daftarBelumKeluar(DateTimeImmutable $sekarang)
{
    return iterator_to_array(praktikTerbuka($sekarang), false);
}

function jumlahPerluKoreksi(DateTimeImmutable $sekarang): int
{
    $n = 0;
    foreach (praktikTerbuka($sekarang) as $b) if (!$b['boleh_keluar']) ++$n;
    return $n;
}

function praktikTerbuka(DateTimeImmutable $sekarang): Generator
{
    $data = jalankan('SELECT j.*, d.nama, a.tanggal, a.masuk, p.nama AS nama_masuk, k.nama AS nama_koreksi
        FROM absensi a JOIN jadwal j ON a.id_jadwal=j.id JOIN dokter d ON j.id_dokter=d.id
        LEFT JOIN pengguna p ON p.id=a.petugas_masuk LEFT JOIN pengguna k ON k.id=a.petugas_koreksi
        WHERE a.keluar IS NULL AND a.masuk IS NOT NULL ORDER BY a.tanggal,j.jam_mulai,d.nama');
    foreach ($data as $r) {
        $b = hitungBaris($r, $r['tanggal'], $r, $sekarang);
        if ($b['status'] === 'lupa') yield $b;
    }
}

function kunciPraktik($b, $sekarang)
{
    $d = kunciDokter($b['id_dokter'], false);
    $j = satuBaris('SELECT * FROM jadwal WHERE id=? FOR UPDATE', [$b['id_jadwal']]);
    $tgl = $b['tanggal'];
    if (!$j || $j['id_dokter'] != $d['id'] || !berlaku($j, new DateTimeImmutable($tgl))) {
        throw new DomainException('Jadwal sudah berubah. Muat ulang halaman.');
    }
    $j['nama'] = $d['nama'];
    $a = satuBaris('SELECT * FROM absensi WHERE id_jadwal=? AND tanggal=? FOR UPDATE', [$j['id'], $tgl]);
    $baru = hitungBaris($j, $tgl, $a ?? [], $sekarang);
    if (versiPraktik($baru) !== versiPraktik($b)) throw new DomainException('Data praktik berubah. Periksa kembali.');
    return [$baru, $a];
}

function versiPraktik($b)
{
    return hash('sha256', serialize([
        $b['tanggal'],
        $b['id_jadwal'],
        $b['poli'],
        $b['mulai']->getTimestamp(),
        $b['selesai']->getTimestamp(),
        $b['masuk'],
        $b['keluar']
    ]));
}

function catatAbsen($b, $aksi, $petugas, DateTimeImmutable $sekarang)
{
    return transaksi(function () use ($b, $aksi, $petugas, $sekarang) {
        [$praktik, $lama] = kunciPraktik($b, $sekarang);
        if (!in_array($aksi, ['masuk', 'keluar'], true) || !$praktik['boleh_' . $aksi]) return false;
        $waktu = $sekarang->format('Y-m-d H:i:s');
        if (!$lama) {
            return jalankan(
                'INSERT INTO absensi (id_jadwal,tanggal,masuk,petugas_masuk) VALUES (?,?,?,?)',
                [$b['id_jadwal'], $b['tanggal'], $waktu, $petugas]
            ) === 1;
        }
        $sql = $aksi === 'masuk'
            ? 'UPDATE absensi SET masuk=?, petugas_masuk=? WHERE id=? AND masuk IS NULL AND keluar IS NULL'
            : 'UPDATE absensi SET keluar=?, petugas_keluar=? WHERE id=? AND masuk IS NOT NULL AND keluar IS NULL';
        return jalankan($sql, [$waktu, $petugas, $lama['id']]) === 1;
    });
}
