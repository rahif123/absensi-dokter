<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../conf/conf.php';
require __DIR__ . '/arsip.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function pulihkan($file, $nama) {
    if (!is_file($file) || !preg_match('/^[A-Za-z0-9_]{1,60}$/D', $nama) || strcasecmp($nama, DB_NAMA) === 0) {
        throw new RuntimeException('Gunakan php alat/pulihkan.php FILE_BACKUP NAMA_DATABASE_BARU');
    }
    $mysql = programDb('mysql');
    $sql = periksaDump($file);
    $admin = getenv('ABSENSI_DB_ADMIN');
    if (!$admin) throw new RuntimeException('Tentukan ABSENSI_DB_ADMIN dan bila perlu ABSENSI_DB_SECRET untuk sesi CLI ini.');
    $db = mysqli_connect(DB_HOST, $admin, (string)getenv('ABSENSI_DB_SECRET'));
    $db->set_charset('utf8mb4');
    $db->query("CREATE DATABASE `$nama` CHARACTER SET utf8mb4");
    echo "Database baru $nama dibuat. Jangan dipakai sebelum verifikasi selesai.\n";
    $db->select_db($nama);
    // Akun sekali pakai hanya mendapat hak pada target baru. Escape wildcard GRANT.
    $user = 'pulih_' . bin2hex(random_bytes(8));
    $pw = bin2hex(random_bytes(24));
    $grant = str_replace('_', '\\_', $nama);
    $db->query("CREATE USER '$user'@'localhost' IDENTIFIED BY '$pw'");
    try {
        $db->query("GRANT SELECT, INSERT, CREATE, ALTER, DROP, INDEX, LOCK TABLES, REFERENCES ON `$grant`.* TO '$user'@'localhost'");
        $galat = tmpfile();
        if (!$galat) throw new RuntimeException('Folder sementara tidak tersedia.');
        $cmd = [$mysql, '--no-defaults', '--binary-mode', '--local-infile=0', '--host='.DB_HOST,
            '--user='.$user, '--default-character-set=utf8mb4', $nama];
        $p = proc_open($cmd, [0=>$sql, 2=>$galat], $pipes, null, lingkunganDb($pw));
        if (!$p) throw new RuntimeException('mysql tidak dapat dijalankan.');
        if (proc_close($p) !== 0) {
            rewind($galat);
            $error = stream_get_contents($galat);
            preg_match('/^ERROR [^\r\n]+/m', $error, $m);
            throw new RuntimeException('Impor gagal, target belum lengkap. ' . ($m[0] ?? 'Periksa klien mysql.'));
        }
    } finally {
        $db->query("DROP USER '$user'@'localhost'");
    }
    $aktual = array_column($db->query('SHOW TABLES')->fetch_all(), 0);
    if (array_diff(tabelWajib(), $aktual)) throw new RuntimeException('Tabel hasil restore tidak lengkap.');
    foreach (tabelWajib() as $t) {
        $n = $db->query("SELECT COUNT(*) FROM `$t`")->fetch_row()[0];
        echo "$t: $n baris\n";
    }
    echo "Pemulihan selesai. Periksa isi $nama dan hak aplikasi sebelum mengganti DB_NAMA.\n";
}

try {
    pulihkan($argv[1] ?? '', $argv[2] ?? '');
} catch (Throwable $e) {
    fwrite(STDERR, "PEMULIHAN GAGAL: " . $e->getMessage() . "\n");
    exit(1);
}
