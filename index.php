<?php
require_once __DIR__ . '/inti.php';
$petugas  = wajibLogin();
$sekarang = new DateTimeImmutable();
$daftar   = daftarAbsen($sekarang);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    // Hanya praktik yang sedang tampil di daftar yang boleh diabsen.
    $b = null;
    foreach ($daftar as $x) {
        if ((string)$x['id_jadwal'] === isian($_POST, 'id_jadwal') && $x['tanggal'] === isian($_POST, 'tanggal')) $b = $x;
    }
    if (!$b) pindah('index.php', 'Jadwal itu sudah tidak bisa diabsen. Daftar sudah diperbarui.', 'gagal');

    if (isian($_POST, 'versi') !== versiPraktik($b)) pindah('index.php', 'Data sudah berubah, periksa lagi.', 'gagal');
    $aksi = isian($_POST, 'aksi');
    if (!in_array($aksi, ['masuk', 'keluar'], true)) tolak(400, 'Permintaan tidak dikenal.');
    if ($aksi === 'masuk' && !$b['masuk'] && !$b['boleh_masuk']) {
        pindah('index.php', $sekarang < $b['buka'] ? "Absen masuk {$b['nama']} baru dibuka pukul " . $b['buka']->format('H:i') . '.'
            : "Jam praktik {$b['nama']} sudah selesai. Minta admin mencatatnya lewat Koreksi.", 'gagal');
    }
    if ($aksi === 'keluar' && $b['masuk'] && !$b['keluar'] && !$b['boleh_keluar']) {
        pindah('index.php', "Absen keluar {$b['nama']} sudah ditutup. Minta admin mencatatnya lewat Koreksi.", 'gagal');
    }
    try {
        $berhasil = catatAbsen($b, $aksi, $petugas['id'], $sekarang);
    } catch (DomainException $e) {
        pindah('index.php', $e->getMessage(), 'gagal');
    }
    if (!$berhasil) pindah('index.php', "Absen $aksi {$b['nama']} sudah tercatat sebelumnya atau belum bisa dilakukan.", 'gagal');
    pindah('index.php', "Absen $aksi {$b['nama']} tercatat pukul " . $sekarang->format('H:i') . '.');
}

$jumlah = array_count_values(array_column($daftar, 'status'));
kepala('Absen Hari Ini');
?>
<div class="bilah">
  <strong><?= NAMA_HARI[(int)$sekarang->format('N')] ?>, <?= tanggalIndo($sekarang) ?></strong>
  <?php if ($daftar): ?><ul class="ringkas" aria-label="Ringkasan hari ini">
    <?php foreach (['belum', 'lupa', 'praktik', 'akan', 'selesai', 'absen'] as $s): if (isset($jumlah[$s])): ?><li><b><?= $jumlah[$s] ?></b> <?= mb_strtolower(LABEL_STATUS[$s]) ?></li><?php endif; endforeach; ?>
  </ul><?php endif; ?>
  <span class="kanan" id="jam" data-server="<?= $sekarang->getTimestamp() ?>"><?= $sekarang->format('H:i:s') ?></span>
</div>
<div class="gulir"><table class="kartu" data-cari="Cari dokter atau poli">
  <thead><tr><th>Dokter</th><th>Poliklinik</th><th>Jam praktik</th><th>Masuk</th><th>Keluar</th><th>Status</th><th>Absen</th></tr></thead>
  <?php foreach (kelompokAbsen($daftar, $sekarang) as $kelompok => $isi): ?>
  <tbody>
    <tr class="kelompok"><th colspan="7" scope="rowgroup"><?= $kelompok ?></th></tr>
    <?php foreach ($isi as $b): $waktu = $b['mulai']->format('H:i') . ' – ' . $b['selesai']->format('H:i'); ?>
    <tr>
      <td><b><?= h($b['nama']) ?></b><?php if ($b['tanggal'] !== $sekarang->format('Y-m-d')): ?><small>Praktik <?= $b['tanggal'] < $sekarang->format('Y-m-d') ? 'kemarin' : 'besok' ?>, <?= tanggalIndo(new DateTimeImmutable($b['tanggal'])) ?></small><?php endif; ?></td>
      <td><?= h($b['poli']) ?></td>
      <td class="jam"><?= $waktu ?></td>
      <td class="jam<?= $b['masuk'] ? '' : ' nihil' ?>" data-label="Masuk"><?= jam($b['masuk']) ?></td>
      <td class="jam<?= $b['keluar'] ? '' : ' nihil' ?>" data-label="Keluar"><?= jam($b['keluar']) ?></td>
      <td><?= tandaStatus($b) ?></td>
      <td class="absen"><?php if ($b['boleh_masuk'] || $b['boleh_keluar']): $aksi = $b['masuk'] ? 'keluar' : 'masuk'; ?>
        <form method="post">
          <?= inputCsrf() ?>
          <input type="hidden" name="versi" value="<?= versiPraktik($b) ?>">
          <input type="hidden" name="id_jadwal" value="<?= $b['id_jadwal'] ?>">
          <input type="hidden" name="tanggal" value="<?= $b['tanggal'] ?>">
          <button name="aksi" value="<?= $aksi ?>" class="<?= $aksi === 'keluar' ? 'polos' : '' ?>" data-tanya="<?= h("Absen $aksi {$b['nama']}?\n{$b['poli']}, jam praktik $waktu") ?>">Absen <?= $aksi ?></button>
        </form>
      <?php elseif (!$b['keluar']): ?><span class="ket"><?= $kelompok === 'Nanti' ? 'Dibuka ' . $b['buka']->format('H:i') : 'Ditutup, hubungi admin' ?></span><?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
  <?php endforeach; ?>
  <?php if (!$daftar): ?><tbody><tr><td colspan="7" class="kosong">Tidak ada jadwal praktik hari ini.<?= $petugas['peran'] === 'admin' ? ' Tambahkan di menu <a href="jadwal.php">Jadwal</a>.' : '' ?></td></tr></tbody><?php endif; ?>
</table></div>
<?php kaki();
