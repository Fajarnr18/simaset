<?php
/**
 * Model Produk untuk pengelolaan data tabel `produk`.
 *
 * Menyediakan operasi CRUD (Create, Read, Update, Delete) serta validasi input
 * menggunakan mysqli Prepared Statements untuk mencegah serangan SQL Injection.
 *
 * @package SIMASET\Models
 * @author  SIMASET
 */

declare(strict_types=1);

/**
 * Class Produk
 *
 * Mengenkapsulasi seluruh interaksi database dan validasi bisnis
 * untuk entitas produk pada database `db_simaset`.
 */
class Produk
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
    private string $table = 'produk';

    /**
     * Nilai maksimum tipe data INT bertanda (signed 32-bit) pada MySQL/MariaDB.
     *
     * @var int
     */
    private const MAX_MYSQL_INT = 2147483647;

    /**
     * Konstruktor class Produk.
     *
     * @param mysqli $db Objek koneksi mysqli yang telah diinisialisasi.
     */
    public function __construct(mysqli $db)
    {
        $this->conn = $db;
    }

    /**
     * Mengambil seluruh data produk yang tersimpan di database.
     *
     * Menggunakan prepared statement untuk konsistensi keamanan DML
     * dan mengurutkan data berdasarkan id_produk secara menaik.
     *
     * @return array<int, array<string, mixed>> Daftar seluruh baris data produk.
     */
    public function getAll(): array
    {
        $sql  = "SELECT id_produk, nama_produk, harga, stok FROM {$this->table} ORDER BY id_produk ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        $result = $stmt->get_result();
        $rows   = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

        $stmt->close();
        return $rows;
    }

    /**
     * Mengambil satu data produk berdasarkan ID.
     *
     * @param int $id ID unik produk (`id_produk`).
     *
     * @return array<string, mixed>|null Data produk jika ditemukan, atau null jika tidak ada.
     */
    public function getById(int $id): ?array
    {
        $sql  = "SELECT id_produk, nama_produk, harga, stok FROM {$this->table} WHERE id_produk = ? LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $row    = $result ? $result->fetch_assoc() : null;

        $stmt->close();
        return $row ?: null;
    }

    /**
     * Memvalidasi data input produk di sisi server (server-side validation).
     *
     * Aturan validasi:
     * - Nama produk, harga, dan stok wajib diisi (tidak boleh kosong atau hanya spasi).
     * - Panjang maksimal nama produk 100 karakter sesuai skema tabel.
     * - Harga dan stok wajib berupa bilangan bulat (FILTER_VALIDATE_INT) dan bernilai >= 0.
     *   Nilai non-angka, desimal, maupun bilangan negatif seperti -1 akan ditolak.
     *
     * @param string $namaProduk Nama produk yang diinputkan.
     * @param mixed  $harga      Nilai mentah harga dari form.
     * @param mixed  $stok       Nilai mentah stok dari form.
     *
     * @return array<int, string> Daftar pesan kesalahan validasi (kosong jika seluruh input valid).
     */
    public function validateInput(string $namaProduk, mixed $harga, mixed $stok): array
    {
        $errors    = [];
        $cleanNama = trim($namaProduk);
        $hargaStr  = trim((string) $harga);
        $stokStr   = trim((string) $stok);

        // Validasi nama produk tidak boleh kosong / hanya spasi
        if ($cleanNama === '') {
            $errors[] = 'Nama produk wajib diisi dan tidak boleh hanya berisi spasi.';
        } elseif (mb_strlen($cleanNama, 'UTF-8') > 100) {
            $errors[] = 'Nama produk maksimal terdiri dari 100 karakter.';
        }

        // Validasi harga: wajib diisi, bilangan bulat valid (FILTER_VALIDATE_INT), dan >= 0
        if ($hargaStr === '') {
            $errors[] = 'Harga produk wajib diisi.';
        } else {
            $validatedHarga = filter_var($hargaStr, FILTER_VALIDATE_INT);
            if ($validatedHarga === false) {
                $errors[] = 'Harga produk harus berupa bilangan bulat yang valid (bukan teks atau desimal).';
            } elseif ($validatedHarga < 0) {
                $errors[] = 'Harga produk tidak boleh bernilai negatif (minimal 0).';
            } elseif ($validatedHarga > self::MAX_MYSQL_INT) {
                $errors[] = 'Harga produk melebihi batas maksimum nilai integer (2.147.483.647).';
            }
        }

        // Validasi stok: wajib diisi, bilangan bulat valid (FILTER_VALIDATE_INT), dan >= 0
        if ($stokStr === '') {
            $errors[] = 'Stok produk wajib diisi.';
        } else {
            $validatedStok = filter_var($stokStr, FILTER_VALIDATE_INT);
            if ($validatedStok === false) {
                $errors[] = 'Stok produk harus berupa bilangan bulat yang valid (bukan teks atau desimal).';
            } elseif ($validatedStok < 0) {
                $errors[] = 'Stok produk tidak boleh bernilai negatif (minimal 0).';
            } elseif ($validatedStok > self::MAX_MYSQL_INT) {
                $errors[] = 'Stok produk melebihi batas maksimum nilai integer (2.147.483.647).';
            }
        }

        return $errors;
    }

    /**
     * Menyimpan data produk baru ke dalam database.
     *
     * Menggunakan prepared statement (`prepare` dan `bind_param`) sehingga karakter
     * berbahaya seperti `' OR '1'='1--` diperlakukan sebagai teks biasa.
     *
     * @param string $namaProduk Nama produk yang sudah divalidasi.
     * @param int    $harga      Harga produk (bilangan bulat >= 0).
     * @param int    $stok       Jumlah stok produk (bilangan bulat >= 0).
     *
     * @return bool True jika data berhasil ditambahkan.
     */
    public function create(string $namaProduk, int $harga, int $stok): bool
    {
        $cleanNama = trim($namaProduk);

        $sql  = "INSERT INTO {$this->table} (nama_produk, harga, stok) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('sii', $cleanNama, $harga, $stok);

        $executed = $stmt->execute();
        $stmt->close();

        return $executed;
    }

    /**
     * Memperbarui data produk berdasarkan ID.
     *
     * @param int    $id         ID produk yang akan diperbarui.
     * @param string $namaProduk Nama baru produk.
     * @param int    $harga      Harga baru produk (bilangan bulat >= 0).
     * @param int    $stok       Stok baru produk (bilangan bulat >= 0).
     *
     * @return bool True jika query pembaruan berhasil dieksekusi.
     */
    public function update(int $id, string $namaProduk, int $harga, int $stok): bool
    {
        $cleanNama = trim($namaProduk);

        $sql  = "UPDATE {$this->table} SET nama_produk = ?, harga = ?, stok = ? WHERE id_produk = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('siii', $cleanNama, $harga, $stok, $id);

        $executed = $stmt->execute();
        $stmt->close();

        return $executed;
    }

    /**
     * Menghapus data produk berdasarkan ID.
     *
     * @param int $id ID produk yang akan dihapus.
     *
     * @return bool True jika minimal satu baris benar-benar terhapus, false jika ID tidak ditemukan.
     */
    public function delete(int $id): bool
    {
        $sql  = "DELETE FROM {$this->table} WHERE id_produk = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $deleted = $stmt->affected_rows > 0;
        $stmt->close();

        return $deleted;
    }
}
