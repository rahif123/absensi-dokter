SELECT 'pengguna' AS tabel, id FROM pengguna WHERE NOT (aktif IN (0,1))
UNION ALL
SELECT 'dokter' AS tabel, id FROM dokter WHERE NOT (aktif IN (0,1))
UNION ALL
SELECT 'jadwal' AS tabel, id FROM jadwal WHERE NOT (hari BETWEEN 1 AND 7 AND jam_mulai BETWEEN '00:00:00' AND '23:59:59' AND jam_selesai BETWEEN '00:00:00' AND '23:59:59' AND jam_mulai <> jam_selesai AND (berlaku_sampai IS NULL OR berlaku_sampai >= berlaku_dari))
UNION ALL
SELECT 'absensi' AS tabel, id FROM absensi WHERE NOT (keluar IS NULL OR (masuk IS NOT NULL AND keluar >= masuk))
UNION ALL
SELECT 'izin' AS tabel, id FROM izin WHERE NOT (sampai >= dari AND ((id_dokter IS NULL AND jenis='Libur') OR (id_dokter IS NOT NULL AND jenis IN ('Cuti','Izin','Sakit','Dinas luar'))));
SELECT a.id, i.id AS izin FROM absensi a JOIN jadwal j ON j.id=a.id_jadwal
JOIN izin i ON i.id_dokter=j.id_dokter AND a.tanggal BETWEEN i.dari AND i.sampai WHERE a.masuk IS NOT NULL;
