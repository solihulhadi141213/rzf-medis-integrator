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

    // Membatasi jumlah request perubahan referensi level akun.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check('update_account_level_reference');

    // Endpoint ini hanya menerima metode PUT.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PUT') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }

    // Membaca id_account_level dari query string.
    $accountLevelId = filter_input(INPUT_GET, 'id_account_level', FILTER_VALIDATE_INT);
    if ($accountLevelId === false || $accountLevelId === null || $accountLevelId <= 0) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'A valid id_account_level parameter is required', 'code' => 422], 'metadata' => []]);
        exit;
    }

    // Memvalidasi token aplikasi dan sesi akun dari header.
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

    // Body harus berupa JSON list berisi minimal satu id_service_feature.
    $raw = file_get_contents('php://input');
    $requestBody = decodeApiRequestBody($raw === false ? '' : $raw);
    if (!is_array($requestBody) || !array_is_list($requestBody)) {
        http_response_code(400);
        echo json_encode(['response' => ['message' => 'The JSON request body must be a list', 'code' => 400], 'metadata' => []]);
        exit;
    }
    if ($requestBody === []) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'At least one id_service_feature is required', 'code' => 422], 'metadata' => []]);
        exit;
    }

    // Memastikan setiap item berisi id_service_feature positif dan menghapus duplikasi.
    $featureIds = [];
    foreach ($requestBody as $index => $item) {
        if (!is_array($item) || !array_key_exists('id_service_feature', $item)) {
            http_response_code(422);
            echo json_encode(['response' => ['message' => "Item {$index} must contain id_service_feature", 'code' => 422], 'metadata' => []]);
            exit;
        }

        $featureId = filter_var($item['id_service_feature'], FILTER_VALIDATE_INT);
        if ($featureId === false || $featureId <= 0) {
            http_response_code(422);
            echo json_encode(['response' => ['message' => "Item {$index} has an invalid id_service_feature", 'code' => 422], 'metadata' => []]);
            exit;
        }
        $featureIds[] = (int) $featureId;
    }
    $featureIds = array_values(array_unique($featureIds));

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

        // Mengambil accountId dari sesi account_token yang masih berlaku.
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

        // Memastikan akun memiliki izin untuk mengubah referensi level.
        $stmt = $Conn->prepare("SELECT id_service_feature
                                FROM service_feature
                                WHERE feature_name = :feature_name
                                AND feature_category = :feature_category
                                LIMIT 1");
        $stmt->execute([
            ':feature_name' => 'Update Account Level Reference',
            ':feature_category' => 'Account Level'
        ]);
        $permissionFeature = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$permissionFeature) {
            http_response_code(403);
            echo json_encode(['response' => ['message' => 'Update Account Level Reference feature is not configured', 'code' => 403], 'metadata' => []]);
            exit;
        }
        if (!ValidatePermission($Conn, $accountId, (string) $permissionFeature['id_service_feature'])) {
            http_response_code(403);
            echo json_encode(['response' => ['message' => 'You do not have permission to update account level references', 'code' => 403], 'metadata' => []]);
            exit;
        }

        // Memastikan level akun dan seluruh fitur tujuan tersedia.
        $stmt = $Conn->prepare('SELECT id_account_level FROM account_level WHERE id_account_level = :id_account_level LIMIT 1');
        $stmt->execute([':id_account_level' => $accountLevelId]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'Account level was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }

        $featurePlaceholders = implode(',', array_fill(0, count($featureIds), '?'));
        $stmt = $Conn->prepare("SELECT id_service_feature
                                FROM service_feature
                                WHERE id_service_feature IN ({$featurePlaceholders})");
        $stmt->execute($featureIds);
        $existingFeatureIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $missingFeatureIds = array_values(array_diff($featureIds, $existingFeatureIds));
        if ($missingFeatureIds !== []) {
            http_response_code(422);
            echo json_encode([
                'response' => ['message' => 'One or more id_service_feature values do not exist', 'code' => 422],
                'metadata' => ['invalid_id_service_feature' => $missingFeatureIds]
            ]);
            exit;
        }

        // Mengganti seluruh referensi secara atomik agar data lama tetap aman jika insert gagal.
        $Conn->beginTransaction();
        $stmt = $Conn->prepare('DELETE FROM account_level_reference WHERE id_account_level = :id_account_level');
        $stmt->execute([':id_account_level' => $accountLevelId]);

        $insertStmt = $Conn->prepare('INSERT INTO account_level_reference (id_account_level, id_service_feature) VALUES (:id_account_level, :id_service_feature)');
        foreach ($featureIds as $featureId) {
            $insertStmt->execute([
                ':id_account_level' => $accountLevelId,
                ':id_service_feature' => $featureId
            ]);
        }
        $Conn->commit();

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Account level references updated successfully', 'code' => 200],
            'metadata' => [
                'id_account_level' => (int) $accountLevelId,
                'total' => count($featureIds),
                'id_service_feature' => $featureIds,
                'updated_at' => gmdate('Y-m-d H:i:s')
            ]
        ]);
    } catch (Throwable $e) {
        if ($Conn->inTransaction()) {
            $Conn->rollBack();
        }
        error_log('[UpdateAccountLevelReference] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
