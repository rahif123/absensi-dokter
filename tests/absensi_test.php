<?php
if (PHP_SAPI !== 'cli') exit;
$hari = '2024-02-29';
$j = ['id'=>1, 'id_dokter'=>1, 'poli'=>'A', 'nama'=>'Tes', 'jam_mulai'=>'22:00', 'jam_selesai'=>'02:00'];
$hitung = fn($w, $a=[]) => hitungBaris($j, $hari, $a, new DateTimeImmutable($w));
$masuk = ['masuk'=>"$hari 22:16:00"];
$akhir = $masuk + ['keluar'=>'2024-03-01 02:00:00'];
$malam = "$hari 22:00";
$pagi = '2024-03-01 08:00:00';
cek(!$hitung("$hari 21:29")['boleh_masuk'], 'terlalu awal');
cek($hitung("$hari 21:30")['boleh_masuk'], 'batas buka');
cek($hitung($malam)['status']==='belum', 'awal');
cek($hitung("$hari 20:00")['status']==='akan', 'akan');
cek($hitung($pagi)['status']==='absen', 'absen');
cek($hitung($pagi, $masuk)['status']==='lupa', 'lupa');
cek($hitung($pagi, $masuk)['boleh_keluar'], 'batas keluar');
cek(!$hitung('2024-03-01 08:00:01', $masuk)['boleh_keluar'], 'lewat');
cek(!$hitung($pagi, $akhir)['boleh_keluar'], 'sudah keluar');
cek(!$hitung("$hari 22:17", $masuk)['boleh_masuk'], 'sudah masuk');
cek($hitung('2024-03-01 01:00',$masuk)['status']==='praktik','lintas');
cek($hitung($pagi, $akhir)['lama']===224,'durasi');
cek($hitung($pagi, $masuk)['lama']===null,'belum selesai');
foreach ([0,1,15,59] as $m) {
    $b=$hitung($pagi, ['masuk'=>sprintf('%s 22:%02d:59',$hari,$m)]);
    cek($b['telat']===$m, "terlambat $m");
}
foreach (['2024-03-01 02:00:00'=>0,'2024-03-01 03:00:00'=>0,'2024-03-01 01:59:59'=>1,'2024-03-01 00:30:00'=>90,"$hari 21:50:00"=>240] as $out=>$m) {
    cek($hitung($pagi, ['masuk'=>"$hari 21:40:00",'keluar'=>$out])['cepat']===$m, "pulang cepat $m");
}
cek($hitung($pagi, $masuk)['cepat']===0, 'belum keluar bukan pulang cepat');
$susun = fn($w, $a=[]) => array_key_first(kelompokAbsen([$hitung($w, $a)], new DateTimeImmutable($w)));
foreach ([["$hari 21:29",[],'Nanti'],["$hari 21:30",[],'Perlu diabsen'],["$hari 23:00",$masuk,'Sedang praktik'],['2024-03-01 02:00:01',$masuk,'Perlu diabsen'],[$pagi,[],'Sudah lewat'],
    ['2024-03-01 08:00:01',$masuk,'Sudah lewat'],[$pagi,$akhir,'Sudah lewat']] as [$w,$a,$nama]) cek($susun($w,$a)===$nama, "kelompok $w $nama");
cek(kelompokAbsen([], new DateTimeImmutable($pagi))===[], 'kelompok kosong');
$kosong=$hitung($pagi);
foreach ([[null,$pagi],[$pagi,$pagi],[$pagi,$malam],[null,null]] as [$in,$out]) {
    cek(validasiKoreksi($kosong,['masuk'=>$in,'keluar'=>$out],'cek')!==null,'koreksi ditolak');
}
cek(validasiKoreksi($kosong,$akhir,'cek')===null,'koreksi malam');
cek(validasiKoreksi($kosong,$akhir,'')!==null,'alasan');
$ringkas=totalDokter(ringkasDokter([$kosong,$hitung($pagi,$akhir),$hitung($pagi,['masuk'=>"$hari 22:00:59"]),$hitung($pagi,['masuk'=>"$hari 22:00:00",'keluar'=>'2024-03-01 01:15:00'])]));
foreach (['menit'=>419,'telat'=>1,'tepat'=>2,'cepat'=>1,'menit_cepat'=>45,'jadwal'=>4,'absen'=>1,'hadir'=>3] as $k=>$v) cek($ringkas[$k]===$v,$k);
cek(rentangBulan('2024-02')[1]->format('d')==='29','kabisat');
cek(rentangMinggu(tanggalDari('2023-01-01'))[0]->format('Y-m-d')==='2022-12-26','tahun');
$a=$j+['hari'=>7,'berlaku_dari'=>'2024-01-01','berlaku_sampai'=>null];
foreach ([[1,'01:59',true],[1,'02:00',false],[7,'23:00',true],[7,'21:00',true],[2,'01:00',false]] as [$h,$jam,$ya]) {
    $b=array_replace($a,['hari'=>$h,'jam_mulai'=>$jam,'jam_selesai'=>'03:00']);
    cek(bentrok($a,$b)===$ya && bentrok($b,$a)===$ya,'bentrok '.$jam);
}
// 2024-02-29 adalah Kamis.
foreach ([['07:59:59',4,'2024-02-29'],['08:00:00',4,'2024-03-01'],['16:00:00',4,'2024-03-01'],['16:00:00',5,'2024-02-29']] as [$jam,$h,$efektif]) {
    foreach (['08:00','08:00:00'] as $mulai) {
        cek(tanggalEfektif(['hari'=>$h,'jam_mulai'=>$mulai], new DateTimeImmutable("$hari $jam"))===$efektif, "efektif $h $jam");
    }
}
$asli = $hitung($pagi, ['masuk'=>"$hari 22:01:35"]);
$ubah = waktuKoreksi($asli, ['masuk'=>$hari.'T22:01','keluar'=>'2024-03-01T01:00'], new DateTimeImmutable($pagi));
cek($ubah['masuk'] === "$hari 22:01:35", 'detik tidak hilang');
cek($ubah['keluar'] === '2024-03-01 01:00:00', 'koreksi esok hari');
foreach (['2024-02-30T00:00','2024-03-02T01:00','2024-03-01T09:00'] as $jam) {
    $gagal = false;
    try { waktuKoreksi($asli, ['masuk'=>$jam,'keluar'=>''], new DateTimeImmutable($pagi)); }
    catch (DomainException $e) { $gagal = true; }
    cek($gagal, 'tanggal koreksi '.$jam);
}
