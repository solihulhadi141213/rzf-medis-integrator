<?php
    // Menyiapkan header JSON, kebijakan cache, dan zona waktu UTC.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    // Memuat koneksi database, helper request, dan pembatas request.
    include '../../../../_Config/Connection.php';
    include '../../../../_Config/Helper.php';
    require '../../../../_Config/RateLimiter.php';

    // Menerapkan batas jumlah request untuk endpoint delete village.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check('delete_village');

    // Memastikan endpoint dipanggil dengan metode DELETE.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'DELETE') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }
    // Membaca villageId dari query parameter dan memvalidasi rentang BIGINT UNSIGNED.
    $villageId = isset($_GET['villageId']) ? trim((string) $_GET['villageId']) : '';
    if (!preg_match('/^[1-9][0-9]{0,19}$/', $villageId)
        || (strlen($villageId) === 20 && strcmp($villageId, '18446744073709551615') > 0)) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'A valid villageId parameter is required', 'code' => 422], 'metadata' => []]);
        exit;
    }
    // Mengambil token aplikasi dan sesi akun dari header.
    $apiToken = getRequestHeader('token');
    $accountToken = getRequestHeader('account_token');
    if ($apiToken === '' || $accountToken === '') {
        http_response_code(401);
        echo json_encode(['response' => ['message' => $apiToken === '' ? 'Application token is required' : 'Account session token is required', 'code' => 401], 'metadata' => []]);
        exit;
    }

    try {
        // Memvalidasi token aplikasi dan memastikan masa berlakunya belum habis.
        $stmt = $Conn->prepare('SELECT datetime_expired FROM api_token WHERE token = :token LIMIT 1');
        $stmt->execute([':token' => $apiToken]);
        $tokenData = $stmt->fetch(PDO::FETCH_ASSOC);
        $nowUtc = gmdate('Y-m-d H:i:s');
        if (!$tokenData || $tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Application token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }
        // Memvalidasi sesi akun berdasarkan account_token yang belum kedaluwarsa.
        $stmt = $Conn->prepare('SELECT accountId FROM account_token WHERE account_token = :account_token AND datetime_expired >= :nowUtc LIMIT 1');
        $stmt->execute([':account_token' => $accountToken, ':nowUtc' => $nowUtc]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(401);
            echo json_encode(['response' => ['message' => 'Account session token is invalid or expired', 'code' => 401], 'metadata' => []]);
            exit;
        }

        // Memastikan data village tersedia sebelum menjalankan penghapusan.
        $stmt = $Conn->prepare('SELECT villageId FROM region_village WHERE villageId = :villageId LIMIT 1');
        $stmt->execute([':villageId' => $villageId]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'Village was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }
        // Menghapus village; referensi pasien/personel yang terhubung mengikuti aturan foreign key.
        $stmt = $Conn->prepare('DELETE FROM region_village WHERE villageId = :villageId');
        $stmt->execute([':villageId' => $villageId]);
        // Mengonfirmasi penghapusan dan waktu prosesnya.
        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Village deleted successfully', 'code' => 200],
            'metadata' => ['villageId' => $villageId, 'deleted_at' => gmdate('Y-m-d H:i:s')]
        ]);
    } catch (Throwable $e) {
        // Mencatat error untuk pemeliharaan dan menyembunyikan detail internal dari client.
        error_log('[DeleteVillage] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
