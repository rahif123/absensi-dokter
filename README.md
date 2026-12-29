# Absensi Praktik Dokter

Aplikasi PHP native + MariaDB untuk mencatat jam masuk dan keluar dokter praktik. Mode mandiri atau [sinkronisasi opsional dengan SIMRS](SIMRS.md).

## Kebutuhan
- PHP 8+ dengan mysqli (mysqlnd), mbstring dan zlib. Tes XML memerlukan DOM. Backup/restore perlu proc_open dan klien MariaDB lokal.
- MariaDB 10.4+ dengan InnoDB. Pengujian lokal dilakukan di MariaDB 10.11.
- Aktifkan Apache mod_alias, mod_dir dan mod_authz_core. Batasi akses virtual host ke localhost atau subnet LAN yang disetujui dan gunakan [HTTPS di LAN](alat/https/README.md). Jangan sajikan root repo lewat server bawaan PHP karena .htaccess diabaikan.

## Pemasangan
1. Salin `conf/conf.contoh.php` menjadi `conf/conf.php`, lalu isi database dan nama RS.
2. Jalankan `php alat/pasang.php USERNAME "Nama Lengkap"`. Perintah ini membuat tabel dan akun admin, lalu menampilkan passwordnya. Aman dijalankan ulang.
3. Pastikan Apache membaca `.htaccess` (`AllowOverride All`), supaya folder `conf` dan `alat` tidak bisa dibuka lewat browser.

Untuk upgrade, ikuti [panduan migrasi](alat/migrasi/README.md). Menjalankan pasang.php saja tidak memperbarui struktur tabel lama.
Gunakan akun aplikasi khusus dengan SELECT, INSERT, UPDATE dan DELETE pada database aplikasi. Untuk instalasi gunakan akun maintenance melalui variabel lingkungan sesi CLI ABSENSI_DB_ADMIN dan ABSENSI_DB_SECRET, lalu hapus keduanya setelah selesai. Jangan simpan akun administratif dalam konfigurasi web.
Saat memasang virtual host, verifikasi akses HTTP ke .git, alat, conf, inc dan tests berstatus 403 atau 404 sebelum membuka akses LAN.

## Pemakaian
- **Admin**: isi menu Dokter, lalu Jadwal, lalu buat akun petugas di Pengguna. Salah absen diperbaiki lewat Rekap Harian > Koreksi, dan alasannya wajib diisi.
- **Export Excel**: ada di Rekap Harian, Mingguan, dan Bulanan. Rekap mingguan dan bulanan berisi lembar Ringkasan dan Rincian.
- **Riwayat koreksi**: setiap koreksi tersimpan dengan jam sebelum dan sesudahnya, terlihat di halaman Koreksi.
- **Petugas**: menekan Absen masuk dan Absen keluar di Absen Hari Ini, serta melihat dan mengekspor rekap termasuk rincian koreksi.
- **Ganti password**: klik nama sendiri di kanan atas. Admin tetap bisa mereset password orang lain di Pengguna.
- **Belum absen keluar**: admin melihat pengingat di atas halaman jika ada praktik yang perlu dikoreksi.

## Backup
- Jalankan `php alat/backup.php` dahulu. Untuk penjadwalan jalankan `.\alat\pasang-backup.ps1` dari PowerShell. Gunakan -Php untuk lokasi lain dan -Perbarui hanya untuk task yang sama. Periksa LastTaskResult di Task Scheduler. Task berjalan tiap jam selama pengguna login.
- Nama backup mencakup waktu dan kode acak. SIMPAN_JAM, SIMPAN_HARI, SIMPAN_BULAN memiliki nilai bawaan 48, 30, 12. Di luar jendela per jam disimpan versi terakhir tiap hari lalu tiap bulan. File dengan format lama tidak dihapus. Sediakan ruang sementara untuk dump SQL tanpa kompresi dan hasil ekspor.
- Isi `FOLDER_BACKUP_KEDUA` dengan flashdisk atau folder jaringan. Tanpa itu, backup ikut hilang jika disk komputer rusak.
- Admin melihat peringatan di aplikasi jika backup terakhir lebih dari 2 hari. Penyebab gagal ada di `gagal.log`.
- File backup berisi seluruh data, termasuk hash password. Batasi siapa yang bisa membuka foldernya.
- Pulihkan hanya backup tepercaya buatan aplikasi di server lokal. Atur ABSENSI_DB_ADMIN dan ABSENSI_DB_SECRET untuk sesi CLI maintenance. Akun perlu hak membuat database, membuat dan menghapus akun sementara serta memberi hak pada database tujuan. Jalankan `php alat/pulihkan.php "C:\folder backup\file.sql.gz" nama_baru`. Gzip dan daftar tabel diperiksa sebelum target dibuat. Akun impor lokal dibatasi ke target dan dilepas setelah impor.
- Jika gagal setelah target dibuat, jangan gunakan target parsial. Periksa log lalu ulangi dengan nama lain. Periksa jumlah dan isi data, terapkan migrasi jika dump lama, siapkan hak aplikasi di target, lalu ganti DB_NAMA secara manual. Jangan menyalin password ke Git.

## Aturan perhitungan
- Waktu absen memakai jam server.
- Absen masuk dibuka `BUKA_ABSEN` menit sebelum jam mulai sampai jam selesai. Absen keluar ditutup 6 jam setelah jam selesai. Di luar itu, admin mencatatnya lewat Koreksi.
- Terlambat: masuk setelah jam mulai, tanpa toleransi. Dihitung per menit, jadi masuk 08:00:59 untuk jadwal 08:00 masih tepat waktu. Aturan ini berlaku juga untuk rekap lama.
- Pulang cepat: absen keluar sebelum jam selesai, tanpa toleransi. Dihitung per menit dan hanya menit di dalam jam praktik. Tetap dihitung hadir. Aturan ini berlaku juga untuk rekap lama.
- Tidak hadir: jam praktik sudah selesai tanpa absen masuk. Aturan ini berlaku juga untuk jadwal lama. Arsip izin tidak lagi mengubah rekap atau memblokir absen masuk.
- Minggu rekap: Senin sampai Minggu. Praktik lewat tengah malam dihitung di tanggal mulainya.
- Jadwal yang diubah tidak mengubah rekap lama. Perubahan berlaku setelah tanggal praktik terakhir yang sudah tercatat, termasuk absen dini untuk besok. Jika jam mulai praktik hari ini sudah lewat, jadwal baru, perubahan, atau penghentiannya berlaku mulai besok.
- Jadwal dokter tidak boleh bertabrakan, termasuk di pergantian hari dan minggu. Jadwal berurutan boleh berbagi batas.

## Pengujian
Dari root repo jalankan `php tests/run.php` tanpa database dan `php -d memory_limit=32M tests/besar.php` untuk ekspor sintetis. Tes integrasi opsional menambah data sintetis permanen di database uji terpisah dengan skema yang sudah dipasang. Gunakan nama berawalan absensi_test_, tentukan ABSENSI_TEST_DB, ABSENSI_TEST_USER dan ABSENSI_TEST_PASSWORD di lingkungan CLI lalu jalankan `php tests/integrasi.php`. Tes ini menjalankan dua proses untuk masing-masing pencatatan masuk dan keluar.
## Formulir dan pencarian

- Gunakan tombol tambah di kanan atas. Untuk dokter dan jadwal, pilih **Simpan & Tambah Lagi** agar formulir kosong langsung terbuka setelah data tersimpan.
- Formulir bisa ditutup dengan Batal, tombol silang, atau Escape. Jika validasi ditolak, perbaiki isian dalam dialog yang sama. Koreksi tetap memiliki halaman riwayat sendiri.
- Pencarian menyaring baris yang dimuat di layar. Filter status tersedia untuk dokter dan pengguna.
- Di menu Rekap, pilih Harian, Mingguan, Bulanan atau Rentang (maksimal 366 hari). Pilih Terapkan agar periode dan filter dokter, poliklinik serta status berlaku pada tabel, statistik, cetak dan Excel. Klik nama dokter untuk melihat rincian. Koreksi dan Batal mengembalikan periode serta filter semula.
- Gunakan browser modern dengan dukungan HTML dialog. Tanpa JavaScript, formulir tetap bisa dibuka melalui panel atau tautan halaman. Fitur pencarian, konfirmasi interaktif dan notifikasi sementara membutuhkan JavaScript.
