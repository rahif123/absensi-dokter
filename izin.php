<?php
require_once __DIR__ . '/inti.php';
$admin = wajibAdmin();
$isi   = ['untuk' => '', 'jenis' => '', 'dari' => '', 'sampai' => '', 'keterangan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $aksi = isian($_POST, 'aksi');
    if ($aksi === 'hapus') {
        $id = (int)isian($_POST, 'id');
        $ada = hapusIzin($id, $admin);
        if (!$ada) pindah('izin.php', 'Data itu sudah dihapus sebelumnya.', 'gagal');
        pindah('izin.php', 'Data izin/libur dihapus. Rekap ikut menyesuaikan.');
    }
    if ($aksi !== 'simpan') tolak(400, 'Permintaan tidak dikenal.');
    foreach ($isi as $k => $_) $isi[$k] = isian($_POST, $k);
    $libur  = $isi['untuk'] === 'semua';
    $dokter = $libur ? null : satuBaris('SELECT * FROM dokter WHERE id=? AND aktif=1', [(int)$isi['untuk']]);
    $jenis  = $libur ? 'Libur' : $isi['jenis'];
    $sampai = $isi['sampai'] ?: $isi['dari'];
    $sah    = fn($x) => $x !== '' && tanggalDari($x)->format('Y-m-d') === $x;

    $error = null;
    if (!$libur && !$dokter) $error = 'Pilih dokter, atau semua dokter untuk hari libur.';
    elseif (!$libur && !in_array($jenis, JENIS_IZIN, true)) $error = 'Pilih jenis izin.';
    elseif (!$sah($isi['dari']) || !$sah($sampai)) $error = 'Tanggal tidak valid.';
    elseif ($sampai < $isi['dari']) $error = 'Tanggal sampai tidak boleh sebelum tanggal mulai.';
    elseif (tanggalDari($isi['dari'])->diff(tanggalDari($sampai))->days > 366) $error = 'Rentang maksimal satu tahun. Periksa lagi tahunnya.';
    elseif (mb_strlen($isi['keterangan']) > 255) $error = 'Keterangan maksimal 255 karakter.';
    if (!$error) {
        try {
            simpanIzin($dokter['id'] ?? null, $jenis, $isi['dari'], $sampai, $isi['keterangan'], $admin['id']);
            pindah('izin.php', "$jenis " . ($libur ? 'untuk semua dokter' : $dokter['nama']) . ' disimpan.');
        } catch (DomainException $e) {
            $error = $e->getMessage();
        }
    }
    if (($_SERVER['HTTP_X_FORM_MODAL'] ?? '') === '1') pindah('izin.php', $error, 'gagal');
    $_SESSION['pesan'] = ['gagal', $error];
}

$dokter = jalankan('SELECT * FROM dokter WHERE aktif=1 ORDER BY nama');
$daftar = jalankan('SELECT i.*, d.nama, p.nama AS pembuat FROM izin i LEFT JOIN dokter d ON d.id=i.id_dokter JOIN pengguna p ON p.id=i.dibuat_oleh
                    ORDER BY i.dari DESC, i.id DESC LIMIT 200');
$dihapus = jalankan('SELECT i.*, d.nama, p.nama AS pembuat, x.nama AS penghapus FROM izin_dihapus i LEFT JOIN dokter d ON d.id=i.id_dokter
                     JOIN pengguna p ON p.id=i.dibuat_oleh JOIN pengguna x ON x.id=i.dihapus_oleh ORDER BY i.dihapus_pada DESC, i.id DESC LIMIT 100');
$rentang = fn($i) => tanggalIndo(tanggalDari($i['dari'])) . ($i['sampai'] !== $i['dari'] ? ' – ' . tanggalIndo(tanggalDari($i['sampai'])) : '');
kepala('Izin & Libur');
?>
<?php mulaiForm('izin.php', 'Tambah Izin atau Libur', 'simpan', false, isset($error)); ?>
    <label>Untuk <select name="untuk" id="untuk" required><option value="">Pilih dokter</option>
      <option value="semua"<?= $isi['untuk'] === 'semua' ? ' selected' : '' ?>>Semua dokter (hari libur)</option>
      <?php foreach ($dokter as $d): ?><option value="<?= $d['id'] ?>"<?= $isi['untuk'] === (string)$d['id'] ? ' selected' : '' ?>><?= h($d['nama']) ?></option><?php endforeach; ?></select></label>
    <label id="jenis">Jenis <select name="jenis"><?php foreach (JENIS_IZIN as $x): ?><option<?= $isi['jenis'] === $x ? ' selected' : '' ?>><?= h($x) ?></option><?php endforeach; ?></select></label>
    <label>Dari <input type="date" name="dari" value="<?= h($isi['dari']) ?>" required></label>
    <label>Sampai (kosongkan jika sehari) <input type="date" name="sampai" value="<?= h($isi['sampai']) ?>"></label>
    <label class="penuh">Keterangan (opsional) <input name="keterangan" size="30" maxlength="255" value="<?= h($isi['keterangan']) ?>"></label>
    <p class="ket penuh">Izin pribadi memblokir absen masuk. Saat libur umum, dokter tetap bisa absen. Keterangan terlihat oleh petugas dan tercetak di rekap harian.</p>
<?php akhirForm(); ?>
<div class="gulir"><table class="kelola" data-cari="Cari di 200 izin atau libur terakhir">
  <thead><tr><th>Tanggal</th><th>Dokter</th><th>Jenis</th><th>Keterangan</th><th>Dicatat oleh</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($daftar as $i): ?>
    <tr>
      <td><?= $rentang($i) ?></td>
      <td><b><?= h($i['nama'] ?? 'Semua dokter') ?></b></td>
      <td><span class="st izin"><?= h($i['jenis']) ?></span></td>
      <td><?= h($i['keterangan']) ?></td>
      <td><?= h($i['pembuat']) ?></td>
      <td><form class="aksi" method="post"><?= inputCsrf() ?><input type="hidden" name="id" value="<?= $i['id'] ?>">
        <button name="aksi" value="hapus" class="polos" data-tanya="<?= h("Hapus {$i['jenis']} " . ($i['nama'] ?? 'semua dokter') . '? Tanggal yang sudah lewat bisa berubah menjadi Tidak hadir.') ?>">Hapus</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$daftar): ?><tr><td colspan="6" class="kosong">Belum ada izin atau hari libur.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php if ($dihapus): ?>
<h2>Riwayat yang dihapus</h2>
<div class="gulir"><table class="kelola" data-cari="Cari di 100 riwayat terakhir">
  <thead><tr><th>Tanggal</th><th>Dokter</th><th>Jenis</th><th>Keterangan</th><th>Dicatat oleh</th><th>Dihapus oleh</th></tr></thead>
  <tbody>
  <?php foreach ($dihapus as $i): ?>
    <tr><td><?= $rentang($i) ?></td><td><?= h($i['nama'] ?? 'Semua dokter') ?></td><td><?= h($i['jenis']) ?></td><td><?= h($i['keterangan']) ?></td><td><?= h($i['pembuat']) ?></td>
      <td><?= h($i['penghapus']) ?><small><?= tanggalIndo(new DateTimeImmutable($i['dihapus_pada'])) ?>, <?= jam($i['dihapus_pada']) ?></small></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php kaki();
