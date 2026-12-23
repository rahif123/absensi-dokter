# Absensi Praktik Dokter

Aplikasi PHP native + MariaDB untuk mencatat jam masuk dan keluar dokter praktik. Berdiri sendiri, tidak terhubung ke SIMRS Khanza.

## Kebutuhan
- PHP 8.0 sampai 8.2 dengan ekstensi `mysqli` dan `mbstring`. Sudah diuji di PHP 8.0.30 dan 8.2.37.
- MariaDB 10.4 (versi yang dipakai saat pengujian).

## Pemasangan
1. Salin `conf/conf.contoh.php` menjadi `conf/conf.php`, lalu isi database, nama RS, dan toleransi terlambat.
2. Jalankan `php alat/pasang.php USERNAME "Nama Lengkap"`. Perintah ini membuat tabel dan akun admin, lalu menampilkan passwordnya. Aman dijalankan ulang.
3. Pastikan Apache membaca `.htaccess` (`AllowOverride All`), supaya folder `conf` dan `alat` tidak bisa dibuka lewat browser.

Saat memperbarui versi, jalankan lagi langkah 2 dengan username admin yang sudah ada untuk menambah tabel baru. Data dan password tidak berubah.

## Pemakaian
- **Admin**: isi menu Dokter, lalu Jadwal, lalu buat akun petugas di Pengguna. Salah absen diperbaiki lewat Rekap Harian > Koreksi, dan alasannya wajib diisi.
- **Izin, cuti, dan libur** (admin): isi di menu Izin & Libur. Libur berlaku untuk semua dokter; dokter yang tetap praktik, misalnya IGD, tetap bisa diabsen dan dihitung hadir.
- **Export Excel**: ada di Rekap Harian, Mingguan, dan Bulanan. Rekap mingguan dan bulanan berisi lembar Ringkasan dan Rincian.
- **Riwayat koreksi**: setiap koreksi tersimpan dengan jam sebelum dan sesudahnya, terlihat di halaman Koreksi.
- **Petugas**: menekan Absen masuk dan Absen keluar di Absen Hari Ini, serta melihat rekap.
- **Ganti password**: klik nama sendiri di kanan atas. Admin tetap bisa mereset password orang lain di Pengguna.
- **Belum absen keluar**: admin melihat pengingat di atas halaman jika ada praktik yang perlu dikoreksi.

## Backup
- Pasang sekali: `powershell -ExecutionPolicy Bypass -File alat\pasang-backup.ps1`. Setelah itu backup berjalan tiap jam selama pengguna Windows itu login dan MySQL menyala.
- Hasilnya satu file per hari di `FOLDER_BACKUP`. Disimpan 30 hari, ditambah satu file pertama tiap bulan selama 12 bulan.
- Isi `FOLDER_BACKUP_KEDUA` dengan flashdisk atau folder jaringan. Tanpa itu, backup ikut hilang jika disk komputer rusak.
- Admin melihat peringatan di aplikasi jika backup terakhir lebih dari 2 hari. Penyebab gagal ada di `gagal.log`.
- File backup berisi seluruh data, termasuk hash password. Batasi siapa yang bisa membuka foldernya.
- Memulihkan: `php alat/pulihkan.php FILE_BACKUP NAMA_DATABASE_BARU`, periksa hasilnya, lalu ganti `DB_NAMA` di `conf/conf.php`.

## Aturan perhitungan
- Waktu absen memakai jam server.
- Absen masuk dibuka `BUKA_ABSEN` menit sebelum jam mulai sampai jam selesai. Absen keluar ditutup 6 jam setelah jam selesai. Di luar itu, admin mencatatnya lewat Koreksi.
- Terlambat: masuk lebih dari `TOLERANSI_TERLAMBAT` menit setelah jam mulai.
- Tidak hadir: jam praktik sudah selesai tanpa absen masuk, dan tidak ada izin atau libur di tanggal itu.
- Minggu rekap: Senin sampai Minggu. Praktik lewat tengah malam dihitung di tanggal mulainya.
- Jadwal yang diubah tidak mengubah rekap lama. Jika hari ini sudah diabsen, perubahan berlaku besok.
