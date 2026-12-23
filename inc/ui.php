<?php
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
      <a href="<?= h($url) ?>"<?= $url === $ini ? ' class="aktif" aria-current="page"' : '' ?>><?= h($label) ?></a>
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
        $n = jumlahPerluKoreksi(new DateTimeImmutable());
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
