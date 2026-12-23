<?php
// Bagian bersama semua halaman: database, sesi, login, perhitungan absensi, dan kerangka tampilan.
require_once __DIR__ . '/conf/conf.php';

date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

const BATAS_DIAM        = 43200; // detik tanpa aktivitas sebelum logout otomatis (12 jam, satu sif)
const MIN_PASSWORD      = 8;
const BATAS_KELUAR_JAM  = 6;     // absen keluar ditutup sekian jam setelah jam selesai; sesudahnya lewat koreksi admin
const JENIS_IZIN        = ['Cuti', 'Sakit', 'Izin', 'Dinas luar'];
const NAMA_HARI         = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const NAMA_BULAN        = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
                           'Agustus', 'September', 'Oktober', 'November', 'Desember'];

if (PHP_SAPI !== 'cli') {
    ini_set('session.gc_maxlifetime', (string)BATAS_DIAM);
    session_name('absensidokter');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'use_strict_mode' => true,
    ]);
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
}

set_exception_handler(function (Throwable $e) {
    error_log('[absensi-dokter] ' . $e->getMessage() . ' di ' . $e->getFile() . ':' . $e->getLine());
    tolak(500, 'Terjadi kesalahan pada sistem. Hubungi admin.');
});

function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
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

// ---------- DATABASE ----------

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

// ---------- LOGIN ----------

function tokenCsrf() {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function inputCsrf() {
    return '<input type="hidden" name="csrf" value="' . tokenCsrf() . '">';
}

function wajibCsrf() {
    if (!hash_equals(tokenCsrf(), isian($_POST, 'csrf'))) {
        tolak(403, 'Sesi sudah berakhir. Muat ulang halaman lalu coba lagi.');
    }
}

// Pengguna yang sedang login, atau null. Selalu dibaca ulang dari database, sehingga
// akun yang dinonaktifkan atau diganti passwordnya langsung keluar.
function penggunaAktif() {
    static $sudah = false, $pengguna = null;
    if ($sudah) return $pengguna;
    $sudah = true;
    if (empty($_SESSION['id_pengguna'])) return null;
    $row = satuBaris('SELECT * FROM pengguna WHERE id=? AND aktif=1', [$_SESSION['id_pengguna']]);
    if (!$row || time() - $_SESSION['terakhir_aktif'] > BATAS_DIAM
        || !hash_equals(hash('sha256', $row['password_hash']), $_SESSION['sidik'])) {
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

// ---------- TANGGAL ----------

// Tanggal dari URL (YYYY-MM-DD). Isian yang tidak valid diganti hari ini.
function tanggalDari($teks) {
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

// ---------- ABSENSI ----------

// Satu baris per jadwal per tanggal dalam rentang, termasuk yang tidak diabsen, urut tanggal lalu jam.
function barisAbsensi(DateTimeImmutable $dari, DateTimeImmutable $sampai, DateTimeImmutable $sekarang) {
    $rentang = [$dari->format('Y-m-d'), $sampai->format('Y-m-d')];
    $jadwal = jalankan('SELECT j.*, d.nama FROM jadwal j JOIN dokter d ON d.id=j.id_dokter
                        WHERE (j.berlaku_sampai IS NULL OR j.berlaku_sampai >= ?) AND j.berlaku_dari <= ?
                        ORDER BY j.jam_mulai, d.nama', $rentang);
    $absen = [];
    foreach (jalankan('SELECT a.*, pm.nama AS nama_masuk, pk.nama AS nama_keluar, pr.nama AS nama_koreksi
                       FROM absensi a LEFT JOIN pengguna pm ON pm.id=a.petugas_masuk
                       LEFT JOIN pengguna pk ON pk.id=a.petugas_keluar
                       LEFT JOIN pengguna pr ON pr.id=a.petugas_koreksi
                       WHERE a.tanggal BETWEEN ? AND ?', $rentang) as $a) {
        $absen[$a['id_jadwal'] . '|' . $a['tanggal']] = $a;
    }
    // Izin dokter diurutkan lebih dulu, sehingga didahulukan daripada libur umum.
    $izin = jalankan('SELECT * FROM izin WHERE sampai >= ? AND dari <= ? ORDER BY id_dokter IS NULL, id', $rentang);

    $baris = [];
    for ($t = $dari; $t <= $sampai; $t = $t->modify('+1 day')) {
        $tgl = $t->format('Y-m-d');
        foreach ($jadwal as $j) {
            if ((int)$j['hari'] !== (int)$t->format('N') || $j['berlaku_dari'] > $tgl
                || ($j['berlaku_sampai'] !== null && $j['berlaku_sampai'] < $tgl)) continue;
            $cocok = null;
            foreach ($izin as $i) {
                if ($i['dari'] <= $tgl && $i['sampai'] >= $tgl && ($i['id_dokter'] === null || $i['id_dokter'] == $j['id_dokter'])) {
                    $cocok = $i;
                    break;
                }
            }
            $baris[] = hitungBaris($j, $tgl, $absen[$j['id'] . '|' . $tgl] ?? [], $sekarang, $cocok);
        }
    }
    return $baris;
}

// Dokter yang tetap diabsen masuk saat izin atau libur dihitung hadir seperti biasa.
function hitungBaris(array $j, $tgl, array $a, DateTimeImmutable $sekarang, ?array $izin = null) {
    $mulai   = new DateTimeImmutable("$tgl {$j['jam_mulai']}");
    $selesai = new DateTimeImmutable("$tgl {$j['jam_selesai']}");
    if ($selesai <= $mulai) $selesai = $selesai->modify('+1 day'); // lewat tengah malam
    $masuk  = $a['masuk'] ?? null;
    $keluar = $a['keluar'] ?? null;

    if ($masuk && $keluar)         $status = 'selesai';
    elseif ($masuk)                $status = $sekarang <= $selesai ? 'praktik' : 'lupa';
    elseif ($izin)                 $status = 'izin';
    elseif ($sekarang < $mulai)    $status = 'akan';
    elseif ($sekarang <= $selesai) $status = 'belum';
    else                           $status = 'absen';

    // Selisih dihitung per menit penuh, sesuai jam yang tampil di layar.
    $menit = fn($x) => intdiv((new DateTimeImmutable($x))->getTimestamp(), 60);
    $telat = $masuk ? $menit($masuk) - intdiv($mulai->getTimestamp(), 60) : 0;

    $buka  = $mulai->modify('-' . BUKA_ABSEN . ' minutes');
    $batas = $selesai->modify('+' . BATAS_KELUAR_JAM . ' hours');

    return [
        'buka' => $buka, 'batas_keluar' => $batas,
        'boleh_masuk'  => !$masuk && $sekarang >= $buka && $sekarang <= $selesai,
        'boleh_keluar' => $masuk && !$keluar && $sekarang <= $batas,
        'id_jadwal' => (int)$j['id'], 'id_dokter' => (int)$j['id_dokter'], 'tanggal' => $tgl,
        'nama' => $j['nama'], 'poli' => $j['poli'], 'mulai' => $mulai, 'selesai' => $selesai,
        'masuk' => $masuk, 'keluar' => $keluar, 'status' => $status,
        'label' => $status === 'izin' ? $izin['jenis'] : LABEL_STATUS[$status],
        'ket_izin' => $status === 'izin' ? $izin['keterangan'] : '',
        'telat' => $telat > TOLERANSI_TERLAMBAT ? $telat : 0,
        'lama' => $masuk && $keluar ? $menit($keluar) - $menit($masuk) : null,
        'nama_masuk' => $a['nama_masuk'] ?? null, 'nama_keluar' => $a['nama_keluar'] ?? null,
        'nama_koreksi' => $a['nama_koreksi'] ?? null, 'catatan' => $a['catatan'] ?? null,
    ];
}

// Jumlahkan baris absensi per dokter, urut nama. Dipakai rekap mingguan, bulanan, dan export.
function ringkasDokter(array $baris) {
    $dokter = [];
    foreach ($baris as $b) {
        $d = &$dokter[$b['id_dokter']];
        $d ??= ['nama' => $b['nama'], 'hari' => [], 'jadwal' => 0, 'hadir' => 0, 'telat' => 0, 'menit_telat' => 0, 'izin' => 0,
                'per_izin' => array_fill_keys([...JENIS_IZIN, 'Libur'], 0), 'absen' => 0, 'lupa' => 0, 'menit' => 0];
        $d['hari'][$b['tanggal']][] = $b;
        $d['jadwal']++;
        $d['hadir']       += $b['masuk'] ? 1 : 0;
        $d['telat']       += $b['telat'] ? 1 : 0;
        $d['menit_telat'] += $b['telat'];
        $d['absen']       += $b['status'] === 'absen' ? 1 : 0;
        $d['lupa']        += $b['status'] === 'lupa' ? 1 : 0;
        $d['menit']       += $b['lama'] ?? 0;
        if ($b['status'] === 'izin') {
            $d['izin']++;
            $d['per_izin'][$b['label']] = ($d['per_izin'][$b['label']] ?? 0) + 1;
        }
        unset($d);
    }
    usort($dokter, fn($a, $b) => strcasecmp($a['nama'], $b['nama']));
    return $dokter;
}

function totalDokter(array $dokter) {
    $total = ['nama' => 'Total', 'per_izin' => []];
    foreach (['jadwal', 'hadir', 'telat', 'menit_telat', 'izin', 'absen', 'lupa', 'menit'] as $k) $total[$k] = array_sum(array_column($dokter, $k));
    foreach ([...JENIS_IZIN, 'Libur'] as $x) $total['per_izin'][$x] = array_sum(array_column(array_column($dokter, 'per_izin'), $x));
    return $total;
}

// Praktik yang bisa diabsen sekarang: semua jadwal hari ini, ditambah praktik kemarin yang
// belum selesai (lewat tengah malam) atau baru selesai tetapi belum diabsen keluar, dan praktik
// besok yang absennya sudah dibuka (mulai sesaat setelah tengah malam).
function daftarAbsen(DateTimeImmutable $sekarang) {
    $hariIni = $sekarang->setTime(0, 0);
    return array_values(array_filter(
        barisAbsensi($hariIni->modify('-1 day'), $hariIni->modify('+1 day'), $sekarang),
        fn($b) => $b['tanggal'] === $hariIni->format('Y-m-d')
            || $b['boleh_masuk'] || $b['boleh_keluar']
    ));
}

// Semua praktik yang sudah selesai tetapi belum diabsen keluar, terlama dulu.
function daftarBelumKeluar(DateTimeImmutable $sekarang) {
    $hasil = [];
    foreach (jalankan('SELECT DISTINCT tanggal FROM absensi WHERE masuk IS NOT NULL AND keluar IS NULL ORDER BY tanggal') as $r) {
        $t = new DateTimeImmutable($r['tanggal']);
        foreach (barisAbsensi($t, $t, $sekarang) as $b) if ($b['status'] === 'lupa') $hasil[] = $b;
    }
    return $hasil;
}

function absenMasuk($idJadwal, $tanggal, $idPetugas, DateTimeImmutable $sekarang) {
    $waktu = $sekarang->format('Y-m-d H:i:s');
    // Kunci unik mencegah dua petugas mencatat absen yang sama. UPDATE dipakai jika admin pernah mengosongkannya.
    return jalankan('INSERT IGNORE INTO absensi (id_jadwal, tanggal, masuk, petugas_masuk) VALUES (?, ?, ?, ?)',
                    [$idJadwal, $tanggal, $waktu, $idPetugas]) === 1
        || jalankan('UPDATE absensi SET masuk=?, petugas_masuk=? WHERE id_jadwal=? AND tanggal=? AND masuk IS NULL',
                    [$waktu, $idPetugas, $idJadwal, $tanggal]) === 1;
}

function absenKeluar($idJadwal, $tanggal, $idPetugas, DateTimeImmutable $sekarang) {
    return jalankan('UPDATE absensi SET keluar=?, petugas_keluar=? WHERE id_jadwal=? AND tanggal=? AND masuk IS NOT NULL AND keluar IS NULL',
                    [$sekarang->format('Y-m-d H:i:s'), $idPetugas, $idJadwal, $tanggal]) === 1;
}

// ---------- JADWAL ----------

// Tutup jadwal, dan buat versi barunya jika $baru diisi (poli, hari, jam_mulai, jam_selesai).
// Jika hari ini sudah ada absennya, perubahan mulai berlaku besok.
function ubahJadwal($id, ?array $baru) {
    $db = db();
    $db->begin_transaction();
    try {
        $j = satuBaris('SELECT * FROM jadwal WHERE id=? AND berlaku_sampai IS NULL FOR UPDATE', [$id]);
        if (!$j) { $db->rollback(); return null; }
        $hariIni = new DateTimeImmutable('today');
        $diabsen = satuBaris('SELECT id FROM absensi WHERE id_jadwal=? AND tanggal=?', [$id, $hariIni->format('Y-m-d')]);
        $mulai   = $diabsen ? $hariIni->modify('+1 day') : $hariIni;
        $tgl     = $mulai->format('Y-m-d');

        if ($j['berlaku_dari'] >= $tgl) { // belum pernah dipakai, cukup ditimpa atau dihapus
            if ($baru) jalankan('UPDATE jadwal SET poli=?, hari=?, jam_mulai=?, jam_selesai=? WHERE id=?', [...array_values($baru), $id]);
            else       jalankan('DELETE FROM jadwal WHERE id=?', [$id]);
        } else {
            jalankan('UPDATE jadwal SET berlaku_sampai=? WHERE id=?', [$mulai->modify('-1 day')->format('Y-m-d'), $id]);
            if ($baru) jalankan('INSERT INTO jadwal (id_dokter, poli, hari, jam_mulai, jam_selesai, berlaku_dari) VALUES (?, ?, ?, ?, ?, ?)',
                                [$j['id_dokter'], ...array_values($baru), $tgl]);
        }
        $db->commit();
        return $diabsen ? 'besok' : 'hari ini';
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

// ---------- BACKUP ----------

// Pesan peringatan jika backup terakhir di folder itu tidak ada atau lebih dari 2 hari, atau null jika aman.
function peringatanBackup($folder, $sebutan) {
    $waktu = array_map('filemtime', glob("$folder/absensi-dokter-????-??-??.sql.gz") ?: []);
    if (!$waktu) return "$sebutan belum ada. Data absensi bisa hilang jika komputer rusak.";
    $terakhir = (new DateTimeImmutable())->setTimestamp(max($waktu));
    return time() - max($waktu) > 2 * 86400 ? "$sebutan terakhir dibuat " . tanggalIndo($terakhir) . '. Periksa file gagal.log di ' . FOLDER_BACKUP . '.' : null;
}

// ---------- TAMPILAN ----------

const LABEL_STATUS = [
    'akan' => 'Akan praktik', 'belum' => 'Belum absen', 'praktik' => 'Sedang praktik',
    'selesai' => 'Selesai', 'lupa' => 'Belum absen keluar', 'absen' => 'Tidak hadir',
];

function tandaStatus(array $b) {
    $s = '<span class="st ' . $b['status'] . '">' . h($b['label']) . '</span>';
    if ($b['telat']) $s .= ' <span class="st telat">Terlambat ' . $b['telat'] . ' mnt</span>';
    if ($b['ket_izin'] !== '') $s .= '<small>' . h($b['ket_izin']) . '</small>';
    return $s;
}

function kepala($judul) {
    $p = penggunaAktif();
    $menu = ['index.php' => 'Absen Hari Ini', 'rekap-harian.php' => 'Rekap Harian', 'rekap-mingguan.php' => 'Rekap Mingguan', 'rekap-bulanan.php' => 'Rekap Bulanan'];
    if ($p && $p['peran'] === 'admin') $menu += ['izin.php' => 'Izin & Libur', 'jadwal.php' => 'Jadwal', 'dokter.php' => 'Dokter', 'pengguna.php' => 'Pengguna'];
    $ini = basename($_SERVER['SCRIPT_NAME']);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($judul) ?> - Absensi Dokter</title>
  <link rel="stylesheet" href="aset/gaya.css">
</head>
<body>
<header>
  <div><div class="brand"><?= h(NAMA_RS) ?></div><div class="sub">Absensi Praktik Dokter</div></div>
  <?php if ($p): ?>
  <nav>
    <?php foreach ($menu as $url => $label): ?>
      <a href="<?= $url ?>"<?= $url === $ini ? ' class="aktif" aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="post" action="logout.php" class="akun"><?= inputCsrf() ?><a href="akun.php" title="Ganti password"><?= h($p['nama']) ?></a><button class="polos">Logout</button></form>
  <?php endif; ?>
</header>
<main>
<h1><?= h($judul) ?></h1>
<?php
    if (isset($_SESSION['pesan'])) {
        [$jenis, $teks] = $_SESSION['pesan'];
        unset($_SESSION['pesan']);
        echo '<p class="pesan ' . h($jenis) . '" role="status">' . h($teks) . '</p>';
    }
    if ($p && $p['peran'] === 'admin' && $ini !== 'belum-keluar.php') {
        $n = count(array_filter(daftarBelumKeluar(new DateTimeImmutable()), fn($b) => !$b['boleh_keluar']));
        if ($n) echo '<p class="pesan ingat tanpa-cetak">' . $n . ' praktik belum diabsen keluar dan perlu dikoreksi. <a href="belum-keluar.php">Lihat daftarnya</a></p>';
    }
    if ($p && $p['peran'] === 'admin' && defined('FOLDER_BACKUP')) {
        $periksa = [peringatanBackup(FOLDER_BACKUP, 'Backup')];
        if (FOLDER_BACKUP_KEDUA !== '') $periksa[] = peringatanBackup(FOLDER_BACKUP_KEDUA, 'Salinan backup kedua');
        foreach (array_filter($periksa) as $x) echo '<p class="pesan gagal tanpa-cetak">' . h($x) . '</p>';
    }
}

function kaki() {
    echo "</main>\n<script src=\"aset/aplikasi.js\"></script>\n</body>\n</html>\n";
}
