
<div class="gulir"><table data-rekap class="rapat">
  <thead><tr><th>Dokter</th>
    <?php for ($i = 0; $i < 7; $i++): $h = $senin->modify("+$i days"); ?><th><?= substr(NAMA_HARI[$i + 1], 0, 3) ?> <?= $h->format('j/n') ?></th><?php endfor; ?>
    <th class="angka lipat">Jadwal</th><th class="angka lipat">Hadir</th><th class="angka lipat">Terlambat</th><th class="angka lipat">Tepat waktu</th><th class="angka lipat">Tidak hadir</th><th class="angka lipat">Total praktik</th></tr></thead>
  <tbody>
  <?php foreach ($dokter as $d): ?>
    <tr>
      <td><?= tautanDokter($d, $params) ?></td>
      <?php for ($i = 0; $i < 7; $i++): ?>
      <td class="jam"><?php foreach ($d['hari'][$senin->modify("+$i days")->format('Y-m-d')] ?? [] as $b): ?>
        <div><?= $b['mulai']->format('H:i') ?> → <?= jam($b['masuk']) ?><br><?= tandaMasuk($b) . tandaCepat($b) ?></div>
      <?php endforeach; ?></td>
      <?php endfor; ?>
      <td class="angka"><?= $d['jadwal'] ?></td><td class="angka"><?= $d['hadir'] ?></td><td class="angka"><?= $d['telat'] ?></td><td class="angka"><?= $d['tepat'] ?></td><td class="angka"><?= $d['absen'] ?></td><td class="angka"><?= lamaPraktik($d['menit']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$dokter): ?><tr><td colspan="14" class="kosong">Tidak ada data untuk periode dan filter ini.</td></tr><?php endif; ?>
  </tbody>
  <?php if ($dokter): ?><tfoot><tr><td colspan="8">Total</td><td class="angka"><?= $total['jadwal'] ?></td><td class="angka"><?= $total['hadir'] ?></td><td class="angka"><?= $total['telat'] ?></td><td class="angka"><?= $total['tepat'] ?></td><td class="angka"><?= $total['absen'] ?></td><td class="angka"><?= lamaPraktik($total['menit']) ?></td></tr></tfoot><?php endif; ?>
</table></div>
<p class="ket">Jam terjadwal → jam masuk aktual. Terlambat dihitung jika masuk setelah jam mulai, tanpa toleransi.</p>
