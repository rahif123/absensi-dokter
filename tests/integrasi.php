<?php
// Akun uji harus hanya diberi akses ke database uji. Data uji sengaja dipertahankan.
if (PHP_SAPI !== 'cli') exit;
define('DB_NAMA', (string)getenv('ABSENSI_TEST_DB'));
if (!preg_match('/^absensi_test_[a-z0-9_]+$/D', DB_NAMA)) exit(2);
define('DB_USER', (string)getenv('ABSENSI_TEST_USER'));
define('DB_PASSWORD', (string)getenv('ABSENSI_TEST_PASSWORD'));
const DB_HOST = '127.0.0.1';
if (($argv[1] ?? '') === 'pekerja') {
    define('ABSENSI_UJI', true);
    define('BUKA_ABSEN', 30);
    define('TOLERANSI_TERLAMBAT', 15);
    require __DIR__ . '/../inti.php';
    [, , $id, $petugas, $aksi, $tgl, $waktu] = $argv;
    $t = new DateTimeImmutable($tgl);
    $jam = new DateTimeImmutable($waktu);
    foreach (barisAbsensi($t, $t, $jam) as $b) {
        if ($b['id_dokter'] != $id) continue;
        echo "siap\n";
        fflush(STDOUT);
        if (trim(fgets(STDIN)) !== 'mulai') exit(2);
        try {
            exit(catatAbsen($b, $aksi, $petugas, $jam) ? 0 : 3);
        } catch (DomainException $e) {
            exit(3);
        }
    }
    exit(2);
}
require __DIR__ . '/run.php';

function ujiParalel($id, $petugas, $aksi, $tgl, $waktu) {
    $proses = $pipa = $hasil = [];
    for ($i = 0; $i < 2; ++$i) {
        $proses[$i] = proc_open([PHP_BINARY, __FILE__, 'pekerja', $id, $petugas, $aksi, $tgl, $waktu->format('c')],
            [0=>['pipe','r'],1=>['pipe','w']], $io);
        if (!$proses[$i] || trim(fgets($io[1])) !== 'siap') throw new RuntimeException('Pekerja gagal');
        $pipa[] = $io;
    }
    foreach ($pipa as [$in,$out]) {
        fwrite($in, "mulai\n");
        fclose($in);
        fclose($out);
    }
    foreach ($proses as $p) $hasil[] = proc_close($p);
    sort($hasil);
    cek($hasil === [0,3], "Hanya satu proses $aksi berhasil");
}
function ditolak(callable $fn) {
    try { $fn(); } catch (DomainException $e) { return true; }
    return false;
}
$nama='uji'.bin2hex(random_bytes(6));
jalankan("INSERT INTO pengguna(username,nama,password_hash,peran) VALUES (?,?,?,'admin')", [$nama,$nama,password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT)]);
$admin=['id'=>db()->insert_id];
jalankan('INSERT INTO dokter(nama) VALUES (?)',[$nama]);
$id=db()->insert_id;
$t=new DateTimeImmutable('tomorrow');
$hari=$t->format('N');
$tgl=$t->format('Y-m-d');
$sekarang=$t->modify('-10 minutes');
simpanJadwal($id,null,[$hari],'A','00:10','02:00');
cek(ditolak(fn()=>simpanJadwal($id,null,[$hari%7+1,$hari],'B','01:00','03:00')), 'rollback benturan');
cek(count(jalankan('SELECT id FROM jadwal WHERE id_dokter=?',[$id]))===1,'semua hari dibatalkan');
$ambil=fn()=>array_values(array_filter(barisAbsensi($t,$t,$sekarang),fn($r)=>$r['id_dokter']==$id))[0];
$b=$ambil();
ujiParalel($id, $admin['id'], 'masuk', $tgl, $sekarang);
cek(ditolak(fn()=>catatAbsen($b,'masuk',$admin['id'],$sekarang)),'masuk ganda');
simpanJadwal($id,$b['id_jadwal'],[$hari],'B','00:15','02:00');
$aktif=$ambil();
cek($aktif['poli']==='A','riwayat dini');
ujiParalel($id, $admin['id'], 'keluar', $tgl, $t);
cek(ditolak(fn()=>catatAbsen($aktif,'keluar',$admin['id'],$t)),'keluar ganda');
$selesai=$ambil();
$ubah=['masuk'=>$selesai['masuk'],'keluar'=>null];
$koreksi=fn($versi)=>simpanKoreksi($selesai,$ubah,['catatan'=>'Tes'],$admin,$t,$versi);
cek(ditolak(fn()=>$koreksi(versiPraktik($aktif))),'koreksi kedaluwarsa');
$koreksi(versiPraktik($selesai));
cek($ambil()['keluar']===null,'koreksi');
cek(count(daftarBelumKeluar($t->modify('+10 hours')))>0,'pengingat');
cek(satuBaris('SELECT id FROM koreksi WHERE id_jadwal=?',[$b['id_jadwal']])!==null,'riwayat');

// Jadwal sejak 00:00 selalu sudah mulai saat tes dijalankan.
jalankan('INSERT INTO dokter(nama) VALUES (?)',[$nama.'b']);
$id2=db()->insert_id;
$kini=new DateTimeImmutable('today');
$besok=$kini->modify('+1 day')->format('Y-m-d');
$pesan=simpanJadwal($id2,null,[$kini->format('N')],'A','00:00','23:59');
$j2=satuBaris('SELECT * FROM jadwal WHERE id_dokter=?',[$id2]);
cek($j2['berlaku_dari']===$besok && $pesan===tanggalIndo(new DateTimeImmutable($besok)),'jadwal baru yang sudah mulai berlaku besok');
jalankan('UPDATE jadwal SET berlaku_dari=? WHERE id=?',[$kini->modify('-7 days')->format('Y-m-d'),$j2['id']]);
simpanJadwal($id2,$j2['id'],[],'','','');
cek(satuBaris('SELECT berlaku_sampai FROM jadwal WHERE id=?',[$j2['id']])['berlaku_sampai']===$kini->format('Y-m-d'),'praktik hari ini tetap di rekap');

$kolom = fn($rows) => totalDokter(ringkasDokter($rows, false));
$harian = $kolom(barisAbsensi($t,$t,$sekarang));
$ekspor = transaksi(fn() => $kolom(iterasiAbsensi($t,$t,$sekarang)));
cek($harian === $ekspor, 'agregat ekspor');
cek(jumlahPerluKoreksi($t->modify('+10 hours')) >= 1, 'jumlah pengingat');
echo "Integrasi MariaDB lulus, total $n pemeriksaan.\n";
