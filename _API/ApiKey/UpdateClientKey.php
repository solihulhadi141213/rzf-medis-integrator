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
    $Limiter->check('update_client_key');

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PUT') {
        http_response_code(405);
        echo json_encode([
            'response' => ['message' => 'Metode request tidak diizinkan', 'code' => 405],
            'metadata' => []
        ]);
        exit;
    }

    // Token aplikasi menentukan client_key yang akan diperbarui.
    $apiToken = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');
    if ($apiToken === '' || $accountToken === '') {
        http_response_code(401);
        echo json_encode([
            'response' => [
                'message' => $apiToken === '' ? 'Token tidak ditemukan atau tidak valid' : 'Token Sesi Akses Tidak Boleh Kosong',
                'code' => 401
            ],
            'metadata' => []
        ]);
        exit;
    }

    try {
        $stmt = $Conn->prepare(
            'SELECT t.datetime_expired, k.id_api_key, k.api_name, k.client_id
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
                'response' => ['message' => 'Token tidak valid atau sudah kedaluwarsa', 'code' => 401],
                'metadata' => []
            ]);
            exit;
        }

        $stmt = $Conn->prepare(
            'SELECT accountId
             FROM account_token
             WHERE account_token = :account_token
             AND datetime_expired >= :nowUtc
             LIMIT 1'
        );
        $stmt->execute([':account_token' => $accountToken, ':nowUtc' => $nowUtc]);
        $accountTokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$accountTokenData) {
            http_response_code(401);
            echo json_encode([
                'response' => ['message' => 'account_token tidak valid atau sudah kedaluwarsa', 'code' => 401],
                'metadata' => []
            ]);
            exit;
        }

        $accountId = (int) $accountTokenData['accountId'];
        $stmt = $Conn->prepare(
            'SELECT id_service_feature
             FROM service_feature
             WHERE feature_name = :feature_name
             LIMIT 1'
        );
        $stmt->execute([':feature_name' => 'Update Client Key']);
        $feature = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$feature || !ValidatePermission($Conn, $accountId, (string) $feature['id_service_feature'])) {
            http_response_code(403);
            echo json_encode([
                'response' => ['message' => 'Permission denied for Update Client Key', 'code' => 403],
                'metadata' => []
            ]);
            exit;
        }

        // Buat client_key baru; database hanya menyimpan password hash-nya.
        $clientKey = bin2hex(random_bytes(32));
        $hashedClientKey = password_hash($clientKey, PASSWORD_DEFAULT);
        $datetimeUpdate = gmdate('Y-m-d H:i:s');

        $Conn->beginTransaction();
        $stmt = $Conn->prepare(
            'UPDATE api_key
             SET client_key = :client_key, datetime_update = :datetime_update
             WHERE id_api_key = :id_api_key'
        );
        $stmt->execute([
            ':client_key' => $hashedClientKey,
            ':datetime_update' => $datetimeUpdate,
            ':id_api_key' => (int) $apiTokenData['id_api_key']
        ]);
        $Conn->commit();

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Client key berhasil diperbarui', 'code' => 200],
            'metadata' => [
                'id_api_key' => (int) $apiTokenData['id_api_key'],
                'api_name' => $apiTokenData['api_name'],
                'client_id' => $apiTokenData['client_id'],
                'client_key' => $clientKey,
                'datetime_update' => $datetimeUpdate
            ]
        ]);
    } catch (Throwable $e) {
        if ($Conn->inTransaction()) {
            $Conn->rollBack();
        }
        error_log('[UpdateClientKey] '.$e->getMessage());
        http_response_code(500);
        echo json_encode([
            'response' => ['message' => 'Internal Server Error', 'code' => 500],
            'metadata' => []
        ]);
    }
