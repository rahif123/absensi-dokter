<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../conf/conf.php';
require __DIR__ . '/arsip.php';
date_default_timezone_set('Asia/Jakarta');
if (!defined('SIMPAN_JAM')) define('SIMPAN_JAM', 48);
if (!defined('SIMPAN_HARI')) define('SIMPAN_HARI', 30);
if (!defined('SIMPAN_BULAN')) define('SIMPAN_BULAN', 12);

function siapkanFolder($folder) {
    if (!is_dir($folder) && !@mkdir($folder, 0700, true)) throw new RuntimeException("Folder $folder tidak bisa dibuat atau tidak tersambung.");
}

function buatDump($tujuan) {
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', DB_NAMA)) throw new RuntimeException('DB_NAMA tidak valid.');
    $cmd = [programDb('mysqldump'), '--no-defaults', '--host='.DB_HOST, '--user='.DB_USER,
        '--single-transaction', '--quick', '--skip-add-drop-table', '--skip-add-locks', '--skip-disable-keys',
        '--skip-triggers', '--default-character-set=utf8mb4', '--hex-blob', DB_NAMA];
    $galat = tmpfile();
    if (!$galat) throw new RuntimeException('Folder sementara tidak tersedia.');
    $p = proc_open($cmd, [1=>['pipe','w'], 2=>$galat], $pipa, null, lingkunganDb(DB_PASSWORD));
    if (!$p) throw new RuntimeException('mysqldump tidak bisa dijalankan.');
    $gz = null;
    try {
        $gz = gzopen($tujuan, 'wb6');
        if (!$gz) throw new RuntimeException('Gagal membuka file backup.');
        while (!feof($pipa[1])) {
            $data = fread($pipa[1], 65536);
            if ($data === false || ($data !== '' && gzwrite($gz, $data) !== strlen($data))) {
                throw new RuntimeException('Gagal membaca dump atau menulis backup. Periksa disk.');
            }
        }
    } finally {
        fclose($pipa[1]);
        $ok = $gz && gzclose($gz);
        $kode = proc_close($p);
    }
    rewind($galat);
    if ($kode !== 0) throw new RuntimeException('mysqldump gagal: ' . trim(stream_get_contents($galat)));
    if (!$ok) throw new RuntimeException('Gagal menutup gzip.');
}

function rapikan($folder) {
    if (SIMPAN_JAM < 1 || SIMPAN_HARI < 1 || SIMPAN_BULAN < 1) return;
    $hari = $bulan = [];
    $files = glob("$folder/absensi-dokter-*.sql.gz") ?: [];
    rsort($files, SORT_STRING);
    foreach ($files as $file) {
        if (!preg_match('/^absensi-dokter-((\d{4}-\d{2})-\d{2})_(\d{6})_[a-f0-9]{8}\.sql\.gz$/D', basename($file), $m)) continue;
        $t = DateTimeImmutable::createFromFormat('!Y-m-d_His', $m[1].'_'.$m[3]);
        if (!$t || is_link($file)) continue;
        $simpan = $t >= new DateTimeImmutable('-'.SIMPAN_JAM.' hours')
            || (!isset($hari[$m[1]]) && $m[1] >= date('Y-m-d', strtotime('-'.SIMPAN_HARI.' days')))
            || (!isset($bulan[$m[2]]) && $m[2] >= date('Y-m', strtotime('first day of -'.SIMPAN_BULAN.' months')));
        $hari[$m[1]] = $bulan[$m[2]] = true;
        if (!$simpan && !unlink($file)) throw new RuntimeException("Gagal merapikan $file");
    }
}

$sementara = null;
try {
    siapkanFolder(FOLDER_BACKUP);
    $kunci = fopen(FOLDER_BACKUP . '/.kunci', 'c');
    if (!$kunci || !flock($kunci, LOCK_EX | LOCK_NB)) throw new RuntimeException('Backup lain berjalan atau folder terkunci.');

    $nama      = 'absensi-dokter-' . date('Y-m-d_His') . '_' . bin2hex(random_bytes(4)) . '.sql.gz';
    $sementara = FOLDER_BACKUP . "/$nama.tmp";
    buatDump($sementara);
    fclose(periksaDump($sementara));
    if (file_exists(FOLDER_BACKUP . "/$nama") || !rename($sementara, FOLDER_BACKUP . "/$nama")) throw new RuntimeException('File backup tidak bisa disimpan.');
    $sementara = null;

    echo 'Backup berhasil: ' . FOLDER_BACKUP . "/$nama\n";

    if (FOLDER_BACKUP_KEDUA !== '') {
        siapkanFolder(FOLDER_BACKUP_KEDUA);
        $sementara = FOLDER_BACKUP_KEDUA . "/$nama.tmp";
        if (file_exists(FOLDER_BACKUP_KEDUA . "/$nama") || !@copy(FOLDER_BACKUP . "/$nama", $sementara) || hash_file('sha256', $sementara) !== hash_file('sha256', FOLDER_BACKUP . "/$nama")
            || !rename($sementara, FOLDER_BACKUP_KEDUA . "/$nama")) throw new RuntimeException('Salinan kedua gagal dibuat di ' . FOLDER_BACKUP_KEDUA . '.');
        $sementara = null;
        rapikan(FOLDER_BACKUP_KEDUA);
        echo 'Salinan kedua: ' . FOLDER_BACKUP_KEDUA . "/$nama\n";
    }
    rapikan(FOLDER_BACKUP);
} catch (Throwable $e) {
    if ($sementara !== null && is_file($sementara)) @unlink($sementara);
    @file_put_contents(FOLDER_BACKUP . '/gagal.log', date('Y-m-d H:i:s ') . $e->getMessage() . "\n", FILE_APPEND);
    fwrite(STDERR, 'BACKUP GAGAL: ' . $e->getMessage() . "\n");
    exit(1);
}
