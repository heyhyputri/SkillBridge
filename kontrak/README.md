# Perencana Kontrak Proyek Pemrograman Basis Data

Aplikasi lokal untuk menyusun **kontrak proyek berbasis proyek**: rencana pengembangan dan perancangan web kelas perusahaan, lengkap dengan **timeline minggu 10 sampai 16**. Di SkillBridge, masuk ke akun lalu pilih **Kontrak Proyek** pada navbar. Keluarannya berkas PDF lewat tombol cetak peramban.

## Cara memakai (mahasiswa)
1. Masuk ke SkillBridge, lalu pilih **Kontrak Proyek** dari navbar.
2. Isi identitas kelompok di tab **Identitas**. Tombol **Isi ringkasan web SkillBridge** hanya mengisi deskripsi aplikasi, bukan nama kelompok, kelas, nama anggota, atau NIM. Pada tab **Rancangan Web**, tombol **Isi rancangan dari halaman dan tabel SkillBridge** menambahkan rancangan halaman dan tabel yang tersedia pada aplikasi; tinjau dan sesuaikan dengan pekerjaan kelompok.
3. Buka tiap tab fitur (Login, Hak Akses, Data Induk, Transaksi, Laporan, Audit, Logika Basis Data, Kinerja, Kecerdasan Buatan, Layanan dan API, Keamanan, Pengalaman Pengguna, Operasional). **Centang minimal 85 persen fitur pada setiap tab.** Fitur yang bergantung pada fitur lain otomatis ikut tercentang; fitur dasar tidak bisa dilepas selama fitur turunannya masih dipilih.
4. Tiap fitur yang dipilih: tentukan penanggung jawab dan minggu pengerjaan; fitur kompleks (3 poin) wajib punya rencana singkat.
5. Tab **Timeline**: isi tanggal mulai, lalu per minggu isi target, kegiatan rinci (minimal 3; 2 pada minggu 16), risiko, dan bukti demonstrasi. Tombol "Buat kerangka dari fitur kompleks" membantu memulai.
6. Tab **Ringkasan** menampilkan 10 aturan kontrak. Setelah semuanya hijau, centang deklarasi di tab **Kontrak dan Cetak** lalu cetak PDF.

PDF memuat: identitas, rancangan web, rencana fitur tiap tab, **Timeline Proyek (peta jadwal) dan Rencana Mingguan Rinci**, jadwal dan beban anggota, fitur unggulan, pernyataan komitmen dengan tanda tangan, dan lembar verifikasi dosen. Isian kosong tercetak "Belum diisi" dan dokumen diberi tanda **DRAF** sampai semua aturan terpenuhi.

Pekerjaan tersimpan otomatis di peramban yang sedang digunakan, terpisah untuk setiap akun SkillBridge. Data kontrak tidak dikirim ke server; gunakan **Unduh Cadangan JSON** untuk berpindah komputer atau memindahkan isian antaranggota kelompok.

## Untuk dosen: mengatur ambang
Semua angka ada di `assets/catalog.js` (objek `RULES`): persentase minimal per tab, batas beban poin per minggu, jumlah minimal kegiatan, jumlah kata minimal, dan sebagainya. Daftar 170 fitur beserta poin, prasyarat, rentang minggu, dan uji penerimaan juga di berkas itu. Mengubahnya tidak memerlukan pengubahan kode lain; jalankan `node --test tests/*.test.js` setelahnya.

## Pengujian
Jalankan `node --test tests/catalog.test.js` dari folder `kontrak/` untuk memeriksa jumlah fitur/kategori, batas halaman/tabel template, draf kosong, dan satu rencana sintetis lengkap yang harus lulus seluruh 10 aturan. Ekspor PDF menggunakan dialog cetak peramban dan perlu diperiksa secara manual.
