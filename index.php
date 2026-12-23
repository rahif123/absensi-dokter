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

kepala('Absen Hari Ini');
?>
<div class="bilah">
  <strong><?= NAMA_HARI[(int)$sekarang->format('N')] ?>, <?= tanggalIndo($sekarang) ?></strong>
  <span class="kanan" id="jam" data-server="<?= $sekarang->getTimestamp() ?>"><?= $sekarang->format('H:i:s') ?></span>
</div>
<div class="gulir"><table class="kartu">
  <thead><tr><th>Dokter</th><th>Poliklinik</th><th>Jam praktik</th><th>Masuk</th><th>Keluar</th><th>Status</th><th>Absen</th></tr></thead>
  <tbody>
  <?php foreach ($daftar as $b): ?>
    <tr>
      <td><b><?= h($b['nama']) ?></b><?php if ($b['tanggal'] !== $sekarang->format('Y-m-d')): ?><small>Praktik <?= $b['tanggal'] < $sekarang->format('Y-m-d') ? 'kemarin' : 'besok' ?>, <?= tanggalIndo(new DateTimeImmutable($b['tanggal'])) ?></small><?php endif; ?></td>
      <td><?= h($b['poli']) ?></td>
      <td class="jam"><?= $b['mulai']->format('H:i') ?> – <?= $b['selesai']->format('H:i') ?></td>
      <td class="jam" data-label="Masuk"><?= jam($b["masuk"]) ?></td>
      <td class="jam" data-label="Keluar"><?= jam($b["keluar"]) ?></td>
      <td><?= tandaStatus($b) ?></td>
      <td class="absen">
        <?php if (!$b['keluar']): $aksi = $b['masuk'] ? 'keluar' : 'masuk'; $boleh = $b["boleh_$aksi"]; ?>
        <form method="post">
          <?= inputCsrf() ?>
          <input type="hidden" name="versi" value="<?= versiPraktik($b) ?>">
          <input type="hidden" name="id_jadwal" value="<?= $b['id_jadwal'] ?>">
          <input type="hidden" name="tanggal" value="<?= $b['tanggal'] ?>">
          <button name="aksi" value="<?= $aksi ?>" class="<?= $aksi === 'keluar' ? 'keluar' : '' ?>" data-tanya="<?= h("Absen $aksi {$b['nama']} ({$b['poli']}) sekarang?") ?>"<?= $boleh ? '' : ' disabled' ?>>Absen <?= $aksi ?></button>
          <?php if (!$boleh): ?><small><?= $b['status'] === 'izin' ? 'Periksa izin dokter' : ($sekarang < $b['buka'] ? 'Dibuka ' . $b['buka']->format('H:i') : 'Ditutup, hubungi admin') ?></small><?php endif; ?>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$daftar): ?><tr><td colspan="7" class="kosong">Tidak ada jadwal praktik hari ini.<?= $petugas['peran'] === 'admin' ? ' Tambahkan di menu <a href="jadwal.php">Jadwal</a>.' : '' ?></td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php kaki();
