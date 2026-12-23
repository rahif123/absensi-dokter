<?php
function izinPribadi(?array $izin): bool {
    return $izin !== null && $izin['id_dokter'] !== null;
}

function simpanIzin($id, $jenis, $dari, $sampai, $ket, $admin) {
    transaksi(function () use ($id, $jenis, $dari, $sampai, $ket, $admin) {
        if ($id !== null) {
            kunciDokter($id);
            if (satuBaris('SELECT a.id FROM absensi a JOIN jadwal j ON j.id=a.id_jadwal
                WHERE j.id_dokter=? AND a.tanggal BETWEEN ? AND ? AND a.masuk IS NOT NULL LIMIT 1', [$id,$dari,$sampai])) {
                throw new DomainException('Sudah ada kehadiran. Periksa rekap atau lakukan koreksi terlebih dahulu.');
            }
        } else {
            // Satu kunci bersama untuk semua entri libur umum, termasuk saat tabel izin kosong.
            satuBaris('SELECT id FROM pengguna ORDER BY id LIMIT 1 FOR UPDATE');
        }
        if (satuBaris('SELECT id FROM izin WHERE id_dokter <=> ? AND dari <= ? AND sampai >= ?', [$id,$sampai,$dari])) {
            throw new DomainException('Rentang izin atau libur bertabrakan dengan data yang ada.');
        }
        jalankan('INSERT INTO izin (id_dokter,jenis,dari,sampai,keterangan,dibuat_oleh,dibuat_pada) VALUES (?,?,?,?,?,?,?)',
            [$id,$jenis,$dari,$sampai,$ket,$admin,date('Y-m-d H:i:s')]);
    });
}

function hapusIzin($id, $admin) {
    return transaksi(function () use ($id, $admin) {
        jalankan('INSERT INTO izin_dihapus (id, id_dokter, jenis, dari, sampai, keterangan, dibuat_oleh, dibuat_pada, dihapus_oleh, dihapus_pada)
                  SELECT id, id_dokter, jenis, dari, sampai, keterangan, dibuat_oleh, dibuat_pada, ?, ? FROM izin WHERE id=? FOR UPDATE',
                 [$admin['id'], date('Y-m-d H:i:s'), $id]);
        $ada = jalankan('DELETE FROM izin WHERE id=?', [$id]);
        return $ada;
    });
}
