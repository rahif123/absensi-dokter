<?php
require_once __DIR__ . '/inti.php';
if (penggunaAktif()) { header('Location: index.php'); exit; }

$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $username = mb_substr(isian($_POST, 'username'), 0, 50);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (str_contains($password, "\0") || strlen($password) > 72) $password = '';
    $ip       = $_SERVER['REMOTE_ADDR'];
    $gagal    = satuBaris('SELECT COUNT(*) AS ip, COALESCE(SUM(username=?), 0) AS akun FROM login_gagal
                           WHERE ip=? AND waktu > NOW() - INTERVAL 15 MINUTE', [$username, $ip]);
    $akun = satuBaris('SELECT COUNT(*) AS n FROM login_gagal WHERE username=? AND waktu > NOW() - INTERVAL 15 MINUTE', [$username]);
    if ($akun['n'] >= 15 || $gagal['akun'] >= 5 || $gagal['ip'] >= 30) {
        pindah('login.php', 'Terlalu banyak percobaan gagal. Coba lagi 15 menit lagi.', 'gagal');
    }
    $row = satuBaris('SELECT * FROM pengguna WHERE username=? AND aktif=1', [$username]);
    if (!$row) password_hash($password, PASSWORD_DEFAULT); // samakan waktu respons agar username tidak bisa ditebak
    if ($row && password_verify($password, $row['password_hash'])) {
        if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
            $baru = password_hash($password, PASSWORD_DEFAULT);
            if (jalankan('UPDATE pengguna SET password_hash=? WHERE id=? AND password_hash=? AND aktif=1',
                    [$baru, $row['id'], $row['password_hash']]) !== 1) {
                pindah('login.php', 'Data akun berubah. Silakan masuk ulang.', 'gagal');
            }
            $row['password_hash'] = $baru;
        }
        jalankan('DELETE FROM login_gagal WHERE (username=? AND ip=?) OR waktu < NOW() - INTERVAL 1 DAY', [$username, $ip]);
        session_regenerate_id(true);
        $_SESSION = ['id_pengguna' => $row['id'], 'sidik' => hash('sha256', $row['password_hash']), 'terakhir_aktif' => time()];
        header('Location: index.php');
        exit;
    }
    jalankan('INSERT INTO login_gagal (username, ip) VALUES (?, ?)', [$username, $ip]);
    $_SESSION['pesan'] = ['gagal', 'Username atau password salah.'];
}
ob_start();
kepala('Login');
echo str_replace('<main>', '<main class="masuk">', ob_get_clean());
?>
<form method="post" class="kotak">
  <?= inputCsrf() ?>
  <label>Username <input name="username" value="<?= h($username) ?>" autocomplete="username" required autofocus></label>
  <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
  <button>Login</button>
</form>
<?php kaki();
