
<div class="gulir"><table data-rekap>
  <thead><tr><th>Tanggal</th><th>Dokter</th><th>Poliklinik</th><th>Jadwal masuk</th><th>Masuk aktual</th><th>Ketepatan</th><th>Keluar</th><th>Lama praktik</th><?php if ($admin): ?><th class="tanpa-cetak">Aksi</th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($baris as $b): ?>
    <tr>
      <td><?= h(substr($b['tanggal'], 8, 2).'/'.substr($b['tanggal'], 5, 2).'/'.substr($b['tanggal'], 0, 4)) ?></td>
      <td><?= tautanDokter($b, $params) ?><?php if ($b['nama_koreksi']): ?><sup class="khusus-cetak">*</sup><small>Dikoreksi <?= h($b['nama_koreksi']) ?>: <?= h($b['catatan']) ?></small><?php endif; ?></td>
      <td><?= h($b['poli']) ?></td>
      <td class="jam"><?= $b['mulai']->format('H:i') ?></td>
      <td class="jam"><?= jam($b['masuk']) ?><?php if ($b['nama_masuk']): ?><small><?= h($b['nama_masuk']) ?></small><?php endif; ?></td>
      <td><?= tandaMasuk($b) ?></td>
      <td class="jam"><?= jam($b['keluar']) ?><?php if ($b['nama_keluar']): ?><small><?= h($b['nama_keluar']) ?></small><?php endif; ?></td>
      <td class="jam"><?= lamaPraktik($b['lama']) ?></td>
      <?php if ($admin): ?><td class="tanpa-cetak"><?php if ($b['mulai'] <= $sekarang): ?><a href="<?= h(urlRekap(['jadwal'=>$b['id_jadwal'], 'tanggal'=>$b['tanggal'], 'rekap'=>$params], 'koreksi.php')) ?>">Koreksi</a><?php endif; ?></td><?php endif; ?>
    </tr>
  <?php endforeach; ?>
  <?php if (!$baris): ?><tr><td colspan="<?= $admin ? 9 : 8 ?>" class="kosong">Tidak ada data untuk periode dan filter ini.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<p class="ket">Nama kecil di bawah jam adalah petugas yang mencatat. Terlambat dihitung jika masuk lebih dari <?= TOLERANSI_TERLAMBAT ?> menit setelah jam mulai.</p>
