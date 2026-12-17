<?php
/**
 * Konfigurasi dan Manajemen Koneksi Database MySQL/MariaDB.
 *
 * File ini mendefinisikan class Database berbasis ekstensi mysqli
 * dengan dukungan charset utf8mb4 serta penanganan error berbasis exception.
 *
 * @package SIMASET\Config
 * @author  SIMASET
 */

declare(strict_types=1);

/**
 * Class Database
 *
 * Mengelola koneksi ke database MySQL/MariaDB menggunakan mysqli
 * untuk lingkungan lokal XAMPP.
 */
class Database
{
    /**
     * Alamat host server database.
     *
     * @var string
     */
    private string $host = 'localhost';

    /**
     * Nama pengguna database XAMPP default.
     *
     * @var string
     */
    private string $username = 'root';

    /**
     * Kata sandi database XAMPP default (kosong).
     *
     * @var string
     */
    private string $password = '';

    /**
     * Nama database aplikasi SIMASET.
     *
     * @var string
     */
    private string $database = 'db_simaset';

    /**
     * Instance koneksi aktif mysqli.
     *
     * @var mysqli|null
     */
    private ?mysqli $conn = null;

    /**
     * Konstruktor class Database.
     *
     * Memungkinkan penyesuaian kredensial koneksi jika dibutuhkan di masa depan,
     * namun tetap menggunakan konfigurasi default XAMPP apabila tidak diberikan.
     *
     * @param string $host     Host server MySQL/MariaDB.
     * @param string $username Username database.
     * @param string $password Password database.
     * @param string $database Nama database tujuan.
     */
    public function __construct(
        string $host = 'localhost',
        string $username = 'root',
        string $password = '',
        string $database = 'db_simaset'
    ) {
        $this->host     = $host;
        $this->username = $username;
        $this->password = $password;
        $this->database = $database;
    }

    /**
     * Membuka atau mengembalikan koneksi mysqli yang aktif.
     *
     * Mengaktifkan pelaporan exception mysqli (MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT)
     * serta mengatur charset koneksi ke utf8mb4.
     *
     * @return mysqli Objek koneksi mysqli yang siap digunakan.
     *
     * @throws RuntimeException Jika koneksi ke server database atau pengaturan charset gagal.
     */
    public function getConnection(): mysqli
    {
        // Jika koneksi sudah tersedia, langsung kembalikan koneksi yang ada
        if ($this->conn instanceof mysqli) {
            return $this->conn;
        }

        // Mengaktifkan mode exception agar setiap error mysqli dapat ditangani secara terstruktur
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            // Membuka koneksi baru ke MySQL/MariaDB
            $connection = new mysqli(
                $this->host,
                $this->username,
                $this->password,
                $this->database
            );

            // Menetapkan charset utf8mb4 untuk keamanan encoding dan dukungan karakter Unicode penuh
            $connection->set_charset('utf8mb4');

            $this->conn = $connection;
            return $this->conn;
        } catch (mysqli_sql_exception $e) {
            // Bungkus exception teknis menjadi RuntimeException dengan pesan ramah pengguna
            throw new RuntimeException(
                'Koneksi ke database gagal. Pastikan layanan MySQL XAMPP aktif dan file database.sql sudah diimpor. Detail: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /**
     * Menutup koneksi mysqli yang sedang aktif jika masih terbuka.
     *
     * @return void
     */
    public function closeConnection(): void
    {
        if ($this->conn instanceof mysqli) {
            $this->conn->close();
            $this->conn = null;
        }
    }
}
