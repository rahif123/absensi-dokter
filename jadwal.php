<?php
require_once __DIR__ . '/inti.php';
wajibAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    if (modeSimrs()) tolak(403, 'Ubah data melalui SIMRS.');
    $id   = isian($_POST, 'id');
    $aksi = isian($_POST, 'aksi');
    if ($aksi === 'hapus') {
        $j = satuBaris('SELECT id_dokter FROM jadwal WHERE id=?', [$id]);
        try {
            $mulai = $j ? simpanJadwal($j['id_dokter'], $id, [], '', '', '') : null;
        } catch (DomainException $e) {
            pindah('jadwal.php', $e->getMessage(), 'gagal');
        }
        if (!$mulai) pindah('jadwal.php', 'Jadwal tidak ditemukan.', 'gagal');
        pindah('jadwal.php', "Jadwal dihentikan mulai $mulai. Rekap lama tetap tersimpan.");
    }
    if ($aksi !== 'simpan') tolak(400, 'Permintaan tidak dikenal.');

    $kembali = 'jadwal.php' . ($id ? '?ubah=' . (int)$id : '');
    $poli    = isian($_POST, 'poli');
    $hari    = array_values(array_unique(array_intersect(array_map('strval', array_keys(NAMA_HARI)), array_filter((array)($_POST['hari'] ?? []), 'is_string'))));
    $mulai   = isian($_POST, 'jam_mulai');
    $selesai = isian($_POST, 'jam_selesai');
    $polaJam = '/^([01]\d|2[0-3]):[0-5]\d$/';
    if ($poli === '' || mb_strlen($poli) > 100) pindah($kembali, 'Poliklinik wajib diisi, maksimal 100 karakter.', 'gagal');
    if (!$hari || ($id && count($hari) !== 1)) pindah($kembali, 'Pilih hari praktik.', 'gagal');
    if (!preg_match($polaJam, $mulai) || !preg_match($polaJam, $selesai) || $mulai === $selesai) pindah($kembali, 'Jam mulai dan jam selesai harus diisi dan tidak boleh sama.', 'gagal');

    $lama     = $id ? satuBaris('SELECT * FROM jadwal WHERE id=? AND berlaku_sampai IS NULL', [$id]) : null;
    if ($id && !$lama) pindah('jadwal.php', 'Jadwal tidak ditemukan.', 'gagal');
    $idDokter = $lama ? $lama['id_dokter'] : isian($_POST, 'id_dokter');
    $dokter   = satuBaris('SELECT * FROM dokter WHERE id=? AND aktif=1', [$idDokter]);
    if (!$dokter) pindah($kembali, 'Pilih dokter dari daftar.', 'gagal');
    try {
        $efektif = simpanJadwal($idDokter, $id, $hari, $poli, $mulai, $selesai);
        $lagi = !$id && isian($_POST, 'lagi') === '1';
        pindah($lagi ? 'jadwal.php?tambah=1' : 'jadwal.php', "Jadwal {$dokter['nama']} disimpan, berlaku mulai $efektif.");
    } catch (DomainException $e) {
        pindah($kembali, $e->getMessage(), 'gagal');
    }
}

$ubah    = isian($_GET, 'ubah') !== '' ? satuBaris('SELECT j.*, d.nama FROM jadwal j JOIN dokter d ON d.id=j.id_dokter WHERE j.id=? AND j.berlaku_sampai IS NULL', [isian($_GET, 'ubah')]) : null;
$dokter  = jalankan('SELECT * FROM dokter WHERE aktif=1 ORDER BY nama');
$jadwal  = jalankan('SELECT j.*, d.nama FROM jadwal j JOIN dokter d ON d.id=j.id_dokter WHERE j.berlaku_sampai IS NULL ORDER BY j.hari, j.jam_mulai, d.nama');
$poli    = array_unique(array_column($jadwal, 'poli'));
sort($poli);
kepala('Jadwal Praktik');
panelSimrs('jadwal.php');
if (!modeSimrs()):
?>
<?php if (!$dokter): ?>
<p class="kotak">Belum ada dokter. Tambahkan dulu di menu <a href="dokter.php">Dokter</a>.</p>
<?php else: ?>
<?php mulaiForm('jadwal.php', $ubah ? 'Ubah Jadwal' : 'Tambah Jadwal', 'simpan', false, (bool)$ubah); ?>
    <?php if ($ubah): ?>
      <p class="penuh">Dokter <strong><?= h($ubah['nama']) ?></strong></p>
      <input type="hidden" name="id" value="<?= $ubah['id'] ?>">
    <?php else: ?>
      <label class="penuh">Dokter <select name="id_dokter" required><option value="">Pilih dokter</option>
        <?php foreach ($dokter as $d): ?><option value="<?= $d['id'] ?>"><?= h($d['nama']) ?></option><?php endforeach; ?></select></label>
    <?php endif; ?>
    <label class="penuh">Poliklinik <input name="poli" list="daftar-poli" maxlength="100" value="<?= h($ubah['poli'] ?? '') ?>" required></label>
    <datalist id="daftar-poli"><?php foreach ($poli as $x): ?><option value="<?= h($x) ?>"><?php endforeach; ?></datalist>
    <label>Jam mulai <input type="time" name="jam_mulai" value="<?= h(substr($ubah['jam_mulai'] ?? '', 0, 5)) ?>" required></label>
    <label>Jam selesai <input type="time" name="jam_selesai" value="<?= h(substr($ubah['jam_selesai'] ?? '', 0, 5)) ?>" required></label>
    <p data-malam class="ket penuh" hidden>Praktik berakhir keesokan harinya.</p>
    <fieldset class="penuh"><legend>Hari praktik<?= $ubah ? '' : ' · boleh lebih dari satu' ?></legend><div class="hari">
      <?php foreach (NAMA_HARI as $n => $nama): ?>
      <label><input type="<?= $ubah ? 'radio' : 'checkbox' ?>" name="hari[]" value="<?= $n ?>"<?= $ubah && (int)$ubah['hari'] === $n ? ' checked' : '' ?>> <?= $nama ?></label>
      <?php endforeach; ?></div></fieldset>
<?php akhirForm($ubah ? 'Simpan Perubahan' : 'Simpan', !$ubah); ?>
<?php endif; endif; ?>
<div class="gulir"><table class="kelola" data-cari="Cari dokter, poli, atau hari">
  <thead><tr><th>Hari</th><th>Jam praktik</th><th>Dokter</th><th>Poliklinik</th><?php if (!modeSimrs()): ?><th>Aksi</th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($jadwal as $j): ?>
    <tr>
      <td><?= NAMA_HARI[$j['hari']] ?></td>
      <td class="jam"><?= substr($j['jam_mulai'], 0, 5) ?> – <?= h(substr($j['jam_selesai'], 0, 5)) ?><?= $j['jam_selesai'] < $j['jam_mulai'] ? ' <small>Esok hari</small>' : '' ?></td>
      <td><b><?= h($j['nama']) ?></b><?php if ($j['berlaku_dari'] > date('Y-m-d')): ?><small>Berlaku mulai <?= tanggalIndo(tanggalDari($j['berlaku_dari'])) ?></small><?php endif; ?></td>
      <td><?= h($j['poli']) ?></td>
      <?php if (!modeSimrs()): ?><td><form method="post" class="aksi"><?= inputCsrf() ?><input type="hidden" name="id" value="<?= $j['id'] ?>">
        <a class="tombol polos" data-dialog href="?ubah=<?= $j['id'] ?>">Ubah</a>
        <button name="aksi" value="hapus" class="polos" data-tanya="<?= h("Hentikan jadwal {$j['nama']} hari " . NAMA_HARI[$j['hari']] . '?') ?>">Hentikan</button></form></td><?php endif; ?>
    </tr>
  <?php endforeach; ?>
  <?php if (!$jadwal): ?><tr><td colspan="5" class="kosong">Belum ada jadwal.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php kaki();
