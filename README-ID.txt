RE:INK NEWS CMS - PANDUAN INSTALASI HOSTINGER

ISI PAKET
- news.php       : halaman berita publik
- admin.php      : login dan panel pengelolaan berita
- data/news.json : penyimpanan berita (otomatis dibuat)
- uploads/       : gambar berita
- .htaccess      : perlindungan file konfigurasi/data

CARA INSTALASI
1. Login ke Hostinger hPanel.
2. Buka Websites > Manage > File Manager.
3. Masuk ke folder public_html (atau folder website RE:INK).
4. Buat backup website sebelum mengunggah file.
5. Upload semua isi ZIP ini ke folder website yang sama dengan index.html.
6. Pastikan folder data dan uploads memiliki permission 755 (jika gagal menyimpan/upload, coba 755; jangan gunakan 777 kecuali diminta support hosting).
7. Buka https://domain-anda.com/admin.php
8. Pada penggunaan pertama, buat username dan password admin. Gunakan password unik minimal 10 karakter.
9. Login, lalu tambah berita. Berita tampil di https://domain-anda.com/news.php

MENGHUBUNGKAN DARI HALAMAN UTAMA
Di index.html, ubah tombol "View All News" menjadi:
<a class="text-link" href="news.php">View All News <b>↗</b></a>

Pada daftar berita di index.html, jika ingin menampilkan semua berita terbaru secara otomatis, pengembang perlu mengubah bagian tersebut menjadi pemanggilan PHP. Cara paling mudah tanpa mengubah index.html menjadi PHP adalah arahkan tombol View All News ke news.php; halaman utama tetap seperti sekarang.

CATATAN
- Website harus menggunakan hosting yang mendukung PHP (Hostinger umumnya mendukung PHP).
- File JSON tidak memerlukan setup MySQL.
- Format gambar yang diterima: JPG, PNG, WEBP, maksimal 5 MB.
- Isi berita saat ini berupa teks biasa; baris baru akan tersimpan, tetapi tampilan detail artikel belum dibuat.
- Untuk keamanan, jangan bagikan URL admin dan password kepada orang lain.
- Setelah setup selesai, jangan hapus config.php karena berisi kredensial admin.
- Jika domain menggunakan folder khusus, unggah semua file ke folder tempat index.html berada.
