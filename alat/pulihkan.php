<?php
// Pulihkan file backup ke database BARU. Database yang sudah berisi tabel tidak pernah ditimpa.
//   php alat/pulihkan.php FILE_BACKUP NAMA_DATABASE_BARU
// Setelah isinya diperiksa, ganti DB_NAMA di conf/conf.php ke database baru itu.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../conf/conf.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

[, $file, $nama] = $argv + [1 => '', 2 => ''];
if (!is_file($file) || !preg_match('/^[A-Za-z0-9_]{1,60}$/', $nama)) {
    fwrite(STDERR, "Cara pakai: php alat/pulihkan.php FILE_BACKUP NAMA_DATABASE_BARU\n");
    exit(1);
}
$db = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD);
$db->query("CREATE DATABASE IF NOT EXISTS `$nama` CHARACTER SET utf8mb4");
$db->select_db($nama);
if ($db->query('SHOW TABLES')->num_rows) {
    fwrite(STDERR, "Database $nama sudah berisi tabel. Pakai nama lain.\n");
    exit(1);
}

$env = getenv();
if (DB_PASSWORD !== '') $env['MYSQL_PWD'] = DB_PASSWORD;
$p  = proc_open([FOLDER_MYSQL . '/mysql', '--host=' . DB_HOST, '--user=' . DB_USER, '--default-character-set=utf8mb4', $nama], [0 => ['pipe', 'r']], $pipa, null, $env);
$gz = gzopen($file, 'rb');
while (!gzeof($gz)) fwrite($pipa[0], gzread($gz, 65536));
gzclose($gz);
fclose($pipa[0]);
if (proc_close($p) !== 0) {
    fwrite(STDERR, "Pemulihan gagal. Database $nama belum lengkap, jangan dipakai.\n");
    exit(1);
}
echo "Dipulihkan ke database $nama:\n";
foreach ($db->query('SHOW TABLES')->fetch_all() as [$t]) echo "  $t: " . $db->query("SELECT COUNT(*) FROM `$t`")->fetch_row()[0] . " baris\n";
echo "Untuk memakainya, ganti DB_NAMA di conf/conf.php menjadi '$nama'.\n";
