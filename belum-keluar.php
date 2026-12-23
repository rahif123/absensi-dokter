<?php
require_once __DIR__ . '/inti.php';
wajibAdmin();
$daftar = daftarBelumKeluar(new DateTimeImmutable());
kepala('Belum Absen Keluar');
?>
<p class="ket" style="margin-bottom:14px">Praktik di daftar ini belum dihitung di Total praktik. Petugas bisa mengabsen keluar sampai <?= BATAS_KELUAR_JAM ?> jam setelah jam selesai. Setelah itu, isi jam keluarnya lewat Koreksi.</p>
<div class="gulir"><table>
  <thead><tr><th>Tanggal</th><th>Dokter</th><th>Poliklinik</th><th>Jam praktik</th><th>Masuk</th><th>Dicatat oleh</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($daftar as $b): $t = new DateTimeImmutable($b['tanggal']); ?>
    <tr>
      <td><?= NAMA_HARI[(int)$t->format('N')] ?>, <?= tanggalIndo($t) ?></td>
      <td><b><?= h($b['nama']) ?></b></td>
      <td><?= h($b['poli']) ?></td>
      <td class="jam"><?= $b['mulai']->format('H:i') ?> – <?= $b['selesai']->format('H:i') ?></td>
      <td class="jam"><?= jam($b['masuk']) ?></td>
      <td><?= h($b['nama_masuk'] ?? $b['nama_koreksi']) ?></td>
      <td><a class="tombol polos" href="koreksi.php?jadwal=<?= $b['id_jadwal'] ?>&amp;tanggal=<?= $b['tanggal'] ?>&amp;dari=belum-keluar">Koreksi</a>
        <?php if ($b['boleh_keluar']): ?><small>Petugas masih bisa absen keluar sampai <?= $b['batas_keluar']->format('H:i') ?></small><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$daftar): ?><tr><td colspan="7" class="kosong">Semua praktik sudah diabsen keluar.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php kaki();
