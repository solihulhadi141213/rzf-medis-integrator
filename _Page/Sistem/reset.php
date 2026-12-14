<?php
// Script CLI untuk menghapus database proyek dan mengosongkan nilai konfigurasi .env.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script ini hanya dapat dijalankan melalui CLI.\n");
}

$projectRoot = __DIR__;
$envPath = $projectRoot . DIRECTORY_SEPARATOR . '.env';

if (!is_file($envPath) || !is_readable($envPath)) {
    exit("Gagal: file .env tidak ditemukan atau tidak dapat dibaca.\n");
}
if (!is_writable($envPath)) {
    exit("Gagal: file .env tidak dapat ditulis. Tidak ada perubahan yang dilakukan.\n");
}

$environment = parse_ini_file($envPath, false, INI_SCANNER_RAW);
if (!is_array($environment)) {
    exit("Gagal membaca .env. Tidak ada perubahan yang dilakukan.\n");
}

// APP_ENV harus berasal dari file .env, bukan dari environment proses CLI.
$appEnvironment = strtolower(trim((string) ($environment['APP_ENV'] ?? '')));
if ($appEnvironment !== 'development') {
    exit("Reset dibatalkan: APP_ENV pada .env harus bernilai development.\n");
}

$requiredSettings = ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'];
foreach ($requiredSettings as $setting) {
    if (!array_key_exists($setting, $environment)) {
        exit("Reset dibatalkan: konfigurasi {$setting} tidak ditemukan pada .env.\n");
    }
}

$dbHost = trim((string) $environment['DB_HOST']);
$dbPort = trim((string) $environment['DB_PORT']);
$dbName = trim((string) $environment['DB_NAME']);
$dbUser = (string) $environment['DB_USER'];
$dbPassword = (string) $environment['DB_PASSWORD'];

$validHost = filter_var($dbHost, FILTER_VALIDATE_IP) !== false
    || preg_match('/^(?=.{1,253}$)[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?$/', $dbHost) === 1;
if (!$validHost || !ctype_digit($dbPort) || (int) $dbPort < 1 || (int) $dbPort > 65535) {
    exit("Reset dibatalkan: konfigurasi host atau port database tidak valid.\n");
}
if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName) || trim($dbUser) === '') {
    exit("Reset dibatalkan: nama database atau pengguna database tidak valid.\n");
}

fwrite(STDOUT, "PERINGATAN: database '{$dbName}' akan dihapus dan seluruh nilai .env akan dikosongkan.\n");
fwrite(STDOUT, "Ketik nama database persis untuk melanjutkan: ");
$confirmation = fgets(STDIN);
if ($confirmation === false || trim($confirmation) !== $dbName) {
    exit("Reset dibatalkan.\n");
}

try {
    // Koneksi ke server tanpa memilih database target.
    $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $dbHost, (int) $dbPort);
    $connection = new PDO($dsn, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Nama database sudah dibatasi ke karakter aman sebelum dimasukkan ke identifier SQL.
    $connection->exec('DROP DATABASE IF EXISTS `' . $dbName . '`');

    $envContents = file_get_contents($envPath);
    if ($envContents === false) {
        throw new RuntimeException('File .env tidak dapat dibaca untuk dikosongkan.');
    }

    // Pertahankan nama variabel, komentar, dan baris kosong; kosongkan setiap nilai.
    $lines = preg_split('/(?<=\n)/', $envContents);
    foreach ($lines as &$line) {
        if (preg_match('/^(?:\xEF\xBB\xBF)?\s*[A-Za-z_][A-Za-z0-9_]*\s*=/', $line, $matches)) {
            $lineEnding = preg_match('/\r?\n$/', $line, $ending) ? $ending[0] : '';
            $line = $matches[0] . $lineEnding;
        }
    }
    unset($line);

    if (file_put_contents($envPath, implode('', $lines), LOCK_EX) === false) {
        throw new RuntimeException('Nilai .env tidak dapat dikosongkan.');
    }

    fwrite(STDOUT, "Reset selesai: database '{$dbName}' dihapus dan nilai .env dikosongkan.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "Reset gagal. Periksa koneksi database dan izin file .env.\n");
    exit(1);
}
