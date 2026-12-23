<?php
require_once __DIR__ . '/inti.php';
$saya = wajibAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajibCsrf();
    $id       = (int)isian($_POST, 'id');
    $aksi     = isian($_POST, 'aksi');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (in_array($aksi, ['tambah', 'password'], true) && (str_contains($password, "\0") || strlen($password) < MIN_PASSWORD || strlen($password) > 72)) {
        pindah('pengguna.php', 'Password harus ' . MIN_PASSWORD . ' sampai 72 byte.', 'gagal');
    }
    if ($aksi === 'tambah') {
        $username = isian($_POST, 'username');
        $nama     = isian($_POST, 'nama');
        $peran    = isian($_POST, 'peran');
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) pindah('pengguna.php', 'Username 3 sampai 50 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.', 'gagal');
        if ($nama === '' || mb_strlen($nama) > 100 || !in_array($peran, ['admin', 'petugas'], true)) pindah('pengguna.php', 'Nama dan peran wajib diisi.', 'gagal');
        if (jalankan('INSERT IGNORE INTO pengguna (username, nama, password_hash, peran) VALUES (?, ?, ?, ?)',
                     [$username, $nama, password_hash($password, PASSWORD_DEFAULT), $peran]) !== 1) pindah('pengguna.php', "Username $username sudah dipakai.", 'gagal');
        pindah('pengguna.php', "Akun $username dibuat.");
    }
    if ($aksi === 'password') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        jalankan('UPDATE pengguna SET password_hash=? WHERE id=?', [$hash, $id]);
        if ($id === (int)$saya['id']) {
            session_regenerate_id(true);
            $_SESSION['sidik'] = hash('sha256', $hash);
            unset($_SESSION['csrf']);
        }
        pindah('pengguna.php', 'Password diganti.');
    }
    if ($aksi === 'status') {
        if ($id === (int)$saya['id']) pindah('pengguna.php', 'Akun sendiri tidak bisa dinonaktifkan.', 'gagal');
        jalankan('UPDATE pengguna SET aktif=1-aktif WHERE id=?', [$id]);
        pindah('pengguna.php', 'Status akun diubah.');
    }
    tolak(400, 'Permintaan tidak dikenal.');
}

$pengguna = jalankan('SELECT * FROM pengguna ORDER BY aktif DESC, nama');
kepala('Pengguna');
?>
<form method="post" class="kotak">
  <?= inputCsrf() ?>
  <h2>Tambah akun</h2>
  <div class="isian">
    <label>Nama <input name="nama" maxlength="100" required></label>
    <label>Username <input name="username" maxlength="50" autocomplete="off" required></label>
    <label>Password <input type="password" name="password" minlength="<?= MIN_PASSWORD ?>" autocomplete="new-password" required></label>
    <label>Peran <select name="peran"><option value="petugas">Petugas</option><option value="admin">Admin</option></select></label>
    <button name="aksi" value="tambah">Tambah akun</button>
  </div>
</form>
<div class="gulir"><table>
  <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th>Ganti password</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($pengguna as $u): ?>
    <tr>
      <td><b><?= h($u['nama']) ?></b></td><td><?= h($u['username']) ?></td><td><?= ucfirst($u['peran']) ?></td><td><?= $u['aktif'] ? 'Aktif' : 'Nonaktif' ?></td>
      <td><form method="post" class="aksi"><?= inputCsrf() ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
        <input type="password" name="password" minlength="<?= MIN_PASSWORD ?>" autocomplete="new-password" aria-label="Password baru <?= h($u['nama']) ?>" style="margin:0" required><button name="aksi" value="password" class="polos">Ganti</button></form></td>
      <td><?php if ($u['id'] != $saya['id']): ?><form method="post"><?= inputCsrf() ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
        <button name="aksi" value="status" class="polos"><?= $u['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php kaki();
