<?php
/**
 * Halaman Utama SIMASET (Sistem Manajemen Multi-Tabel Sederhana).
 *
 * Menampilkan ringkasan serta dua tabel manajemen data secara responsif
 * dalam satu halaman: Tabel Data Pengguna dan Tabel Data Produk.
 * Mendukung notifikasi flash berbasis $_SESSION menggunakan SweetAlert2
 * serta dialog konfirmasi penghapusan interaktif sebelum mengarahkan ke delete.php.
 *
 * @package SIMASET
 * @author  SIMASET
 */

declare(strict_types=1);

// Memulai sesi untuk membaca notifikasi flash dari operasi Create, Update, atau Delete
session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/models/Pengguna.php';
require_once __DIR__ . '/models/Produk.php';

/**
 * Melakukan sanitasi output HTML untuk mencegah serangan XSS.
 *
 * @param mixed $value Nilai yang akan ditampilkan ke dokumen HTML.
 *
 * @return string String yang aman untuk dirender di HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Ambil dan hapus pesan flash dari sesi jika tersedia (pola Post-Redirect-Get)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Inisialisasi variabel data dan error koneksi
$daftarPengguna = [];
$daftarProduk   = [];
$totalStok      = 0;
$dbError        = null;

$database = null;
try {
    // Membuka koneksi database dan memuat model Pengguna & Produk
    $database = new Database();
    $conn     = $database->getConnection();

    $penggunaModel  = new Pengguna($conn);
    $produkModel    = new Produk($conn);

    // Mengambil seluruh data pengguna dan produk menggunakan prepared statements
    $daftarPengguna = $penggunaModel->getAll();
    $daftarProduk   = $produkModel->getAll();

    // Menghitung total keseluruhan stok produk untuk kartu ringkasan
    foreach ($daftarProduk as $itemProduk) {
        $totalStok += (int) $itemProduk['stok'];
    }
} catch (Throwable $exception) {
    // Menangkap error koneksi/query agar halaman tetap tampil dengan pesan informatif
    $dbError = $exception->getMessage();
} finally {
    $database?->closeConnection();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMASET - Sistem Manajemen Multi-Tabel Sederhana</title>
    <link rel="icon" type="image/png" href="assets/logo-ipwija.png">

    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --navy-dark: #0a192f;
            --navy-main: #0f2a4a;
            --navy-hover: #091d36;
            --navy-mid: #1a3d6b;
            --navy-soft: #e8eff8;
            --teal-dark: #134e5e;
            --teal-hover: #0d3a46;
        }
        body {
            background-color: #eef2f7;
            color: #1e293b;
        }
        .navbar-navy {
            background: linear-gradient(135deg, var(--navy-dark) 0%, var(--navy-mid) 100%);
        }
        .navbar-brand {
            letter-spacing: 0.6px;
        }
        .brand-logo {
            width: 42px;
            height: 42px;
            object-fit: contain;
            background-color: #ffffff;
            border-radius: 50%;
            padding: 2px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
        }
        .text-navy {
            color: var(--navy-main) !important;
        }
        .bg-navy-soft {
            background-color: var(--navy-soft) !important;
            color: var(--navy-main) !important;
        }
        .btn-navy {
            background-color: var(--navy-main);
            border-color: var(--navy-main);
            color: #ffffff;
        }
        .btn-navy:hover,
        .btn-navy:focus {
            background-color: var(--navy-hover);
            border-color: var(--navy-hover);
            color: #ffffff;
        }
        .btn-navy-secondary {
            background-color: var(--teal-dark);
            border-color: var(--teal-dark);
            color: #ffffff;
        }
        .btn-navy-secondary:hover,
        .btn-navy-secondary:focus {
            background-color: var(--teal-hover);
            border-color: var(--teal-hover);
            color: #ffffff;
        }
        .hero-header {
            background: linear-gradient(135deg, #ffffff 0%, #f5f8fc 100%);
            border: 1px solid #dbe4f0;
            border-radius: 0.85rem;
        }
        .stat-card {
            border: 1px solid #dbe4f0;
            border-left: 4px solid var(--navy-main);
            border-radius: 0.75rem;
            transition: transform 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .stat-card.stat-produk {
            border-left-color: var(--teal-dark);
        }
        .stat-card.stat-stok {
            border-left-color: #274c77;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(10, 25, 47, 0.08) !important;
        }
        .table-card {
            border: 1px solid #dbe4f0;
            border-radius: 0.85rem;
            overflow: hidden;
        }
        .table-card .card-header {
            background: linear-gradient(135deg, var(--navy-dark) 0%, var(--navy-main) 100%);
            color: #ffffff;
            border-bottom: 0;
        }
        .table thead th {
            background-color: #f1f5fa;
            color: var(--navy-main);
            font-weight: 600;
            white-space: nowrap;
            border-bottom: 2px solid #d5e0ee;
        }
        .action-col {
            width: 170px;
            white-space: nowrap;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

<!-- Navbar Utama -->
<nav class="navbar navbar-expand-lg navbar-dark navbar-navy shadow-sm py-2">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
            <img src="assets/logo-ipwija.png" alt="Logo Universitas IPWIJA" class="brand-logo">
            <span class="d-flex flex-column lh-sm">
                <span>SIMASET</span>
                <small class="fw-normal text-white-50" style="font-size: 0.7rem;">Universitas IPWIJA</small>
            </span>
        </a>
        <span class="navbar-text text-white-50 small d-none d-md-inline">
            Sistem Manajemen Multi-Tabel Sederhana
        </span>
    </div>
</nav>

<!-- Konten Utama -->
<main class="container py-4 flex-grow-1">
    <!-- Header Halaman & Tombol Aksi Utama (Satu Bagian di Atas) -->
    <div class="hero-header p-4 shadow-sm mb-4">
        <div class="row align-items-center g-3">
            <div class="col-12 col-md-7">
                <h1 class="h3 fw-bold text-navy mb-1">Dashboard Manajemen Data</h1>
                <p class="text-muted mb-0">
                    Kelola data <strong>Pengguna</strong> dan <strong>Produk</strong> secara terpusat dan aman.
                </p>
            </div>
            <div class="col-12 col-md-5 text-md-end">
                <div class="d-inline-flex flex-wrap gap-2">
                    <a href="tambah_pengguna.php" class="btn btn-navy px-3">
                        <i class="bi bi-person-plus-fill me-1"></i>Tambah Pengguna
                    </a>
                    <a href="tambah_produk.php" class="btn btn-navy-secondary px-3">
                        <i class="bi bi-box-seam-fill me-1"></i>Tambah Produk
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Peringatan Error Koneksi Database (Jika Ada) -->
    <?php if ($dbError !== null): ?>
        <div class="alert alert-danger d-flex align-items-start gap-2 shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5 mt-1"></i>
            <div>
                <h2 class="h6 fw-bold mb-1">Terjadi Kesalahan Koneksi Database</h2>
                <p class="mb-0 small"><?= e($dbError) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Kartu Ringkasan Statistik -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-4">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Total Pengguna</div>
                        <div class="fs-3 fw-bold text-navy"><?= e(count($daftarPengguna)) ?></div>
                    </div>
                    <div class="bg-navy-soft rounded-3 p-3">
                        <i class="bi bi-people-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-4">
            <div class="card stat-card stat-produk shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Total Produk</div>
                        <div class="fs-3 fw-bold" style="color: var(--teal-dark);"><?= e(count($daftarProduk)) ?></div>
                    </div>
                    <div class="rounded-3 p-3" style="background-color: #e3f1f4; color: var(--teal-dark);">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-12 col-lg-4">
            <div class="card stat-card stat-stok shadow-sm h-100">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Akumulasi Stok Produk</div>
                        <div class="fs-3 fw-bold" style="color: #274c77;"><?= e(number_format($totalStok, 0, ',', '.')) ?></div>
                    </div>
                    <div class="rounded-3 p-3" style="background-color: #e6eef7; color: #274c77;">
                        <i class="bi bi-stack fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bagian 1: Tabel Data Pengguna -->
    <section class="card table-card shadow-sm mb-4">
        <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-people-fill fs-5"></i>
                <h2 class="h5 fw-bold mb-0">Data Pengguna</h2>
            </div>
            <span class="badge bg-white text-navy px-3 py-2 rounded-pill">
                <?= e(count($daftarPengguna)) ?> Data
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-3" style="width: 70px;">No</th>
                            <th scope="col" style="width: 90px;">ID</th>
                            <th scope="col">Nama Pengguna</th>
                            <th scope="col">Email</th>
                            <th scope="col" class="text-center action-col pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($daftarPengguna) === 0): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                                    Tidak ada data pengguna.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarPengguna as $index => $pengguna): ?>
                                <tr>
                                    <td class="ps-3"><?= e($index + 1) ?></td>
                                    <td><span class="badge text-bg-light border">#<?= e($pengguna['id_pengguna']) ?></span></td>
                                    <td class="fw-medium"><?= e($pengguna['nama']) ?></td>
                                    <td><?= e($pengguna['email']) ?></td>
                                    <td class="text-center pe-3">
                                        <a href="update_pengguna.php?id=<?= e($pengguna['id_pengguna']) ?>"
                                           class="btn btn-warning btn-sm me-1"
                                           title="Edit Pengguna">
                                            <i class="bi bi-pencil-square"></i> Edit
                                        </a>
                                        <button type="button"
                                                class="btn btn-danger btn-sm btn-delete"
                                                data-table="pengguna"
                                                data-id="<?= e($pengguna['id_pengguna']) ?>"
                                                data-label="<?= e($pengguna['nama']) ?>"
                                                title="Hapus Pengguna">
                                            <i class="bi bi-trash-fill"></i> Hapus
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Bagian 2: Tabel Data Produk -->
    <section class="card table-card shadow-sm mb-2">
        <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-box-seam-fill fs-5"></i>
                <h2 class="h5 fw-bold mb-0">Data Produk</h2>
            </div>
            <span class="badge bg-white text-navy px-3 py-2 rounded-pill">
                <?= e(count($daftarProduk)) ?> Data
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-3" style="width: 70px;">No</th>
                            <th scope="col" style="width: 90px;">ID</th>
                            <th scope="col">Nama Produk</th>
                            <th scope="col" class="text-end">Harga</th>
                            <th scope="col" class="text-center">Stok</th>
                            <th scope="col" class="text-center action-col pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($daftarProduk) === 0): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                                    Tidak ada data produk.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($daftarProduk as $index => $produk): ?>
                                <tr>
                                    <td class="ps-3"><?= e($index + 1) ?></td>
                                    <td><span class="badge text-bg-light border">#<?= e($produk['id_produk']) ?></span></td>
                                    <td class="fw-medium"><?= e($produk['nama_produk']) ?></td>
                                    <td class="text-end">Rp <?= e(number_format((int) $produk['harga'], 0, ',', '.')) ?></td>
                                    <td class="text-center">
                                        <?php $stokNilai = (int) $produk['stok']; ?>
                                        <span class="badge <?= $stokNilai > 0 ? 'text-bg-success' : 'text-bg-secondary' ?>">
                                            <?= e(number_format($stokNilai, 0, ',', '.')) ?>
                                        </span>
                                    </td>
                                    <td class="text-center pe-3">
                                        <a href="update_produk.php?id=<?= e($produk['id_produk']) ?>"
                                           class="btn btn-warning btn-sm me-1"
                                           title="Edit Produk">
                                            <i class="bi bi-pencil-square"></i> Edit
                                        </a>
                                        <button type="button"
                                                class="btn btn-danger btn-sm btn-delete"
                                                data-table="produk"
                                                data-id="<?= e($produk['id_produk']) ?>"
                                                data-label="<?= e($produk['nama_produk']) ?>"
                                                title="Hapus Produk">
                                            <i class="bi bi-trash-fill"></i> Hapus
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>

<!-- Footer -->
<footer class="bg-white border-top py-3 mt-auto">
    <div class="container text-center text-muted small">
        &copy; <?= e(date('Y')) ?> <strong>SIMASET</strong> &mdash; Sistem Manajemen Multi-Tabel Sederhana (PHP Native OOP &amp; MySQLi).
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- SweetAlert2 CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Tampilkan popup notifikasi SweetAlert2 jika terdapat flash message di sesi
    <?php if (is_array($flash) && isset($flash['type'], $flash['title'], $flash['text'])): ?>
    Swal.fire({
        icon: <?= json_encode((string) $flash['type'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
        title: <?= json_encode((string) $flash['title'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
        text: <?= json_encode((string) $flash['text'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
        confirmButtonText: 'OK',
        confirmButtonColor: '#0f2a4a'
    });
    <?php endif; ?>

    // 2. Pasang event listener konfirmasi SweetAlert2 pada setiap tombol Hapus
    document.querySelectorAll('.btn-delete').forEach(function (button) {
        button.addEventListener('click', function () {
            const table = this.dataset.table;
            const id    = this.dataset.id;
            const label = this.dataset.label;
            const entityName = table === 'pengguna' ? 'pengguna' : 'produk';

            Swal.fire({
                title: 'Konfirmasi Penghapusan',
                text: 'Apakah Anda yakin ingin menghapus data ' + entityName + ' "' + label + '"? Tindakan ini tidak dapat dibatalkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then(function (result) {
                if (result.isConfirmed) {
                    const targetUrl = 'delete.php?table=' + encodeURIComponent(table) + '&id=' + encodeURIComponent(id);
                    window.location.href = targetUrl;
                }
            });
        });
    });
});
</script>
</body>
</html>
