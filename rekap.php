<?php
require_once __DIR__ . '/inti.php';
$admin = wajibLogin()['peran'] === 'admin';
try {
    [$p,$filter,$dari,$sampai,$periode] = parameterRekap($_GET);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    kepala('Rekap Absensi Dokter');
    echo '<p class="pesan gagal">'.h($e->getMessage()).'</p><a href="rekap.php">Kembali ke rekap hari ini</a>';
    kaki();
    exit;
}
$params = $p + $filter;
$jenis = $p['jenis'];
$detail = $filter['detail'] !== '';
$rincian = $detail || $jenis === 'harian';
$sekarang = new DateTimeImmutable();
$polis = array_column(jalankan('SELECT DISTINCT poli FROM jadwal ORDER BY poli'), 'poli');
$namaDetail = $detail ? satuBaris('SELECT nama FROM dokter WHERE id=?', [$filter['detail']]) : null;
if ($detail && !$namaDetail) tolak(404, 'Dokter tidak ditemukan.');
[$baris,$dokter] = transaksi(function () use ($dari,$sampai,$sekarang,$filter,$rincian,$jenis) {
    $data = dataRekap($dari,$sampai,$sekarang,$filter);
    if ($rincian) {
        $baris = iterator_to_array($data, false);
        return [$baris, ringkasDokter($baris, false)];
    }
    return [[], ringkasDokter($data, $jenis === 'mingguan')];
});
$total = totalDokter($dokter);
$aktif = array_filter([$filter['dokter'], $filter['poli'], statusRekap()[$filter['status']] ?? ''], fn($v) => $v !== '');
kepala('Rekap Absensi Dokter');
bilahRekap($p,$filter,$dari,$sampai,$polis);
?>
<section class="hasil-rekap">
  <?php if ($detail): ?>
    <a class="tanpa-cetak" href="<?= h(urlRekap(['detail'=>''] + $params)) ?>">← Kembali ke daftar dokter</a>
  <?php endif; ?>
  <h2><?= $detail ? h($namaDetail['nama']).' · ' : '' ?><?= h($periode) ?></h2>
  <?php if ($aktif): ?><p class="ket">Filter aktif · <?= h(implode(' · ', $aktif)) ?></p><?php endif; ?>
  <dl class="angka-rekap">
    <?php foreach (['jadwal'=>'Jadwal','hadir'=>'Hadir','tepat'=>'Tepat waktu','telat'=>'Terlambat','absen'=>'Tidak hadir'] as $k=>$label): ?>
      <div class="<?= $k ?>"><dt><?= $label ?></dt><dd><?= $total[$k] ?></dd></div>
    <?php endforeach; ?>
  </dl>
  <p class="ket">Tepat waktu mencakup kedatangan hingga <?= TOLERANSI_TERLAMBAT ?> menit setelah jadwal mulai.<?= $detail ? '' : ' Pilih nama dokter untuk melihat rincian.' ?></p>
  <?php
  if ($rincian) {
      require __DIR__.'/inc/tabel-harian.php';
  } elseif ($jenis === 'mingguan') {
      $senin = $dari;
      require __DIR__.'/inc/tabel-mingguan.php';
  } else {
      require __DIR__.'/inc/tabel-bulanan.php';
  }
  ?>
</section>
<?php kaki();
