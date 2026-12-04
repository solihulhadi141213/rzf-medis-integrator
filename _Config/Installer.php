<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Environment.php';

// Validasi variabel yang wajib tersedia untuk menjalankan aplikasi.
function installerRequiredEnvironmentKeys(): array
{
    return [
        'APP_ENV', 'APP_DEBUG', 'APP_URL', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER',
        'DB_PASSWORD', 'CORS_ALLOWED_ORIGINS', 'RATE_LIMIT_MAX_HIT', 'RATE_LIMIT_WINDOW',
    ];
}

// Baca file environment tanpa mengirim nilainya ke output.
function installerReadEnvironmentFile(): array
{
    $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    $values = is_file($envPath) ? parse_ini_file($envPath, false, INI_SCANNER_RAW) : [];

    return is_array($values) ? $values : [];
}

// Buat koneksi administrative ke server tanpa memilih database.
function installerConnectToServer(array $settings): PDO
{
    $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $settings['DB_HOST'], $settings['DB_PORT']);

    return new PDO($dsn, $settings['DB_USER'], $settings['DB_PASSWORD'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

// Periksa apakah database target belum memiliki tabel aplikasi.
function installerGetDatabaseTables(PDO $serverConnection, string $databaseName): array
{
    $statement = $serverConnection->prepare(
        'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = :database_name'
    );
    $statement->execute([':database_name' => $databaseName]);

    return array_column($statement->fetchAll(), 'TABLE_NAME');
}

// Import dump skema sebagai rangkaian perintah PDO tunggal.
function installerImportSchema(PDO $connection): void
{
    $schemaPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'DB' . DIRECTORY_SEPARATOR . 'schema.sql';
    $schemaSql = is_file($schemaPath) ? file_get_contents($schemaPath) : false;

    if ($schemaSql === false) {
        throw new RuntimeException('File DB/schema.sql tidak dapat dibaca.');
    }

    $statements = preg_split('/;\s*(?=\r?\n|$)/', $schemaSql);

    foreach ($statements as $statement) {
        $statement = trim($statement);

        if ($statement !== '') {
            $connection->exec($statement);
        }
    }
}

// Buat level Admin serta akun administrator pertama pada database baru.
function installerCreateInitialAdmin(PDO $connection, string $name, string $email, string $password): void
{
    $name = trim($name);
    $email = trim($email);

    if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new InvalidArgumentException('Nama administrator dan alamat email yang valid wajib diisi.');
    }
    if (mb_strlen($password) < 12) {
        throw new InvalidArgumentException('Password administrator minimal 12 karakter.');
    }

    $connection->beginTransaction();

    try {
        if ((int) $connection->query('SELECT COUNT(*) FROM account')->fetchColumn() > 0) {
            throw new RuntimeException('Database sudah memiliki akun. Wizard tidak akan menambahkan akun awal lagi.');
        }

        $levelStatement = $connection->prepare(
            'INSERT INTO account_level (level_name, level_description) VALUES (:level_name, :level_description)'
        );
        $levelStatement->execute([
            ':level_name' => 'Admin',
            ':level_description' => 'Administrator awal dengan akses pengelolaan aplikasi.',
        ]);
        $levelId = (int) $connection->lastInsertId();

        $accountStatement = $connection->prepare(
            "INSERT INTO account (id_account_level, name, email, password, status, createdDate)\n" .
            "VALUES (:level_id, :name, :email, :password, '1', :created_date)"
        );
        $accountStatement->execute([
            ':level_id' => $levelId,
            ':name' => $name,
            ':email' => $email,
            ':password' => password_hash($password, PASSWORD_DEFAULT),
            ':created_date' => gmdate('Y-m-d H:i:s'),
        ]);

        $connection->commit();
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }

        throw $exception;
    }
}

// Simpan konfigurasi lokal dengan format dotenv dan tanpa menampilkan rahasia.
function installerWriteEnvironmentFile(array $settings): void
{
    $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    $contents = "# Dibuat melalui Installation Wizard. Jangan commit file ini.\n";

    foreach ($settings as $key => $value) {
        $escapedValue = str_replace(["\\", '"', "\r", "\n"], ["\\\\", '\\"', '\\r', '\\n'], (string) $value);
        $contents .= $key . '="' . $escapedValue . "\"\n";
    }

    if (file_put_contents($envPath, $contents, LOCK_EX) === false) {
        throw new RuntimeException('File .env tidak dapat dibuat. Pastikan folder project dapat ditulis oleh web server.');
    }

    if (DIRECTORY_SEPARATOR !== '\\') {
        @chmod($envPath, 0600);
    }
}

// Periksa kesiapan instalasi berdasarkan konfigurasi dan tabel inti.
function installerGetStatus(): array
{
    $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    $envValues = installerReadEnvironmentFile();
    $missingKeys = array_values(array_filter(
        installerRequiredEnvironmentKeys(),
        static fn(string $key): bool => !array_key_exists($key, $envValues)
    ));

    if (!is_file($envPath) || $missingKeys !== []) {
        return ['ready' => false, 'mode' => 'configure', 'message' => 'Konfigurasi .env belum lengkap.'];
    }

    try {
        $server = installerConnectToServer($envValues);
        $tables = installerGetDatabaseTables($server, $envValues['DB_NAME']);
        $requiredTables = ['account', 'account_level', 'service_feature'];
        $schemaExists = count(array_intersect($requiredTables, $tables)) === count($requiredTables);

        if (!$schemaExists) {
            return [
                'ready' => false,
                'mode' => $tables === [] ? 'install' : 'blocked',
                'message' => $tables === []
                    ? 'Database kosong dan siap dipasangi skema.'
                    : 'Database berisi tabel, tetapi skema aplikasi belum lengkap. Wizard tidak akan menghapus atau menimpa tabel.',
            ];
        }

        $connection = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $envValues['DB_HOST'], $envValues['DB_PORT'], $envValues['DB_NAME']),
            $envValues['DB_USER'],
            $envValues['DB_PASSWORD'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $accountCount = (int) $connection->query('SELECT COUNT(*) FROM account')->fetchColumn();

        if ($accountCount === 0) {
            return ['ready' => false, 'mode' => 'admin', 'message' => 'Skema tersedia. Buat akun administrator pertama untuk menyelesaikan instalasi.'];
        }

        return ['ready' => true, 'mode' => 'complete', 'message' => 'Aplikasi siap digunakan.'];
    } catch (Throwable $exception) {
        return ['ready' => false, 'mode' => 'configure', 'message' => 'Koneksi database belum berhasil. Periksa konfigurasi pada wizard.'];
    }
}

// Proses pemasangan hanya pada database kosong dan hentikan proses bila skema sudah ada.
function installerRun(array $formData): void
{
    $currentEnvironment = installerReadEnvironmentFile();
    $name = trim((string) ($formData['admin_name'] ?? ''));
    $email = trim((string) ($formData['admin_email'] ?? ''));
    $password = (string) ($formData['admin_password'] ?? '');
    $confirmPassword = (string) ($formData['admin_password_confirm'] ?? '');
    $host = trim((string) ($formData['db_host'] ?? $currentEnvironment['DB_HOST'] ?? ''));
    $port = trim((string) ($formData['db_port'] ?? $currentEnvironment['DB_PORT'] ?? '3306'));
    $databaseName = trim((string) ($formData['db_name'] ?? $currentEnvironment['DB_NAME'] ?? ''));
    $dbUser = trim((string) ($formData['db_user'] ?? $currentEnvironment['DB_USER'] ?? ''));
    $dbPassword = array_key_exists('db_password', $formData)
        ? (string) $formData['db_password']
        : (string) ($currentEnvironment['DB_PASSWORD'] ?? '');
    if ($dbPassword === '' && isset($currentEnvironment['DB_PASSWORD'])) {
        $dbPassword = (string) $currentEnvironment['DB_PASSWORD'];
    }
    $appUrl = rtrim(trim((string) ($formData['app_url'] ?? $currentEnvironment['APP_URL'] ?? 'http://localhost')), '/');
    $allowedOrigins = trim((string) ($formData['cors_allowed_origins'] ?? $currentEnvironment['CORS_ALLOWED_ORIGINS'] ?? ''));
    $maxHits = trim((string) ($formData['rate_limit_max_hit'] ?? '5'));
    $window = trim((string) ($formData['rate_limit_window'] ?? '60'));

    if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new InvalidArgumentException('Nama administrator dan alamat email yang valid wajib diisi.');
    }
    if (mb_strlen($password) < 12 || $password !== $confirmPassword) {
        throw new InvalidArgumentException('Password harus sama dengan konfirmasi dan minimal 12 karakter.');
    }
    $validHost = filter_var($host, FILTER_VALIDATE_IP) !== false
        || preg_match('/^(?=.{1,253}$)[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?$/', $host) === 1;

    if (!$validHost || $dbUser === '' || !ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
        throw new InvalidArgumentException('Host, port, dan pengguna database harus diisi dengan benar.');
    }
    if (!preg_match('/^[A-Za-z0-9_]+$/', $databaseName)) {
        throw new InvalidArgumentException('Nama database hanya boleh berisi huruf, angka, dan garis bawah.');
    }
    if (filter_var($appUrl, FILTER_VALIDATE_URL) === false || !in_array(parse_url($appUrl, PHP_URL_SCHEME), ['http', 'https'], true)) {
        throw new InvalidArgumentException('URL aplikasi harus menggunakan skema http atau https.');
    }
    if (!ctype_digit($maxHits) || (int) $maxHits < 1 || !ctype_digit($window) || (int) $window < 1) {
        throw new InvalidArgumentException('Batas request dan jendela waktu harus berupa bilangan bulat positif.');
    }

    $settings = [
        'APP_ENV' => 'production',
        'APP_DEBUG' => 'false',
        'APP_URL' => $appUrl,
        'DB_HOST' => $host,
        'DB_PORT' => (string) (int) $port,
        'DB_NAME' => $databaseName,
        'DB_USER' => $dbUser,
        'DB_PASSWORD' => $dbPassword,
        'CORS_ALLOWED_ORIGINS' => $allowedOrigins,
        'RATE_LIMIT_MAX_HIT' => (string) (int) $maxHits,
        'RATE_LIMIT_WINDOW' => (string) (int) $window,
    ];

    // Periksa akses koneksi dan izin file sebelum membuat database.
    $server = installerConnectToServer($settings);
    $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
    $environmentWritable = is_file($envPath) ? is_writable($envPath) : is_writable(dirname($envPath));

    if (!$environmentWritable) {
        throw new RuntimeException('File .env tidak dapat ditulis oleh web server.');
    }

    installerWriteEnvironmentFile($settings);
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$databaseName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
    $tables = installerGetDatabaseTables($server, $databaseName);

    if ($tables !== []) {
        $coreTables = ['account', 'account_level', 'service_feature'];
        $schemaExists = count(array_intersect($coreTables, $tables)) === count($coreTables);

        if (!$schemaExists) {
            throw new RuntimeException('Database tujuan tidak kosong atau skemanya tidak lengkap. Pilih database baru yang kosong.');
        }

        $connection = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, (int) $port, $databaseName),
            $dbUser,
            $dbPassword,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        if ((int) $connection->query('SELECT COUNT(*) FROM account')->fetchColumn() > 0) {
            throw new RuntimeException('Database sudah memiliki akun. Wizard tidak akan menimpa instalasi yang ada.');
        }
    } else {
        $settings['APP_ENV'] = 'production';
        $connection = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, (int) $port, $databaseName),
            $dbUser,
            $dbPassword,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        installerImportSchema($connection);
    }

    installerCreateInitialAdmin($connection, $name, $email, $password);
}
