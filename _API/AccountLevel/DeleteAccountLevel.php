<?php
    // Menetapkan header response API dan zona waktu database.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    // Memuat koneksi, helper terpusat termasuk CORS, dan pembatas request.
    include '../../_Config/Connection.php';
    include '../../_Config/Helper.php';
    require '../../_Config/RateLimiter.php';

    // Membatasi jumlah request penghapusan level akun.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check('delete_account_level');

    // Endpoint ini hanya menerima metode DELETE.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'DELETE') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }

    // Memvalidasi parameter id_account_level.
    $accountLevelId = filter_input(INPUT_GET, 'id_account_level', FILTER_VALIDATE_INT);
    if ($accountLevelId === false || $accountLevelId === null || $accountLevelId <= 0) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'A valid id_account_level parameter is required', 'code' => 422], 'metadata' => []]);
        exit;
    }

    // Membaca token aplikasi dan sesi akun dari header.
    $apiToken = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');
    if (empty($apiToken) || empty($accountToken)) {
        http_response_code(401);
        echo json_encode([
            'response' => [
                'message' => empty($apiToken) ? 'Application token is required' : 'Account session token is required',
                'code' => 401
            ],
            'metadata' => []
        ]);
        exit;
    }

    try {
        // Memastikan token aplikasi terdaftar dan belum kedaluwarsa.
        $stmt = $Conn->prepare("SELECT t.datetime_expired
                                FROM api_token t
                                INNER JOIN api_key k ON k.id_api_key = t.id_api_key
                                WHERE t.token = :token
                                LIMIT 1");
        $stmt->execute([':token' => $apiToken]);
        $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$tokenData) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Application token is invalid', 'code' => 401], 'metadata' => []]);
            exit;
        }

        $nowUtc = gmdate('Y-m-d H:i:s');
        if ($tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Application token has expired', 'code' => 401], 'metadata' => []]);
            exit;
        }

        // Mengambil accountId dari account_token yang masih berlaku.
        $stmt = $Conn->prepare("SELECT accountId
                                FROM account_token
                                WHERE account_token = :account_token
                                AND datetime_expired >= :nowUtc
                                LIMIT 1");
        $stmt->execute([':account_token' => $accountToken, ':nowUtc' => $nowUtc]);
        $accountTokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$accountTokenData || (int) $accountTokenData['accountId'] <= 0) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Account session token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }
        $accountId = (int) $accountTokenData['accountId'];

        // Memastikan akun memiliki izin fitur Delete Account Level.
        $stmt = $Conn->prepare("SELECT id_service_feature
                                FROM service_feature
                                WHERE feature_name = :feature_name
                                AND feature_category = :feature_category
                                LIMIT 1");
        $stmt->execute([
            ':feature_name' => 'Delete Account Level',
            ':feature_category' => 'Account Level'
        ]);
        $feature = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$feature) {
            http_response_code(403);
            echo json_encode(['response' => ['message' => 'Delete Account Level feature is not configured', 'code' => 403], 'metadata' => []]);
            exit;
        }
        if (!ValidatePermission($Conn, $accountId, (string) $feature['id_service_feature'])) {
            http_response_code(403);
            echo json_encode(['response' => ['message' => 'You do not have permission to delete an account level', 'code' => 403], 'metadata' => []]);
            exit;
        }

        // Memastikan level tersedia dan mengambil level milik akun yang meminta.
        $stmt = $Conn->prepare('SELECT id_account_level FROM account_level WHERE id_account_level = :id_account_level LIMIT 1');
        $stmt->execute([':id_account_level' => $accountLevelId]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'Account level was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }

        $stmt = $Conn->prepare('SELECT id_account_level FROM account WHERE accountId = :accountId LIMIT 1');
        $stmt->execute([':accountId' => $accountId]);
        $requestingAccount = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$requestingAccount) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'Requesting account was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }

        // Mencegah pengguna menghapus level yang sedang dipakai akunnya sendiri.
        if ((int) $requestingAccount['id_account_level'] === (int) $accountLevelId) {
            http_response_code(409);
            echo json_encode(['response' => ['message' => 'You cannot delete the account level assigned to your own account', 'code' => 409], 'metadata' => []]);
            exit;
        }

        // Menghapus level; relasi referensi ikut terhapus oleh foreign key.
        $stmt = $Conn->prepare('DELETE FROM account_level WHERE id_account_level = :id_account_level');
        $stmt->execute([':id_account_level' => $accountLevelId]);

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Account level deleted successfully', 'code' => 200],
            'metadata' => ['id_account_level' => (int) $accountLevelId]
        ]);
    } catch (Throwable $e) {
        error_log('[DeleteAccountLevel] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
