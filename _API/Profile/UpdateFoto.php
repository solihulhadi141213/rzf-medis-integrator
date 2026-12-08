<?php
    // Header response API dan zona waktu database.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    date_default_timezone_set('UTC');

    // Memuat koneksi, helper terpusat termasuk CORS, dan pembatas request.
    include '../../_Config/Connection.php';
    include '../../_Config/Helper.php';
    require '../../_Config/RateLimiter.php';

    $Limiter = new RateLimiter($Conn);
    $Limiter->check('update_profile_photo');

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'PUT') {
        http_response_code(405);
        echo json_encode(['response' => ['message' => 'Request method is not allowed', 'code' => 405], 'metadata' => []]);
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

    // Body hanya menerima field photo berisi data URI base64.
    $raw = file_get_contents('php://input');
    $requestBody = decodeApiRequestBody($raw === false ? '' : $raw);
    if (!is_array($requestBody)) {
        http_response_code(400);
        echo json_encode(['response' => ['message' => 'Invalid JSON request body', 'code' => 400], 'metadata' => []]);
        exit;
    }
    if (!isset($requestBody['photo']) || !is_string($requestBody['photo']) || trim($requestBody['photo']) === '') {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'The photo field is required', 'code' => 422], 'metadata' => []]);
        exit;
    }

    $photoBase64 = trim($requestBody['photo']);
    if (preg_match('/^data:image\/(png|jpeg|jpg|gif|bmp|webp);base64,/', $photoBase64, $matches) !== 1) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'Photo base64 format is invalid', 'code' => 422], 'metadata' => []]);
        exit;
    }

    $mimeType = strtolower($matches[1]);
    $base64Data = substr($photoBase64, strpos($photoBase64, ',') + 1);
    $base64Data = preg_replace('/\s+/', '', $base64Data);
    $photoData = base64_decode($base64Data, true);
    if ($photoData === false) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'Photo base64 data is invalid', 'code' => 422], 'metadata' => []]);
        exit;
    }

    if (strlen($photoData) > 5 * 1024 * 1024) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'Photo size must not exceed 5 MB', 'code' => 422], 'metadata' => []]);
        exit;
    }

    // Pastikan data yang didekode benar-benar berupa gambar.
    $imageInfo = @getimagesizefromstring($photoData);
    $allowedMimeTypes = ['image/png', 'image/jpeg', 'image/gif', 'image/bmp', 'image/webp'];
    if ($imageInfo === false || !in_array($imageInfo['mime'] ?? '', $allowedMimeTypes, true)) {
        http_response_code(422);
        echo json_encode(['response' => ['message' => 'Photo content is not a supported image', 'code' => 422], 'metadata' => []]);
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

        // accountId hanya diambil dari account_token milik sesi aktif.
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
        $stmt = $Conn->prepare('SELECT accountId FROM account WHERE accountId = :accountId LIMIT 1');
        $stmt->execute([':accountId' => $accountId]);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            http_response_code(404);
            echo json_encode(['response' => ['message' => 'User profile was not found', 'code' => 404], 'metadata' => []]);
            exit;
        }

        $photoExtension = $mimeType === 'jpeg' ? 'jpg' : $mimeType;
        $photoName = bin2hex(random_bytes(16)).'.'.$photoExtension;
        $photoDir = __DIR__.'/../../Storage/Img/Account';
        if (!is_dir($photoDir) && !mkdir($photoDir, 0755, true) && !is_dir($photoDir)) {
            throw new RuntimeException('Unable to create profile photo directory');
        }

        $photoPath = $photoDir.'/'.$photoName;
        if (file_put_contents($photoPath, $photoData, LOCK_EX) === false) {
            throw new RuntimeException('Unable to save profile photo');
        }

        try {
            $datetimeNow = gmdate('Y-m-d H:i:s');
            $stmt = $Conn->prepare("UPDATE account
                                    SET photo = :photo,
                                        updatedBy = :updatedBy,
                                        updatedDate = :updatedDate
                                    WHERE accountId = :accountId");
            $stmt->execute([
                ':photo' => $photoName,
                ':updatedBy' => $accountId,
                ':updatedDate' => $datetimeNow,
                ':accountId' => $accountId
            ]);
        } catch (Throwable $e) {
            if (is_file($photoPath)) {
                unlink($photoPath);
            }
            throw $e;
        }

        http_response_code(200);
        echo json_encode([
            'response' => ['message' => 'Profile photo updated successfully', 'code' => 200],
            'metadata' => ['accountId' => $accountId, 'photo' => $photoName, 'updatedDate' => $datetimeNow]
        ]);
    } catch (Throwable $e) {
        error_log('[UpdateFoto] '.$e->getMessage());
        http_response_code(500);
        echo json_encode(['response' => ['message' => 'Internal Server Error', 'code' => 500], 'metadata' => []]);
    }
