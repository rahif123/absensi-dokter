<?php
if (PHP_SAPI !== 'cli') exit;
[$rp,$rf,$rd,$rs] = parameterRekap(['jenis'=>'rentang','dari'=>'2024-01-01','sampai'=>'2024-12-31','poli'=>'IGD & Anak','dokter'=>'ani','status'=>'telat']);
cek($rd->diff($rs)->days === 365, '366 hari inklusif');
cek(pindahPeriode('rentang',$rd,$rs,1)['dari']==='2025-01-01','geser rentang');
cek(pindahPeriode('bulanan',$rd,$rs,-1)['bulan']==='2023-12','geser bulan');
$rb = ['id_dokter'=>2,'nama'=>'dr. Ani','poli'=>'IGD & Anak','masuk'=>'08:30','telat'=>30,'status'=>'selesai'];
cek(cocokRekap($rb,$rf),'cocok nama, poli, terlambat');
foreach (['dokter'=>'anto','poli'=>'IGD','detail'=>'3','status'=>'tepat'] as $rk=>$rv) {
    cek(!cocokRekap($rb,[$rk=>$rv]+$rf),'filter '.$rk);
}
cek(cocokRekap($rb,['status'=>'hadir']+$rf),'hadir termasuk telat');
parse_str(parse_url(urlRekap(['rekap'=>$rp+$rf],'koreksi.php'),PHP_URL_QUERY),$asal);
cek(parameterRekap($asal['rekap'])[1]===$rf,'kembali koreksi');
foreach (['2023-12-31','2025-01-01','2024-02-30'] as $akhir) {
    $tolak = false;
    try { parameterRekap(['sampai'=>$akhir]+$rp); } catch (InvalidArgumentException $e) { $tolak=true; }
    cek($tolak,'validasi rentang '.$akhir);
}
cek(cocokRekap(['telat'=>0]+$rb,['status'=>'tepat']+$rf),'masuk sesuai jadwal');
cek(!isset(statusRekap()['izin']), 'filter lama dihapus');
cek(statusMasuk(['masuk'=>null,'status'=>'belum'])==='belum','praktik masih berjalan');
cek(statusMasuk(['masuk'=>null,'status'=>'absen'])==='absen','tidak hadir');

foreach (TAB_REKAP as $tab) {
    [$pp,$ff,$awal,$akhir] = parameterRekap(['jenis'=>$tab,'detail'=>'2','dokter'=>'anto','poli'=>'IGD & Anak']);
    cek(cocokRekap($rb,$ff) && !cocokRekap(['id_dokter'=>3]+$rb,$ff), 'dokter spesifik '.$tab);
    $opsiUji = [2=>['nama'=>'Ani & B','aktif'=>0],3=>['nama'=>'Ani & Budi','aktif'=>1]];
    $cari = array_replace($ff, ['detail'=>'','dokter'=>'ani & b']);
    cek(pilihDokterRekap($cari,$opsiUji) === $ff, 'nama lengkap menjadi ID '.$tab);
    foreach (['ani',''] as $teks) {
        $sebagian = ['dokter'=>$teks] + $cari;
        cek(pilihDokterRekap($sebagian,$opsiUji) === $sebagian, 'cari sebagian atau semua '.$tab);
    }
    ob_start();
    bilahRekap($pp,$ff,$awal,$akhir,[],$opsiUji);
    $html = ob_get_clean();
    cek(str_contains($html,'value="Ani &amp; B" label="Nonaktif"') && substr_count($html,'name="dokter"')===1
        && !str_contains($html,'name="detail"') && str_contains($html,'list="daftar-dokter"'),'satu filter dokter '.$tab);
    cek(preg_match('/export[.]php[^"]*detail=2/', $html),'ekspor dokter '.$tab);
}
