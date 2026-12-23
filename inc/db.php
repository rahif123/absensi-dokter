<?php
function db() {
    static $db = null;
    if ($db === null) {
        $db = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAMA);
        $db->set_charset('utf8mb4');
    }
    return $db;
}

// Semua query lewat sini. Nilai selalu lewat $params, jangan disisipkan ke $sql.
// SELECT mengembalikan array baris; selain itu jumlah baris yang berubah.
function jalankan($sql, array $params = []) {
    $stmt = db()->prepare($sql);
    if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    $hasil = $stmt->get_result();
    return $hasil ? $hasil->fetch_all(MYSQLI_ASSOC) : $stmt->affected_rows;
}

function satuBaris($sql, array $params = []) {
    return jalankan($sql, $params)[0] ?? null;
}

// Urutan kunci selalu dokter, jadwal, lalu absensi.
function transaksi(callable $operasi) {
    $db = db();
    $db->begin_transaction();
    try {
        $hasil = $operasi();
        $db->commit();
        return $hasil;
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

function kunciDokter($id, bool $harusAktif = true) {
    $d = satuBaris('SELECT * FROM dokter WHERE id=? FOR UPDATE', [$id]);
    if (!$d || ($harusAktif && !$d['aktif'])) throw new DomainException('Dokter sudah tidak aktif atau tidak ditemukan.');
    return $d;
}
