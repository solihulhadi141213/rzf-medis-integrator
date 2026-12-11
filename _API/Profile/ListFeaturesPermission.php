<?php
    // Header respons API dan zona waktu.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    // Memuat koneksi, helper, dan pembatas request.
    include '../../_Config/Connection.php';
    include '../../_Config/Helper.php';
    require '../../_Config/RateLimiter.php';

    $Limiter = new RateLimiter($Conn);
    $Limiter->check('list_features_permission');

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        http_response_code(405);
        echo json_encode([
            'response' => ['message' => 'Request method is not allowed', 'code' => 405],
            'metadata' => []
        ]);
        exit;
    }

    $apiToken = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');
    if ($apiToken === '' || $accountToken === '') {
        http_response_code(401);
        echo json_encode([
            'response' => [
                'message' => $apiToken === '' ? 'Application token is required' : 'Account session token is required',
                'code' => 401
            ],
            'metadata' => []
        ]);
        exit;
    }

    try {
        // Memastikan token aplikasi terdaftar dan belum kedaluwarsa.
        $stmt = $Conn->prepare(
            'SELECT t.datetime_expired
             FROM api_token t
             INNER JOIN api_key k ON k.id_api_key = t.id_api_key
             WHERE t.token = :token
             LIMIT 1'
        );
        $stmt->execute([':token' => $apiToken]);
        $apiTokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        $nowUtc = gmdate('Y-m-d H:i:s');
        if (!$apiTokenData || $apiTokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode([
                'response' => ['message' => 'Application token is invalid or expired', 'code' => 401],
                'metadata' => []
            ]);
            exit;
        }

        // Menentukan akun dari account_token yang masih berlaku.
        $stmt = $Conn->prepare(
            'SELECT accountId
             FROM account_token
             WHERE account_token = :account_token
             AND datetime_expired >= :nowUtc
             LIMIT 1'
        );
        $stmt->execute([':account_token' => $accountToken, ':nowUtc' => $nowUtc]);
        $accountTokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$accountTokenData || (int) $accountTokenData['accountId'] <= 0) {
            http_response_code(401);
            echo json_encode([
                'response' => ['message' => 'Account session token is invalid or expired', 'code' => 401],
                'metadata' => []
            ]);
            exit;
        }

        // Mengambil hanya fitur yang secara eksplisit diberikan kepada akun.
        $stmt = $Conn->prepare(
            'SELECT DISTINCT sf.id_service_feature, sf.feature_category, sf.feature_name, sf.feature_description
             FROM account_permission ap
             INNER JOIN service_feature sf ON sf.id_service_feature = ap.id_service_feature
             WHERE ap.accountId = :accountId
             ORDER BY sf.feature_category ASC, sf.feature_name ASC'
        );
        $stmt->execute([':accountId' => (int) $accountTokenData['accountId']]);
        $features = $stmt->fetchAll(PDO::FETCH_ASSOC);

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Daftar fitur yang dapat diakses berhasil diambil', 'code' => 200],
            'metadata' => [
                'accountId' => (int) $accountTokenData['accountId'],
                'total' => count($features),
                'retrieved_at' => $nowUtc
            ],
            'data' => $features
        ]);
    } catch (Throwable $e) {
        error_log('[ListFeaturesPermission] '.$e->getMessage());
        http_response_code(500);
        echo json_encode([
            'response' => ['message' => 'Internal Server Error', 'code' => 500],
            'metadata' => []
        ]);
    }
