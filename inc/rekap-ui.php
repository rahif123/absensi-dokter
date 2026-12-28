<?php
function tautanDokter($d, $params) {
    if (!empty($params['detail'])) return '<b>'.h($d['nama']).'</b>';
    $url = urlRekap(['detail'=>$d['id_dokter']] + $params);
    return '<a class="nama-dokter" href="'.h($url).'">'.h($d['nama']).'</a>';
}

function pindahPeriode($jenis, $awal, $akhir, $arah = 0) {
    $langkah = match ($jenis) {
        'mingguan' => '7 days',
        'bulanan' => '1 month',
        'rentang' => ($awal->diff($akhir)->days + 1).' days',
        default => '1 day',
    };
    if ($arah) {
        $geser = ($arah > 0 ? '+' : '-').$langkah;
        $awal = $awal->modify($geser);
        $akhir = $akhir->modify($geser);
    }
    return ['jenis'=>$jenis] + match ($jenis) {
        'bulanan' => ['bulan'=>$awal->format('Y-m')],
        'rentang' => ['dari'=>$awal->format('Y-m-d'), 'sampai'=>$akhir->format('Y-m-d')],
        default => ['tanggal'=>$awal->format('Y-m-d')],
    };
}

function bilahRekap($p, $filter, $dari, $sampai, $polis, $pilihanDokter) {
    $jenis = $p['jenis'];
    $acuan = isset($p['tanggal']) ? tanggalRekap($p['tanggal']) : $dari;
    $hari = new DateTimeImmutable('today');
    ?>
    <div class="alat-rekap tanpa-cetak">
      <div class="tab-rekap" role="group" aria-label="Periode rekap">
        <?php foreach (TAB_REKAP as $tab):
          $tujuan = $tab === 'rentang' ? $dari : $acuan; ?>
          <a href="<?= h(urlRekap(pindahPeriode($tab,$tujuan,$sampai) + $filter)) ?>"<?= $jenis === $tab ? ' aria-current="page"' : '' ?>><?= ucfirst($tab) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="aksi">
        <button class="polos" type="button" data-cetak>Cetak</button>
        <a class="tombol" href="<?= h(urlRekap($p + $filter, 'export.php')) ?>">Unduh Excel</a>
      </div>
    </div>
    <form class="filter-rekap tanpa-cetak" action="rekap.php" method="get">
      <input type="hidden" name="jenis" value="<?= $jenis ?>">
      <div class="geser-rekap">
        <a class="tombol polos" aria-label="Periode sebelumnya" href="<?= h(urlRekap(pindahPeriode($jenis,$acuan,$sampai,-1) + $filter)) ?>">‹</a>
        <?php foreach ($p as $k=>$v): if ($k === 'jenis') continue; ?>
          <label><?= ucfirst($k) ?>
            <input type="<?= $k === 'bulan' ? 'month' : 'date' ?>" name="<?= h($k) ?>" value="<?= h($v) ?>" required>
          </label>
        <?php endforeach; ?>
        <a class="tombol polos" aria-label="Periode berikutnya" href="<?= h(urlRekap(pindahPeriode($jenis,$acuan,$sampai,1) + $filter)) ?>">›</a>
        <a class="tombol polos" href="<?= h(urlRekap(pindahPeriode($jenis,$hari,$hari) + $filter)) ?>">Hari Ini</a>
      </div>
      <div class="pilih-rekap">
        <label>Dokter<select name="detail">
          <option value="">Semua dokter</option>
          <?php foreach ($pilihanDokter as $id=>$opsi): ?>
            <option value="<?= (int)$id ?>"<?= (string)$id === $filter['detail'] ? ' selected' : '' ?>><?= h($opsi['nama']) ?><?= $opsi['aktif'] ? '' : ' (nonaktif)' ?></option>
          <?php endforeach; ?>
        </select></label>
        <?php if ($filter['detail'] === ''): ?>
          <label>Cari nama<input type="search" name="dokter" placeholder="Ketik sebagian nama" maxlength="100" value="<?= h($filter['dokter']) ?>"></label>
        <?php endif; ?>
        <label>Poliklinik<select name="poli"><option value="">Semua poli</option>
          <?php foreach ($polis as $poli): ?><option<?= $filter['poli'] === $poli ? ' selected' : '' ?> value="<?= h($poli) ?>"><?= h($poli) ?></option><?php endforeach; ?>
        </select></label>
        <label>Status<select name="status"><option value="">Semua status</option>
          <?php foreach (statusRekap() as $k=>$label): ?><option value="<?= h($k) ?>"<?= $filter['status'] === $k ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
        </select></label>
        <button>Terapkan</button>
        <a class="tombol polos" href="<?= h(urlRekap($p)) ?>">Reset</a>
      </div>
    </form>
    <?php
}
