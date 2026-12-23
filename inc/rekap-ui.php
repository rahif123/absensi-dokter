<?php
function bilahRekap($jenis, DateTimeImmutable $t) {
    $bulan = $jenis === 'bulanan';
    $nama = $bulan ? 'bulan' : 'tanggal';
    $format = $bulan ? 'Y-m' : 'Y-m-d';
    $langkah = $bulan ? '1 month' : ($jenis === 'mingguan' ? '7 days' : '1 day');
    $nilai = $t->format($format);
    ?>
    <form class="bilah">
      <a class="tombol polos" href="?<?= $nama ?>=<?= $t->modify('-'.$langkah)->format($format) ?>">Sebelumnya</a>
      <input type="<?= $bulan ? 'month' : 'date' ?>" name="<?= $nama ?>" value="<?= $nilai ?>" aria-label="Periode" data-otomatis>
      <a class="tombol polos" href="?<?= $nama ?>=<?= $t->modify('+'.$langkah)->format($format) ?>">Berikutnya</a>
      <a class="tombol polos kanan" href="export.php?jenis=<?= h($jenis) ?>&amp;<?= $nama ?>=<?= $nilai ?>">Export Excel</a>
      <button type="button" data-cetak>Cetak</button>
    </form>
    <?php
}
