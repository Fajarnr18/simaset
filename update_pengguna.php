<?php
/**
 * Halaman Ubah (Update) Data Pengguna SIMASET.
 *
 * Memvalidasi parameter GET `id` dan memastikan data pengguna tersedia di database.
 * Jika ID tidak valid atau tidak ditemukan (misal: update_pengguna.php?id=99999),
 * pengguna dialihkan kembali ke index.php dengan popup error SweetAlert2.
 *
 * @package SIMASET
 * @author  SIMASET
 */

declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/models/Pengguna.php';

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
        'Parameter ID pengguna tidak valid atau tidak disertakan.'
    );
}

$errors = [];
$nama   = '';
$email  = '';

$database = null;
try {
    $database      = new Database();
    $conn          = $database->getConnection();
    $penggunaModel = new Pengguna($conn);

    // 2. Pastikan data pengguna dengan ID tersebut ada di database
    $pengguna = $penggunaModel->getById($id);
    if ($pengguna === null) {
        $database->closeConnection();
        redirectWithFlash(
            'error',
            'Data Tidak Ditemukan',
            "Data pengguna dengan ID #{$id} tidak ditemukan di database."
        );
    }

    // Isi nilai awal form dari data existing
    $nama  = (string) $pengguna['nama'];
    $email = (string) $pengguna['email'];

    // 3. Proses pembaruan data ketika form disubmit melalui POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nama  = isset($_POST['nama']) && is_string($_POST['nama']) ? $_POST['nama'] : '';
        $email = isset($_POST['email']) && is_string($_POST['email']) ? $_POST['email'] : '';

        // Validasi input sisi server melalui Pengguna::validateInput()
        $errors = $penggunaModel->validateInput($nama, $email);

        // Periksa apakah email sudah digunakan pengguna lain (kecualikan ID saat ini)
        if (count($errors) === 0 && $penggunaModel->isEmailExists($email, $id)) {
            $errors[] = 'Alamat email tersebut sudah digunakan oleh pengguna lain.';
        }

        // Lakukan update menggunakan prepared statement jika seluruh validasi lolos
        if (count($errors) === 0) {
            try {
                $penggunaModel->update($id, $nama, $email);
                $database->closeConnection();

                redirectWithFlash(
                    'success',
                    'Berhasil Diperbarui',
                    'Data pengguna berhasil diperbarui.'
                );
            } catch (InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            }
        }
    }
} catch (Throwable $exception) {
    $database?->closeConnection();
    redirectWithFlash(
        'error',
        'Kesalahan Sistem',
        'Terjadi kesalahan saat memuat atau memperbarui data pengguna: ' . $exception->getMessage()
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
    <title>Edit Pengguna - SIMASET</title>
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

<!-- Konten Form Edit Pengguna -->
<main class="container py-5 flex-grow-1">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card form-card shadow-sm">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h1 class="h5 fw-bold mb-0">
                        <i class="bi bi-pencil-square me-2"></i>Edit Data Pengguna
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

                    <form id="formUpdatePengguna" method="POST" action="update_pengguna.php?id=<?= e($id) ?>" novalidate>
                        <!-- Input Nama Pengguna -->
                        <div class="mb-3">
                            <label for="nama" class="form-label fw-semibold">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control"
                                   id="nama"
                                   name="nama"
                                   maxlength="100"
                                   pattern="[A-Za-zÀ-ÿ\s]+"
                                   placeholder="Masukkan nama lengkap pengguna (hanya huruf)"
                                   value="<?= e($nama) ?>"
                                   required>
                            <div class="invalid-feedback" id="namaFeedback">
                                Nama pengguna wajib diisi dan hanya boleh berisi huruf serta spasi (bukan angka).
                            </div>
                        </div>

                        <!-- Input Email Pengguna -->
                        <div class="mb-4">
                            <label for="email" class="form-label fw-semibold">
                                Alamat Email <span class="text-danger">*</span>
                            </label>
                            <input type="email"
                                   class="form-control"
                                   id="email"
                                   name="email"
                                   maxlength="100"
                                   placeholder="contoh: pengguna@domain.com"
                                   value="<?= e($email) ?>"
                                   required>
                            <div class="invalid-feedback" id="emailFeedback">
                                Masukkan alamat email yang valid (contoh: nama@domain.com).
                            </div>
                        </div>

                        <!-- Tombol Aksi -->
                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle me-1"></i>Batal
                            </a>
                            <button type="submit" class="btn btn-navy">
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
    const form          = document.getElementById('formUpdatePengguna');
    const namaInput     = document.getElementById('nama');
    const emailInput    = document.getElementById('email');
    const namaFeedback  = document.getElementById('namaFeedback');
    const emailFeedback = document.getElementById('emailFeedback');

    // Pola nama hanya huruf Unicode & spasi (identik dengan PHP /\p{L}/u) serta email standar bertitik
    const strictNameRegex  = /^[\p{L}\s]+$/u;
    const strictEmailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    // Peringatan langsung saat pengguna mengetik angka/simbol pada Nama Lengkap
    namaInput.addEventListener('input', function () {
        const val = namaInput.value.trim();
        if (val !== '' && !strictNameRegex.test(val)) {
            namaFeedback.textContent = 'Nama pengguna hanya boleh berisi huruf dan spasi (tidak boleh mengandung angka atau simbol).';
            namaInput.classList.add('is-invalid');
        } else {
            namaInput.classList.remove('is-invalid');
        }
    });

    // Validasi sisi klien saat form disubmit
    form.addEventListener('submit', function (event) {
        let isValid = true;
        const namaVal  = namaInput.value.trim();
        const emailVal = emailInput.value.trim();

        namaInput.classList.remove('is-invalid');
        emailInput.classList.remove('is-invalid');

        if (namaVal === '') {
            namaFeedback.textContent = 'Nama pengguna wajib diisi dan tidak boleh hanya berisi spasi.';
            namaInput.classList.add('is-invalid');
            isValid = false;
        } else if (namaVal.length > 100) {
            namaFeedback.textContent = 'Nama pengguna maksimal terdiri dari 100 karakter.';
            namaInput.classList.add('is-invalid');
            isValid = false;
        } else if (!strictNameRegex.test(namaVal)) {
            namaFeedback.textContent = 'Nama pengguna hanya boleh berisi huruf dan spasi (tidak boleh mengandung angka atau simbol).';
            namaInput.classList.add('is-invalid');
            isValid = false;
        }

        if (emailVal === '') {
            emailFeedback.textContent = 'Alamat email wajib diisi dan tidak boleh hanya berisi spasi.';
            emailInput.classList.add('is-invalid');
            isValid = false;
        } else if (emailVal.length > 100) {
            emailFeedback.textContent = 'Alamat email maksimal terdiri dari 100 karakter.';
            emailInput.classList.add('is-invalid');
            isValid = false;
        } else if (!strictEmailRegex.test(emailVal)) {
            emailFeedback.textContent = 'Format email tidak valid. Contoh format yang benar: nama@domain.com.';
            emailInput.classList.add('is-invalid');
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
