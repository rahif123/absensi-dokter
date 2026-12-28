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
// Jalankan satu halaman web sebagai pengguna tertentu, tanpa conf.php.
if (($argv[1] ?? '') === 'halaman') {
    [, , $halaman, $idPengguna, $metode] = $argv;
    define('ABSENSI_UJI', true);
    define('BUKA_ABSEN', 30);
    define('NAMA_RS', 'Uji');
    require __DIR__ . '/../inti.php';
    $p = satuBaris('SELECT * FROM pengguna WHERE id=?', [$idPengguna]);
    $_SESSION = ['id_pengguna'=>$p['id'], 'sidik'=>hash('sha256', $p['password_hash']), 'terakhir_aktif'=>time()];
    $_SERVER['REQUEST_METHOD'] = $metode;
    $_SERVER['SCRIPT_NAME'] = $halaman;
    if ($metode === 'POST') {
        parse_str($argv[5] ?? '', $_POST);
        $_POST['csrf'] = tokenCsrf();
    }
    register_shutdown_function(function () { echo "\nKODE:" . (http_response_code() ?: 200); });
    require __DIR__ . '/../' . $halaman;
    exit;
}
require __DIR__ . '/run.php';

function kodeHalaman($halaman, $id, $metode = 'GET', array $isi = []) {
    $p = proc_open([PHP_BINARY, __FILE__, 'halaman', $halaman, $id, $metode, http_build_query($isi)], [1=>['pipe','w']], $pipa);
    $keluaran = stream_get_contents($pipa[1]);
    fclose($pipa[1]);
    proc_close($p);
    return preg_match('/KODE:(\d+)$/', $keluaran, $m) ? (int)$m[1] : 0;
}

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

// Dimajukan ke jam yang sudah lewat: praktik hari ini tetap memakai jadwal lama.
jalankan('INSERT INTO dokter(nama) VALUES (?)',[$nama.'c']);
$id3=db()->insert_id;
jalankan('INSERT INTO jadwal(id_dokter,poli,hari,jam_mulai,jam_selesai,berlaku_dari) VALUES (?,?,?,?,?,?)',
    [$id3,'A',$kini->format('N'),'23:59','00:30',$kini->modify('-7 days')->format('Y-m-d')]);
simpanJadwal($id3,db()->insert_id,[$kini->format('N')],'A','00:00','23:00');
$slot=jalankan('SELECT berlaku_dari,berlaku_sampai FROM jadwal WHERE id_dokter=? ORDER BY id',[$id3]);
cek($slot[0]['berlaku_sampai']===$kini->format('Y-m-d') && $slot[1]['berlaku_dari']===$besok,'jadwal dimajukan');

// Setiap halaman di root harus menolak petugas, kecuali yang disebut di sini.
jalankan("INSERT INTO pengguna(username,nama,password_hash,peran) VALUES (?,?,'x','petugas')",[$nama.'p',$nama]);
$petugas=db()->insert_id;
$bebas=['inti.php','xlsx.php','login.php','logout.php','akun.php','index.php','export.php','rekap.php','rekap-harian.php','rekap-mingguan.php','rekap-bulanan.php'];
foreach (array_diff(array_map('basename',glob(__DIR__.'/../*.php')),$bebas) as $hal) {
    foreach (['GET','POST'] as $metode) cek(kodeHalaman($hal,$petugas,$metode)===403,"petugas ditolak $metode $hal");
    cek(!in_array(kodeHalaman($hal,$admin['id']),[0,403,500],true),"admin diterima $hal");
}
$akun=['aksi'=>'tambah','username'=>$nama.'q','nama'=>'Q','peran'=>'admin','password'=>'rahasia-uji'];
$ada=fn()=>satuBaris('SELECT id,aktif FROM pengguna WHERE username=?',[$nama.'q']);
kodeHalaman('pengguna.php',$petugas,'POST',$akun);
cek(!$ada(),'petugas tidak bisa membuat akun');
kodeHalaman('pengguna.php',$admin['id'],'POST',$akun);
cek((bool)$ada(),'admin membuat akun');
foreach (['nonaktif'=>0,'aktif'=>1] as $aksi=>$nilai) {
    for ($i=0; $i<2; $i++) kodeHalaman('pengguna.php',$admin['id'],'POST',['aksi'=>$aksi,'id'=>$ada()['id']]);
    cek((int)$ada()['aktif']===$nilai,"$aksi dua kali tidak berbalik");
}

$kolom = fn($rows) => totalDokter(ringkasDokter($rows, false));
$harian = $kolom(barisAbsensi($t,$t,$sekarang));
$ekspor = transaksi(fn() => $kolom(iterasiAbsensi($t,$t,$sekarang)));
cek($harian === $ekspor, 'agregat ekspor');
cek(jumlahPerluKoreksi($t->modify('+10 hours')) >= 1, 'jumlah pengingat');
echo "Integrasi MariaDB lulus, total $n pemeriksaan.\n";
