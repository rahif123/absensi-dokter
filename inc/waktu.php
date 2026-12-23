<?php
// Tanggal dari URL (YYYY-MM-DD). Isian yang tidak valid diganti hari ini.
function tanggalDari($teks) {
    if (!preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $teks)) return new DateTimeImmutable('today');
    $t = DateTimeImmutable::createFromFormat('!Y-m-d', $teks);
    return $t && $t->format('Y-m-d') === $teks ? $t : new DateTimeImmutable('today');
}

// Senin sampai Minggu dari minggu yang memuat tanggal itu.
function rentangMinggu(DateTimeImmutable $t) {
    $senin = $t->modify('-' . ($t->format('N') - 1) . ' days');
    return [$senin, $senin->modify('+6 days')];
}

// Hari pertama dan terakhir dari bulan (YYYY-MM). Isian yang tidak valid diganti bulan ini.
function rentangBulan($teks) {
    $awal = tanggalDari($teks . '-01')->modify('first day of this month');
    return [$awal, $awal->modify('last day of this month')];
}

function tanggalIndo(DateTimeInterface $t) {
    return $t->format('j') . ' ' . NAMA_BULAN[(int)$t->format('n')] . ' ' . $t->format('Y');
}

function jam($waktu) {
    return $waktu ? (new DateTimeImmutable($waktu))->format('H:i') : '–';
}

function lamaPraktik($menit) {
    return $menit === null ? '–' : intdiv($menit, 60) . ' j ' . $menit % 60 . ' m';
}
