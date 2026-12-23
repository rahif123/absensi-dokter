# MariaDB 10.4+
Cadangkan dan hentikan penulisan. Pilih basis data yang benar dengan akun maintenance (ALTER, INDEX).
Dari root repo di klien MariaDB jalankan `source alat/migrasi/001_pemeriksaan.sql` lalu tinjau semua baris.
Selesaikan konflik manual sebelum `source alat/migrasi/002_integritas.sql`.
DDL melakukan implicit commit. Jika gagal, periksa penyebab lalu jalankan ulang. Skrip tidak memperbaiki atau menghapus data.
Skema baru sudah memuat semua constraint dan indeks ini.
