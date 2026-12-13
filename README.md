# SkillBridge — Platform Jejaring Akademik Mahasiswa Polinela

Aplikasi web PHP Native + MySQL/MariaDB + Bootstrap 5 untuk publikasi karya, profil/keahlian mahasiswa, dan komunitas akademik.

## 1. Kebutuhan
- XAMPP dengan Apache dan MySQL/MariaDB.
- PHP 8.1+ (ekstensi PDO MySQL, fileinfo).
- MySQL berjalan pada port **3308** (sesuai konfigurasi awal proyek).
- Browser modern dan koneksi internet untuk memuat Bootstrap Icons, Bootstrap CSS/JS, dan Google Fonts dari CDN.

## 2. Instalasi
1. Ekstrak folder `SkillBridge` ke `C:\xampp\htdocs\`.
2. Buka XAMPP Control Panel, jalankan **Apache** dan **MySQL**.
3. Pastikan MySQL memakai port `3308`. Jika port Anda berbeda, ubah `$port` di `config/database.php`.
4. Buka `http://localhost/phpmyadmin/`.
5. Pilih tab **Import**, pilih file `database/skillbridge.sql`, lalu klik **Import/Go**. File SQL membuat database `skillbridge` beserta tabel dan kategori awal.
6. Periksa `config/database.php`: host `127.0.0.1`, port `3308`, username `root`, password kosong. Sesuaikan jika konfigurasi MySQL Anda berbeda.
7. Buka `http://localhost/SkillBridge/setup_admin.php`, buat akun admin dengan password minimal 10 karakter.
8. Setelah berhasil, **hapus `setup_admin.php`** dari folder proyek.
9. Buka `http://localhost/SkillBridge/` untuk halaman utama.

### Database lama? Jalankan migrasi login
Jika database `skillbridge` sudah pernah diimpor sebelum pembaruan login ini, jalankan `database/login_upgrade.sql` **sekali** di phpMyAdmin (menambah kolom `users.username` dan tabel `registration_codes`). Instalasi baru cukup mengimpor `skillbridge.sql`.
Untuk database yang sudah ada, jalankan juga `database/audit_logs.sql` satu kali agar jejak perubahan admin tersedia.
Untuk pesan pribadi pada database lama, jalankan `database/private_messages.sql` satu kali. Instalasi baru mendapatkan kedua tabel lewat `database/skillbridge.sql`.

### Email kode verifikasi
- Lokal/XAMPP: tanpa SMTP, kode ditampilkan di notifikasi layar (mode pengembangan `DEV_SHOW_CODE`).
- Online/produksi: salin `config/mail.example.php` menjadi `config/mail.local.php` dan isi SMTP asli, lalu ubah `DEV_SHOW_CODE` menjadi `false` di `config/app.php`. Isi `WA_HELP_NUMBER` (format `628xxxxxxxxxx`) agar tautan "Bantuan WA" muncul.

## 3. Akun dan fitur
- Daftar (4 langkah: Email, Kode, Data, Sandi): `register.php`. Hanya email kampus `@student.polinela.ac.id` (mahasiswa) atau `@polinela.ac.id` (dosen/karyawan). Kode verifikasi 6 angka dikirim ke email.
- Login/logout pengguna: `login.php` dan `logout.php`. Kolom masuk menerima **email, username, atau NPM/NIP**. Administrator masuk melalui halaman khusus `admin/login.php`; akun admin tidak dapat masuk melalui login pengguna.
- Lupa kata sandi (3 langkah: Akun, Kode, Sandi baru): `forgot_password.php` lalu `reset_password.php`. Akun dicari dengan email kampus atau NPM/NIP.
- Profil dan keahlian: `profile.php` (keahlian dipisahkan dengan koma). Foto profil JPG/PNG/WEBP maksimal 5 MB dapat diatur posisi dan perbesarannya melalui pratinjau potong sebelum disimpan.
- Publikasi dan lampiran PDF/gambar: `publications.php`, dengan pencarian teks aman, filter kategori, dan pagination di sisi server.
- Detail publikasi, like, komentar, dan pelaporan konten: `publication_detail.php`.
- Komunitas, keanggotaan, dan forum diskusi: `communities.php`, `community_detail.php`.
- Direktori mahasiswa dan fitur ikuti/berhenti mengikuti: `people.php` (memerlukan tabel `user_follows`).
- Rekomendasi mahasiswa berbasis kecocokan keahlian, program studi, dan topik profil: `recommendations.php`. Perhitungan berjalan lokal dan menjelaskan alasan kecocokan; tidak mengirim data profil ke layanan AI pihak ketiga.
- Pesan pribadi: `messages.php`; percakapan dan pengiriman pesan hanya tersedia bila kedua akun saling mengikuti.
- Notifikasi aktivitas publikasi, pengikut, komunitas, pesan, dan hasil moderasi: `notifications.php`.
- Admin dibuat satu kali melalui `setup_admin.php`; segera hapus file setup setelah berhasil. Administrator menggunakan halaman masuk khusus `admin/login.php`. Dashboard `admin/` menampilkan statistik dan laporan yang menunggu tinjauan. Di `admin/users.php`, admin dapat mengaktifkan/menonaktifkan akun mahasiswa. Melalui `admin/reports.php`, admin dapat mencari laporan, memperbarui status, dan menghapus publikasi yang melanggar aturan. `admin/audit.php` mencatat login/logout admin, perubahan status akun, dan tindakan moderasi.

## 4. Struktur folder
```text
SkillBridge/
├── admin/                 # Dashboard, pengguna, moderasi laporan, dan audit
├── assets/css, assets/js  # Tampilan dan JavaScript
├── config/                # Koneksi database dan fungsi aplikasi
├── database/              # SQL database dan seed
├── includes/              # Header dan footer
├── uploads/profiles       # Foto profil (dibuat otomatis)
├── uploads/posts          # Lampiran karya (dibuat otomatis)
├── index.php
├── login.php, register.php, logout.php
├── profile.php, people.php
├── publications.php, publication_detail.php, notifications.php
├── recommendations.php, messages.php, student.php
├── communities.php
└── setup_admin.php        # Hapus setelah membuat admin
```

## 5. Pengujian manual (acceptance test)
1. Import SQL dan pastikan database `skillbridge` berisi tabel.
2. Buka halaman utama; statistik tampil tanpa error.
3. Buat akun mahasiswa dengan email dan NIM unik.
4. Login; coba logout lalu login kembali.
5. Ubah program studi, angkatan, bio, dan daftar keahlian. Pilih foto profil, geser/perbesar pratinjau sampai posisi sesuai, lalu simpan.
6. Buat publikasi dengan kategori dan lampiran PDF/gambar.
7. Buka detail publikasi; lakukan like dan komentar.
8. Buat komunitas; pastikan komunitas tampil di daftar.
9. Login sebagai akun mahasiswa lain dan gabung komunitas.
10. Login admin; buka dashboard dan ubah status akun mahasiswa.
11. Ikuti mahasiswa lain, minta akun tersebut mengikuti balik, lalu pastikan rekomendasi dan tombol pesan pribadi tersedia.
12. Kirim pesan; pastikan akun yang tidak saling mengikuti tidak dapat membuka atau mengirim pesan.
13. Laporkan publikasi sebagai mahasiswa lain; tinjau status atau hapus publikasinya dari `admin/reports.php`.
14. Coba akses `admin/` dengan akun mahasiswa; sistem harus menolak.
15. Periksa login/logout admin, perubahan status akun, dan tindakan moderasi di `admin/audit.php`.
16. Coba unggah file non-gambar/PDF atau file lebih dari 5 MB; sistem harus menolak.

## 6. Catatan ruang lingkup
Versi ini merupakan aplikasi akademik dengan profil, publikasi, komunitas, rekomendasi lokal berbasis pencocokan, pesan privat antarpengguna yang saling mengikuti, moderasi, dan audit tindakan admin. Rekomendasi ini explainable content matching, bukan chatbot generatif atau layanan machine-learning eksternal. Notifikasi diperbarui saat halaman dimuat, bukan real-time. Audit mencatat tindakan admin yang disebutkan di atas, bukan seluruh aktivitas pengguna. Belum semua 170 opsi fitur dalam perencana kontrak tersedia sebagai fitur operasional; perencana membantu menyusun dan memvalidasi rencana, bukan membuktikan implementasi.

## 7. Keamanan dan deployment
- Password disimpan dengan `password_hash()` dan diverifikasi dengan `password_verify()`.
- Query database menggunakan PDO prepared statements.
- Form POST menggunakan token CSRF.
- File upload dibatasi MIME type dan ukuran.
- Sebelum deployment publik: aktifkan HTTPS, nonaktifkan tampilan error PHP, gunakan akun database khusus dengan hak minimum, batasi akses folder uploads, buat backup database, hapus file setup, dan lakukan audit keamanan.


## Pengembangan PBL — versi interaktif
- Dashboard beranda menampilkan feed publikasi, komunitas populer, dan mahasiswa terbaru.
- Direktori mahasiswa mendukung pencarian langsung dan relasi mengikuti/berhenti mengikuti.
- Halaman detail komunitas menyediakan forum diskusi yang hanya dapat dibuat anggota.
- Skema `user_follows` tersedia pada SQL instalasi baru. Database lama harus menjalankan `database/pbl_upgrade.sql` satu kali.


## Pemulihan password

- Halaman pengguna: `forgot_password.php` dan `reset_password.php`.
- Jalankan migrasi `database/verification_codes.sql` satu kali pada database `skillbridge` yang sudah ada.
- Di localhost, bila `config/mail.local.php` belum tersedia, kode ditampilkan melalui notifikasi mode pengembangan. Jangan gunakan mode ini di server publik.
- Untuk pengiriman email sungguhan, salin `config/mail.example.php` menjadi `config/mail.local.php`, isi SMTP (Gmail memerlukan App Password), dan pastikan `base_url` sesuai alamat instalasi. File `mail.local.php` tidak boleh dibagikan.
- Kode berlaku 10 menit, maksimal 5 percobaan, dan permintaan ulang dibatasi 60 detik. Password baru disimpan menggunakan `password_hash()`.
