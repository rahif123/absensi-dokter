<?php
function tandaStatus(array $b) {
    $s = '<span class="st ' . $b['status'] . '">' . h($b['label']) . '</span>';
    if ($b['telat']) $s .= ' <span class="st telat">Terlambat ' . $b['telat'] . ' mnt</span>';
    return $s . tandaCepat($b);
}

function kepala($judul) {
    $p = penggunaAktif();
    $menu = ['index.php' => 'Absen Hari Ini', 'rekap.php' => 'Rekap'];
    if ($p && $p['peran'] === 'admin') $menu += ['jadwal.php' => 'Jadwal', 'dokter.php' => 'Dokter', 'pengguna.php' => 'Pengguna'];
    $ini = basename($_SERVER['SCRIPT_NAME']);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($judul) ?> - Absensi Dokter</title>
  <link rel="stylesheet" href="aset/gaya.css?v=8">
  <?php if ($ini === 'rekap.php'): ?><link rel="stylesheet" href="aset/rekap.css?v=5"><link rel="stylesheet" href="aset/cetak.css?v=2" media="print"><?php endif; ?>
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
  <form method="post" action="logout.php" class="akun"><?= inputCsrf() ?><a href="akun.php" data-dialog title="Ganti password" aria-label="Ganti password <?= h($p['nama']) ?>"><?= h($p['nama']) ?></a><button class="polos">Logout</button></form>
  <?php endif; ?>
</header>
<main>
<div class="judul"><h1><?= h($judul) ?></h1></div>
<?php
    if (isset($_SESSION['pesan'])) {
        [$jenis, $teks] = $_SESSION['pesan'];
        unset($_SESSION['pesan']);
        if ($jenis === 'ok') {
            echo '<div class="sukses" role="status"><span aria-hidden="true">✓</span><span>' . h($teks) . '</span><button type="button" aria-label="Tutup notifikasi" hidden>×</button></div>';
        } else {
            echo '<p class="pesan ' . h($jenis) . '" role="alert">' . h($teks) . '</p>';
        }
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

function statusAktif($aktif) {
    return $aktif ? '<span class="st hidup">Aktif</span>' : '<span class="st mati">Nonaktif</span>';
}

// type="time" mengikuti bahasa browser dan bisa menampilkan AM/PM, jadi jam diisi sebagai teks HH:MM.
function inputJam($nama, $nilai, $wajib = false) {
    return '<input class="jam24" name="' . h($nama) . '" value="' . h($nilai) . '" inputmode="numeric" maxlength="5" size="6" autocomplete="off" placeholder="00:00"'
        . ' pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Format 24 jam, contoh 08:00 atau 16:30"' . ($wajib ? ' required' : '') . '>';
}

// Tanpa JavaScript formulir tetap tersedia di dalam details.
function mulaiForm($halaman, $judul, $aksi, $kecil = false, $edit = false) {
    $buka = $edit || isian($_GET, 'tambah') === '1';
    ?>
    <details data-panel class="panel<?= $kecil ? ' kecil' : '' ?>"<?= $buka ? ' open' : '' ?>>
      <summary class="tombol"><?= $edit ? '' : '<span aria-hidden="true">＋</span> ' ?><?= h($judul) ?></summary>
      <form class="form-data" action="<?= h($halaman) ?>" method="post">
        <?= inputCsrf() ?>
        <?php if ($aksi !== ''): ?><input type="hidden" name="aksi" value="<?= h($aksi) ?>"><?php endif; ?>
        <div class="atas-form">
          <h2 id="judul-form"><?= h($judul) ?></h2>
          <button hidden type="button" data-tutup aria-label="Tutup formulir">×</button>
        </div>
        <div class="isi-form">
          <p class="pesan gagal penuh" role="alert" tabindex="-1" hidden></p>
    <?php
}

function akhirForm($teks = 'Simpan', $lagi = false) {
    ?>
        </div>
        <div class="bawah-form">
          <button hidden type="button" class="polos batal" data-tutup>Batal</button>
          <button type="submit"><?= h($teks) ?></button>
          <?php if ($lagi): ?><button class="polos lagi" type="submit" name="lagi" value="1">Simpan &amp; Tambah Lagi</button><?php endif; ?>
        </div>
      </form>
    </details>
    <?php
}

function kaki() {
    ?>
    </main>
    <dialog id="form-modal" aria-labelledby="judul-form"></dialog>
    <dialog id="konfirmasi" class="kecil" aria-labelledby="judul-konfirmasi" aria-describedby="pertanyaan">
      <form method="dialog">
        <div class="atas-form"><h2 id="judul-konfirmasi">Konfirmasi</h2></div>
        <p id="pertanyaan"></p>
        <div class="bawah-form">
          <button class="polos batal" value="batal" autofocus>Batal</button>
          <button value="ya">Lanjutkan</button>
        </div>
      </form>
    </dialog>
    <script src="aset/aplikasi.js?v=8"></script>
    </body>
    </html>
    <?php
}
