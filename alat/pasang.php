<?php
// Buat database, tabel, dan akun admin pertama. Jalankan di terminal:
//   php alat/pasang.php USERNAME "Nama Lengkap"
// Tidak menghapus data. Jika username sudah ada, akun itu tidak diubah.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../conf/conf.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

[, $username, $nama] = $argv + [1 => '', 2 => ''];
if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username) || trim($nama) === '' || mb_strlen($nama) > 100) {
    exit("Cara pakai: php alat/pasang.php USERNAME \"Nama Lengkap\"\n");
}

if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', DB_NAMA)) throw new RuntimeException('Nama database tidak valid.');
$db = mysqli_connect(DB_HOST, getenv('ABSENSI_DB_ADMIN') ?: DB_USER,
    getenv('ABSENSI_DB_ADMIN') ? (string)getenv('ABSENSI_DB_SECRET') : DB_PASSWORD);
$db->set_charset('utf8mb4');
try {
    $db->select_db(DB_NAMA);
} catch (mysqli_sql_exception $e) {
    if ($e->getCode() !== 1049) throw $e;
    $db->query('CREATE DATABASE `' . DB_NAMA . '` CHARACTER SET utf8mb4');
    $db->select_db(DB_NAMA);
}
$db->multi_query(file_get_contents(__DIR__ . '/skema.sql'));
while ($db->more_results()) $db->next_result();
echo "Tabel siap di database " . DB_NAMA . ".\n";

$password = bin2hex(random_bytes(12));
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $db->prepare("INSERT IGNORE INTO pengguna (username, nama, password_hash, peran) VALUES (?, ?, ?, 'admin')");
$stmt->bind_param('sss', $username, $nama, $hash);
$stmt->execute();
echo $stmt->affected_rows
    ? "Admin dibuat. Username: $username  Password: $password  (ganti di halaman Pengguna)\n"
    : "Username $username sudah ada, tidak diubah.\n";
