# LIBRA — Aplikasi Perpustakaan Sekolah

Aplikasi pengelolaan katalog buku, anggota, peminjaman beberapa buku dalam satu transaksi, pengembalian, denda, riwayat, dan laporan. Dibuat untuk proyek sekolah menggunakan PHP Native 8+, MySQL/MariaDB, PDO, HTML, CSS, JavaScript, dan Bootstrap 5.

## Instalasi lokal

1. Jalankan Apache dan MySQL dari XAMPP atau gunakan PHP 8+ dan MySQL/MariaDB.
2. Buat database dengan mengimpor file database/libra.sql melalui phpMyAdmin atau terminal MySQL.
3. Sesuaikan kredensial environment DB_HOST, DB_NAME, DB_USER, DB_PASS jika berbeda. Nilai bawaan: 127.0.0.1, libra, root, password kosong.
4. Sesuaikan BASE_URL di config/settings.php dengan alamat pemasangan. Untuk folder htdocs/libra, nilai bawaan /libra sudah sesuai.
5. Buka http://localhost/libra.

## Akun contoh

Akun development (password keduanya password):
- Admin: username admin atau email admin@libra.local
- Anggota: username siswa atau email siswa@libra.local

Ganti password contoh sebelum aplikasi digunakan di luar pengembangan. Password tersimpan sebagai hash.

## Fitur

- Login session dua role, pemeriksaan akses server-side, token CSRF.
- CRUD anggota, buku, kategori; pencarian katalog.
- Keranjang peminjaman multi-buku, batas pinjam 3 eksemplar aktif, jatuh tempo 7 hari.
- Pengembalian dengan kondisi baik/rusak/hilang, denda telat otomatis Rp1.000 per hari dan denda tambahan yang ditentukan admin.
- Riwayat anggota dan admin, status pembayaran denda, laporan dan cetak browser.
- Stok diperbarui dalam transaksi database; kategori/buku dan anggota yang terkait transaksi dilindungi foreign key.

## Struktur utama

- config/: koneksi PDO dan pengaturan.
- includes/: sesi, autentikasi, CSRF, fungsi umum, layout.
- classes/: operasi data sederhana.
- admin/: dashboard dan pengelolaan petugas.
- member/: dashboard, katalog, peminjaman, dan riwayat anggota.
- database/libra.sql: struktur relasional dan data awal.
- assets/: stylesheet dan JavaScript.

Batas pinjam, masa pinjam, denda harian, dan URL aplikasi dapat diubah di config/settings.php.
