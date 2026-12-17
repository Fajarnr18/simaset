<?php
/**
 * Halaman Ubah (Update) Data Produk SIMASET.
 *
 * Memvalidasi parameter GET `id` dan memastikan data produk tersedia di database.
 * Jika ID tidak valid atau tidak ditemukan (misal: update_produk.php?id=99999),
 * pengguna dialihkan kembali ke index.php dengan popup error SweetAlert2.
 *
 * @package SIMASET
 * @author  SIMASET
 */

declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/models/Produk.php';

/**
 * Melakukan sanitasi output HTML untuk mencegah serangan XSS.
 *
 * @param mixed $value Nilai yang akan ditampilkan ke HTML.
 *
 * @return string String yang aman untuk dirender di HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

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

// 1. Validasi parameter ID dari URL (wajib bilangan bulat positif)
$rawId = $_GET['id'] ?? null;
$id    = filter_var($rawId, FILTER_VALIDATE_INT);

if ($id === false || $id <= 0) {
    redirectWithFlash(
        'error',
        'ID Tidak Valid',
        'Parameter ID produk tidak valid atau tidak disertakan.'
    );
}

$errors     = [];
$namaProduk = '';
$harga      = '';
$stok       = '';

$database = null;
try {
    $database    = new Database();
    $conn        = $database->getConnection();
    $produkModel = new Produk($conn);

    // 2. Pastikan data produk dengan ID tersebut ada di database
    $produk = $produkModel->getById($id);
    if ($produk === null) {
        $database->closeConnection();
        redirectWithFlash(
            'error',
            'Data Tidak Ditemukan',
            "Data produk dengan ID #{$id} tidak ditemukan di database."
        );
    }

    // Isi nilai awal form dari data existing
    $namaProduk = (string) $produk['nama_produk'];
    $harga      = (string) $produk['harga'];
    $stok       = (string) $produk['stok'];

    // 3. Proses pembaruan data ketika form disubmit melalui POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $namaProduk = isset($_POST['nama_produk']) && is_string($_POST['nama_produk']) ? $_POST['nama_produk'] : '';
        $harga      = isset($_POST['harga']) && is_string($_POST['harga']) ? $_POST['harga'] : '';
        $stok       = isset($_POST['stok']) && is_string($_POST['stok']) ? $_POST['stok'] : '';

        // Validasi input sisi server melalui Produk::validateInput()
        $errors = $produkModel->validateInput($namaProduk, $harga, $stok);

        // Lakukan update menggunakan prepared statement jika seluruh validasi lolos
        if (count($errors) === 0) {
            $produkModel->update(
                $id,
                $namaProduk,
                (int) trim($harga),
                (int) trim($stok)
            );
            $database->closeConnection();

            redirectWithFlash(
                'success',
                'Berhasil Diperbarui',
                'Data produk berhasil diperbarui.'
            );
        }
    }
} catch (Throwable $exception) {
    $database?->closeConnection();
    redirectWithFlash(
        'error',
        'Kesalahan Sistem',
        'Terjadi kesalahan saat memuat atau memperbarui data produk: ' . $exception->getMessage()
    );
} finally {
    $database?->closeConnection();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - SIMASET</title>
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
        .brand-logo {
            width: 40px;
            height: 40px;
            object-fit: contain;
            background-color: #ffffff;
            border-radius: 50%;
            padding: 2px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
        }
        .form-card {
            border: 1px solid #dbe4f0;
            border-radius: 0.85rem;
            overflow: hidden;
        }
        .form-card .card-header {
            background: linear-gradient(135deg, var(--navy-dark) 0%, var(--navy-main) 100%);
            color: #ffffff;
            border-bottom: 0;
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
        .form-control:focus {
            border-color: var(--navy-mid);
            box-shadow: 0 0 0 0.2rem rgba(15, 42, 74, 0.2);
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
        <a href="index.php" class="btn btn-outline-light btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
        </a>
    </div>
</nav>

<!-- Konten Form Edit Produk -->
<main class="container py-5 flex-grow-1">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card form-card shadow-sm">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h1 class="h5 fw-bold mb-0">
                        <i class="bi bi-pencil-square me-2"></i>Edit Data Produk
                    </h1>
                    <span class="badge bg-white text-dark">ID #<?= e($id) ?></span>
                </div>
                <div class="card-body p-4">
                    <!-- Ringkasan Error Validasi Server-Side -->
                    <?php if (count($errors) > 0): ?>
                        <div class="alert alert-danger" role="alert">
                            <div class="fw-semibold mb-1">
                                <i class="bi bi-exclamation-circle-fill me-1"></i>Periksa kembali input Anda:
                            </div>
                            <ul class="mb-0 ps-3 small">
                                <?php foreach ($errors as $errorMsg): ?>
                                    <li><?= e($errorMsg) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form id="formUpdateProduk" method="POST" action="update_produk.php?id=<?= e($id) ?>" novalidate>
                        <!-- Input Nama Produk -->
                        <div class="mb-3">
                            <label for="nama_produk" class="form-label fw-semibold">
                                Nama Produk <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control"
                                   id="nama_produk"
                                   name="nama_produk"
                                   maxlength="100"
                                   placeholder="Masukkan nama produk"
                                   value="<?= e($namaProduk) ?>"
                                   required>
                            <div class="invalid-feedback" id="namaProdukFeedback">
                                Nama produk wajib diisi dan tidak boleh hanya berisi spasi.
                            </div>
                        </div>

                        <!-- Input Harga Produk -->
                        <div class="mb-3">
                            <label for="harga" class="form-label fw-semibold">
                                Harga (Rp) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rp</span>
                                <input type="number"
                                       class="form-control"
                                       id="harga"
                                       name="harga"
                                       min="0"
                                       max="2147483647"
                                       step="1"
                                       placeholder="Masukkan harga (bilangan bulat >= 0)"
                                       value="<?= e($harga) ?>"
                                       required>
                                <div class="invalid-feedback" id="hargaFeedback">
                                    Harga harus berupa bilangan bulat minimal 0.
                                </div>
                            </div>
                        </div>

                        <!-- Input Stok Produk -->
                        <div class="mb-4">
                            <label for="stok" class="form-label fw-semibold">
                                Stok <span class="text-danger">*</span>
                            </label>
                            <input type="number"
                                   class="form-control"
                                   id="stok"
                                   name="stok"
                                   min="0"
                                   max="2147483647"
                                   step="1"
                                   placeholder="Masukkan jumlah stok (bilangan bulat >= 0)"
                                   value="<?= e($stok) ?>"
                                   required>
                            <div class="invalid-feedback" id="stokFeedback">
                                Stok harus berupa bilangan bulat minimal 0.
                            </div>
                        </div>

                        <!-- Tombol Aksi -->
                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle me-1"></i>Batal
                            </a>
                            <button type="submit" class="btn btn-navy-secondary">
                                <i class="bi bi-check-circle-fill me-1"></i>Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Footer -->
<footer class="bg-white border-top py-3 mt-auto">
    <div class="container text-center text-muted small">
        &copy; <?= e(date('Y')) ?> <strong>SIMASET</strong> &mdash; Sistem Manajemen Multi-Tabel Sederhana.
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- SweetAlert2 CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form               = document.getElementById('formUpdateProduk');
    const namaProdukInput    = document.getElementById('nama_produk');
    const hargaInput         = document.getElementById('harga');
    const stokInput          = document.getElementById('stok');
    const namaProdukFeedback = document.getElementById('namaProdukFeedback');
    const hargaFeedback      = document.getElementById('hargaFeedback');
    const stokFeedback       = document.getElementById('stokFeedback');

    const MAX_INT = 2147483647;
    // Pola bilangan bulat identik dengan PHP FILTER_VALIDATE_INT (menolak desimal & nol di depan seperti 0100)
    const integerRegex = /^-?(?:0|[1-9]\d*)$/;

    /**
     * Memvalidasi field angka (harga / stok) secara konsisten untuk event input dan submit.
     */
    function validateIntegerField(inputEl, feedbackEl, labelName, allowEmpty) {
        const rawVal = inputEl.value.trim();

        if (inputEl.validity && inputEl.validity.badInput) {
            feedbackEl.textContent = labelName + ' harus berupa bilangan bulat yang valid (bukan teks atau desimal).';
            inputEl.classList.add('is-invalid');
            return false;
        }

        if (rawVal === '') {
            if (allowEmpty) {
                inputEl.classList.remove('is-invalid');
                return true;
            }
            feedbackEl.textContent = labelName + ' wajib diisi.';
            inputEl.classList.add('is-invalid');
            return false;
        }

        if (!integerRegex.test(rawVal)) {
            feedbackEl.textContent = labelName + ' harus berupa bilangan bulat yang valid (bukan teks, desimal, atau awalan nol ganda).';
            inputEl.classList.add('is-invalid');
            return false;
        }

        const parsed = Number(rawVal);
        if (parsed < 0) {
            feedbackEl.textContent = labelName + ' tidak boleh bernilai negatif (minimal 0).';
            inputEl.classList.add('is-invalid');
            return false;
        }
        if (parsed > MAX_INT) {
            feedbackEl.textContent = labelName + ' melebihi batas maksimum nilai integer (2.147.483.647).';
            inputEl.classList.add('is-invalid');
            return false;
        }

        inputEl.classList.remove('is-invalid');
        return true;
    }

    // Validasi real-time saat mengetik angka negatif / invalid pada harga & stok
    hargaInput.addEventListener('input', function () {
        validateIntegerField(hargaInput, hargaFeedback, 'Harga produk', true);
    });
    stokInput.addEventListener('input', function () {
        validateIntegerField(stokInput, stokFeedback, 'Stok produk', true);
    });

    // Validasi sisi klien saat form disubmit
    form.addEventListener('submit', function (event) {
        let isValid = true;
        const namaVal = namaProdukInput.value.trim();

        namaProdukInput.classList.remove('is-invalid');

        if (namaVal === '') {
            namaProdukFeedback.textContent = 'Nama produk wajib diisi dan tidak boleh hanya berisi spasi.';
            namaProdukInput.classList.add('is-invalid');
            isValid = false;
        } else if (namaVal.length > 100) {
            namaProdukFeedback.textContent = 'Nama produk maksimal terdiri dari 100 karakter.';
            namaProdukInput.classList.add('is-invalid');
            isValid = false;
        }

        if (!validateIntegerField(hargaInput, hargaFeedback, 'Harga produk', false)) {
            isValid = false;
        }
        if (!validateIntegerField(stokInput, stokFeedback, 'Stok produk', false)) {
            isValid = false;
        }

        if (!isValid) {
            event.preventDefault();
            event.stopPropagation();
        }
    });

    // Tampilkan notifikasi SweetAlert2 jika terdapat error validasi dari server
    <?php if (count($errors) > 0): ?>
    Swal.fire({
        icon: 'error',
        title: 'Validasi Gagal',
        text: <?= json_encode($errors[0], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
        confirmButtonText: 'Perbaiki',
        confirmButtonColor: '#dc3545'
    });
    <?php endif; ?>
});
</script>
</body>
</html>
