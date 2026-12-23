<?php
if (PHP_SAPI !== 'cli') exit;
$hari = '2024-02-29';
$j = ['id'=>1, 'id_dokter'=>1, 'poli'=>'A', 'nama'=>'Tes', 'jam_mulai'=>'22:00', 'jam_selesai'=>'02:00'];
$hitung = fn($w, $a=[], $izin=null) => hitungBaris($j, $hari, $a, new DateTimeImmutable($w), $izin);
$masuk = ['masuk'=>"$hari 22:16:00"];
$akhir = $masuk + ['keluar'=>'2024-03-01 02:00:00'];
$cuti = ['jenis'=>'Cuti','id_dokter'=>1,'keterangan'=>''];
$libur = ['jenis'=>'Libur','id_dokter'=>null,'keterangan'=>''];
$malam = "$hari 22:00";
$pagi = '2024-03-01 08:00:00';
cek(!$hitung("$hari 21:29")['boleh_masuk'], 'terlalu awal');
cek($hitung("$hari 21:30")['boleh_masuk'], 'batas buka');
cek($hitung($malam)['status']==='belum', 'awal');
cek($hitung("$hari 20:00")['status']==='akan', 'akan');
cek($hitung($pagi)['status']==='absen', 'absen');
cek($hitung($malam, [], $libur)['boleh_masuk'], 'libur');
cek(!$hitung($malam, [], $cuti)['boleh_masuk'], 'cuti');
cek($hitung($pagi, $akhir, $libur)['status']==='selesai', 'hadir libur');
cek($hitung($pagi, $masuk)['status']==='lupa', 'lupa');
cek($hitung($pagi, $masuk)['boleh_keluar'], 'batas keluar');
cek(!$hitung('2024-03-01 08:00:01', $masuk)['boleh_keluar'], 'lewat');
cek(!$hitung($pagi, $akhir)['boleh_keluar'], 'sudah keluar');
cek(!$hitung("$hari 22:17", $masuk)['boleh_masuk'], 'sudah masuk');
cek($hitung('2024-03-01 01:00',$masuk)['status']==='praktik','lintas');
cek($hitung($pagi, $akhir)['lama']===224,'durasi');
cek($hitung($pagi, $masuk)['lama']===null,'belum selesai');
foreach ([0,14,15,16,59] as $m) {
    $b=$hitung($pagi, ['masuk'=>sprintf('%s 22:%02d:59',$hari,$m)]);
    cek($b['telat']===($m>15 ? $m : 0), "toleransi $m");
}
$kosong=$hitung($pagi);
foreach ([[null,$pagi],[$pagi,$pagi],[$pagi,$malam],[null,null]] as [$in,$out]) {
    cek(validasiKoreksi($kosong,['masuk'=>$in,'keluar'=>$out],'cek')!==null,'koreksi ditolak');
}
cek(validasiKoreksi($kosong,$akhir,'cek')===null,'koreksi malam');
cek(validasiKoreksi($kosong,$akhir,'')!==null,'alasan');
$ringkas=totalDokter(ringkasDokter([$kosong,$hitung($pagi,$akhir),$hitung($pagi,[],$cuti)]));
foreach (['menit'=>224,'telat'=>1,'izin'=>1,'jadwal'=>3,'absen'=>1,'hadir'=>1] as $k=>$v) cek($ringkas[$k]===$v,$k);
cek(rentangBulan('2024-02')[1]->format('d')==='29','kabisat');
cek(rentangMinggu(tanggalDari('2023-01-01'))[0]->format('Y-m-d')==='2022-12-26','tahun');
$a=$j+['hari'=>7,'berlaku_dari'=>'2024-01-01','berlaku_sampai'=>null];
foreach ([[1,'01:59',true],[1,'02:00',false],[7,'23:00',true],[7,'21:00',true],[2,'01:00',false]] as [$h,$jam,$ya]) {
    $b=array_replace($a,['hari'=>$h,'jam_mulai'=>$jam,'jam_selesai'=>'03:00']);
    cek(bentrok($a,$b)===$ya && bentrok($b,$a)===$ya,'bentrok '.$jam);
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
