-- MariaDB 10.4+, jalankan saat aplikasi berhenti menulis data.
DELIMITER //
BEGIN NOT ATOMIC
  IF EXISTS (
SELECT 'pengguna' AS tabel, id FROM pengguna WHERE NOT (aktif IN (0,1))
UNION ALL
SELECT 'dokter' AS tabel, id FROM dokter WHERE NOT (aktif IN (0,1))
UNION ALL
SELECT 'jadwal' AS tabel, id FROM jadwal WHERE NOT (hari BETWEEN 1 AND 7 AND jam_mulai BETWEEN '00:00:00' AND '23:59:59' AND jam_selesai BETWEEN '00:00:00' AND '23:59:59' AND jam_mulai <> jam_selesai AND (berlaku_sampai IS NULL OR berlaku_sampai >= berlaku_dari))
UNION ALL
SELECT 'absensi' AS tabel, id FROM absensi WHERE NOT (keluar IS NULL OR (masuk IS NOT NULL AND keluar >= masuk))
UNION ALL
SELECT 'izin' AS tabel, id FROM izin WHERE NOT (sampai >= dari AND ((id_dokter IS NULL AND jenis='Libur') OR (id_dokter IS NOT NULL AND jenis IN ('Cuti','Izin','Sakit','Dinas luar'))))
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Data lama tidak valid. Jalankan 001_pemeriksaan.sql.';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='pengguna' AND CONSTRAINT_NAME='ck_pengguna') THEN
    ALTER TABLE pengguna ADD CONSTRAINT ck_pengguna CHECK (aktif IN (0,1));
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='dokter' AND CONSTRAINT_NAME='ck_dokter') THEN
    ALTER TABLE dokter ADD CONSTRAINT ck_dokter CHECK (aktif IN (0,1));
  END IF;
  IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='jadwal' AND CONSTRAINT_NAME='ck_jadwal') THEN
    ALTER TABLE jadwal ADD CONSTRAINT ck_jadwal CHECK (hari BETWEEN 1 AND 7 AND jam_mulai BETWEEN '00:00:00' AND '23:59:59' AND jam_selesai BETWEEN '00:00:00' AND '23:59:59' AND jam_mulai <> jam_selesai AND (berlaku_sampai IS NULL OR berlaku_sampai >= berlaku_dari));
  END IF;
  ALTER TABLE jadwal ADD INDEX IF NOT EXISTS ix_jadwal_id_dokter (id_dokter, hari, berlaku_sampai, jam_mulai);
  IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='absensi' AND CONSTRAINT_NAME='ck_absensi') THEN
    ALTER TABLE absensi ADD CONSTRAINT ck_absensi CHECK (keluar IS NULL OR (masuk IS NOT NULL AND keluar >= masuk));
  END IF;
  ALTER TABLE absensi ADD INDEX IF NOT EXISTS ix_absensi_keluar (keluar, tanggal);
  IF NOT EXISTS (SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
      WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='izin' AND CONSTRAINT_NAME='ck_izin') THEN
    ALTER TABLE izin ADD CONSTRAINT ck_izin CHECK (sampai >= dari AND ((id_dokter IS NULL AND jenis='Libur') OR (id_dokter IS NOT NULL AND jenis IN ('Cuti','Izin','Sakit','Dinas luar'))));
  END IF;
  ALTER TABLE izin ADD INDEX IF NOT EXISTS ix_izin_id_dokter (id_dokter, dari, sampai);
  ALTER TABLE login_gagal ADD INDEX IF NOT EXISTS ix_login_gagal_waktu (waktu);
  ALTER TABLE login_gagal ADD INDEX IF NOT EXISTS ix_login_gagal_username (username, waktu);
END//
DELIMITER ;
