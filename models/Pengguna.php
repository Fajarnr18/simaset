<?php
/**
 * Model Pengguna untuk pengelolaan data tabel `pengguna`.
 *
 * Menyediakan operasi CRUD (Create, Read, Update, Delete) serta validasi input
 * menggunakan mysqli Prepared Statements untuk mencegah serangan SQL Injection.
 *
 * @package SIMASET\Models
 * @author  SIMASET
 */

declare(strict_types=1);

/**
 * Class Pengguna
 *
 * Mengenkapsulasi seluruh interaksi database dan validasi bisnis
 * untuk entitas pengguna pada database `db_simaset`.
 */
class Pengguna
{
    /**
     * Instance koneksi aktif mysqli.
     *
     * @var mysqli
     */
    private mysqli $conn;

    /**
     * Nama tabel database yang dikelola oleh model ini.
     *
     * @var string
     */
    private string $table = 'pengguna';

    /**
     * Konstruktor class Pengguna.
     *
     * @param mysqli $db Objek koneksi mysqli yang telah diinisialisasi.
     */
    public function __construct(mysqli $db)
    {
        $this->conn = $db;
    }

    /**
     * Mengambil seluruh data pengguna yang tersimpan di database.
     *
     * Menggunakan prepared statement untuk konsistensi keamanan DML
     * dan mengurutkan data berdasarkan id_pengguna secara menaik.
     *
     * @return array<int, array<string, mixed>> Daftar seluruh baris data pengguna.
     */
    public function getAll(): array
    {
        $sql  = "SELECT id_pengguna, nama, email FROM {$this->table} ORDER BY id_pengguna ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        $result = $stmt->get_result();
        $rows   = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

        $stmt->close();
        return $rows;
    }

    /**
     * Mengambil satu data pengguna berdasarkan ID.
     *
     * @param int $id ID unik pengguna (`id_pengguna`).
     *
     * @return array<string, mixed>|null Data pengguna jika ditemukan, atau null jika tidak ada.
     */
    public function getById(int $id): ?array
    {
        $sql  = "SELECT id_pengguna, nama, email FROM {$this->table} WHERE id_pengguna = ? LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $row    = $result ? $result->fetch_assoc() : null;

        $stmt->close();
        return $row ?: null;
    }

    /**
     * Memeriksa apakah alamat email sudah terdaftar pada tabel pengguna.
     *
     * Berguna untuk mencegah duplikasi email (constraint UNIQUE) saat proses
     * tambah maupun ubah data pengguna.
     *
     * @param string   $email     Alamat email yang akan diperiksa.
     * @param int|null $excludeId ID pengguna yang dikecualikan (digunakan saat update).
     *
     * @return bool True jika email sudah digunakan oleh baris lain, false jika belum.
     */
    public function isEmailExists(string $email, ?int $excludeId = null): bool
    {
        $cleanEmail = trim($email);

        if ($excludeId !== null) {
            $sql  = "SELECT id_pengguna FROM {$this->table} WHERE email = ? AND id_pengguna <> ? LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('si', $cleanEmail, $excludeId);
        } else {
            $sql  = "SELECT id_pengguna FROM {$this->table} WHERE email = ? LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('s', $cleanEmail);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result !== false && $result->num_rows > 0;

        $stmt->close();
        return $exists;
    }

    /**
     * Memvalidasi data input pengguna di sisi server (server-side validation).
     *
     * Aturan validasi:
     * - Nama dan email wajib diisi (tidak boleh kosong atau hanya spasi).
     * - Nama pengguna hanya boleh berisi huruf dan spasi (menolak angka/simbol).
     * - Panjang maksimal nama dan email masing-masing 100 karakter sesuai skema tabel.
     * - Format email wajib valid menurut FILTER_VALIDATE_EMAIL (menolak misal: Wawan@ipwija).
     *
     * @param string $nama  Nama lengkap pengguna.
     * @param string $email Alamat email pengguna.
     *
     * @return array<int, string> Daftar pesan kesalahan validasi (kosong jika seluruh input valid).
     */
    public function validateInput(string $nama, string $email): array
    {
        $errors     = [];
        $cleanNama  = trim($nama);
        $cleanEmail = trim($email);

        // Validasi nama tidak boleh kosong / hanya spasi, maksimal 100 karakter, dan hanya boleh huruf & spasi
        if ($cleanNama === '') {
            $errors[] = 'Nama pengguna wajib diisi dan tidak boleh hanya berisi spasi.';
        } elseif (mb_strlen($cleanNama, 'UTF-8') > 100) {
            $errors[] = 'Nama pengguna maksimal terdiri dari 100 karakter.';
        } elseif (!preg_match('/^[\p{L}\s]+$/u', $cleanNama)) {
            $errors[] = 'Nama pengguna hanya boleh berisi huruf dan spasi (tidak boleh mengandung angka atau simbol).';
        }

        // Validasi email tidak boleh kosong dan wajib sesuai format standar email
        if ($cleanEmail === '') {
            $errors[] = 'Alamat email wajib diisi dan tidak boleh hanya berisi spasi.';
        } elseif (mb_strlen($cleanEmail, 'UTF-8') > 100) {
            $errors[] = 'Alamat email maksimal terdiri dari 100 karakter.';
        } elseif (filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Format email tidak valid. Contoh format yang benar: nama@domain.com.';
        }

        return $errors;
    }

    /**
     * Menyimpan data pengguna baru ke dalam database.
     *
     * Menggunakan prepared statement (`prepare` dan `bind_param`) sehingga karakter
     * berbahaya seperti `' OR '1'='1--` diperlakukan sebagai string biasa.
     *
     * @param string $nama  Nama pengguna yang sudah divalidasi.
     * @param string $email Email pengguna yang sudah divalidasi.
     *
     * @return bool True jika data berhasil ditambahkan.
     *
     * @throws InvalidArgumentException Jika email sudah terdaftar (duplikat UNIQUE).
     */
    public function create(string $nama, string $email): bool
    {
        $cleanNama  = trim($nama);
        $cleanEmail = trim($email);

        $sql  = "INSERT INTO {$this->table} (nama, email) VALUES (?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ss', $cleanNama, $cleanEmail);

        try {
            $executed = $stmt->execute();
            $stmt->close();
            return $executed;
        } catch (mysqli_sql_exception $e) {
            $stmt->close();

            // Kode error MySQL 1062 = Duplicate entry untuk kolom UNIQUE email
            if ((int) $e->getCode() === 1062) {
                throw new InvalidArgumentException('Alamat email tersebut sudah terdaftar. Silakan gunakan email lain.');
            }

            throw $e;
        }
    }

    /**
     * Memperbarui data pengguna berdasarkan ID.
     *
     * @param int    $id    ID pengguna yang akan diperbarui.
     * @param string $nama  Nama baru pengguna.
     * @param string $email Email baru pengguna.
     *
     * @return bool True jika query pembaruan berhasil dieksekusi.
     *
     * @throws InvalidArgumentException Jika email baru bentrok dengan pengguna lain.
     */
    public function update(int $id, string $nama, string $email): bool
    {
        $cleanNama  = trim($nama);
        $cleanEmail = trim($email);

        $sql  = "UPDATE {$this->table} SET nama = ?, email = ? WHERE id_pengguna = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ssi', $cleanNama, $cleanEmail, $id);

        try {
            $executed = $stmt->execute();
            $stmt->close();
            return $executed;
        } catch (mysqli_sql_exception $e) {
            $stmt->close();

            // Kode error MySQL 1062 = Duplicate entry untuk kolom UNIQUE email
            if ((int) $e->getCode() === 1062) {
                throw new InvalidArgumentException('Alamat email tersebut sudah digunakan oleh pengguna lain.');
            }

            throw $e;
        }
    }

    /**
     * Menghapus data pengguna berdasarkan ID.
     *
     * @param int $id ID pengguna yang akan dihapus.
     *
     * @return bool True jika minimal satu baris benar-benar terhapus, false jika ID tidak ditemukan.
     */
    public function delete(int $id): bool
    {
        $sql  = "DELETE FROM {$this->table} WHERE id_pengguna = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $deleted = $stmt->affected_rows > 0;
        $stmt->close();

        return $deleted;
    }
}
