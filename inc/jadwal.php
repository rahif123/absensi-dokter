<?php
function berlaku($j, DateTimeImmutable $t) {
    $tgl = $t->format('Y-m-d');
    return $j['hari'] == $t->format('N') && $j['berlaku_dari'] <= $tgl
        && ($j['berlaku_sampai'] === null || $j['berlaku_sampai'] >= $tgl);
}

// Bandingkan satu siklus mingguan dan dua sisi tengah malam di awal irisan.
function bentrok(array $a, array $b): bool {
    $awal = new DateTimeImmutable(max($a['berlaku_dari'], $b['berlaku_dari']));
    $rentang = function ($j) use ($awal) {
        $hasil = [];
        for ($i = -1; $i <= 7; $i++) {
            $t = $awal->modify("$i days");
            if (!berlaku($j, $t)) continue;
            $mulai = new DateTimeImmutable($t->format('Y-m-d') . ' ' . $j['jam_mulai']);
            $akhir = new DateTimeImmutable($t->format('Y-m-d') . ' ' . $j['jam_selesai']);
            $hasil[] = [$mulai, $akhir <= $mulai ? $akhir->modify('+1 day') : $akhir];
        }
        return $hasil;
    };
    foreach ($rentang($a) as [$x,$y]) {
        foreach ($rentang($b) as [$u,$v]) if ($x < $v && $u < $y) return true;
    }
    return false;
}

// Praktik yang sudah mulai hari ini tetap memakai jadwal lama, jadi perubahannya berlaku besok.
function tanggalEfektif(array $j, DateTimeImmutable $sekarang): string {
    $mulai = $j['hari'] == $sekarang->format('N') && $j['jam_mulai'] <= $sekarang->format('H:i:s');
    return ($mulai ? $sekarang->modify('+1 day') : $sekarang)->format('Y-m-d');
}

// Dipanggil setelah baris dokter dikunci dalam transaksi yang sama. Mengembalikan tanggal mulai berlaku.
function tambahJadwal($idDokter, $baru, $tgl) {
    $tgl = max($tgl, tanggalEfektif($baru, new DateTimeImmutable()));
    $baru['berlaku_dari'] = $tgl;
    $baru['berlaku_sampai'] = null;
    foreach (jalankan('SELECT * FROM jadwal WHERE id_dokter=? AND (berlaku_sampai IS NULL OR berlaku_sampai>=DATE_SUB(?, INTERVAL 1 DAY))',
            [$idDokter, $tgl]) as $j) {
        if (bentrok($j, $baru)) throw new DomainException('Jadwal bertabrakan dengan praktik di ' . $j['poli'] . '.');
    }
    jalankan('INSERT INTO jadwal (id_dokter,poli,hari,jam_mulai,jam_selesai,berlaku_dari) VALUES (?,?,?,?,?,?)',
        [$idDokter, $baru['poli'], $baru['hari'], $baru['jam_mulai'], $baru['jam_selesai'], $tgl]);
    return $tgl;
}

function tutupJadwal($id, $idDokter) {
    $j = satuBaris('SELECT * FROM jadwal WHERE id=? AND id_dokter=? AND berlaku_sampai IS NULL FOR UPDATE', [$id, $idDokter]);
    if (!$j) throw new DomainException('Jadwal telah berubah.');
    $akhir = satuBaris('SELECT MAX(tanggal) AS t FROM absensi WHERE id_jadwal=?', [$id])['t'];
    $tgl = tanggalEfektif($j, new DateTimeImmutable());
    if ($akhir && $akhir >= $tgl) $tgl = (new DateTimeImmutable($akhir))->modify('+1 day')->format('Y-m-d');
    if ($j['berlaku_dari'] >= $tgl) {
        jalankan('DELETE FROM jadwal WHERE id=?', [$id]);
        return $j['berlaku_dari'];
    }
    jalankan('UPDATE jadwal SET berlaku_sampai=DATE_SUB(?, INTERVAL 1 DAY) WHERE id=?', [$tgl, $id]);
    return $tgl;
}

function simpanJadwal($dokter, $id, $hari, $poli, $mulai, $selesai) {
    return transaksi(function () use ($dokter, $id, $hari, $poli, $mulai, $selesai) {
        kunciDokter($dokter);
        $tgl = $id ? tutupJadwal($id, $dokter) : date('Y-m-d');
        $efektif = $tgl;
        foreach ($hari as $h) {
            $mulaiBerlaku = tambahJadwal($dokter, ['hari'=>$h, 'poli'=>$poli, 'jam_mulai'=>$mulai, 'jam_selesai'=>$selesai], $tgl);
            $efektif = max($efektif, $mulaiBerlaku);
        }
        return tanggalIndo(new DateTimeImmutable($efektif));
    });
}
