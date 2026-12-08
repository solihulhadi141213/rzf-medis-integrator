<?php
    // Menetapkan header response API dan zona waktu database.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    // Memuat koneksi, helper CORS, dan pembatas request.
    include '../../../../_Config/Connection.php';
    include '../../../../_Config/Helper.php';
    require '../../../../_Config/RateLimiter.php';

    $Limiter = new RateLimiter($Conn);
    $Limiter->check('delete_province');

    // Endpoint ini hanya menerima metode DELETE.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'DELETE') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }

    // Memvalidasi provinceId pada query string.
    $provinceId = filter_input(INPUT_GET, 'provinceId', FILTER_VALIDATE_INT);
    if ($provinceId === false || $provinceId === null || $provinceId <= 0) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'A valid provinceId parameter is required', 'code' => 422], 'metadata' => []]);
        exit;
    }

    // Membaca token aplikasi dan sesi akun.
    $apiToken = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');
    if ($apiToken === '' || $accountToken === '') {
        http_response_code(401);
        echo json_encode(['response' => ['message' => $apiToken === '' ? 'Application token is required' : 'Account session token is required', 'code' => 401], 'metadata' => []]);
        exit;
    }

    try {
        // Memastikan token aplikasi dan sesi akun masih berlaku.
        $stmt = $Conn->prepare("SELECT t.datetime_expired
                                FROM api_token t
                                INNER JOIN api_key k ON k.id_api_key = t.id_api_key
                                WHERE t.token = :token
                                LIMIT 1");
        $stmt->execute([':token' => $apiToken]);
        $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        $nowUtc = gmdate('Y-m-d H:i:s');
        if (!$tokenData || $tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Application token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }

        $stmt = $Conn->prepare("SELECT accountId
                                FROM account_token
                                WHERE account_token = :account_token
                                AND datetime_expired >= :nowUtc
                                LIMIT 1");
        $stmt->execute([':account_token' => $accountToken, ':nowUtc' => $nowUtc]);
        $sessionData = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$sessionData) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Account session token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }

        // Memastikan provinsi tersedia sebelum dihapus.
        $stmt = $Conn->prepare('SELECT provinceId FROM region_province WHERE provinceId = :provinceId LIMIT 1');
        $stmt->execute([':provinceId' => $provinceId]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'Province was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }

        // Menghapus data provinsi.
        $stmt = $Conn->prepare('DELETE FROM region_province WHERE provinceId = :provinceId');
        $stmt->execute([':provinceId' => $provinceId]);

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Province deleted successfully', 'code' => 200],
            'metadata' => ['provinceId' => (int) $provinceId, 'deleted_at' => gmdate('Y-m-d H:i:s')]
        ]);
    } catch (Throwable $e) {
        error_log('[DeleteProvince] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
