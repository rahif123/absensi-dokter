<?php
// Hanya server pengujian lokal. Membuat dua database dan satu akun acak, lalu membersihkannya.
if (PHP_SAPI !== 'cli') exit;
if (!getenv('ABSENSI_TEST_USER')) exit(2);
const ABSENSI_UJI = true;
const DB_HOST = '127.0.0.1';
const BUKA_ABSEN = 30;
define('DB_USER', getenv('ABSENSI_TEST_USER'));
define('DB_PASSWORD', (string)getenv('ABSENSI_TEST_PASSWORD'));
define('DB_NAMA', 'absensi_test_'.bin2hex(random_bytes(6)));
require __DIR__.'/../inti.php';
function ujiSync($hasil, $nama) {
    if (!$hasil) throw new RuntimeException("Gagal: $nama");
    echo "OK $nama\n";
}
$server = new mysqli(DB_HOST, DB_USER, DB_PASSWORD);
$lokal = DB_NAMA;
$src = 'uji'.bin2hex(random_bytes(6));
$akun = 'baca'.bin2hex(random_bytes(6));
$pw = bin2hex(random_bytes(16));
$c = ['host'=>DB_HOST, 'port'=>3306, 'database'=>$src,'user'=>$akun,'password'=>$pw];
$buat = [];
$user = false;
try {
    foreach ([$lokal,$src] as $nama) {
        $server->query("CREATE DATABASE `$nama` CHARACTER SET utf8mb4");
        $buat[] = $nama;
    }
    $server->select_db($lokal);
    foreach (['skema.sql','migrasi/003_simrs.sql','migrasi/003_simrs.sql'] as $file) {
        $server->multi_query(file_get_contents(__DIR__.'/../alat/'.$file));
        while ($server->more_results()) $server->next_result();
    }
    $server->select_db($src);
    $server->query('CREATE TABLE dokter(kd_dokter varchar(16), nm_dokter varchar(120))');
    $server->query('CREATE TABLE jadwal(kd_dokter varchar(16),kd_poli varchar(16),hari_kerja varchar(16),jam_mulai time,jam_selesai time)');
    $server->query('CREATE TABLE poliklinik(kd_poli varchar(16),nm_poli varchar(100))');
    $server->query("INSERT INTO dokter VALUES ('001','Ana'),('002','Bella'),('003','Tanpa Jadwal')");
    $server->query("INSERT INTO poliklinik VALUES ('P','Mata')");
    $hari = strtoupper(NAMA_HARI[(int)date('N')]);
    $server->query("INSERT INTO jadwal VALUES ('001','P','$hari','08:00','12:00'),('002','P','AKHAD','22:00','02:00')");
    $server->query("CREATE USER '$akun'@'localhost' IDENTIFIED BY '$pw'");
    $user = true;
    foreach (['dokter'=>'kd_dokter,nm_dokter','jadwal'=>'kd_dokter,kd_poli,hari_kerja,jam_mulai,jam_selesai','poliklinik'=>'kd_poli,nm_poli'] as $t=>$kolom) {
        $server->query("GRANT SELECT ($kolom) ON `$src`.`$t` TO '$akun'@'localhost'");
    }
    sinkronSimrs($c,true);
    ujiSync(!satuBaris('SELECT id FROM dokter'),'pratinjau');
    sinkronSimrs($c,false);
    ujiSync(count(jalankan('SELECT id FROM dokter'))===2,'dokter tanpa jadwal tidak diimpor');
    $j = satuBaris("SELECT j.* FROM jadwal j JOIN dokter d ON j.id_dokter=d.id WHERE d.kode_simrs='001'");
    ujiSync($j && $j['kode_poli_simrs']==='P' && satuBaris("SELECT hari FROM jadwal WHERE jam_mulai='22:00'")['hari']==7,'impor & AKHAD');
    sinkronSimrs($c,false);
    ujiSync(count(jalankan('SELECT id FROM jadwal'))===2,'tanpa duplikasi');
    // Jadwal dianggap sudah berlaku sejak kemarin agar hasil tidak bergantung pada jam tes dijalankan.
    jalankan('UPDATE jadwal SET berlaku_dari=? WHERE id=?',[date('Y-m-d',strtotime('yesterday')),$j['id']]);
    jalankan('INSERT INTO absensi(id_jadwal,tanggal,masuk) VALUES (?,?,?)',[$j['id'],date('Y-m-d'),date('Y-m-d').' 08:00:00']);
    $server->query("UPDATE jadwal SET jam_mulai='09:00' WHERE kd_dokter='001'");
    $server->query("UPDATE dokter SET nm_dokter='Anita' WHERE kd_dokter='001'");
    sinkronSimrs($c,false);
    ujiSync(satuBaris('SELECT berlaku_sampai FROM jadwal WHERE id=?',[$j['id']])['berlaku_sampai']===date('Y-m-d')
        && satuBaris("SELECT berlaku_dari FROM jadwal WHERE jam_mulai='09:00'")['berlaku_dari']===date('Y-m-d',strtotime('tomorrow')), 'riwayat absensi');
    $server->query("DELETE FROM jadwal WHERE kd_dokter='002'");
    sinkronSimrs($c,false);
    ujiSync(satuBaris("SELECT aktif FROM dokter WHERE kode_simrs='002'")['aktif']==0,'nonaktif');
    // Dimajukan ke jam yang sudah lewat: praktik hari ini tetap memakai jadwal lama.
    $server->query("INSERT INTO dokter VALUES ('004','Dina')");
    $server->query("INSERT INTO jadwal VALUES ('004','P','$hari','23:59','00:30')");
    sinkronSimrs($c,false);
    $server->query("UPDATE jadwal SET jam_mulai='00:00',jam_selesai='23:00' WHERE kd_dokter='004'");
    sinkronSimrs($c,false);
    $slot = jalankan("SELECT j.berlaku_dari,j.berlaku_sampai FROM jadwal j JOIN dokter d ON j.id_dokter=d.id WHERE d.kode_simrs='004' ORDER BY j.id");
    ujiSync(count($slot)===2 && $slot[0]['berlaku_sampai']===date('Y-m-d') && $slot[1]['berlaku_dari']===date('Y-m-d',strtotime('tomorrow')),'jadwal dimajukan');
    $server->query("UPDATE dokter SET nm_dokter='Batal' WHERE kd_dokter='001'");
    $server->query("INSERT INTO jadwal VALUES ('001','P','$hari','10:00','13:00')");
    $gagal=false;
    try { sinkronSimrs($c,false); } catch (DomainException $e) { $gagal=true; }
    ujiSync($gagal && satuBaris("SELECT nama FROM dokter WHERE kode_simrs='001'")['nama']==='Anita','rollback benturan');
    $server->query('DELETE FROM jadwal');
    $gagal=false;
    try { sinkronSimrs($c,false); } catch (DomainException $e) { $gagal=true; }
    ujiSync($gagal && satuBaris('SELECT id FROM jadwal WHERE berlaku_sampai IS NULL'),'sumber kosong');
    $gagal=false;
    try { sinkronSimrs(['port'=>1]+$c,false); } catch (mysqli_sql_exception $e) { $gagal=true; }
    ujiSync($gagal && satuBaris('SELECT id FROM jadwal WHERE berlaku_sampai IS NULL'),'koneksi putus');
} finally {
    if ($user) $server->query("DROP USER '$akun'@'localhost'");
    foreach ($buat as $nama) $server->query("DROP DATABASE `$nama`");
}
