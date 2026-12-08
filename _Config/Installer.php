<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Environment.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'Helper.php';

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

// Buat koneksi PDO ke database target dengan zona waktu sesi UTC.
function installerConnectToDatabase(array $settings): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $settings['DB_HOST'],
        (int) $settings['DB_PORT'],
        $settings['DB_NAME']
    );

    $connection = new PDO($dsn, $settings['DB_USER'], $settings['DB_PASSWORD'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $connection->exec("SET time_zone = '+00:00'");

    return $connection;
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

// Baca dan validasi daftar fitur standar yang disediakan bersama aplikasi.
function installerReadServiceFeatures(): array
{
    $featurePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'DB' . DIRECTORY_SEPARATOR . 'service_feature.json';
    $featureJson = is_file($featurePath) ? file_get_contents($featurePath) : false;

    if ($featureJson === false) {
        throw new RuntimeException('File DB/service_feature.json tidak dapat dibaca.');
    }

    try {
        $features = json_decode($featureJson, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new RuntimeException('Format DB/service_feature.json tidak valid.', 0, $exception);
    }

    if (!is_array($features) || $features === []) {
        throw new RuntimeException('DB/service_feature.json harus berisi daftar fitur.');
    }

    $featureIds = [];
    foreach ($features as $feature) {
        if (!is_array($feature)
            || !isset($feature['id_service_feature'], $feature['feature_name'], $feature['feature_category'])
            || !is_int($feature['id_service_feature'])
            || $feature['id_service_feature'] < 1
            || trim((string) $feature['feature_name']) === ''
            || trim((string) $feature['feature_category']) === ''
        ) {
            throw new RuntimeException('Data fitur pada DB/service_feature.json tidak lengkap atau tidak valid.');
        }

        if (isset($featureIds[$feature['id_service_feature']])) {
            throw new RuntimeException('id_service_feature pada DB/service_feature.json tidak boleh duplikat.');
        }

        $featureIds[$feature['id_service_feature']] = true;
    }

    return $features;
}

// Buat level Admin serta akun administrator pertama pada database baru.
function installerCreateInitialAdmin(PDO $connection, string $name, string $email, string $password, string $phone = ''): void
{
    $name = trim($name);
    $email = trim($email);
    $phone = trim($phone);

    if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new InvalidArgumentException('Nama administrator dan alamat email yang valid wajib diisi.');
    }
    if (mb_strlen($password) < 12) {
        throw new InvalidArgumentException('Password administrator minimal 12 karakter.');
    }
    if (mb_strlen($phone) > 15) {
        throw new InvalidArgumentException('Nomor telepon administrator maksimal 15 karakter.');
    }

    $features = installerReadServiceFeatures();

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
            "INSERT INTO account (id_account_level, name, email, phone, password, status, createdDate)\n" .
            "VALUES (:level_id, :name, :email, :phone, :password, '1', :created_date)"
        );
        $accountStatement->execute([
            ':level_id' => $levelId,
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone !== '' ? $phone : null,
            ':password' => password_hash($password, PASSWORD_DEFAULT),
            ':created_date' => gmdate('Y-m-d H:i:s'),
        ]);
        $accountId = (int) $connection->lastInsertId();

        $featureStatement = $connection->prepare(
            'INSERT INTO service_feature (id_service_feature, feature_name, feature_category, feature_description) ' .
            'VALUES (:id_service_feature, :feature_name, :feature_category, :feature_description)'
        );
        $levelReferenceStatement = $connection->prepare(
            'INSERT INTO account_level_reference (id_account_level, id_service_feature) ' .
            'VALUES (:id_account_level, :id_service_feature)'
        );
        $permissionStatement = $connection->prepare(
            'INSERT INTO account_permission (accountId, id_service_feature) ' .
            'VALUES (:account_id, :id_service_feature)'
        );

        foreach ($features as $feature) {
            $featureId = (int) $feature['id_service_feature'];
            $featureStatement->execute([
                ':id_service_feature' => $featureId,
                ':feature_name' => trim((string) $feature['feature_name']),
                ':feature_category' => trim((string) $feature['feature_category']),
                ':feature_description' => trim((string) ($feature['feature_description'] ?? '')),
            ]);
            $levelReferenceStatement->execute([
                ':id_account_level' => $levelId,
                ':id_service_feature' => $featureId,
            ]);
            $permissionStatement->execute([
                ':account_id' => $accountId,
                ':id_service_feature' => $featureId,
            ]);
        }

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
        $requiredTables = ['account', 'account_level', 'service_feature', 'api_key'];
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

        $connection = installerConnectToDatabase($envValues);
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
    $phone = trim((string) ($formData['admin_phone'] ?? ''));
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

        $connection = installerConnectToDatabase($settings);
        if ((int) $connection->query('SELECT COUNT(*) FROM account')->fetchColumn() > 0) {
            throw new RuntimeException('Database sudah memiliki akun. Wizard tidak akan menimpa instalasi yang ada.');
        }
    } else {
        $settings['APP_ENV'] = 'production';
        $connection = installerConnectToDatabase($settings);
        installerImportSchema($connection);
    }

    installerCreateInitialAdmin($connection, $name, $email, $password, $phone);
}

// Hitung jumlah kredensial api_key yang terdaftar saat ini.
function installerCountApiKeys(PDO $connection): int
{
    return (int) $connection->query('SELECT COUNT(*) FROM api_key')->fetchColumn();
}

// Validasi akun administrator dan tambahkan kredensial baru pada tabel api_key.
function installerCreateApiKey(PDO $connection, array $formData): array
{
    // Validasi kredensial administrator untuk otorisasi pembuatan API Key.
    $authEmail = trim((string) ($formData['auth_email'] ?? ''));
    $authPassword = (string) ($formData['auth_password'] ?? '');

    if ($authEmail === '' || filter_var($authEmail, FILTER_VALIDATE_EMAIL) === false || $authPassword === '') {
        throw new InvalidArgumentException('Email dan password administrator yang valid wajib diisi untuk verifikasi.');
    }

    // Validasi dan sanitasi input kredensial api_key sesuai standar endpoint token.
    $apiName = validateAndSanitizeInput((string) ($formData['api_name'] ?? ''));
    $apiDescription = validateAndSanitizeInput((string) ($formData['api_description'] ?? ''));
    $clientId = validateAndSanitizeInput((string) ($formData['client_id'] ?? ''));
    $clientKeyRaw = trim((string) ($formData['client_key'] ?? ''));
    $clientKey = validateAndSanitizeInput($clientKeyRaw);
    $expiredDurationRaw = trim((string) ($formData['expired_duration'] ?? ''));
    $statusRaw = trim((string) ($formData['api_status'] ?? '1'));

    if ($apiName === '' || mb_strlen($apiName) > 255) {
        throw new InvalidArgumentException('Nama API wajib diisi (maksimal 255 karakter).');
    }
    if ($apiDescription === '') {
        throw new InvalidArgumentException('Deskripsi singkat API wajib diisi.');
    }
    if ($clientId === '' || mb_strlen($clientId) > 255) {
        throw new InvalidArgumentException('Client ID wajib diisi (maksimal 255 karakter).');
    }
    if ($clientKey === '' || mb_strlen($clientKeyRaw) < 8) {
        throw new InvalidArgumentException('Client Key minimal 8 karakter.');
    }
    if (!ctype_digit($expiredDurationRaw) || (int) $expiredDurationRaw < 1) {
        throw new InvalidArgumentException('Durasi kedaluwarsa token harus berupa bilangan bulat positif (dalam jam).');
    }
    if (!in_array($statusRaw, ['0', '1'], true)) {
        throw new InvalidArgumentException('Status API Key harus bernilai aktif (1) atau nonaktif (0).');
    }

    $expiredDuration = (int) $expiredDurationRaw;
    $status = (int) $statusRaw;

    // Verifikasi akun administrator melalui JOIN tabel account dan account_level.
    $accountStatement = $connection->prepare(
        'SELECT a.accountId, a.password, a.status, al.level_name ' .
        'FROM account a ' .
        'LEFT JOIN account_level al ON a.id_account_level = al.id_account_level ' .
        'WHERE a.email = :email LIMIT 1'
    );
    $accountStatement->execute([':email' => $authEmail]);
    $account = $accountStatement->fetch();

    if (!$account || $account['status'] !== '1' || !password_verify($authPassword, (string) $account['password'])) {
        throw new InvalidArgumentException('Email atau password administrator tidak valid atau akun tidak aktif.');
    }

    $levelName = strtolower(trim((string) ($account['level_name'] ?? '')));
    if (!in_array($levelName, ['admin', 'administrator', 'super admin'], true)) {
        throw new InvalidArgumentException('Hanya akun dengan level Administrator yang diizinkan menambahkan API Key.');
    }

    // Simpan kredensial api_key awal dalam transaksi; halaman awal hanya mengizinkan 1 kali penambahan.
    $connection->beginTransaction();

    try {
        if (installerCountApiKeys($connection) > 0) {
            throw new InvalidArgumentException('Kredensial api_key sudah terdaftar. Penambahan melalui halaman awal hanya dapat dilakukan 1 kali.');
        }

        $duplicateStatement = $connection->prepare(
            'SELECT id_api_key FROM api_key WHERE client_id = :client_id LIMIT 1'
        );
        $duplicateStatement->execute([':client_id' => $clientId]);

        if ($duplicateStatement->fetch()) {
            throw new InvalidArgumentException('Client ID sudah digunakan. Gunakan Client ID lain.');
        }

        $hashedClientKey = password_hash($clientKey, PASSWORD_DEFAULT);
        $datetimeNow = gmdate('Y-m-d H:i:s');

        $insertStatement = $connection->prepare(
            'INSERT INTO api_key (api_name, api_description, client_id, client_key, expired_duration, datetime_create, datetime_update, status) ' .
            'VALUES (:api_name, :api_description, :client_id, :client_key, :expired_duration, :datetime_create, :datetime_update, :status)'
        );
        $insertStatement->execute([
            ':api_name' => $apiName,
            ':api_description' => $apiDescription,
            ':client_id' => $clientId,
            ':client_key' => $hashedClientKey,
            ':expired_duration' => $expiredDuration,
            ':datetime_create' => $datetimeNow,
            ':datetime_update' => $datetimeNow,
            ':status' => $status,
        ]);

        $insertId = (int) $connection->lastInsertId();

        if ($status === 1) {
            $deactivateStatement = $connection->prepare(
                'UPDATE api_key SET status = 0 WHERE id_api_key <> :id_api_key'
            );
            $deactivateStatement->execute([':id_api_key' => $insertId]);
        }

        $connection->commit();

        return [
            'id_api_key' => $insertId,
            'api_name' => $apiName,
            'client_id' => $clientId,
            'expired_duration' => $expiredDuration,
            'status' => $status,
            'datetime_create' => $datetimeNow,
        ];
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }

        throw $exception;
    }
}
