<?php
require_once __DIR__ . '/inti.php';
$saya = wajibLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $isi = fn($k) => is_string($_POST[$k] ?? null) ? $_POST[$k] : ''; // password tidak dipangkas spasinya
    if (!password_verify($isi('lama'), $saya['password_hash'])) pindah('akun.php', 'Password sekarang salah.', 'gagal');
    if (str_contains($isi('baru'), "\0") || strlen($isi('baru')) < MIN_PASSWORD || strlen($isi('baru')) > 72) pindah('akun.php', 'Password baru harus ' . MIN_PASSWORD . ' sampai 72 byte.', 'gagal');
    if ($isi('baru') !== $isi('ulang')) pindah('akun.php', 'Password baru dan ulangannya tidak sama.', 'gagal');
    if ($isi('baru') === $isi('lama')) pindah('akun.php', 'Password baru harus berbeda dari yang sekarang.', 'gagal');
    $hash = password_hash($isi('baru'), PASSWORD_DEFAULT);
    if (jalankan('UPDATE pengguna SET password_hash=? WHERE id=? AND password_hash=?', [$hash, $saya['id'], $saya['password_hash']]) !== 1) {
        pindah('login.php', 'Data akun berubah. Silakan masuk ulang.', 'gagal');
    }
    unset($_SESSION['csrf']);
    session_regenerate_id(true);
    $_SESSION['sidik'] = hash('sha256', $hash); // sesi ini tetap masuk, sesi di perangkat lain keluar
    pindah('index.php', 'Password diganti. Perangkat lain yang memakai akun ini harus login lagi.');
}
kepala('Ganti Password');
mulaiForm('akun.php', 'Ganti Password', '', true, true); ?>
  <input type="hidden" name="username" value="<?= h($saya['username']) ?>" autocomplete="username">
  <label class="penuh">Password sekarang <input type="password" name="lama" autocomplete="current-password" required></label>
  <label class="penuh">Password baru (minimal <?= MIN_PASSWORD ?> karakter) <input type="password" name="baru" minlength="<?= MIN_PASSWORD ?>" autocomplete="new-password" required></label>
  <label class="penuh">Ulangi password baru <input type="password" name="ulang" minlength="<?= MIN_PASSWORD ?>" autocomplete="new-password" required></label>
<?php akhirForm('Ganti Password'); kaki();
