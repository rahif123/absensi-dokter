<?php
function waktuKoreksi(array $b, array $isi, DateTimeImmutable $sekarang): array {
    $tanggal = new DateTimeImmutable($b['tanggal']);
    $awal = min($tanggal, $b['buka']);
    $akhir = max($b['selesai']->setTime(23, 59, 59), $b['batas_keluar']);
    $hasil = [];
    foreach (['masuk', 'keluar'] as $k) {
        $nilai = $isi[$k];
        if ($nilai === '') {
            $hasil[$k] = null;
            continue;
        }
        $w = str_contains($nilai, "\0") ? false : DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $nilai);
        if (!$w || $w->format('Y-m-d\\TH:i') !== $nilai) throw new DomainException("Waktu $k tidak valid.");
        if ($w > $sekarang || $w < $awal || $w > $akhir) {
            throw new DomainException("Waktu $k harus di sekitar tanggal praktik dan tidak boleh di masa depan.");
        }
        // Pertahankan detik bila kolom ini tidak diubah.
        $hasil[$k] = $b[$k] && substr($b[$k], 0, 16) === $w->format('Y-m-d H:i') ? $b[$k] : $w->format('Y-m-d H:i:s');
    }
    return $hasil;
}

function validasiKoreksi($b, $waktu, $alasan) {
    if ($waktu['keluar'] && !$waktu['masuk']) return 'Waktu keluar memerlukan waktu masuk.';
    if ($waktu['keluar'] && $waktu['keluar'] <= $waktu['masuk']) return 'Waktu keluar harus setelah waktu masuk.';
    if ($alasan === '' || mb_strlen($alasan) > 255) return 'Alasan koreksi wajib diisi, maksimal 255 karakter.';
    if ($waktu['masuk'] === $b['masuk'] && $waktu['keluar'] === $b['keluar']) return 'Waktu belum diubah.';
    return null;
}

function simpanKoreksi($b, $waktu, $isi, $admin, $sekarang, $awal) {
    transaksi(function () use ($b, $waktu, $isi, $admin, $sekarang, $awal) {
        [$praktik, $lama, $izin] = kunciPraktik($b, $sekarang);
        if ($awal !== versiPraktik($praktik)) throw new DomainException('Data berubah sejak formulir dibuka. Muat ulang halaman.');
        if ($waktu['masuk'] && izinPribadi($izin)) throw new DomainException('Selesaikan izin pribadi dahulu sebelum mencatat kehadiran.');
        if ($pesan = validasiKoreksi($praktik, $waktu, $isi['catatan'])) throw new DomainException($pesan);
        $kini = $sekarang->format('Y-m-d H:i:s');
        jalankan('INSERT INTO koreksi (id_jadwal, tanggal, masuk_lama, keluar_lama, petugas_masuk_lama, petugas_keluar_lama, masuk_baru, keluar_baru, alasan, id_pengguna, waktu)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                 [$b['id_jadwal'], $b['tanggal'], $lama['masuk'] ?? null, $lama['keluar'] ?? null, $lama['petugas_masuk'] ?? null, $lama['petugas_keluar'] ?? null,
                  $waktu['masuk'], $waktu['keluar'], $isi['catatan'], $admin['id'], $kini]);
        // Petugas pencatat dikosongkan untuk waktu yang diubah, karena bukan lagi catatan petugas itu.
        jalankan('INSERT INTO absensi (id_jadwal, tanggal, masuk, keluar, petugas_koreksi, waktu_koreksi, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE petugas_masuk=IF(masuk <=> VALUES(masuk), petugas_masuk, NULL),
                    petugas_keluar=IF(keluar <=> VALUES(keluar), petugas_keluar, NULL),
                    masuk=VALUES(masuk), keluar=VALUES(keluar), petugas_koreksi=VALUES(petugas_koreksi),
                    waktu_koreksi=VALUES(waktu_koreksi), catatan=VALUES(catatan)',
                 [$b['id_jadwal'], $b['tanggal'], $waktu['masuk'], $waktu['keluar'], $admin['id'], $kini, $isi['catatan']]);
    });
}
