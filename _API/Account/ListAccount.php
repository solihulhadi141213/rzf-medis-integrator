<?php
    // Response Header
    header('Content-Type: application/json');
    header('Expires: '.gmdate('D, d M Y H:i:s \G\M\T', time() + (10 * 60)));
    header("Cache-Control: no-store, no-cache, must-revalidate");
    header('Pragma: no-cache');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Credentials: false');
    header("Access-Control-Allow-Methods: GET");
    header("Access-Control-Allow-Headers: X-Requested-With, Content-Type, Accept, Origin, x-token, token");

    date_default_timezone_set('UTC');

    include "../../_Config/Connection.php";
    include "../../_Config/Helper.php";
    require "../../_Config/RateLimiter.php";

    $Limiter = new RateLimiter($Conn);
    $Limiter->check("list_account");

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

    function getRequestHeader(string $name): string
    {
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $key => $value) {
                if (strtolower($key) === strtolower($name)) return trim($value);
            }
        }
        $headerKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($_SERVER[$headerKey]) ? trim($_SERVER[$headerKey]) : '';
    }

    $apiToken = getRequestHeader('token');
    if (empty($apiToken)) {
        http_response_code(401);
        echo json_encode(["response"=>["message"=>"Token tidak ditemukan atau tidak valid","code"=>401],"metadata"=>[]]);
        exit;
    }

    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    $order_by = isset($_GET['order_by']) ? validateAndSanitizeInput($_GET['order_by']) : 'accountId';
    $short_by = isset($_GET['short_by']) ? strtoupper(validateAndSanitizeInput($_GET['short_by'])) : 'DESC';
    $keyword_by = isset($_GET['keyword_by']) ? validateAndSanitizeInput($_GET['keyword_by']) : '';
    $keyword = isset($_GET['keyword']) ? validateAndSanitizeInput($_GET['keyword']) : '';

    if ($limit < 10) $limit = 10;
    if ($limit > 100) $limit = 100;
    if ($page < 1) $page = 1;

    $allowedColumns = [
        'accountId',
        'id_account_level',
        'photo',
        'name',
        'email',
        'phone',
        'status',
        'createdBy',
        'createdDate',
        'updatedBy',
        'updatedDate'
    ];

    if (!in_array($order_by, $allowedColumns, true)) {
        http_response_code(400);
        echo json_encode(["response"=>["message"=>"order_by tidak valid","code"=>400],"metadata"=>[]]);
        exit;
    }

    if (!in_array($short_by, ['ASC','DESC'], true)) {
        http_response_code(400);
        echo json_encode(["response"=>["message"=>"short_by harus ASC atau DESC","code"=>400],"metadata"=>[]]);
        exit;
    }

    if ($keyword_by !== '' && !in_array($keyword_by, $allowedColumns, true)) {
        http_response_code(400);
        echo json_encode(["response"=>["message"=>"keyword_by tidak valid","code"=>400],"metadata"=>[]]);
        exit;
    }

    $offset = ($page - 1) * $limit;

    try {
        $stmt = $Conn->prepare("SELECT t.*, k.client_id, k.api_name, k.id_api_key FROM api_token t JOIN api_key k ON t.id_api_key = k.id_api_key WHERE t.token = :token LIMIT 1");
        $stmt->execute([':token' => $apiToken]);
        $tokenData = $stmt->fetch();

        if (!$tokenData) {
            http_response_code(401);
            echo json_encode(["response"=>["message"=>"Token tidak valid","code"=>401],"metadata"=>[]]);
            exit;
        }

        $nowUtc = gmdate('Y-m-d H:i:s');
        if ($tokenData['datetime_expired'] < $nowUtc) {
            http_response_code(401);
            echo json_encode(["response"=>["message"=>"Token sudah kedaluwarsa","code"=>401],"metadata"=>[]]);
            exit;
        }

        $where = "WHERE 1";
        $params = [];
        if ($keyword !== '' && $keyword_by !== '') {
            $where .= " AND a.`{$keyword_by}` LIKE :keyword";
            $params[':keyword'] = "%{$keyword}%";
        }

        $countSql = "SELECT COUNT(*) AS total FROM account a " . $where;
        $countStmt = $Conn->prepare($countSql);
        $countStmt->execute($params);
        $countRow = $countStmt->fetch();
        $total = (int) ($countRow['total'] ?? 0);

        $sql = "SELECT
            a.accountId,
            a.id_account_level,
            al.level_name,
            a.photo,
            a.name,
            a.email,
            a.phone,
            a.status,
            a.createdBy,
            ca.name AS createdName,
            a.createdDate,
            a.updatedBy,
            ua.name AS updated_name,
            a.updatedDate
        FROM account a
        LEFT JOIN account_level al ON a.id_account_level = al.id_account_level
        LEFT JOIN account ca ON a.createdBy = ca.accountId
        LEFT JOIN account ua ON a.updatedBy = ua.accountId
        " . $where;
        $sql .= " ORDER BY a.`{$order_by}` {$short_by} LIMIT {$offset}, {$limit}";

        $stmt = $Conn->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['status'] = isset($row['status']) ? (int) $row['status'] : 0;
            $row['status_display'] = $row['status'] === 1 ? 'Active' : 'Inactive';
            $row['createdBy'] = isset($row['createdBy']) ? (int) $row['createdBy'] : null;
            $row['updatedBy'] = isset($row['updatedBy']) ? (int) $row['updatedBy'] : null;
            if ($row['createdName'] === null) {
                unset($row['createdName']);
            }
            if ($row['updated_name'] === null) {
                unset($row['updated_name']);
            }
        }
        unset($row);

        http_response_code(200);
        echo json_encode([
            "response" => ["message" => "List account berhasil diambil","code" => 200],
            "metadata" => [
                "total" => $total,
                "retrieved_at" => gmdate('Y-m-d H:i:s') 
            ],
            "data" => $rows
        ]);
    } catch (Exception $e) {
        error_log('[ListAccount] ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(["response"=>["message"=>"Internal Server Error","code"=>500],"metadata"=>[]]);
    }
