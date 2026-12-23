<?php
require_once __DIR__ . '/inti.php';
$p     = wajibLogin();
$admin = $p['peran'] === 'admin';
$t     = tanggalDari(isian($_GET, 'tanggal'));
$baris = barisAbsensi($t, $t, new DateTimeImmutable());
kepala('Rekap Harian');
?>
<form class="bilah">
  <a class="tombol polos" href="?tanggal=<?= $t->modify('-1 day')->format('Y-m-d') ?>">Sebelumnya</a>
  <input type="date" name="tanggal" value="<?= $t->format('Y-m-d') ?>" aria-label="Tanggal" data-otomatis>
  <a class="tombol polos" href="?tanggal=<?= $t->modify('+1 day')->format('Y-m-d') ?>">Berikutnya</a>
  <a class="tombol polos kanan" href="export.php?jenis=harian&amp;tanggal=<?= $t->format('Y-m-d') ?>">Export Excel</a>
  <button type="button" data-cetak>Cetak</button>
</form>
<h2><?= NAMA_HARI[(int)$t->format('N')] ?>, <?= tanggalIndo($t) ?></h2>
<div class="gulir"><table>
  <thead><tr><th>Dokter</th><th>Poliklinik</th><th>Jam praktik</th><th>Masuk</th><th>Keluar</th><th>Lama praktik</th><th>Status</th><?php if ($admin): ?><th class="tanpa-cetak">Aksi</th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($baris as $b): ?>
    <tr>
      <td><b><?= h($b['nama']) ?></b><?php if ($b['nama_koreksi']): ?><small>Dikoreksi <?= h($b['nama_koreksi']) ?>: <?= h($b['catatan']) ?></small><?php endif; ?></td>
      <td><?= h($b['poli']) ?></td>
      <td class="jam"><?= $b['mulai']->format('H:i') ?> – <?= $b['selesai']->format('H:i') ?></td>
      <td class="jam"><?= jam($b['masuk']) ?><?php if ($b['nama_masuk']): ?><small><?= h($b['nama_masuk']) ?></small><?php endif; ?></td>
      <td class="jam"><?= jam($b['keluar']) ?><?php if ($b['nama_keluar']): ?><small><?= h($b['nama_keluar']) ?></small><?php endif; ?></td>
      <td class="jam"><?= lamaPraktik($b['lama']) ?></td>
      <td><?= tandaStatus($b) ?></td>
      <?php if ($admin): ?><td class="tanpa-cetak"><?php if ($b['mulai'] <= new DateTimeImmutable()): ?><a href="koreksi.php?jadwal=<?= $b['id_jadwal'] ?>&amp;tanggal=<?= $b['tanggal'] ?>">Koreksi</a><?php endif; ?></td><?php endif; ?>
    </tr>
  <?php endforeach; ?>
  <?php if (!$baris): ?><tr><td colspan="8" class="kosong">Tidak ada jadwal praktik pada tanggal ini.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<p class="ket">Nama kecil di bawah jam adalah petugas yang mencatat. Terlambat dihitung jika masuk lebih dari <?= TOLERANSI_TERLAMBAT ?> menit setelah jam mulai.</p>
<?php kaki();
