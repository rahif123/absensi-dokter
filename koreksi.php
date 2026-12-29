<?php
require_once __DIR__ . '/inti.php';
$admin    = wajibAdmin();
$sekarang = new DateTimeImmutable();
$t        = tanggalDari(isian($_GET, 'tanggal'));
if ($t->format('Y-m-d') !== isian($_GET, 'tanggal')) tolak(400, 'Tanggal tidak valid.');
$b        = null;
foreach (barisAbsensi($t, $t, $sekarang) as $x) {
    if ((string)$x['id_jadwal'] === isian($_GET, 'jadwal')) $b = $x;
}
if (!$b) tolak(404, 'Jadwal tidak ditemukan.');

$dariDaftar = isian($_GET, 'dari') === 'belum-keluar';
$kembali = $dariDaftar ? 'belum-keluar.php' : urlRekap(['tanggal'=>$b['tanggal']]);
if (!$dariDaftar && is_array($_GET['rekap'] ?? null)) {
    try {
        [$periodeAsal, $filterAsal] = parameterRekap($_GET['rekap']);
        $kembali = urlRekap($periodeAsal + $filterAsal);
    } catch (InvalidArgumentException $e) {
        // Gunakan tanggal praktik bila parameter asal rusak.
    }
}
$nilai = fn($w) => $w ? (new DateTimeImmutable($w))->format('Y-m-d\TH:i') : '';
$isi   = ['masuk' => $nilai($b['masuk']), 'keluar' => $nilai($b['keluar']), 'catatan' => ''];
$tgl   = ['masuk' => substr($isi['masuk'], 0, 10) ?: $b['mulai']->format('Y-m-d'), 'keluar' => substr($isi['keluar'], 0, 10) ?: $b['selesai']->format('Y-m-d')];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $isi['catatan'] = isian($_POST, 'catatan');
    foreach (['masuk', 'keluar'] as $k) {
        $tgl[$k] = isian($_POST, "tanggal_$k");
        $pukul   = isian($_POST, "jam_$k");
        $isi[$k] = $pukul === '' ? '' : $tgl[$k] . 'T' . $pukul;
    }
    try {
        $waktu = waktuKoreksi($b, $isi, $sekarang);
        simpanKoreksi($b, $waktu, $isi, $admin, $sekarang, isian($_POST, 'awal'));
        pindah($kembali, "Absensi {$b['nama']} dikoreksi.");
    } catch (DomainException $e) {
        $_SESSION['pesan'] = ['gagal', $e->getMessage()];
    }
}
$riwayat = jalankan('SELECT k.*, p.nama, pm.nama AS nama_masuk, pk.nama AS nama_keluar FROM koreksi k JOIN pengguna p ON p.id=k.id_pengguna
                     LEFT JOIN pengguna pm ON pm.id=k.petugas_masuk_lama LEFT JOIN pengguna pk ON pk.id=k.petugas_keluar_lama
                     WHERE k.id_jadwal=? AND k.tanggal=? ORDER BY k.id DESC', [$b['id_jadwal'], $b['tanggal']]);
$tampil = fn($w) => $w ? (new DateTimeImmutable($w))->format('j/n H:i') : '–';
kepala('Koreksi Absensi');
?>
<form method="post" class="kotak">
  <?= inputCsrf() ?>
  <input type="hidden" name="awal" value="<?= h($_SERVER['REQUEST_METHOD'] === 'POST' ? isian($_POST, 'awal') : versiPraktik($b)) ?>">
  <h2><?= h($b['nama']) ?>, <?= h($b['poli']) ?></h2>
  <p class="ket" style="margin-bottom:14px"><?= NAMA_HARI[(int)$t->format('N')] ?>, <?= tanggalIndo($t) ?>. Jam praktik <?= $b['mulai']->format('H:i') ?> – <?= $b['selesai']->format('H:i') ?>. Kosongkan jam jika salah absen.</p>
  <div class="isian">
    <?php foreach (['masuk', 'keluar'] as $k): ?>
    <label>Tanggal <?= $k ?> <input type="date" name="tanggal_<?= $k ?>" value="<?= h($tgl[$k]) ?>"></label>
    <label>Jam <?= $k ?> <?= inputJam("jam_$k", explode('T', $isi[$k], 2)[1] ?? '') ?></label>
    <?php endforeach; ?>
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
