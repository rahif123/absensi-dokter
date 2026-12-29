<?php
if (!defined('NAMA_RS')) exit;
$format = $rincian ? 'rincian' : ($jenis === 'mingguan' ? 'minggu' : 'ringkasan');
$kriteria = [];
if ($detail) $kriteria[] = 'Dokter: '.$namaDetail['nama'];
if ($filter['dokter'] !== '') $kriteria[] = 'Pencarian dokter: '.$filter['dokter'];
if ($filter['poli'] !== '') $kriteria[] = 'Poliklinik: '.$filter['poli'];
if ($filter['status'] !== '') $kriteria[] = 'Status: '.statusRekap()[$filter['status']];
?>
<section class="hasil-rekap <?= $format ?>">
  <div class="kepala-laporan khusus-cetak">
    <div class="kop">
      <div><strong><?= h(NAMA_RS) ?></strong>
        <?php if (defined('ALAMAT_RS') && ALAMAT_RS !== ''): ?><span><?= h(ALAMAT_RS) ?></span><?php endif; ?>
      </div>
      <div>
        <span>Data per <?= tanggalIndo($sekarang) ?>, <?= $sekarang->format('H:i') ?> WIB</span>
      </div>
    </div>
    <h2>Rekap Kehadiran dan Ketepatan Waktu Dokter</h2>
    <p><b><?= ucfirst($jenis) ?></b> &nbsp; / &nbsp; <?= h($periode) ?></p>
    <?php if ($kriteria): ?><p><?= h(implode(' · ', $kriteria)) ?></p><?php endif; ?>
  </div>
  <?php if ($detail): ?>
    <a class="tanpa-cetak" href="<?= h(urlRekap(['detail'=>''] + $params)) ?>">← Kembali ke daftar dokter</a>
  <?php endif; ?>
  <h2><?= $detail ? h($namaDetail['nama']).' · ' : '' ?><?= h($periode) ?></h2>
  <?php if ($aktif): ?><p class="ket">Filter aktif · <?= h(implode(' · ', $aktif)) ?></p><?php endif; ?>
  <dl class="angka-rekap">
    <?php foreach (['jadwal'=>'Jadwal','hadir'=>'Hadir','tepat'=>'Tepat waktu','telat'=>'Terlambat','cepat'=>'Pulang cepat','absen'=>'Tidak hadir'] as $k=>$label): ?>
      <div class="<?= $k ?>"><dt><?= $label ?></dt><dd><?= $total[$k] ?></dd></div>
    <?php endforeach; ?>
  </dl>
  <p class="ket">Tepat waktu berarti masuk paling lambat pada jam mulai praktik, tanpa toleransi. Pulang cepat berarti absen keluar sebelum jam selesai.<?= $detail ? '' : ' Pilih nama dokter untuk melihat rincian.' ?></p>
  <?php
  if ($rincian) {
      require __DIR__.'/tabel-harian.php';
  } elseif ($jenis === 'mingguan') {
      $senin = $dari;
      require __DIR__.'/tabel-mingguan.php';
  } else {
      require __DIR__.'/tabel-bulanan.php';
  }
  ?>
  <div class="khusus-cetak catatan-cetak">
    <p>Setiap jadwal praktik dihitung satu kali. Dokter dinilai tepat waktu bila masuk paling lambat pada jam mulai praktik, tanpa toleransi.</p>
    <p>Status tidak hadir ditetapkan setelah jam praktik berakhir. Pulang cepat berarti absen keluar sebelum jam selesai. Durasi hanya dihitung jika jam keluar tercatat.<?= $format === 'minggu' ? ' Urutan jam: jadwal → masuk aktual.' : '' ?><?= $rincian ? ' Tanda * menunjukkan catatan yang telah dikoreksi.' : '' ?></p>
  </div>
  <?php if ($total['jadwal']): ?>
    <div class="khusus-cetak pengesahan">
      <div>Disusun oleh<span>Nama dan tanda tangan petugas</span></div>
      <div>Disahkan oleh<span>Nama, jabatan, dan tanda tangan</span></div>
    </div>
  <?php endif; ?>
</section>
