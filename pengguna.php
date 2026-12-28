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
        if (!jalankan('UPDATE pengguna SET password_hash=? WHERE id=?', [$hash, $id])) {
            pindah('pengguna.php', 'Pengguna tidak ditemukan.', 'gagal');
        }
        if ($id === (int)$saya['id']) {
            session_regenerate_id(true);
            $_SESSION['sidik'] = hash('sha256', $hash);
            unset($_SESSION['csrf']);
        }
        pindah('pengguna.php', 'Password diganti.');
    }
    if (in_array($aksi, ['aktif', 'nonaktif'], true)) {
        if ($id === (int)$saya['id']) pindah('pengguna.php', 'Akun sendiri tidak bisa dinonaktifkan.', 'gagal');
        jalankan('UPDATE pengguna SET aktif=? WHERE id=?', [$aksi === 'aktif' ? 1 : 0, $id]);
        pindah('pengguna.php', $aksi === 'aktif' ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }
    tolak(400, 'Permintaan tidak dikenal.');
}

$pengguna = jalankan('SELECT * FROM pengguna ORDER BY aktif DESC, nama');
$target = isian($_GET, 'sandi') !== '' ? satuBaris('SELECT id,nama,username FROM pengguna WHERE id=?', [isian($_GET, 'sandi')]) : null;
kepala('Pengguna');
if ($target):
    mulaiForm('pengguna.php', 'Ganti Password', 'password', true, true);
?>
    <input type="hidden" name="id" value="<?= $target['id'] ?>">
    <p class="penuh"><b><?= h($target['nama']) ?></b> (<?= h($target['username']) ?>)</p>
    <label class="penuh">Password baru<input type="password" name="password" minlength="<?= MIN_PASSWORD ?>" autocomplete="new-password" required></label>
    <p class="ket penuh">Minimal <?= MIN_PASSWORD ?> karakter dan maksimal 72 byte.</p>
<?php
    akhirForm('Ganti Password');
else:
    mulaiForm('pengguna.php', 'Tambah Pengguna', 'tambah');
?>
    <label class="penuh">Nama lengkap<input name="nama" maxlength="100" required></label>
    <label>Username<input name="username" minlength="3" maxlength="50" autocomplete="off" required></label>
    <label>Peran<select name="peran"><option value="petugas">Petugas</option><option value="admin">Admin</option></select></label>
    <label class="penuh">Password<input type="password" name="password" minlength="<?= MIN_PASSWORD ?>" autocomplete="new-password" required></label>
    <p class="ket penuh">Minimal <?= MIN_PASSWORD ?> karakter dan maksimal 72 byte.</p>
<?php akhirForm(); endif; ?>
<div class="gulir"><table class="kelola" data-cari="Cari nama, username, atau peran">
  <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($pengguna as $u): ?>
    <tr>
      <td><b><?= h($u['nama']) ?></b></td><td><?= h($u['username']) ?></td><td><?= h(ucfirst($u['peran'])) ?></td><td><?= statusAktif($u['aktif']) ?></td>
      <td><div class="aksi"><a class="tombol polos" href="?sandi=<?= $u['id'] ?>" data-dialog>Ganti Password</a>
      <?php if ($u['id'] != $saya['id']): ?><form method="post"><?= inputCsrf() ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
        <button name="aksi" value="<?= $u['aktif'] ? 'nonaktif' : 'aktif' ?>" class="polos" data-tanya="<?= h(($u['aktif'] ? 'Nonaktifkan' : 'Aktifkan') . ' akun ' . $u['nama'] . '?') ?>"><?= $u['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form><?php endif; ?></div></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php kaki();
