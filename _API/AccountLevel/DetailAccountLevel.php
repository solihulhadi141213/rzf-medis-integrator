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

    // Membatasi jumlah request detail level akun.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check('detail_account_level');

    // Endpoint ini hanya menerima metode GET.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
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

    // Membaca token aplikasi dari header.
    $apiToken = getRequestHeader('token');
    if ($apiToken === '') {
        http_response_code(401);
        echo json_encode(['response' => ['message' => 'Application token is required', 'code' => 401], 'metadata' => []]);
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

        if ($tokenData['datetime_expired'] < gmdate('Y-m-d H:i:s')) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Application token has expired', 'code' => 401], 'metadata' => []]);
            exit;
        }

        // Mengambil data level dan daftar fitur yang direferensikan.
        $stmt = $Conn->prepare("SELECT al.id_account_level,
                                       al.level_name,
                                       al.level_description,
                                       sf.id_service_feature,
                                       sf.feature_name,
                                       sf.feature_category,
                                       sf.feature_description,
                                       sf.endpoint
                                FROM account_level al
                                LEFT JOIN account_level_reference alr
                                    ON alr.id_account_level = al.id_account_level
                                LEFT JOIN service_feature sf
                                    ON sf.id_service_feature = alr.id_service_feature
                                WHERE al.id_account_level = :id_account_level
                                ORDER BY sf.id_service_feature ASC");
        $stmt->execute([':id_account_level' => $accountLevelId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($rows === []) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'Account level was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }

        // Menyusun satu objek level beserta daftar referensi fiturnya.
        $accountLevel = [
            'id_account_level' => (int) $rows[0]['id_account_level'],
            'level_name' => $rows[0]['level_name'],
            'level_description' => $rows[0]['level_description'],
            'references' => []
        ];
        foreach ($rows as $row) {
            if ($row['id_service_feature'] === null) {
                continue;
            }
            $accountLevel['references'][] = [
                'id_service_feature' => (int) $row['id_service_feature'],
                'feature_name' => $row['feature_name'],
                'feature_category' => $row['feature_category'],
                'feature_description' => $row['feature_description'],
                'endpoint' => $row['endpoint']
            ];
        }

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Account level detail retrieved successfully', 'code' => 200],
            'metadata' => [
                'reference_total' => count($accountLevel['references']),
                'retrieved_at' => gmdate('Y-m-d H:i:s')
            ],
            'data' => $accountLevel
        ]);
    } catch (Throwable $e) {
        error_log('[DetailAccountLevel] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
