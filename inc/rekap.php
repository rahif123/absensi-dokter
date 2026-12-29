<?php
// Satu baris per jadwal per tanggal dalam rentang, termasuk yang tidak diabsen, urut tanggal lalu jam.
function barisAbsensi(DateTimeImmutable $dari, DateTimeImmutable $sampai, DateTimeImmutable $sekarang) {
    return transaksi(fn() => iterator_to_array(iterasiAbsensi($dari, $sampai, $sekarang), false));
}

// Panggil dalam satu transaksi agar jadwal dan kehadiran dibaca dari snapshot yang sama.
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
    for ($t = $dari; $t <= $sampai; $t = $t->modify('+1 day')) {
        $tgl = $t->format('Y-m-d');
        foreach ($jadwal as $j) {
            if (!berlaku($j, $t)) continue;
            yield hitungBaris($j, $tgl, $absen[$j['id'] . '|' . $tgl] ?? [], $sekarang);
        }
    }
}

// Jumlahkan baris absensi per dokter, urut nama. Dipakai rekap mingguan, bulanan, dan export.
function ringkasDokter(iterable $baris, bool $simpanHari = true) {
    $dokter = [];
    foreach ($baris as $b) {
        $d = &$dokter[$b['id_dokter']];
        $d ??= ['id_dokter' => $b['id_dokter'], 'nama' => $b['nama'], 'hari' => [], 'jadwal' => 0, 'hadir' => 0, 'telat' => 0, 'menit_telat' => 0, 'cepat' => 0, 'menit_cepat' => 0, 'tepat' => 0,
                'absen' => 0, 'lupa' => 0, 'menit' => 0];
        if ($simpanHari) $d['hari'][$b['tanggal']][] = $b;
        $d['jadwal']++;
        $d['hadir']       += $b['masuk'] ? 1 : 0;
        $d['telat']       += $b['telat'] ? 1 : 0;
        $d['menit_telat'] += $b['telat'];
        $d['cepat']       += $b['cepat'] ? 1 : 0;
        $d['menit_cepat'] += $b['cepat'];
        $d['absen']       += $b['status'] === 'absen' ? 1 : 0;
        $d['lupa']        += $b['status'] === 'lupa' ? 1 : 0;
        $d['menit']       += $b['lama'] ?? 0;
        $d['tepat'] += statusMasuk($b) === 'tepat' ? 1 : 0;
        unset($d);
    }
    usort($dokter, fn($a, $b) => strcasecmp($a['nama'], $b['nama']));
    return $dokter;
}

function totalDokter(array $dokter) {
    $total = ['nama' => 'Total'];
    foreach (['jadwal', 'hadir', 'telat', 'menit_telat', 'cepat', 'menit_cepat', 'tepat', 'absen', 'lupa', 'menit'] as $k) $total[$k] = array_sum(array_column($dokter, $k));
    return $total;
}

const TAB_REKAP = ['harian','mingguan','bulanan','rentang'];

function statusRekap() {
    return ['hadir'=>'Hadir', 'tepat'=>'Tepat waktu', 'telat'=>'Terlambat',
            'akan'=>LABEL_STATUS['akan'], 'belum'=>LABEL_STATUS['belum'], 'absen'=>LABEL_STATUS['absen']];
}

function statusMasuk($b) {
    return $b['masuk'] ? ($b['telat'] > 0 ? 'telat' : 'tepat') : $b['status'];
}

function tandaMasuk($b) {
    $status = statusMasuk($b);
    $kelas = $status === 'tepat' ? 'selesai' : $status;
    $menit = $status === 'telat' ? ' '.$b['telat'].' mnt' : '';
    return '<span class="st '.h($kelas).'">'.h(statusRekap()[$status].$menit).'</span>';
}

function tandaCepat($b) {
    return $b['cepat'] ? ' <span class="st cepat">Pulang cepat ' . $b['cepat'] . ' mnt</span>' : '';
}

function tanggalRekap($nilai) {
    $t = tanggalDari($nilai);
    if ($t->format('Y-m-d') !== $nilai) throw new InvalidArgumentException('Tanggal tidak valid.');
    return $t;
}

function parameterRekap(array $input) {
    $get = fn($k) => isian($input, $k);
    $jenis = $get('jenis') ?: 'harian';
    if (!in_array($jenis, TAB_REKAP, true)) throw new InvalidArgumentException('Periode tidak dikenal.');
    $hari = date('Y-m-d');
    $p = ['jenis'=>$jenis];
    if ($jenis === 'rentang') {
        $dari = tanggalRekap($get('dari') ?: $hari);
        $sampai = tanggalRekap($get('sampai') ?: $dari->format('Y-m-d'));
        if ($dari > $sampai || $dari->diff($sampai)->days >= 366) {
            throw new InvalidArgumentException('Tanggal akhir harus sama atau setelah tanggal awal. Maksimal 366 hari.');
        }
        $p += ['dari'=>$dari->format('Y-m-d'), 'sampai'=>$sampai->format('Y-m-d')];
    } elseif ($jenis === 'bulanan') {
        $p['bulan'] = $get('bulan') ?: date('Y-m');
        $dari = tanggalRekap($p['bulan'].'-01');
        $sampai = $dari->modify('last day of this month');
    } else {
        $p['tanggal'] = $get('tanggal') ?: $hari;
        $dari = $sampai = tanggalRekap($p['tanggal']);
        if ($jenis === 'mingguan') [$dari,$sampai] = rentangMinggu($dari);
    }
    $periode = match ($jenis) {
        'harian' => NAMA_HARI[(int)$dari->format('N')].', '.tanggalIndo($dari),
        'bulanan' => NAMA_BULAN[(int)$dari->format('n')].' '.$dari->format('Y'),
        default => tanggalIndo($dari).' – '.tanggalIndo($sampai),
    };
    $filter = ['dokter'=>$get('dokter'), 'poli'=>$get('poli'), 'status'=>$get('status'), 'detail'=>$get('detail')];
    if (($filter['status'] !== '' && !isset(statusRekap()[$filter['status']]))
        || ($filter['detail'] !== '' && !preg_match('/^[1-9][0-9]{0,9}$/D', $filter['detail']))
        || mb_strlen($filter['dokter']) > 100 || mb_strlen($filter['poli']) > 100) {
        throw new InvalidArgumentException('Filter rekap tidak valid.');
    }
    // Pilihan dokter spesifik mengesampingkan pencarian nama sebelumnya.
    if ($filter['detail'] !== '') $filter['dokter'] = '';
    return [$p, $filter, $dari, $sampai, $periode];
}

// Nama dokter unik. Pilihan lengkap menjadi ID untuk tautan periode dan Excel.
function pilihDokterRekap(array $filter, array $pilihan): array {
    if ($filter['dokter'] === '' || $filter['detail'] !== '') return $filter;
    $nama = mb_strtolower($filter['dokter']);
    foreach ($pilihan as $id => $opsi) {
        if (mb_strtolower($opsi['nama']) === $nama) {
            $filter['detail'] = (string)$id;
            $filter['dokter'] = '';
            break;
        }
    }
    return $filter;
}

function urlRekap(array $parameter, $halaman = 'rekap.php') {
    return $halaman.'?'.http_build_query(array_filter($parameter, fn($v) => $v !== '' && $v !== null));
}

function cocokRekap(array $b, array $filter): bool {
    if ($filter['detail'] !== '' && (string)$b['id_dokter'] !== $filter['detail']) return false;
    if ($filter['dokter'] !== '' && mb_stripos($b['nama'], $filter['dokter']) === false) return false;
    if ($filter['poli'] !== '' && $filter['poli'] !== $b['poli']) return false;
    return match ($filter['status']) {
        '' => true,
        'hadir' => !empty($b['masuk']),
        default => statusMasuk($b) === $filter['status'],
    };
}

// Dipakai tampilan dan Excel dalam transaksi pemanggil.
function dataRekap($dari, $sampai, $sekarang, $filter): Generator {
    for ($t = $dari; $t <= $sampai; $t = $t->modify('+7 days')) {
        foreach (iterasiAbsensi($t, min($t->modify('+6 days'), $sampai), $sekarang) as $b) {
            if (cocokRekap($b, $filter)) yield $b;
        }
    }
}
