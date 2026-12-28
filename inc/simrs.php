<?php
function konfigurasiSimrs(): array {
    static $config;
    if ($config === null) {
        $file = __DIR__.'/../conf/simrs.php';
        $config = is_file($file) ? require $file : [];
    }
    return $config;
}

function modeSimrs(): bool {
    return (konfigurasiSimrs()['aktif'] ?? false) === true;
}

function hariSimrs($hari): int {
    $nama = strtoupper(trim((string)$hari));
    $daftar = ['SENIN'=>1,'SELASA'=>2,'RABU'=>3,'KAMIS'=>4,'JUMAT'=>5,'SABTU'=>6,
               'AKHAD'=>7,'AHAD'=>7,'MINGGU'=>7];
    return $daftar[$nama] ?? throw new DomainException('Hari praktik SIMRS tidak dikenali.');
}

function teksSimrs($nilai, $maks = 100): string {
    $nilai = trim((string)$nilai);
    if ($nilai === '' || mb_strlen($nilai) > $maks) throw new DomainException('Kode atau nama SIMRS kosong atau terlalu panjang.');
    return $nilai;
}

function bacaSimrs(array $c): array {
    if (empty($c['database']) || empty($c['host']) || empty($c['user']) ||
        strcasecmp($c['user'], 'root') === 0 || !isset($c['password']) ||
        !filter_var($c['port'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>65535]])) {
        throw new DomainException('Periksa konfigurasi SIMRS dan gunakan akun khusus baca.');
    }
    $src = mysqli_init();
    $src->options(MYSQLI_OPT_CONNECT_TIMEOUT, 4);
    $src->options(MYSQLI_OPT_READ_TIMEOUT, 15);
    $src->real_connect($c['host'], $c['user'], $c['password'], $c['database'], (int)$c['port']);
    try {
        $src->set_charset('utf8mb4');
        $src->begin_transaction(MYSQLI_TRANS_START_READ_ONLY | MYSQLI_TRANS_START_WITH_CONSISTENT_SNAPSHOT);
        $dokter = [];
        $stmt = $src->prepare('SELECT j.kd_dokter, d.nm_dokter, j.kd_poli, p.nm_poli,
                   j.hari_kerja, j.jam_mulai, j.jam_selesai
            FROM jadwal j
            LEFT JOIN dokter d ON d.kd_dokter=j.kd_dokter
            LEFT JOIN poliklinik p ON p.kd_poli=j.kd_poli');
        $stmt->execute();
        $jumlah = 0;
        foreach ($stmt->get_result() as $r) {
            $kode = teksSimrs($r['kd_dokter'],64);
            $nama = teksSimrs($r['nm_dokter']);
            $dokter[$kode] ??= ['nama'=>$nama, 'aktif'=>1, 'jadwal'=>[]];
            if ($dokter[$kode]['nama'] !== $nama) throw new DomainException('Kode dokter SIMRS tidak unik.');
            $j = ['hari'=>hariSimrs($r['hari_kerja']), 'poli'=>teksSimrs($r['nm_poli']),
                'kode_poli_simrs'=>teksSimrs($r['kd_poli'],64)];
            foreach (['jam_mulai','jam_selesai'] as $k) {
                $jam = trim((string)$r[$k]);
                if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D',$jam)) {
                    throw new DomainException('Format jam praktik SIMRS tidak valid.');
                }
                $j[$k] = strlen($jam) === 5 ? $jam.':00' : $jam;
            }
            if ($j['jam_mulai'] === $j['jam_selesai']) throw new DomainException('Jam mulai dan selesai SIMRS sama.');
            $dokter[$kode]['jadwal'][kunciSlot($j)] = $j;
            $jumlah++;
        }
        if (!$jumlah) throw new DomainException('Tidak ada jadwal aktif dari SIMRS. Salinan lokal dipertahankan.');
        return $dokter;
    } finally {
        $src->close();
    }
}

function kunciSlot($j): string {
    return serialize([(int)$j['hari'], $j['jam_mulai'], $j['jam_selesai'], $j['kode_poli_simrs'], $j['poli']]);
}

function terapkanSimrs($data, $sumber): string {
    $lama = satuBaris('SELECT sumber FROM sinkron_simrs WHERE id=1 FOR UPDATE');
    if ($lama && $lama['sumber'] !== $sumber) throw new DomainException('Sumber berbeda dari sinkronisasi sebelumnya. Periksa konfigurasi.');
    $lokal = [];
    foreach (jalankan('SELECT * FROM dokter ORDER BY id FOR UPDATE') as $d) {
        if ($d['kode_simrs'] !== null) $lokal[$d['kode_simrs']] = $d;
    }
    // Dokter tanpa jadwal dinonaktifkan hanya pada salinan lokal. Dokter manual tidak diambil alih berdasarkan nama.
    foreach ($lokal as $kode=>$d) {
        $data[$kode] ??= ['nama'=>$d['nama'],'aktif'=>0,'jadwal'=>[]];
    }
    $baru = $ubah = $tambah = $tutup = 0;
    foreach ($data as $kode=>$d) {
        $old = $lokal[$kode] ?? null;
        if (!$old && !$d['aktif']) continue;
        if (!$old || $old['nama'] !== $d['nama'] || (int)$old['aktif'] !== $d['aktif']) {
            if (satuBaris('SELECT id FROM dokter WHERE nama=? AND id<>?',[$d['nama'],$old['id'] ?? 0])) {
                throw new DomainException("Nama dokter sudah digunakan. Periksa pemetaan kode $kode sebelum sinkronisasi.");
            }
            if (!$old) {
                jalankan('INSERT INTO dokter(nama,kode_simrs) VALUES (?,?)',[$d['nama'],$kode]);
                $id = db()->insert_id;
                $baru++;
            } else {
                $id = $old['id'];
                jalankan('UPDATE dokter SET nama=?,aktif=? WHERE id=?',[$d['nama'],$d['aktif'],$id]);
                $ubah++;
            }
        } else {
            $id = $old['id'];
        }
        $sisa = $d['jadwal'];
        $hapus = [];
        foreach (jalankan('SELECT * FROM jadwal WHERE id_dokter=? AND berlaku_sampai IS NULL FOR UPDATE',[$id]) as $j) {
            $key = kunciSlot($j);
            if (isset($sisa[$key])) {
                unset($sisa[$key]);
                continue;
            }
            $hapus[] = $j['id'];
        }
        $minimal = $tanggal = efektifSemua($sisa);
        foreach ($hapus as $idJadwal) {
            $tanggal = max($tanggal, tutupJadwal($idJadwal,$id,$minimal));
            $tutup++;
        }
        foreach ($sisa as $slot) {
            tambahJadwal($id,$slot,$tanggal);
            jalankan('UPDATE jadwal SET kode_poli_simrs=? WHERE id=?',[$slot['kode_poli_simrs'],db()->insert_id]);
            $tambah++;
        }
    }
    $hasil = "Dokter baru $baru, diperbarui $ubah. Jadwal baru $tambah, dihentikan $tutup.";
    jalankan('INSERT INTO sinkron_simrs(id,sumber,sukses,ringkasan) VALUES (1,?,?,?)
        ON DUPLICATE KEY UPDATE sukses=VALUES(sukses),ringkasan=VALUES(ringkasan)',
        [$sumber,date('Y-m-d H:i:s'),$hasil]);
    return $hasil;
}

function sinkronSimrs(array $c, bool $pratinjau): string {
    $lock = 'simrs:'.substr(hash('sha256', DB_NAMA),0,40);
    if (satuBaris('SELECT GET_LOCK(?,0) AS ok',[$lock])['ok'] != 1) throw new DomainException('Sinkronisasi sedang berjalan.');
    try {
        $data = bacaSimrs($c);
        $sumber = $c['host'].':'.$c['port'].'/'.$c['database'];
        $db = db();
        $db->begin_transaction();
        try {
            $hasil = terapkanSimrs($data,$sumber);
            if ($pratinjau) $db->rollback();
            else $db->commit();
            return $hasil;
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    } finally {
        jalankan('SELECT RELEASE_LOCK(?)',[$lock]);
    }
}

function pesanSimrs(Throwable $e): string {
    if ($e instanceof DomainException) return $e->getMessage();
    return 'Sinkronisasi gagal (kode '.(int)$e->getCode().'). Periksa koneksi, hak SELECT, struktur sumber dan migrasi 003. Data lokal tetap tersedia.';
}

function panelSimrs($halaman) {
    if (!modeSimrs()) return;
    try {
        $info = satuBaris('SELECT sukses,ringkasan FROM sinkron_simrs WHERE id=1');
    } catch (mysqli_sql_exception $e) {
        echo '<p class="pesan gagal">Jalankan migrasi lokal 003_simrs.sql terlebih dahulu.</p>';
        return;
    }
    ?>
    <section class="kotak">
      <h2>Data SIMRS</h2>
      <p><?= $info ? 'Sinkronisasi terakhir '.h($info['sukses']).' WIB. '.h($info['ringkasan']) : 'Belum pernah disinkronkan.' ?></p>
      <p class="ket">Perubahan dokter dan jadwal dilakukan di SIMRS.</p>
      <form action="sinkron.php" method="post" class="aksi" style="margin-top:12px;flex-wrap:wrap">
        <?= inputCsrf() ?><input type="hidden" name="asal" value="<?= h($halaman) ?>">
        <button class="polos" name="aksi" value="cek">Pratinjau</button>
        <button name="aksi" value="terapkan" data-tanya="Terapkan data dokter dan jadwal dari SIMRS?">Sinkronkan Sekarang</button>
      </form>
    </section>
    <?php
}
