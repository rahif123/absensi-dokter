<?php
require_once __DIR__ . '/inti.php';
wajibLogin();
[$dari, $sampai] = rentangBulan(isian($_GET, 'bulan'));
$dokter    = transaksi(fn() => ringkasDokter(iterasiAbsensi($dari, $sampai, new DateTimeImmutable()), false));
$jenisIzin = [...JENIS_IZIN, 'Libur'];
kepala('Rekap Bulanan');

$tampil = function (array $d) use ($jenisIzin) {
    $angka = [$d['jadwal'], $d['hadir'], $d['telat'], $d['menit_telat'], ...array_map(fn($x) => $d['per_izin'][$x], $jenisIzin), $d['absen'], $d['lupa'], lamaPraktik($d['menit'])];
    foreach ($angka as $a) echo '<td class="angka">' . h($a) . '</td>';
};
?>
<?php bilahRekap('bulanan', $dari); ?>
<h2><?= NAMA_BULAN[(int)$dari->format('n')] ?> <?= $dari->format('Y') ?></h2>
<div class="gulir"><table class="rapat">
  <thead><tr><th>Dokter</th>
    <?php foreach (['Jadwal', 'Hadir', 'Terlambat', 'Menit terlambat', ...$jenisIzin, 'Tidak hadir', 'Belum absen keluar', 'Total praktik'] as $k): ?><th class="angka lipat"><?= h($k) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php foreach ($dokter as $d): ?><tr><td><b><?= h($d['nama']) ?></b></td><?php $tampil($d); ?></tr><?php endforeach; ?>
  <?php if (!$dokter): ?><tr><td colspan="13" class="kosong">Tidak ada jadwal praktik pada bulan ini.</td></tr><?php endif; ?>
  </tbody>
  <?php if ($dokter): ?><tfoot><tr><td>Total</td><?php $tampil(totalDokter($dokter)); ?></tr></tfoot><?php endif; ?>
</table></div>
<p class="ket">Kolom Jadwal menghitung semua jadwal bulan ini, termasuk yang belum berlangsung. Praktik yang belum diabsen keluar tidak ikut dihitung di Total praktik. Terlambat dihitung jika masuk lebih dari <?= TOLERANSI_TERLAMBAT ?> menit setelah jam mulai.</p>
<?php kaki();
