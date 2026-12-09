<?php
    require_once __DIR__ . DIRECTORY_SEPARATOR . 'Environment.php';

    // Kelola koneksi PDO dari konfigurasi lokal.
    class Database
    {
        private ?PDO $connection = null;

        public function __construct()
        {
            $this->connect();
        }

        private function connect(): void
        {
            $host = getProjectEnvironmentValue('DB_HOST');
            $database = getProjectEnvironmentValue('DB_NAME');
            $username = getProjectEnvironmentValue('DB_USER');
            $password = getProjectEnvironmentValue('DB_PASSWORD');
            $port = getProjectEnvironmentValue('DB_PORT', '3306');

            if ($host === null || $database === null || $username === null || $password === null) {
                throw new RuntimeException('Konfigurasi koneksi database belum lengkap. Jalankan Installation Wizard.');
            }

            if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
                throw new RuntimeException('Konfigurasi DB_PORT tidak valid.');
            }

            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, (int) $port, $database);

            $this->connection = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);

            // Samakan zona waktu sesi database dengan standar penyimpanan UTC.
            $this->connection->exec("SET time_zone = '+00:00'");
        }

        public function getConnection(): PDO
        {
            if ($this->connection === null) {
                throw new RuntimeException('Koneksi database belum tersedia.');
            }

            return $this->connection;
        }

        public function closeConnection(): void
        {
            $this->connection = null;
        }
    }

    // Sediakan koneksi untuk endpoint yang menggunakan konfigurasi bersama.
    $db = new Database();
    $Conn = $db->getConnection();
?>
