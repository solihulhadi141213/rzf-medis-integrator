<?php
    // Sanitasi Variabel
    function validateAndSanitizeInput($input) {
        // Menghapus karakter yang tidak diinginkan
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input);
        $input = addslashes($input);
        return $input;
    }

    //Membuat Token
    function GenerateToken($length) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randomString = '';
        $charLength = strlen($characters);
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charLength - 1)];
        }
        return $randomString;
    }

    //Data Detail
    function GetDetailData($Conn, $Tabel, $Param, $Value, $Colom) {
        // Validasi input
        if (empty($Conn)) {
            return "No Database Connection";
        }
        if (empty($Tabel)) {
            return "No Table Selected";
        }
        if (empty($Param)) {
            return "No Parameter Selected";
        }
        if (empty($Value)) {
            return "No Value Provided";
        }
        if (empty($Colom)) {
            return "No Column Selected";
        }

        // Validasi nama kolom dan tabel (hindari SQL Injection - minimal manual whitelist bisa ditambahkan jika perlu)
        // Di PDO tidak bisa bind nama tabel/kolom, jadi perlu divalidasi secara ketat jika input berasal dari user
        $allowedChars = '/^[a-zA-Z0-9_]+$/';
        if (!preg_match($allowedChars, $Tabel) || !preg_match($allowedChars, $Param) || !preg_match($allowedChars, $Colom)) {
            return "Invalid table, column, or parameter name";
        }

        // Buat query dinamis dengan nama kolom dan tabel disisipkan secara langsung (karena tidak bisa dibind)
        $sql = "SELECT `$Colom` FROM `$Tabel` WHERE `$Param` = :value LIMIT 1";

        try {
            $stmt = $Conn->prepare($sql);
            $stmt->bindValue(':value', $Value, PDO::PARAM_STR);
            $stmt->execute();
            $Data = $stmt->fetch(PDO::FETCH_ASSOC);

            return $Data[$Colom] ?? "";
        } catch (PDOException $e) {
            return "Query Error: " . $e->getMessage();
        }
    }
    // Validasi Permission Akses Berdasarkan Nama Fitur (feature_name)
    function GetStatusAccess(PDO $Conn, int $accountId, string $feature_name): bool
    {
        $featureName = trim($feature_name);
        if ($accountId <= 0 || $featureName === '') {
            return false;
        }

        try {
            $stmt = $Conn->prepare(
                'SELECT 1
                 FROM account_permission AS ap
                 INNER JOIN service_feature AS sf
                    ON sf.id_service_feature = ap.id_service_feature
                 WHERE ap.accountId = :accountId
                   AND sf.feature_name = :featureName
                 LIMIT 1'
            );
            $stmt->execute([
                ':accountId' => $accountId,
                ':featureName' => $featureName,
            ]);

            return $stmt->fetchColumn() !== false;
        } catch (Throwable $exception) {
            error_log('[GetStatusAccess] ' . $exception->getMessage());
            return false;
        }
    }
    // Validasi Permission Akses Berdasarkan ID Fitur
    function ValidatePermission(PDO $Conn, int $accountId, string $id_service_feature): bool{
        $sql = "SELECT accountId
                FROM account_permission
                WHERE accountId = :accountId
                AND id_service_feature = :id_service_feature
                LIMIT 1";

        $stmt = $Conn->prepare($sql);

        $stmt->execute([
            ':accountId' => $accountId,
            ':id_service_feature' => $id_service_feature
        ]);

        return ($stmt->fetch() !== false);
    }

    // ---------- Log Aktivitas Pengguna (tabel log) ----------
    // Menyimpan satu baris log aktivitas. Waktu dicatat dalam UTC.
    // Kegagalan pencatatan hanya ditulis ke error_log agar tidak menggagalkan proses utama.
    function SaveActivityLog(PDO $Conn, int $accountId, string $category, string $description): bool
    {
        $category = trim($category);
        $description = trim($description);
        if ($accountId <= 0 || $category === '' || $description === '') {
            return false;
        }

        try {
            $stmt = $Conn->prepare(
                'INSERT INTO log (accountId, logCategory, logDescription, logDatetime)
                 VALUES (:accountId, :logCategory, :logDescription, :logDatetime)'
            );

            return $stmt->execute([
                ':accountId' => $accountId,
                ':logCategory' => mb_substr($category, 0, 255, 'UTF-8'),
                ':logDescription' => $description,
                ':logDatetime' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $exception) {
            error_log('[SaveActivityLog] ' . $exception->getMessage());
            return false;
        }
    }

    // Mencatat aktivitas berdasarkan izin akses (feature_name) yang melindungi proses.
    // logCategory = feature_category, logDescription = feature_description (atau feature_name bila kosong).
    // Fitur yang tidak terdaftar di service_feature tidak dicatat.
    function LogFeatureActivity(PDO $Conn, int $accountId, string $featureName): bool
    {
        $featureName = trim($featureName);
        if ($accountId <= 0 || $featureName === '') {
            return false;
        }

        try {
            $stmt = $Conn->prepare(
                'SELECT feature_category, feature_description
                 FROM service_feature
                 WHERE feature_name = :featureName
                 LIMIT 1'
            );
            $stmt->execute([':featureName' => $featureName]);
            $feature = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $exception) {
            error_log('[LogFeatureActivity] ' . $exception->getMessage());
            return false;
        }

        if (!$feature) {
            return false;
        }

        $description = trim((string) ($feature['feature_description'] ?? ''));

        return SaveActivityLog(
            $Conn,
            $accountId,
            (string) $feature['feature_category'],
            $description !== '' ? $description : $featureName
        );
    }

    // Menangkap data dari header
    function getRequestHeader(string $name): string{
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $key => $value) {
                if (strtolower($key) === strtolower($name)) return trim($value);
            }
        }
        $headerKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($_SERVER[$headerKey]) ? trim($_SERVER[$headerKey]) : '';
    }

    // Fungsi Untuk Generate Token Satu Sehat
    function generateTokenSatusehat($Conn, ?int $requestedCredentialId = null) {
        date_default_timezone_set('UTC');

        if (!$Conn instanceof PDO) {
            return [
                'status' => 'error',
                'message' => 'Koneksi database tidak valid!'
            ];
        }

        if ($requestedCredentialId !== null && $requestedCredentialId <= 0) {
            return [
                'status' => 'error',
                'message' => 'credentialId tidak valid'
            ];
        }

        if ($requestedCredentialId === null) {
            $stmt = $Conn->prepare("SELECT * FROM satusehat WHERE status = 1 LIMIT 1");
            $stmt->execute();
        } else {
            $stmt = $Conn->prepare("SELECT * FROM satusehat WHERE credentialId = :credentialId LIMIT 1");
            $stmt->execute([':credentialId' => $requestedCredentialId]);
        }
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$data) {
            return [
                'status' => 'error',
                'message' => $requestedCredentialId === null
                    ? 'Tidak ada koneksi SATUSEHAT yang aktif!'
                    : 'Credential SATUSEHAT tidak ditemukan!'
            ];
        }

        $credentialId   = (int) $data['credentialId'];
        $credentialName = trim((string) $data['credentialName']);
        $baseUrl        = rtrim(trim((string) $data['baseUrl']), '/');
        $clientKey      = trim((string) $data['clientKey']);
        $secretKey      = trim((string) $data['secretKey']);

        if (empty($clientKey) || empty($secretKey) || empty($baseUrl)) {
            return [
                'status' => 'error',
                'message' => 'Konfigurasi SATUSEHAT tidak lengkap!'
            ];
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $baseUrl . '/oauth2/v1/accesstoken?grant_type=client_credentials',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'client_id' => $clientKey,
                'client_secret' => $secretKey
            ]),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded'
            ],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        unset($ch);

        if ($response === false) {
            return [
                'status' => 'error',
                'message' => 'Gagal menghubungi API SATUSEHAT: ' . $curlError
            ];
        }

        if ($httpCode !== 200) {
            return [
                'status' => 'error',
                'message' => 'HTTP Error ' . $httpCode . ' | ' . substr($response, 0, 300)
            ];
        }

        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'status' => 'error',
                'message' => 'JSON Error: ' . json_last_error_msg()
            ];
        }

        if (isset($result['error'])) {
            return [
                'status' => 'error',
                'message' => 'API Error: ' . $result['error']
            ];
        }

        if (empty($result['access_token'])) {
            return [
                'status' => 'error',
                'message' => 'Access token tidak ditemukan'
            ];
        }

        $accessToken = (string) $result['access_token'];
        $expiresIn = !empty($result['expires_in']) ? (int) $result['expires_in'] : 3600;
        $expiredTimestamp = time() + $expiresIn;
        $datetimeExpired = gmdate('Y-m-d H:i:s', $expiredTimestamp);
        $updatedDate = gmdate('Y-m-d H:i:s');

        $updateStmt = $Conn->prepare("UPDATE satusehat SET token = :token, tokenExpired = :tokenExpired, updatedDate = :updatedDate WHERE credentialId = :credentialId");
        $updateStmt->execute([
            ':token' => $accessToken,
            ':tokenExpired' => $datetimeExpired,
            ':updatedDate' => $updatedDate,
            ':credentialId' => $credentialId
        ]);

        return [
            'status' => 'success',
            'message' => 'Token baru berhasil dibuat',
            'credentialId' => $credentialId,
            'credentialName' => $credentialName,
            'baseUrl' => $baseUrl,
            'token' => $accessToken,
            'datetime_expired' => $datetimeExpired,
            'updatedDate' => $updatedDate
        ];
    }

    // Menetapkan zona waktu akun dari account_token untuk format waktu response.
    function getApiUserTimezone(PDO $Conn): DateTimeZone
    {
        $accountToken = getRequestHeader('account_token');

        if ($accountToken !== '') {
            try {
                $stmt = $Conn->prepare(
                    'SELECT local_timezone_user FROM account_token WHERE account_token = :account_token LIMIT 1'
                );
                $stmt->execute([':account_token' => $accountToken]);
                $timezoneName = $stmt->fetchColumn();

                if (is_string($timezoneName) && $timezoneName !== '') {
                    return new DateTimeZone($timezoneName);
                }
            } catch (Throwable $exception) {
                // Permintaan tetap diproses dengan UTC jika token atau zona waktu tidak tersedia.
            }
        }

        return new DateTimeZone('UTC');
    }

    // Ubah datetime yang diterima dari zona waktu pengguna ke UTC sebelum diproses endpoint.
    function normalizeApiRequestDateTimes(mixed $value, ?DateTimeZone $timezone = null): mixed
    {
        $timezone ??= $GLOBALS['API_USER_TIMEZONE'] ?? new DateTimeZone('UTC');

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = normalizeApiRequestDateTimes($item, $timezone);
            }
            return $value;
        }

        if (!is_string($value) || !preg_match(
            '/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})?$/i',
            $value
        )) {
            return $value;
        }

        try {
            return (new DateTimeImmutable($value, $timezone))
                ->setTimezone(new DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s');
        } catch (Throwable $exception) {
            return $value;
        }
    }

    // Decode JSON body request serta normalisasi datetime yang dikirim client.
    function decodeApiRequestBody(string $rawInput): mixed
    {
        $decoded = json_decode($rawInput, true);

        return json_last_error() === JSON_ERROR_NONE
            ? normalizeApiRequestDateTimes($decoded)
            : null;
    }

    // Ubah datetime UTC pada JSON response ke zona waktu akun.
    function formatApiResponseDateTimes(mixed $value): mixed
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = formatApiResponseDateTimes($item);
            }
            return $value;
        }

        if (!is_string($value) || !preg_match(
            '/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})?$/i',
            $value
        )) {
            return $value;
        }

        try {
            $timezone = $GLOBALS['API_USER_TIMEZONE'] ?? new DateTimeZone('UTC');
            return (new DateTimeImmutable($value, new DateTimeZone('UTC')))
                ->setTimezone($timezone)
                ->format('Y-m-d H:i:s T');
        } catch (Throwable $exception) {
            return $value;
        }
    }

    // Format response JSON sekali sebelum dikirim ke client.
    function formatApiJsonResponse(string $buffer): string
    {
        $trimmed = ltrim($buffer);

        if ($trimmed === '' || !in_array($trimmed[0], ['{', '['], true)) {
            return $buffer;
        }

        $response = json_decode($buffer, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $buffer;
        }

        return json_encode(
            formatApiResponseDateTimes($response),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        ) ?: $buffer;
    }

    // Catat setiap request API pada satu file JSON harian tanpa menyimpan kredensial.
    function writeApiRequestLog(): void
    {
        $statusCode = http_response_code();
        $statusCode = is_int($statusCode) && $statusCode > 0 ? $statusCode : 200;
        $lastError = error_get_last();
        $isFatal = $lastError !== null && in_array(
            $lastError['type'],
            [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR],
            true
        );
        $statusCode = $isFatal && $statusCode < 500 ? 500 : $statusCode;
        $requestId = $_SERVER['HTTP_X_REQUEST_ID'] ?? ('REQ-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4))));

        if (!preg_match('/^[A-Za-z0-9._-]{1,80}$/', (string) $requestId)) {
            $requestId = 'REQ-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        }

        $entry = [
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'level' => $statusCode >= 500 ? 'ERROR' : ($statusCode >= 400 ? 'WARNING' : 'INFO'),
            'event' => $isFatal ? 'server_error' : 'api_request',
            'request_id' => $requestId,
            'service' => pathinfo((string) ($_SERVER['SCRIPT_NAME'] ?? 'unknown'), PATHINFO_FILENAME),
            'method' => (string) ($_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN'),
            'endpoint' => (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? ''),
            'ip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            'status_code' => $statusCode,
            'duration_ms' => (int) round((microtime(true) - ($GLOBALS['API_REQUEST_START'] ?? microtime(true))) * 1000),
            'message' => $isFatal ? 'API request failed on the server.' : 'API request processed.',
            'context' => $isFatal ? ['exception' => 'PHP fatal error'] : new stdClass(),
        ];

        $logDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Logs';
        $logPath = $logDirectory . DIRECTORY_SEPARATOR . gmdate('d-m-Y') . '.json';
        $handle = @fopen($logPath, 'c+');

        if ($handle === false || !flock($handle, LOCK_EX)) {
            if (is_resource($handle)) {
                fclose($handle);
            }
            error_log('API request log could not be written.');
            return;
        }

        $existingContent = stream_get_contents($handle);
        $logData = is_string($existingContent) && trim($existingContent) !== ''
            ? json_decode($existingContent, true)
            : ['logs' => []];

        if (!is_array($logData) || !isset($logData['logs']) || !is_array($logData['logs'])) {
            $logData = ['logs' => []];
        }

        $logData['logs'][] = $entry;
        $encodedLog = json_encode($logData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (is_string($encodedLog)) {
            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, $encodedLog . PHP_EOL);
            fflush($handle);
        }

        flock($handle, LOCK_UN);
        fclose($handle);
    }

    // Aktifkan normalisasi waktu dan pencatatan hanya untuk endpoint API/proxy.
    $scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $isApiRequest = str_contains($scriptPath, '/_API/') || str_contains($scriptPath, '/_Proxy/');

    if ($isApiRequest) {
        $GLOBALS['API_REQUEST_START'] ??= microtime(true);
        $GLOBALS['API_USER_TIMEZONE'] = isset($Conn) && $Conn instanceof PDO
            ? getApiUserTimezone($Conn)
            : new DateTimeZone('UTC');
        $_POST = normalizeApiRequestDateTimes($_POST);
        $_GET = normalizeApiRequestDateTimes($_GET);
        ob_start('formatApiJsonResponse');
        register_shutdown_function('writeApiRequestLog');

        require_once __DIR__ . DIRECTORY_SEPARATOR . 'Cors.php';
        applyCorsHeaders();
    }
