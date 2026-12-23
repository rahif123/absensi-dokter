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
    // Form modal tetap terbuka saat validasi gagal. Password tidak disalin ke sesi.
    $modal = ($_SERVER['HTTP_X_FORM_MODAL'] ?? '') === '1';
    if (!$modal || $jenis !== 'gagal') $_SESSION['pesan'] = [$jenis, $pesan];
    if ($modal) {
        header('Content-Type: application/json; charset=utf-8');
        if ($jenis === 'gagal') http_response_code(422);
        echo json_encode(['pesan' => $pesan, 'tujuan' => $url], JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    header('Location: ' . $url);
    exit;
}
