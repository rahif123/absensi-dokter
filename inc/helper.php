<?php
function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Ambil isian form/URL sebagai teks. Isian berbentuk array dianggap kosong.
function isian(array $sumber, $nama) {
    $v = $sumber[$nama] ?? '';
    return is_string($v) ? trim($v) : '';
}

function tolak($kode, $pesan) {
    http_response_code($kode);
    exit('<!DOCTYPE html><meta charset="UTF-8"><title>Absensi Dokter</title><p>' . h($pesan) . '</p><p><a href="index.php">Kembali</a></p>');
}

// Simpan pesan untuk halaman berikutnya, lalu pindah ke halaman itu.
function pindah($url, $pesan, $jenis = 'ok') {
    $_SESSION['pesan'] = [$jenis, $pesan];
    header('Location: ' . $url);
    exit;
}
