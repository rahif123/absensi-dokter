# HTTPS di jaringan lokal (XAMPP Windows)

Tanpa HTTPS, password dan cookie login bisa disadap dari komputer lain di jaringan. Jika bagian TI rumah sakit punya sertifikat resmi, pakai itu dan mulai dari langkah 3.

1. Beri server IP tetap. Salin `sertifikat.cnf` ke `C:\xampp\apache\conf\sertifikat.cnf`, lalu ganti nama dan IP di salinan itu. Alamat yang dibuka petugas harus sama persis dengan salah satunya.
2. Buka Command Prompt sebagai administrator, lalu buat sertifikat (berlaku 825 hari, ulangi sebelum habis):

   ```
   cd C:\xampp\apache
   bin\openssl req -x509 -newkey rsa:2048 -nodes -days 825 -config conf\sertifikat.cnf -keyout conf\ssl.key\absensi.key -out conf\ssl.crt\absensi.crt
   ```

   `absensi.key` adalah kunci rahasia. Jangan disalin ke komputer lain, folder web, atau Git.
3. Di `C:\xampp\apache\conf\extra\httpd-ssl.conf`, ganti dua baris ini. Jika memakai virtual host sendiri, isi juga di sana bersama `SSLEngine on`.

   ```
   SSLCertificateFile "conf/ssl.crt/absensi.crt"
   SSLCertificateKeyFile "conf/ssl.key/absensi.key"
   ```

4. Di akhir `C:\xampp\apache\conf\httpd.conf`, tambahkan pengalihan dari HTTP. Sesuaikan foldernya. Aplikasi lain di server yang sama tidak ikut dialihkan.

   ```
   <Directory "C:/xampp/htdocs/absensi-dokter">
       RewriteEngine On
       RewriteCond %{HTTPS} !=on
       RewriteRule ^ https://%{SERVER_NAME}%{REQUEST_URI} [R=302,L]
   </Directory>
   ```

5. Jalankan `bin\httpd -t`. Jika hasilnya `Syntax OK`, restart Apache dan izinkan port 443 di Windows Firewall hanya untuk subnet LAN.
6. Di setiap komputer petugas, salin **hanya** `absensi.crt`, klik dua kali, lalu pilih Install Certificate > Local Machine > Trusted Root Certification Authorities. Berlaku untuk Chrome dan Edge. Firefox mungkin tetap meminta pengecualian satu kali.
7. Periksa dari komputer petugas: alamat `http://` pindah ke `https://` tanpa peringatan, login berhasil, dan `https://SERVER/absensi-dokter/conf/conf.php` ditolak (403 atau 404).

Setelah HTTPS aktif, ganti password yang pernah dipakai lewat HTTP.
