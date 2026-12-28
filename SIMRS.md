# Integrasi dokter dan jadwal SIMRS

Mode bawaan tetap mandiri. Koneksi menggunakan MySQLi dan transaksi baca saja. Tidak ada tabel pasien yang dibaca. Dokter dan jadwal disalin ke database absensi sehingga halaman web tidak menunggu SIMRS. Sinkronisasi hanya berlangsung lewat aksi admin atau CLI.

## Sebelum mengaktifkan

1. Cadangkan database absensi dengan `php alat/backup.php`. Hentikan penulisan saat migrasi. Pada klien MariaDB dengan akun maintenance, pilih **database absensi lokal** dan pastikan hasil `SELECT DATABASE();` benar. Dari root repo jalankan `source alat/migrasi/003_simrs.sql`. Langkah ini juga berlaku untuk instalasi baru setelah pasang.php. Jangan menjalankan SQL migrasi di SIMRS.
2. Minta pengelola SIMRS menyediakan akun khusus dengan SELECT saja. Sumber harus memuat seluruh jadwal mingguan yang berlaku. Kolom mengikuti bed6.php:
   - dokter (kd_dokter, nm_dokter)
   - jadwal (kd_dokter, kd_poli, hari_kerja, jam_mulai, jam_selesai)
   - poliklinik (kd_poli, nm_poli)
3. Salin `conf/simrs.contoh.php` ke `conf/simrs.php` bila belum ada. Isi host, port, database, user, password secara lokal. Biarkan aktif bernilai false. Jangan kirim kredensial ke Git. Untuk LAN gunakan jaringan privat tepercaya atau terowongan terenkripsi.
4. Hanya dokter yang mempunyai jadwal dibaca. Status kepegawaian tidak diakses. Jika ada jadwal lama untuk dokter nonaktif, minta pengelola menyediakan view jadwal aktif saja. AKHAD, AHAD, dan MINGGU dipetakan ke Minggu.
5. Jalankan `php alat/sinkron.php --cek`. Pratinjau mencoba transaksi lokal dan melakukan rollback. Nomor AUTO_INCREMENT dapat terlewati. Tidak ada data yang disimpan. Periksa jumlah dan konflik. Nama dokter lokal harus unik. Bila nama sudah dipakai, cocokkan identitas secara manual. Administrator database dapat mengisi dokter.kode_simrs pada baris yang benar setelah verifikasi. Seluruh jadwal dokter tersebut kemudian dikelola oleh SIMRS. Dokter manual tanpa pemetaan tetap ada, termasuk jadwalnya.
6. Set aktif menjadi true. Jalankan `php alat/sinkron.php --terapkan` atau buka menu Dokter/Jadwal sebagai admin dan pilih Sinkronkan Sekarang. Tombol pratinjau dan waktu sukses terakhir juga tersedia. Entri manual dikunci selama mode SIMRS aktif.

## Operasional

- Jadwal sumber dianggap lengkap. Data yang hilang dapat menghentikan jadwal atau menonaktifkan salinan lokal dokter yang sudah tidak memiliki jadwal. Periksa kelengkapan sebelum menjadwalkan. Sumber tanpa jadwal aktif, baris tidak valid, koneksi gagal, jadwal tumpang tindih atau konflik nama membatalkan sinkronisasi. Aplikasi tetap membaca hasil terakhir.
- Jadwal baru mulai hari ini, atau besok jika jam mulainya hari ini sudah lewat. Slot hari ini yang sudah mulai tetap berlaku sampai akhir hari. Slot yang berubah setelah absen masuk dipertahankan sampai tanggal praktik terakhir yang sudah dicatat. Perubahan nama dokter mengikuti data terbaru, termasuk pada tampilan riwayat. Data lama tidak diimpor sebagai absensi.
- Setelah verifikasi manual, jalankan `.\alat\pasang-sinkron.ps1` di PowerShell dari root repo untuk memasang task 5 menit selama pengguna Windows login. Gunakan -Php bila lokasi PHP berbeda. Periksa LastTaskResult dan waktu sukses terakhir di aplikasi. Kode keluar 0 sukses, 1 gagal, 2 konfigurasi/argumen.
- Untuk kembali ke mode mandiri, nonaktifkan task **Sinkron SIMRS Absensi Dokter** lalu set aktif ke false. Data terakhir tetap tersedia. Saat diaktifkan kembali, jadwal lokal untuk dokter yang dipetakan akan dicocokkan ulang terhadap SIMRS.
- Uji terpisah: atur ABSENSI_TEST_USER dan ABSENSI_TEST_PASSWORD untuk akun maintenance server uji lokal port 3306. Jalankan `php tests/simrs.php`. Skrip hanya memakai dua database dan satu akun acak yang dibuat dan dibersihkan sendiri.
