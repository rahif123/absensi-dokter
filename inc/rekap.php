<?php
// Satu baris per jadwal per tanggal dalam rentang, termasuk yang tidak diabsen, urut tanggal lalu jam.
function barisAbsensi(DateTimeImmutable $dari, DateTimeImmutable $sampai, DateTimeImmutable $sekarang) {
    return transaksi(fn() => iterator_to_array(iterasiAbsensi($dari, $sampai, $sekarang), false));
}

// Panggil dalam satu transaksi agar jadwal, kehadiran dan izin dibaca dari snapshot yang sama.
function iterasiAbsensi(DateTimeImmutable $dari, DateTimeImmutable $sampai, DateTimeImmutable $sekarang): Generator {
    $rentang = [$dari->format('Y-m-d'), $sampai->format('Y-m-d')];
    $jadwal = jalankan('SELECT j.*, d.nama FROM jadwal j JOIN dokter d ON d.id=j.id_dokter
                        WHERE (j.berlaku_sampai IS NULL OR j.berlaku_sampai >= ?) AND j.berlaku_dari <= ?
                        ORDER BY j.jam_mulai, d.nama', $rentang);
    $absen = [];
    foreach (jalankan('SELECT a.*, pm.nama AS nama_masuk, pk.nama AS nama_keluar, pr.nama AS nama_koreksi
                       FROM absensi a LEFT JOIN pengguna pm ON pm.id=a.petugas_masuk
                       LEFT JOIN pengguna pk ON pk.id=a.petugas_keluar
                       LEFT JOIN pengguna pr ON pr.id=a.petugas_koreksi
                       WHERE a.tanggal BETWEEN ? AND ?', $rentang) as $a) {
        $absen[$a['id_jadwal'] . '|' . $a['tanggal']] = $a;
    }
    // Izin dokter diurutkan lebih dulu, sehingga didahulukan daripada libur umum.
    $izin = jalankan('SELECT * FROM izin WHERE sampai >= ? AND dari <= ? ORDER BY id_dokter IS NULL, id', $rentang);


    for ($t = $dari; $t <= $sampai; $t = $t->modify('+1 day')) {
        $tgl = $t->format('Y-m-d');
        foreach ($jadwal as $j) {
            if (!berlaku($j, $t)) continue;
            $cocok = null;
            foreach ($izin as $i) {
                if ($i['dari'] <= $tgl && $i['sampai'] >= $tgl && ($i['id_dokter'] === null || $i['id_dokter'] == $j['id_dokter'])) {
                    $cocok = $i;
                    break;
                }
            }
            yield hitungBaris($j, $tgl, $absen[$j['id'] . '|' . $tgl] ?? [], $sekarang, $cocok);
        }
    }
}

// Jumlahkan baris absensi per dokter, urut nama. Dipakai rekap mingguan, bulanan, dan export.
function ringkasDokter(iterable $baris, bool $simpanHari = true) {
    $dokter = [];
    foreach ($baris as $b) {
        $d = &$dokter[$b['id_dokter']];
        $d ??= ['nama' => $b['nama'], 'hari' => [], 'jadwal' => 0, 'hadir' => 0, 'telat' => 0, 'menit_telat' => 0, 'izin' => 0,
                'per_izin' => array_fill_keys([...JENIS_IZIN, 'Libur'], 0), 'absen' => 0, 'lupa' => 0, 'menit' => 0];
        if ($simpanHari) $d['hari'][$b['tanggal']][] = $b;
        $d['jadwal']++;
        $d['hadir']       += $b['masuk'] ? 1 : 0;
        $d['telat']       += $b['telat'] ? 1 : 0;
        $d['menit_telat'] += $b['telat'];
        $d['absen']       += $b['status'] === 'absen' ? 1 : 0;
        $d['lupa']        += $b['status'] === 'lupa' ? 1 : 0;
        $d['menit']       += $b['lama'] ?? 0;
        if ($b['status'] === 'izin') {
            $d['izin']++;
            $d['per_izin'][$b['label']] = ($d['per_izin'][$b['label']] ?? 0) + 1;
        }
        unset($d);
    }
    usort($dokter, fn($a, $b) => strcasecmp($a['nama'], $b['nama']));
    return $dokter;
}

function totalDokter(array $dokter) {
    $total = ['nama' => 'Total', 'per_izin' => []];
    foreach (['jadwal', 'hadir', 'telat', 'menit_telat', 'izin', 'absen', 'lupa', 'menit'] as $k) $total[$k] = array_sum(array_column($dokter, $k));
    foreach ([...JENIS_IZIN, 'Libur'] as $x) $total['per_izin'][$x] = array_sum(array_column(array_column($dokter, 'per_izin'), $x));
    return $total;
}
