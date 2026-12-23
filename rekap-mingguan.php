<?php
require_once __DIR__ . '/inti.php';
wajibLogin();
$t      = tanggalDari(isian($_GET, 'tanggal'));
[$senin, $minggu] = rentangMinggu($t);
$dokter = ringkasDokter(barisAbsensi($senin, $minggu, new DateTimeImmutable()));
$total  = totalDokter($dokter);
kepala('Rekap Mingguan');
?>
<form class="bilah">
  <a class="tombol polos" href="?tanggal=<?= $senin->modify('-7 days')->format('Y-m-d') ?>">Sebelumnya</a>
  <input type="date" name="tanggal" value="<?= $t->format('Y-m-d') ?>" aria-label="Pilih tanggal dalam minggu" data-otomatis>
  <a class="tombol polos" href="?tanggal=<?= $senin->modify('+7 days')->format('Y-m-d') ?>">Berikutnya</a>
  <a class="tombol polos kanan" href="export.php?jenis=mingguan&amp;tanggal=<?= $senin->format('Y-m-d') ?>">Export Excel</a>
  <button type="button" data-cetak>Cetak</button>
</form>
<h2><?= tanggalIndo($senin) ?> – <?= tanggalIndo($minggu) ?></h2>
<div class="gulir"><table class="rapat">
  <thead><tr><th>Dokter</th>
    <?php for ($i = 0; $i < 7; $i++): $h = $senin->modify("+$i days"); ?><th><?= substr(NAMA_HARI[$i + 1], 0, 3) ?> <?= $h->format('j/n') ?></th><?php endfor; ?>
    <th class="angka">Jadwal</th><th class="angka">Hadir</th><th class="angka">Terlambat</th><th class="angka">Izin/libur</th><th class="angka">Tidak hadir</th><th class="angka">Total praktik</th></tr></thead>
  <tbody>
  <?php foreach ($dokter as $d): ?>
    <tr>
      <td><b><?= h($d['nama']) ?></b></td>
      <?php for ($i = 0; $i < 7; $i++): ?>
      <td class="jam"><?php foreach ($d['hari'][$senin->modify("+$i days")->format('Y-m-d')] ?? [] as $b): ?>
        <div><?= $b['masuk'] ? jam($b['masuk']) . ' – ' . ($b['keluar'] ? jam($b['keluar']) : '?') : '<span class="st ' . $b['status'] . '">' . h($b['label']) . '</span>' ?></div>
      <?php endforeach; ?></td>
      <?php endfor; ?>
      <td class="angka"><?= $d['jadwal'] ?></td><td class="angka"><?= $d['hadir'] ?></td><td class="angka"><?= $d['telat'] ?></td><td class="angka"><?= $d['izin'] ?></td><td class="angka"><?= $d['absen'] ?></td><td class="angka"><?= lamaPraktik($d['menit']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$dokter): ?><tr><td colspan="14" class="kosong">Tidak ada jadwal praktik pada minggu ini.</td></tr><?php endif; ?>
  </tbody>
  <?php if ($dokter): ?><tfoot><tr><td colspan="8">Total</td><td class="angka"><?= $total['jadwal'] ?></td><td class="angka"><?= $total['hadir'] ?></td><td class="angka"><?= $total['telat'] ?></td><td class="angka"><?= $total['izin'] ?></td><td class="angka"><?= $total['absen'] ?></td><td class="angka"><?= lamaPraktik($total['menit']) ?></td></tr></tfoot><?php endif; ?>
</table></div>
<p class="ket">Tanda ? berarti belum absen keluar, dan praktiknya belum ikut dihitung di Total praktik. Terlambat dihitung jika masuk lebih dari <?= TOLERANSI_TERLAMBAT ?> menit setelah jam mulai.</p>
<?php kaki();
