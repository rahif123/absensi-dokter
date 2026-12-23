<?php
if (PHP_SAPI !== 'cli') exit;

function tabelWajib() {
    preg_match_all('/^CREATE TABLE IF NOT EXISTS ([a-z_]+)/m', file_get_contents(__DIR__ . '/skema.sql'), $m);
    if (!$m[1]) throw new RuntimeException('Skema tidak tersedia.');
    return $m[1];
}

function programDb($nama) {
    $path = FOLDER_MYSQL . '/' . $nama . (PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
    if (!is_file($path)) throw new RuntimeException("Tidak ditemukan: $path. Periksa FOLDER_MYSQL.");
    return $path;
}

function lingkunganDb($password) {
    $env = getenv();
    unset($env['ABSENSI_DB_SECRET'], $env['ABSENSI_DB_ADMIN'], $env['MYSQL_PWD']);
    if ($password !== '') $env['MYSQL_PWD'] = $password;
    return $env;
}

// inflate memvalidasi CRC dan akhir gzip. Impor memakai salinan byte yang sudah diverifikasi.
function periksaDump($file) {
    $in = @fopen($file, 'rb');
    $sql = tmpfile();
    if (!$in || !$sql) throw new RuntimeException('Tidak bisa membaca backup atau membuat file sementara.');
    $ctx = inflate_init(ZLIB_ENCODING_GZIP);
    $bytes = 0;
    while (!feof($in)) {
        $data = fread($in, 8192);
        if ($data === false) throw new RuntimeException('Pembacaan backup gagal.');
        if ($data === '') break;
        $bytes += strlen($data);
        $out = @inflate_add($ctx, $data);
        if ($out === false || fwrite($sql, $out) !== strlen($out)) throw new RuntimeException('Gzip rusak atau disk penuh.');
        if (inflate_get_status($ctx) === ZLIB_STREAM_END) break;
    }
    if (inflate_get_status($ctx) !== ZLIB_STREAM_END || inflate_get_read_len($ctx) !== $bytes
        || fread($in, 1) !== '' || !rewind($sql)) throw new RuntimeException('Backup terpotong atau berisi data tambahan.');
    fclose($in);
    $akhir = '';
    $tabel = [];
    while (($baris = fgets($sql)) !== false) {
        if (preg_match('/^CREATE TABLE `([a-z_]+)` /', $baris, $m)) $tabel[] = $m[1];
        if (preg_match('/^\s*(USE\s|(?:DROP|CREATE)\s+DATABASE\s)/i', $baris)) {
            throw new RuntimeException('Backup tidak boleh mengubah database tujuan.');
        }
        if (trim($baris) !== '') $akhir = trim($baris);
    }
    if (!feof($sql) || array_diff(tabelWajib(), $tabel) || !str_starts_with($akhir, '-- Dump completed') || !rewind($sql)) {
        throw new RuntimeException('Tabel atau penanda akhir backup tidak lengkap.');
    }
    return $sql;
}
