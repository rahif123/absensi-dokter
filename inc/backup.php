<?php
// Pesan peringatan jika backup terakhir di folder itu tidak ada atau lebih dari 2 hari, atau null jika aman.
function peringatanBackup($folder, $sebutan) {
    $waktu = array_map('filemtime', glob("$folder/absensi-dokter-????-??-??*.sql.gz") ?: []);
    if (!$waktu) return "$sebutan belum ada. Data absensi bisa hilang jika komputer rusak.";
    $terakhir = (new DateTimeImmutable())->setTimestamp(max($waktu));
    return time() - max($waktu) > 2 * 86400 ? "$sebutan terakhir dibuat " . tanggalIndo($terakhir) . '. Periksa file gagal.log di ' . FOLDER_BACKUP . '.' : null;
}
