<?php
$tampil = function (array $d) {
    $angka = [$d['jadwal'], $d['hadir'], $d['tepat'], $d['telat'], $d['menit_telat'], $d['absen'], $d['lupa'], lamaPraktik($d['menit'])];
    foreach ($angka as $a) echo '<td class="angka">' . h($a) . '</td>';
};
?>
<div class="gulir"><table data-rekap class="rapat">
  <thead><tr><th>Dokter</th>
    <?php foreach (['Jadwal', 'Hadir', 'Tepat waktu', 'Terlambat', 'Menit terlambat', 'Tidak hadir', 'Belum absen keluar', 'Total praktik'] as $k): ?><th class="angka lipat"><?= h($k) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php foreach ($dokter as $d): ?><tr><td><?= tautanDokter($d, $params) ?></td><?php $tampil($d); ?></tr><?php endforeach; ?>
  <?php if (!$dokter): ?><tr><td colspan="9" class="kosong">Tidak ada data untuk periode dan filter ini.</td></tr><?php endif; ?>
  </tbody>
  <?php if ($dokter): ?><tfoot><tr><td>Total</td><?php $tampil($total); ?></tr></tfoot><?php endif; ?>
</table></div>
<p class="ket">Jadwal mencakup praktik yang sesuai filter, termasuk yang belum berlangsung. Praktik yang belum diabsen keluar tidak ikut dihitung di Total praktik. Terlambat dihitung jika masuk lebih dari <?= TOLERANSI_TERLAMBAT ?> menit setelah jam mulai.</p>
