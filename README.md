# SIMASET — Sistem Manajemen Multi-Tabel Sederhana

Aplikasi web manajemen data multi-tabel (**Pengguna** dan **Produk**) berbasis **PHP Native (OOP)** dan **MySQL/MariaDB (`mysqli`)** dengan antarmuka responsif **Bootstrap 5** bertema biru tua (*navy*) dan notifikasi interaktif **SweetAlert2**.

## Fitur Utama
- **CRUD Multi-Tabel:** Tambah, tampil, ubah, dan hapus data untuk tabel `pengguna` dan `produk` dalam satu dashboard terpusat.
- **Keamanan Prepared Statements:** Seluruh query DML (`SELECT`, `INSERT`, `UPDATE`, `DELETE`) menggunakan `mysqli::prepare()` dan `bind_param()` untuk mencegah SQL Injection.
- **Validasi Ganda (Client-Side & Server-Side):**
  - Semua field wajib diisi (tidak boleh kosong / hanya spasi).
  - Nama pengguna hanya menerima huruf dan spasi (menolak angka & simbol).
  - Validasi format email (`FILTER_VALIDATE_EMAIL`) serta pencegahan email duplikat (`UNIQUE`).
  - Validasi `harga` dan `stok` produk wajib bilangan bulat (`FILTER_VALIDATE_INT`) bernilai `>= 0`.
  - Sanitasi output HTML dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` untuk mencegah XSS.
- **Error Handling URL Langsung:** Penanganan akses langsung ke `delete.php` tanpa parameter valid maupun `update_pengguna.php` / `update_produk.php` dengan ID yang tidak ada di database.
- **Notifikasi & Konfirmasi Interaktif:** Popup **SweetAlert2** berbasis `$_SESSION` untuk setiap aksi berhasil/gagal serta dialog konfirmasi penghapusan (`"Ya, Hapus!"` / `"Batal"`).

## Struktur Folder
```text
.
├── assets/
│   └── logo-ipwija.png
├── config/
│   └── Database.php
├── models/
│   ├── Pengguna.php
│   └── Produk.php
├── database.sql
├── index.php
├── tambah_pengguna.php
├── update_pengguna.php
├── tambah_produk.php
├── update_produk.php
├── delete.php
├── .gitignore
└── README.md
```

## Cara Menjalankan (XAMPP)
1. Letakkan proyek ini di dalam direktori `C:\xampp\htdocs\ujikom` (atau `C:\xampp\htdocs\simaset`).
2. Aktifkan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Impor file `database.sql` melalui phpMyAdmin (`http://localhost/phpmyadmin`) untuk membuat database `db_simaset` beserta tabel `pengguna` dan `produk`.
4. Buka aplikasi melalui browser di `http://localhost/ujikom/`.
