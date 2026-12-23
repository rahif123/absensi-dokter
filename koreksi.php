<?php
require_once __DIR__ . '/inti.php';
$admin    = wajibAdmin();
$sekarang = new DateTimeImmutable();
$t        = tanggalDari(isian($_GET, 'tanggal'));
$b        = null;
foreach (barisAbsensi($t, $t, $sekarang) as $x) {
    if ((string)$x['id_jadwal'] === isian($_GET, 'jadwal')) $b = $x;
}
if (!$b) tolak(404, 'Jadwal tidak ditemukan.');

$dariDaftar = isian($_GET, 'dari') === 'belum-keluar';
$kembali = $dariDaftar ? 'belum-keluar.php' : 'rekap-harian.php?tanggal=' . $b['tanggal'];
$palingAwal = min($t, $b['buka']); // praktik tepat setelah tengah malam bisa diabsen sejak malam sebelumnya
$nilai = fn($w) => $w ? (new DateTimeImmutable($w))->format('Y-m-d\TH:i') : '';
$isi   = ['masuk' => $nilai($b['masuk']), 'keluar' => $nilai($b['keluar']), 'catatan' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $awal  = $isi;
    $isi   = ['masuk' => isian($_POST, 'masuk'), 'keluar' => isian($_POST, 'keluar'), 'catatan' => isian($_POST, 'catatan')];
    $error = null;
    $waktu = [];
    foreach (['masuk', 'keluar'] as $k) {
        $w = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $isi[$k]);
        if ($isi[$k] !== '' && (!$w || $w->format('Y-m-d\TH:i') !== $isi[$k])) $error = "Waktu $k tidak valid.";
        elseif ($w && ($w > $sekarang || $w < $palingAwal || $w >= $t->modify('+2 days'))) $error = "Waktu $k harus di sekitar tanggal praktik dan tidak boleh di masa depan.";
        $waktu[$k] = $w ? $w->format('Y-m-d H:i:s') : null;
        if ($isi[$k] === $awal[$k]) $waktu[$k] = $b[$k]; // tidak diubah: detik aslinya dipertahankan
    }
    if (!$error && $waktu['keluar'] && !$waktu['masuk']) $error = 'Waktu keluar tidak bisa diisi tanpa waktu masuk.';
    if (!$error && $waktu['keluar'] && $waktu['keluar'] < $waktu['masuk']) $error = 'Waktu keluar harus setelah waktu masuk.';
    if (!$error && ($isi['catatan'] === '' || mb_strlen($isi['catatan']) > 255)) $error = 'Alasan koreksi wajib diisi, maksimal 255 karakter.';
    if (!$error && $waktu['masuk'] === $b['masuk'] && $waktu['keluar'] === $b['keluar']) $error = 'Waktu masuk dan keluar belum diubah.';
    if (!$error) {
        db()->begin_transaction();
        $lama = satuBaris('SELECT * FROM absensi WHERE id_jadwal=? AND tanggal=? FOR UPDATE', [$b['id_jadwal'], $b['tanggal']]);
        // Tolak jika petugas sempat mengabsen sejak formulir dibuka, supaya catatannya tidak tertimpa.
        if (isian($_POST, 'awal') !== ($lama['masuk'] ?? '') . '|' . ($lama['keluar'] ?? '')) {
            db()->rollback();
            pindah("koreksi.php?jadwal={$b['id_jadwal']}&tanggal={$b['tanggal']}" . ($dariDaftar ? '&dari=belum-keluar' : ''), 'Absen ini berubah sejak formulir dibuka. Periksa lagi, lalu ulangi koreksinya.', 'gagal');
        }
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
        db()->commit();
        pindah($kembali, "Absensi {$b['nama']} dikoreksi.");
    }
    $_SESSION['pesan'] = ['gagal', $error];
}
$riwayat = jalankan('SELECT k.*, p.nama, pm.nama AS nama_masuk, pk.nama AS nama_keluar FROM koreksi k JOIN pengguna p ON p.id=k.id_pengguna
                     LEFT JOIN pengguna pm ON pm.id=k.petugas_masuk_lama LEFT JOIN pengguna pk ON pk.id=k.petugas_keluar_lama
                     WHERE k.id_jadwal=? AND k.tanggal=? ORDER BY k.id DESC', [$b['id_jadwal'], $b['tanggal']]);
$tampil = fn($w) => $w ? (new DateTimeImmutable($w))->format('j/n H:i') : '–';
kepala('Koreksi Absensi');
?>
<form method="post" class="kotak">
  <?= inputCsrf() ?>
  <input type="hidden" name="awal" value="<?= h($_SERVER['REQUEST_METHOD'] === 'POST' ? isian($_POST, 'awal') : $b['masuk'] . '|' . $b['keluar']) ?>">
  <h2><?= h($b['nama']) ?>, <?= h($b['poli']) ?></h2>
  <p class="ket" style="margin-bottom:14px"><?= NAMA_HARI[(int)$t->format('N')] ?>, <?= tanggalIndo($t) ?>. Jam praktik <?= $b['mulai']->format('H:i') ?> – <?= $b['selesai']->format('H:i') ?>. Kosongkan waktu jika salah absen.</p>
  <div class="isian">
    <label>Masuk <input type="datetime-local" name="masuk" value="<?= h($isi['masuk']) ?>"></label>
    <label>Keluar <input type="datetime-local" name="keluar" value="<?= h($isi['keluar']) ?>"></label>
    <label>Alasan koreksi <input name="catatan" size="40" maxlength="255" value="<?= h($isi['catatan']) ?>" required></label>
    <button>Simpan koreksi</button>
    <a class="tombol polos" href="<?= h($kembali) ?>">Batal</a>
  </div>
</form>
<h2>Riwayat koreksi</h2>
<div class="gulir"><table>
  <thead><tr><th>Waktu koreksi</th><th>Oleh</th><th>Masuk</th><th>Keluar</th><th>Alasan</th></tr></thead>
  <tbody>
  <?php foreach ($riwayat as $r): ?>
    <tr>
      <td class="jam"><?= tanggalIndo(new DateTimeImmutable($r['waktu'])) ?>, <?= jam($r['waktu']) ?></td>
      <td><?= h($r['nama']) ?></td>
      <?php foreach (['masuk', 'keluar'] as $k): ?>
      <td class="jam"><?= $r[$k . '_lama'] === $r[$k . '_baru'] ? $tampil($r[$k . '_lama']) . ' (tetap)' : $tampil($r[$k . '_lama']) . ' → <b>' . $tampil($r[$k . '_baru']) . '</b>' ?><?php if ($r['nama_' . $k]): ?><small>Semula dicatat <?= h($r['nama_' . $k]) ?></small><?php endif; ?></td>
      <?php endforeach; ?>
      <td><?= h($r['alasan']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$riwayat): ?><tr><td colspan="5" class="kosong">Belum pernah dikoreksi.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php kaki();
