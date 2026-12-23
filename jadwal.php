<?php
require_once __DIR__ . '/inti.php';
wajibAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $id   = isian($_POST, 'id');
    $aksi = isian($_POST, 'aksi');
    if ($aksi === 'hapus') {
        $mulai = ubahJadwal($id, null);
        if (!$mulai) pindah('jadwal.php', 'Jadwal tidak ditemukan.', 'gagal');
        pindah('jadwal.php', "Jadwal dihentikan mulai $mulai. Rekap lama tetap tersimpan.");
    }
    if ($aksi !== 'simpan') tolak(400, 'Permintaan tidak dikenal.');

    $kembali = 'jadwal.php' . ($id ? '?ubah=' . (int)$id : '');
    $poli    = isian($_POST, 'poli');
    $hari    = array_values(array_unique(array_intersect(array_map('strval', array_keys(NAMA_HARI)), (array)($_POST['hari'] ?? []))));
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
    foreach ($hari as $h) {
        if (satuBaris('SELECT id FROM jadwal WHERE id_dokter=? AND hari=? AND jam_mulai=? AND berlaku_sampai IS NULL AND id<>?', [$idDokter, $h, $mulai, $id ?: 0])) {
            pindah($kembali, "{$dokter['nama']} sudah punya jadwal hari " . NAMA_HARI[$h] . " pukul $mulai.", 'gagal');
        }
    }

    if ($lama) {
        $mulaiBerlaku = ubahJadwal($id, ['poli' => $poli, 'hari' => $hari[0], 'jam_mulai' => $mulai, 'jam_selesai' => $selesai]);
        pindah('jadwal.php', "Jadwal {$dokter['nama']} diubah, berlaku mulai $mulaiBerlaku.");
    }
    foreach ($hari as $h) {
        jalankan('INSERT INTO jadwal (id_dokter, poli, hari, jam_mulai, jam_selesai, berlaku_dari) VALUES (?, ?, ?, ?, ?, ?)',
                 [$idDokter, $poli, $h, $mulai, $selesai, date('Y-m-d')]);
    }
    pindah('jadwal.php', 'Jadwal ' . $dokter['nama'] . ' ditambahkan: ' . implode(', ', array_map(fn($h) => NAMA_HARI[$h], $hari)) . '.');
}

$ubah    = isian($_GET, 'ubah') !== '' ? satuBaris('SELECT j.*, d.nama FROM jadwal j JOIN dokter d ON d.id=j.id_dokter WHERE j.id=? AND j.berlaku_sampai IS NULL', [isian($_GET, 'ubah')]) : null;
$dokter  = jalankan('SELECT * FROM dokter WHERE aktif=1 ORDER BY nama');
$jadwal  = jalankan('SELECT j.*, d.nama FROM jadwal j JOIN dokter d ON d.id=j.id_dokter WHERE j.berlaku_sampai IS NULL ORDER BY j.hari, j.jam_mulai, d.nama');
$poli    = array_unique(array_column($jadwal, 'poli'));
sort($poli);
kepala('Jadwal Praktik');
?>
<?php if (!$dokter): ?>
<p class="kotak">Belum ada dokter. Tambahkan dulu di menu <a href="dokter.php">Dokter</a>.</p>
<?php else: ?>
<form method="post" class="kotak">
  <?= inputCsrf() ?>
  <h2><?= $ubah ? 'Ubah jadwal ' . h($ubah['nama']) : 'Tambah jadwal' ?></h2>
  <div class="isian">
    <?php if ($ubah): ?>
      <input type="hidden" name="id" value="<?= $ubah['id'] ?>">
    <?php else: ?>
      <label>Dokter <select name="id_dokter" required><option value="">Pilih dokter</option>
        <?php foreach ($dokter as $d): ?><option value="<?= $d['id'] ?>"><?= h($d['nama']) ?></option><?php endforeach; ?></select></label>
    <?php endif; ?>
    <label>Poliklinik <input name="poli" list="daftar-poli" maxlength="100" value="<?= h($ubah['poli'] ?? '') ?>" required></label>
    <datalist id="daftar-poli"><?php foreach ($poli as $x): ?><option value="<?= h($x) ?>"><?php endforeach; ?></datalist>
    <label>Jam mulai <input type="time" name="jam_mulai" value="<?= h(substr($ubah['jam_mulai'] ?? '', 0, 5)) ?>" required></label>
    <label>Jam selesai <input type="time" name="jam_selesai" value="<?= h(substr($ubah['jam_selesai'] ?? '', 0, 5)) ?>" required></label>
    <fieldset><legend>Hari</legend><div class="hari">
      <?php foreach (NAMA_HARI as $n => $nama): ?>
      <label><input type="<?= $ubah ? 'radio' : 'checkbox' ?>" name="hari[]" value="<?= $n ?>"<?= $ubah && (int)$ubah['hari'] === $n ? ' checked' : '' ?>> <?= $nama ?></label>
      <?php endforeach; ?></div></fieldset>
    <button name="aksi" value="simpan"><?= $ubah ? 'Simpan perubahan' : 'Tambah jadwal' ?></button>
    <?php if ($ubah): ?><a class="tombol polos" href="jadwal.php">Batal</a><?php endif; ?>
  </div>
</form>
<?php endif; ?>
<div class="gulir"><table>
  <thead><tr><th>Hari</th><th>Jam praktik</th><th>Dokter</th><th>Poliklinik</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($jadwal as $j): ?>
    <tr>
      <td><?= NAMA_HARI[$j['hari']] ?></td>
      <td class="jam"><?= substr($j['jam_mulai'], 0, 5) ?> – <?= substr($j['jam_selesai'], 0, 5) ?></td>
      <td><b><?= h($j['nama']) ?></b><?php if ($j['berlaku_dari'] > date('Y-m-d')): ?><small>Berlaku mulai besok</small><?php endif; ?></td>
      <td><?= h($j['poli']) ?></td>
      <td><form method="post" class="aksi"><?= inputCsrf() ?><input type="hidden" name="id" value="<?= $j['id'] ?>">
        <a class="tombol polos" href="?ubah=<?= $j['id'] ?>">Ubah</a>
        <button name="aksi" value="hapus" class="polos" data-tanya="<?= h("Hentikan jadwal {$j['nama']} hari " . NAMA_HARI[$j['hari']] . '?') ?>">Hentikan</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$jadwal): ?><tr><td colspan="5" class="kosong">Belum ada jadwal.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php kaki();
