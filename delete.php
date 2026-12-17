<?php
/**
 * Pengendali Penghapusan Data Multi-Tabel (Pengguna & Produk).
 *
 * Memvalidasi parameter GET `table` (whitelist: `pengguna` atau `produk`)
 * dan `id` (bilangan bulat positif). Jika diakses langsung tanpa parameter
 * yang valid atau data tidak ditemukan, pengguna dialihkan kembali ke index.php
 * dengan notifikasi error SweetAlert2 melalui $_SESSION.
 *
 * @package SIMASET
 * @author  SIMASET
 */

declare(strict_types=1);

// Memulai sesi untuk menyimpan pesan flash hasil operasi
session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/models/Pengguna.php';
require_once __DIR__ . '/models/Produk.php';

/**
 * Menyimpan pesan flash ke sesi lalu mengarahkan pengguna ke halaman utama.
 *
 * @param string $type  Jenis ikon SweetAlert2 ('success', 'error', 'warning', 'info').
 * @param string $title Judul notifikasi SweetAlert2.
 * @param string $text  Isi pesan notifikasi SweetAlert2.
 *
 * @return never
 */
function redirectWithFlash(string $type, string $title, string $text): never
{
    $_SESSION['flash'] = [
        'type'  => $type,
        'title' => $title,
        'text'  => $text,
    ];

    header('Location: index.php');
    exit;
}

// 1. Validasi parameter `table` menggunakan daftar putih (whitelist) yang ketat
$allowedTables = ['pengguna', 'produk'];
$table         = isset($_GET['table']) && is_string($_GET['table']) ? trim($_GET['table']) : '';

// 2. Validasi parameter `id` harus berupa bilangan bulat positif (> 0)
$rawId = $_GET['id'] ?? null;
$id    = filter_var($rawId, FILTER_VALIDATE_INT);

if (!in_array($table, $allowedTables, true) || $id === false || $id <= 0) {
    redirectWithFlash(
        'error',
        'Akses Tidak Valid',
        'Parameter tabel atau ID penghapusan tidak valid. Silakan gunakan tombol Hapus pada halaman utama.'
    );
}

// 3. Eksekusi penghapusan data sesuai tabel yang diminta menggunakan prepared statements
$database = null;
try {
    $database = new Database();
    $conn     = $database->getConnection();

    if ($table === 'pengguna') {
        $model     = new Pengguna($conn);
        $labelNama = 'pengguna';
    } else {
        $model     = new Produk($conn);
        $labelNama = 'produk';
    }

    // Pastikan data dengan ID tersebut benar-benar tersedia sebelum dihapus
    $existingData = $model->getById($id);
    if ($existingData === null) {
        $database->closeConnection();
        redirectWithFlash(
            'error',
            'Data Tidak Ditemukan',
            "Data {$labelNama} dengan ID #{$id} tidak ditemukan di database."
        );
    }

    // Jalankan penghapusan data berbasis prepared statement
    $deleted = $model->delete($id);
    $database->closeConnection();

    if ($deleted) {
        redirectWithFlash(
            'success',
            'Berhasil Dihapus',
            "Data {$labelNama} berhasil dihapus dari sistem."
        );
    }

    redirectWithFlash(
        'error',
        'Gagal Menghapus',
        "Data {$labelNama} gagal dihapus. Silakan coba lagi."
    );
} catch (Throwable $exception) {
    $database?->closeConnection();
    redirectWithFlash(
        'error',
        'Kesalahan Sistem',
        'Terjadi kesalahan saat menghapus data: ' . $exception->getMessage()
    );
}
