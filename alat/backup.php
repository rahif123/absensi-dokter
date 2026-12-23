<?php
// Backup database ke file .sql.gz. Dijalankan otomatis tiap jam oleh Task Scheduler (lihat pasang-backup.ps1),
// atau manual: php alat/backup.php
// Satu file per hari, diganti dengan yang terbaru. File lama hanya diganti jika backup baru sudah terbukti utuh.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../conf/conf.php';
date_default_timezone_set('Asia/Jakarta');

const SIMPAN_HARIAN  = 30; // hari
const SIMPAN_BULANAN = 12; // bulan, satu file pertama tiap bulan

function siapkanFolder($folder) {
    if (!is_dir($folder) && !@mkdir($folder, 0700, true)) throw new RuntimeException("Folder $folder tidak bisa dibuat atau tidak tersambung.");
}

function buatDump($tujuan) {
    $perintah = [FOLDER_MYSQL . '/mysqldump', '--host=' . DB_HOST, '--user=' . DB_USER, '--single-transaction',
                 '--default-character-set=utf8mb4', '--hex-blob', DB_NAMA];
    $env = getenv();
    if (DB_PASSWORD !== '') $env['MYSQL_PWD'] = DB_PASSWORD; // tidak lewat argumen, supaya tidak terlihat di daftar proses
    $galat = tmpfile();
    $p = @proc_open($perintah, [1 => ['pipe', 'w'], 2 => $galat], $pipa, null, $env);
    if (!$p) throw new RuntimeException('mysqldump tidak bisa dijalankan. Periksa FOLDER_MYSQL di conf.php.');
    $gz = gzopen($tujuan, 'wb6');
    while (!feof($pipa[1])) {
        $data = fread($pipa[1], 65536);
        if ($data !== '' && $data !== false && gzwrite($gz, $data) !== strlen($data)) throw new RuntimeException('Gagal menulis file backup. Disk mungkin penuh.');
    }
    fclose($pipa[1]);
    $tutup = gzclose($gz);
    $kode  = proc_close($p);
    rewind($galat);
    if ($kode !== 0) throw new RuntimeException('mysqldump gagal: ' . trim(stream_get_contents($galat)));
    if (!$tutup) throw new RuntimeException('Gagal menutup file backup. Disk mungkin penuh.');
}

// Baca ulang seluruh file: harus memuat semua tabel dan penanda akhir dari mysqldump.
function periksaDump($file) {
    $tabel = 0;
    $akhir = '';
    $gz = gzopen($file, 'rb');
    while (($baris = gzgets($gz)) !== false) {
        if (strncmp($baris, 'CREATE TABLE ', 13) === 0) $tabel++;
        if (trim($baris) !== '') $akhir = $baris;
    }
    gzclose($gz);
    preg_match_all('/^CREATE TABLE /m', file_get_contents(__DIR__ . '/skema.sql'), $m);
    if ($tabel < count($m[0]) || strncmp($akhir, '-- Dump completed', 17) !== 0) throw new RuntimeException('File backup tidak lengkap.');
}

// Hapus backup lama. Hanya menyentuh file yang namanya persis pola buatan skrip ini.
function rapikan($folder) {
    $bulan = [];
    foreach (glob("$folder/absensi-dokter-*.sql.gz") as $file) { // glob mengurutkan nama, jadi tanggal terlama dulu
        if (!preg_match('/^absensi-dokter-((\d{4}-\d\d)-\d\d)\.sql\.gz$/', basename($file), $m)) continue;
        $pertama = !isset($bulan[$m[2]]);
        $bulan[$m[2]] = true;
        $batas = $pertama ? strtotime('-' . SIMPAN_BULANAN . ' months') : strtotime('-' . SIMPAN_HARIAN . ' days');
        if ($m[1] < date('Y-m-d', $batas)) unlink($file);
    }
}

$sementara = null;
try {
    siapkanFolder(FOLDER_BACKUP);
    $kunci = fopen(FOLDER_BACKUP . '/.kunci', 'c');
    if (!flock($kunci, LOCK_EX | LOCK_NB)) exit("Backup lain sedang berjalan.\n");

    $nama      = 'absensi-dokter-' . date('Y-m-d') . '.sql.gz';
    $sementara = FOLDER_BACKUP . "/$nama.tmp";
    buatDump($sementara);
    periksaDump($sementara);
    if (!rename($sementara, FOLDER_BACKUP . "/$nama")) throw new RuntimeException('File backup tidak bisa disimpan.');
    $sementara = null;
    rapikan(FOLDER_BACKUP);
    echo 'Backup berhasil: ' . FOLDER_BACKUP . "/$nama\n";

    if (FOLDER_BACKUP_KEDUA !== '') {
        siapkanFolder(FOLDER_BACKUP_KEDUA);
        $sementara = FOLDER_BACKUP_KEDUA . "/$nama.tmp";
        if (!@copy(FOLDER_BACKUP . "/$nama", $sementara) || md5_file($sementara) !== md5_file(FOLDER_BACKUP . "/$nama")
            || !rename($sementara, FOLDER_BACKUP_KEDUA . "/$nama")) throw new RuntimeException('Salinan kedua gagal dibuat di ' . FOLDER_BACKUP_KEDUA . '.');
        $sementara = null;
        rapikan(FOLDER_BACKUP_KEDUA);
        echo 'Salinan kedua: ' . FOLDER_BACKUP_KEDUA . "/$nama\n";
    }
} catch (Throwable $e) {
    if ($sementara !== null && is_file($sementara)) @unlink($sementara);
    @file_put_contents(FOLDER_BACKUP . '/gagal.log', date('Y-m-d H:i:s ') . $e->getMessage() . "\n", FILE_APPEND);
    fwrite(STDERR, 'BACKUP GAGAL: ' . $e->getMessage() . "\n");
    exit(1);
}
