-- MariaDB 10.4+. Hanya di database absensi lokal, bukan pada server sumber.
ALTER TABLE dokter ADD COLUMN IF NOT EXISTS kode_simrs VARCHAR(64) COLLATE utf8mb4_bin NULL;
ALTER TABLE dokter ADD UNIQUE INDEX IF NOT EXISTS uq_dokter_simrs (kode_simrs);
ALTER TABLE jadwal ADD COLUMN IF NOT EXISTS kode_poli_simrs VARCHAR(64) COLLATE utf8mb4_bin NULL;
CREATE TABLE IF NOT EXISTS sinkron_simrs (
  id TINYINT PRIMARY KEY,
  sumber VARCHAR(255) NOT NULL,
  sukses DATETIME NOT NULL,
  ringkasan VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
