<?php
require_once __DIR__ . '/inti.php';
wajibAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    if (modeSimrs()) tolak(403, 'Ubah data melalui SIMRS.');
    $id   = isian($_POST, 'id');
    $nama = isian($_POST, 'nama');
    $aksi = isian($_POST, 'aksi');
    if ($aksi === 'simpan') {
        if ($nama === '' || mb_strlen($nama) > 100) pindah('dokter.php', 'Nama dokter wajib diisi, maksimal 100 karakter.', 'gagal');
        if (satuBaris('SELECT id FROM dokter WHERE nama=? AND id<>?', [$nama, $id ?: 0])) pindah('dokter.php', "Dokter $nama sudah ada di daftar.", 'gagal');
        try {
            if ($id) jalankan('UPDATE dokter SET nama=? WHERE id=?', [$nama, $id]);
            else jalankan('INSERT INTO dokter (nama) VALUES (?)', [$nama]);
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1062) throw $e;
            pindah('dokter.php', "Dokter $nama sudah ada di daftar.", 'gagal');
        }
        $lagi = !$id && isian($_POST, 'lagi') === '1';
        pindah($lagi ? 'dokter.php?tambah=1' : 'dokter.php', "$nama disimpan.");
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
$ubah = isian($_GET, 'ubah') !== '' ? satuBaris('SELECT id,nama FROM dokter WHERE id=?', [isian($_GET, 'ubah')]) : null;
kepala('Daftar Dokter');
panelSimrs('dokter.php');
if (!modeSimrs()):
mulaiForm('dokter.php', $ubah ? 'Ubah Dokter' : 'Tambah Dokter', 'simpan', true, (bool)$ubah);
?>
<?php if ($ubah): ?><input type="hidden" name="id" value="<?= $ubah['id'] ?>"><?php endif; ?>
<label class="penuh">Nama dokter<input name="nama" autocomplete="off" placeholder="Misalnya dr. Andi Pratama" value="<?= h($ubah['nama'] ?? '') ?>" maxlength="100" required></label>
<?php akhirForm($ubah ? 'Simpan Perubahan' : 'Simpan', !$ubah); endif; ?>
<div class="gulir"><table class="kelola" data-cari="Cari nama dokter">
  <thead><tr><th>Nama</th><th class="angka">Jadwal per minggu</th><th>Status</th><?php if (!modeSimrs()): ?><th>Aksi</th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($dokter as $d): ?>
    <tr>
      <td><b><?= h($d['nama']) ?></b></td>
      <td class="angka"><?= $d['jadwal'] ?></td>
      <td><?= statusAktif($d['aktif']) ?></td>
      <?php if (!modeSimrs()): ?><td><form method="post" class="aksi"><a class="tombol polos" href="?ubah=<?= $d['id'] ?>" data-dialog>Ubah</a><?= inputCsrf() ?><input type="hidden" name="id" value="<?= $d['id'] ?>">
        <?php if ($d['aktif']): ?><button name="aksi" value="nonaktif" class="polos" data-tanya="<?= h("Nonaktifkan {$d['nama']} dan hentikan semua jadwalnya?") ?>">Nonaktifkan</button>
        <?php else: ?><button name="aksi" value="aktif" class="polos">Aktifkan</button><?php endif; ?></form></td><?php endif; ?>
    </tr>
  <?php endforeach; ?>
  <?php if (!$dokter): ?><tr><td colspan="4" class="kosong">Belum ada dokter.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php kaki();
