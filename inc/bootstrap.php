<?php
date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!defined('BATAS_DIAM')) define('BATAS_DIAM', 43200);
const MIN_PASSWORD      = 8;
const BATAS_KELUAR_JAM  = 6;     // absen keluar ditutup sekian jam setelah jam selesai; sesudahnya lewat koreksi admin
const NAMA_HARI         = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const NAMA_BULAN        = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
                           'Agustus', 'September', 'Oktober', 'November', 'Desember'];

if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string)BATAS_DIAM);
    // Folder sendiri: aplikasi PHP lain di server bisa menghapus sesi di folder bersama lebih cepat.
    $folderSesi = sys_get_temp_dir() . '/absensi-dokter-sesi';
    if (is_dir($folderSesi) || @mkdir($folderSesi, 0700) || is_dir($folderSesi)) session_save_path($folderSesi);
    session_name('absensidokter');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true,
    ]);
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: same-origin');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
}

if (PHP_SAPI !== 'cli') set_exception_handler(function (Throwable $e) {
    error_log('[absensi-dokter] ' . $e->getMessage() . ' di ' . $e->getFile() . ':' . $e->getLine());
    tolak(500, 'Terjadi kesalahan pada sistem. Hubungi admin.');
});
