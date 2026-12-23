<?php
// Salin menjadi conf/conf.php, lalu isi sesuai server. File conf.php tidak ikut Git.
// Gunakan user database khusus aplikasi ini, bukan root.
const DB_HOST     = 'localhost';
const DB_USER     = 'USER_DATABASE';
const DB_PASSWORD = 'PASSWORD_DATABASE';
const DB_NAMA     = 'absensi_dokter';

const NAMA_RS             = 'Rumah Sakit Surya Insani';
const TOLERANSI_TERLAMBAT = 15; // menit setelah jam mulai sebelum dihitung terlambat
const BUKA_ABSEN          = 30; // menit sebelum jam mulai, tombol Absen masuk mulai bisa diklik

const FOLDER_MYSQL        = 'C:/xampp/mysql/bin';           // tempat mysqldump dan mysql
const FOLDER_BACKUP       = 'C:/backup-absensi-dokter';     // jangan di dalam folder web
const FOLDER_BACKUP_KEDUA = '';                             // flashdisk/folder jaringan, contoh 'F:/backup-absensi'. Kosong = tidak dipakai
const BATAS_DIAM = 43200; // detik
const SIMPAN_JAM = 48;
const SIMPAN_HARI = 30;
const SIMPAN_BULAN = 12;
