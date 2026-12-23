-- Aman dijalankan ulang: tidak menghapus data.
CREATE TABLE IF NOT EXISTS pengguna (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  peran ENUM('admin','petugas') NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT ck_pengguna CHECK (aktif IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_gagal (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (ip, waktu),
  INDEX ix_login_gagal_waktu (waktu),
  INDEX ix_login_gagal_username (username, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS dokter (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL UNIQUE,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT ck_dokter CHECK (aktif IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Jadwal yang berubah tidak ditimpa: versi lama ditutup (berlaku_sampai) dan versi baru dibuat,
-- supaya rekap tanggal lama tetap memakai jam praktik yang berlaku saat itu.
CREATE TABLE IF NOT EXISTS jadwal (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_dokter INT UNSIGNED NOT NULL,
  poli VARCHAR(100) NOT NULL,
  hari TINYINT UNSIGNED NOT NULL COMMENT '1=Senin ... 7=Minggu',
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL COMMENT 'lebih kecil dari jam_mulai = lewat tengah malam',
  berlaku_dari DATE NOT NULL,
  berlaku_sampai DATE NULL COMMENT 'NULL = masih berlaku',
  FOREIGN KEY (id_dokter) REFERENCES dokter(id),
  CONSTRAINT ck_jadwal CHECK (hari BETWEEN 1 AND 7 AND jam_mulai BETWEEN '00:00:00' AND '23:59:59' AND jam_selesai BETWEEN '00:00:00' AND '23:59:59' AND jam_mulai <> jam_selesai AND (berlaku_sampai IS NULL OR berlaku_sampai >= berlaku_dari)),
  INDEX ix_jadwal_id_dokter (id_dokter, hari, berlaku_sampai, jam_mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS absensi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_jadwal INT UNSIGNED NOT NULL,
  tanggal DATE NOT NULL COMMENT 'tanggal mulai praktik',
  masuk DATETIME NULL,
  keluar DATETIME NULL,
  petugas_masuk INT UNSIGNED NULL,
  petugas_keluar INT UNSIGNED NULL,
  petugas_koreksi INT UNSIGNED NULL,
  waktu_koreksi DATETIME NULL,
  catatan VARCHAR(255) NULL COMMENT 'alasan koreksi admin',
  UNIQUE KEY satu_absen (id_jadwal, tanggal),
  KEY (tanggal),
  FOREIGN KEY (id_jadwal) REFERENCES jadwal(id),
  FOREIGN KEY (petugas_masuk) REFERENCES pengguna(id),
  FOREIGN KEY (petugas_keluar) REFERENCES pengguna(id),
  FOREIGN KEY (petugas_koreksi) REFERENCES pengguna(id),
  CONSTRAINT ck_absensi CHECK (keluar IS NULL OR (masuk IS NOT NULL AND keluar >= masuk)),
  INDEX ix_absensi_keluar (keluar, tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Izin/cuti seorang dokter, atau hari libur untuk semua dokter (id_dokter NULL).
CREATE TABLE IF NOT EXISTS izin (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_dokter INT UNSIGNED NULL COMMENT 'NULL = libur, semua dokter',
  jenis VARCHAR(20) NOT NULL,
  dari DATE NOT NULL,
  sampai DATE NOT NULL,
  keterangan VARCHAR(255) NOT NULL DEFAULT '',
  dibuat_oleh INT UNSIGNED NOT NULL,
  dibuat_pada DATETIME NOT NULL,
  KEY (dari, sampai),
  FOREIGN KEY (id_dokter) REFERENCES dokter(id),
  FOREIGN KEY (dibuat_oleh) REFERENCES pengguna(id),
  CONSTRAINT ck_izin CHECK (sampai >= dari AND ((id_dokter IS NULL AND jenis='Libur') OR (id_dokter IS NOT NULL AND jenis IN ('Cuti','Izin','Sakit','Dinas luar')))),
  INDEX ix_izin_id_dokter (id_dokter, dari, sampai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Setiap koreksi absen dicatat di sini dan tidak pernah ditimpa.
CREATE TABLE IF NOT EXISTS koreksi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_jadwal INT UNSIGNED NOT NULL,
  tanggal DATE NOT NULL,
  masuk_lama DATETIME NULL,
  keluar_lama DATETIME NULL,
  petugas_masuk_lama INT UNSIGNED NULL,
  petugas_keluar_lama INT UNSIGNED NULL,
  masuk_baru DATETIME NULL,
  keluar_baru DATETIME NULL,
  alasan VARCHAR(255) NOT NULL,
  id_pengguna INT UNSIGNED NOT NULL,
  waktu DATETIME NOT NULL,
  KEY (id_jadwal, tanggal),
  FOREIGN KEY (id_jadwal) REFERENCES jadwal(id),
  FOREIGN KEY (petugas_masuk_lama) REFERENCES pengguna(id),
  FOREIGN KEY (petugas_keluar_lama) REFERENCES pengguna(id),
  FOREIGN KEY (id_pengguna) REFERENCES pengguna(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Salinan izin/libur yang dihapus, beserta siapa dan kapan menghapusnya.
CREATE TABLE IF NOT EXISTS izin_dihapus (
  id INT UNSIGNED PRIMARY KEY COMMENT 'id asli di tabel izin',
  id_dokter INT UNSIGNED NULL,
  jenis VARCHAR(20) NOT NULL,
  dari DATE NOT NULL,
  sampai DATE NOT NULL,
  keterangan VARCHAR(255) NOT NULL,
  dibuat_oleh INT UNSIGNED NOT NULL,
  dibuat_pada DATETIME NOT NULL,
  dihapus_oleh INT UNSIGNED NOT NULL,
  dihapus_pada DATETIME NOT NULL,
  FOREIGN KEY (id_dokter) REFERENCES dokter(id),
  FOREIGN KEY (dibuat_oleh) REFERENCES pengguna(id),
  FOREIGN KEY (dihapus_oleh) REFERENCES pengguna(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
