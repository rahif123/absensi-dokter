<?php
require_once __DIR__ . '/inti.php';
wajibAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $id   = isian($_POST, 'id');
    $nama = isian($_POST, 'nama');
    $aksi = isian($_POST, 'aksi');
    if ($aksi === 'simpan') {
        if ($nama === '' || mb_strlen($nama) > 100) pindah('dokter.php', 'Nama dokter wajib diisi, maksimal 100 karakter.', 'gagal');
        if (satuBaris('SELECT id FROM dokter WHERE nama=? AND id<>?', [$nama, $id ?: 0])) pindah('dokter.php', "Dokter $nama sudah ada di daftar.", 'gagal');
        if ($id) jalankan('UPDATE dokter SET nama=? WHERE id=?', [$nama, $id]);
        else     jalankan('INSERT INTO dokter (nama) VALUES (?)', [$nama]);
        pindah('dokter.php', "$nama disimpan.");
    }
    if ($aksi === 'nonaktif') {
        try {
            transaksi(function () use ($id) {
                kunciDokter($id);
                foreach (jalankan('SELECT id FROM jadwal WHERE id_dokter=? AND berlaku_sampai IS NULL', [$id]) as $j) {
                    tutupJadwal($j['id'], $id);
                }
                jalankan('UPDATE dokter SET aktif=0 WHERE id=?', [$id]);
            });
        } catch (DomainException $e) {
            pindah('dokter.php', $e->getMessage(), 'gagal');
        }
        pindah('dokter.php', 'Dokter dinonaktifkan dan jadwalnya dihentikan. Rekap lama tetap tersimpan.');
    }
    if ($aksi === 'aktif') {
        jalankan('UPDATE dokter SET aktif=1 WHERE id=?', [$id]);
        pindah('dokter.php', 'Dokter diaktifkan. Tambahkan jadwalnya di menu Jadwal.');
    }
    tolak(400, 'Permintaan tidak dikenal.');
}

$dokter = jalankan('SELECT d.*, COUNT(j.id) AS jadwal FROM dokter d LEFT JOIN jadwal j ON j.id_dokter=d.id AND j.berlaku_sampai IS NULL
                    GROUP BY d.id ORDER BY d.aktif DESC, d.nama');
kepala('Dokter');
?>
<form method="post" class="kotak isian">
  <?= inputCsrf() ?>
  <label>Nama dokter baru <input name="nama" size="40" maxlength="100" required></label>
  <button name="aksi" value="simpan">Tambah dokter</button>
</form>
<div class="gulir"><table>
  <thead><tr><th>Nama</th><th class="angka">Jadwal per minggu</th><th>Status</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($dokter as $d): ?>
    <tr>
      <td><form method="post" class="aksi"><?= inputCsrf() ?><input type="hidden" name="id" value="<?= $d['id'] ?>">
        <input name="nama" size="36" maxlength="100" value="<?= h($d['nama']) ?>" aria-label="Nama dokter" style="margin:0" required><button name="aksi" value="simpan" class="polos">Simpan nama</button></form></td>
      <td class="angka"><?= $d['jadwal'] ?></td>
      <td><?= $d['aktif'] ? 'Aktif' : 'Nonaktif' ?></td>
      <td><form method="post"><?= inputCsrf() ?><input type="hidden" name="id" value="<?= $d['id'] ?>">
        <?php if ($d['aktif']): ?><button name="aksi" value="nonaktif" class="polos" data-tanya="<?= h("Nonaktifkan {$d['nama']} dan hentikan semua jadwalnya?") ?>">Nonaktifkan</button>
        <?php else: ?><button name="aksi" value="aktif" class="polos">Aktifkan</button><?php endif; ?></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$dokter): ?><tr><td colspan="4" class="kosong">Belum ada dokter.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php kaki();
