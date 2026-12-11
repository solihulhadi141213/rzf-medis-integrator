<?php
    // Menetapkan format JSON, kebijakan cache, dan zona waktu untuk response API.
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header("Cache-Control: no-store, no-cache, must-revalidate");
    header('Pragma: no-cache');

    date_default_timezone_set('UTC');

    // Memuat koneksi database, helper API, dan rate limiter.
    include "../../../../_Config/Connection.php";
    include "../../../../_Config/Helper.php";
    require "../../../../_Config/RateLimiter.php";

    // Membatasi jumlah request ke endpoint daftar village.
    $Limiter = new RateLimiter($Conn);
    $Limiter->check("get_village");

    // Endpoint hanya menerima request GET.
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode([
            "response" => [
                "message" => "Metode request tidak diizinkan",
                "code" => 405
            ],
            "metadata" => []
        ]);
        exit;
    }

    // Mengambil token aplikasi dari header request.
    $apiToken = getRequestHeader('token');

    // Menolak request jika token aplikasi tidak disertakan.
    if (empty($apiToken)) {
        http_response_code(401);
        echo json_encode(["response" => ["message" => "Token Kredensial Aplikasi Tidak Boleh Kosong", "code" => 401], "metadata" => []]);
        exit;
    }

    // Mengambil districtId dari query parameter sebagai filter daftar village.
    $districtId = isset($_GET['districtId']) ? (int) $_GET['districtId'] : 0;
    if ($districtId <= 0) {
        http_response_code(422);
        echo json_encode(["response" => ["message" => "districtId tidak valid", "code" => 422], "metadata" => []]);
        exit;
    }

    try {
        // Memastikan token terdaftar dan masih berlaku.
        $stmt = $Conn->prepare("SELECT t.*, k.client_id, k.api_name, k.id_api_key FROM api_token t JOIN api_key k ON t.id_api_key = k.id_api_key WHERE t.token = :token LIMIT 1");
        $stmt->execute([':token' => $apiToken]);
        $tokenData = $stmt->fetch();
        if (!$tokenData) {
            http_response_code(401);
            echo json_encode(["response" => ["message" => "Token tidak valid", "code" => 401], "metadata" => []]);
            exit;
        }

        // Memeriksa waktu kedaluwarsa token menggunakan waktu UTC.
        $nowUtc = gmdate('Y-m-d H:i:s');
        if ($tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(["response" => ["message" => "Token sudah kedaluwarsa", "code" => 401], "metadata" => []]);
            exit;
        }

        // Mengambil data village yang berada di district yang diminta.
        $stmt = $Conn->prepare("SELECT villageId, name, oldCode, bps, districtId FROM region_village WHERE districtId = :districtId ORDER BY name ASC");
        $stmt->execute([':districtId' => $districtId]);
        $villages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Mengirim daftar village dan jumlah hasil kepada client.
        http_response_code(200);
        echo json_encode([
            "response" => ["message" => "Data desa/kelurahan berhasil diambil", "code" => 200],
            "metadata" => ["districtId" => $districtId, "total" => count($villages)],
            "data" => $villages
        ]);
    } catch (Exception $e) {
        // Mencatat detail error ke log server dan mengirim response umum.
        error_log('[Village] ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(["response" => ["message" => "Internal Server Error", "code" => 500], "metadata" => []]);
    }
