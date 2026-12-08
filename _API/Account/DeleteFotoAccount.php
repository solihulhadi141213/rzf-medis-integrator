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

    // Membatasi jumlah request penghapusan foto akun.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check('delete_account_photo');

    // Endpoint ini hanya menerima metode DELETE.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'DELETE') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
        exit;
    }

    // Mengambil token aplikasi dan sesi akun dari header.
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

    // Membaca accountId akun yang fotonya akan dihapus dari query string.
    $accountIdToUpdate = isset($_GET['accountId']) ? (int) $_GET['accountId'] : 0;
    if ($accountIdToUpdate <= 0) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'A valid accountId is required', 'code' => 422], 'metadata' => []]);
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

        // Mengambil accountId pemilik sesi account_token yang masih aktif.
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

        // Memastikan akun memiliki izin untuk menghapus foto akun.
        $stmt = $Conn->prepare("SELECT id_service_feature
                                FROM service_feature
                                WHERE feature_name = :feature_name
                                LIMIT 1");
        $stmt->execute([':feature_name' => 'Delete Foto Account']);
        $feature = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$feature) {
            http_response_code(403);
            echo json_encode(['response' => ['message' => 'Delete Foto Account feature is not configured', 'code' => 403], 'metadata' => []]);
            exit;
        }
        if (!ValidatePermission($Conn, $accountId, (string) $feature['id_service_feature'])) {
            http_response_code(403);
            echo json_encode(['response' => ['message' => 'You do not have permission to delete an account photo', 'code' => 403], 'metadata' => []]);
            exit;
        }

        // Mengambil nama file foto dari akun tujuan.
        $stmt = $Conn->prepare('SELECT accountId, photo FROM account WHERE accountId = :accountId LIMIT 1');
        $stmt->execute([':accountId' => $accountIdToUpdate]);
        $accountData = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$accountData) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'Account was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }

        // Menghapus keterkaitan foto dari akun dan mencatat perubahan.
        $datetimeNow = gmdate('Y-m-d H:i:s');
        $stmt = $Conn->prepare("UPDATE account
                                SET photo = NULL,
                                    updatedBy = :updatedBy,
                                    updatedDate = :updatedDate
                                WHERE accountId = :accountId");
        $stmt->execute([
            ':updatedBy' => $accountId,
            ':updatedDate' => $datetimeNow,
            ':accountId' => $accountIdToUpdate
        ]);

        // Menghapus file foto hanya jika nama file aman dan file tersedia.
        $photoName = $accountData['photo'];
        if (is_string($photoName) && $photoName !== '' && basename($photoName) === $photoName) {
            $photoPath = __DIR__.'/../../Storage/Img/Account/'.$photoName;
            if (is_file($photoPath) && !unlink($photoPath)) {
                error_log('[DeleteFotoAccount] Unable to remove photo file for accountId '.$accountIdToUpdate);
            }
        }

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Account photo deleted successfully', 'code' => 200],
            'metadata' => ['accountId' => $accountIdToUpdate, 'updatedDate' => $datetimeNow]
        ]);
    } catch (Throwable $e) {
        error_log('[DeleteFotoAccount] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
