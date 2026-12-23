<?php
// Pengguna yang sedang login, atau null. Selalu dibaca ulang dari database, sehingga
// akun yang dinonaktifkan atau diganti passwordnya langsung keluar.
function penggunaAktif() {
    static $sudah = false, $pengguna = null;
    if ($sudah) return $pengguna;
    $sudah = true;
    if (empty($_SESSION['id_pengguna'])) return null;
    $row = satuBaris('SELECT * FROM pengguna WHERE id=? AND aktif=1', [$_SESSION['id_pengguna']]);
    if (!$row || time() - ($_SESSION['terakhir_aktif'] ?? 0) > BATAS_DIAM
        || !hash_equals(hash('sha256', $row['password_hash']), $_SESSION['sidik'] ?? '')) {
        $_SESSION = [];
        return null;
    }
    $_SESSION['terakhir_aktif'] = time();
    return $pengguna = $row;
}

function wajibLogin() {
    $p = penggunaAktif();
    if ($p) return $p;
    header('Location: login.php');
    exit;
}

function wajibAdmin() {
    $p = wajibLogin();
    if ($p['peran'] !== 'admin') tolak(403, 'Halaman ini hanya untuk admin.');
    return $p;
}
