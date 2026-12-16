<?php
    // Shared bootstrap dan helper untuk endpoint Procedure.
    if (ob_get_level() === 0) {
        ob_start();
    }
    require_once __DIR__ . '/../../_Config/Connection.php';
    require_once __DIR__ . '/../../_Config/Session.php';
    require_once __DIR__ . '/../../_Config/Helper.php';

    function procedureEscape($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    function procedureHasAccess(string $feature): bool
    {
        global $Conn, $SessionIdAkses;
        return !empty($SessionIdAkses)
            && GetStatusAccess($Conn, (int)$SessionIdAkses, $feature);
    }

    function procedureJson(array $payload): void
    {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    function procedureInput(string $key): string
    {
        return trim((string)($_POST[$key] ?? ''));
    }

    function procedureGetRecord(int $id): ?array
    {
        global $Conn;
        $stmt = $Conn->prepare('SELECT * FROM procedure_reference WHERE procedureReferenceId = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    function procedureSelect2Categories(string $keyword = '', int $page = 1): array
    {
        global $Conn;
        $limit = 10;
        $offset = ($page - 1) * $limit;
        $where = 'WHERE 1';
        $params = [];
        if ($keyword !== '') {
            $where .= ' AND (LOWER(procedureCategoryName) LIKE :kw_name OR LOWER(procedureCategoryCode) LIKE :kw_code)';
            $keywordPattern = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
            $params[':kw_name'] = $keywordPattern;
            $params[':kw_code'] = $keywordPattern;
        }
        $countStmt = $Conn->prepare('SELECT COUNT(*) FROM procedure_reference ' . $where);
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();
        $stmt = $Conn->prepare('SELECT procedureCategoryName, procedureCategoryCode, procedureCategoryDipsplay, procedureCategorySystem FROM procedure_reference ' . $where . ' ORDER BY procedureReferenceId DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $results = [];
        foreach ($rows as $row) {
            $results[] = [
                'id' => $row['procedureCategoryName'],
                'text' => $row['procedureCategoryName'],
                'category_code' => $row['procedureCategoryCode'],
                'category_display' => $row['procedureCategoryDipsplay'],
                'category_system' => $row['procedureCategorySystem'],
            ];
        }
        return ['results' => $results, 'pagination' => ['more' => count($results) === $limit && $offset + count($results) < $total]];
    }

    function procedureSelect2BodySites(string $keyword = '', int $page = 1): array
    {
        global $Conn;
        $limit = 10;
        $offset = ($page - 1) * $limit;
        $where = 'WHERE 1';
        $params = [];
        if ($keyword !== '') {
            $where .= ' AND (LOWER(body_site_name) LIKE :kw_name OR LOWER(body_site_code) LIKE :kw_code)';
            $keywordPattern = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
            $params[':kw_name'] = $keywordPattern;
            $params[':kw_code'] = $keywordPattern;
        }
        $countStmt = $Conn->prepare('SELECT COUNT(*) FROM body_site ' . $where);
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();
        $stmt = $Conn->prepare('SELECT body_site_name, body_site_display, body_site_code, body_site_system FROM body_site ' . $where . ' ORDER BY id_body_site DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $results = [];
        foreach ($rows as $row) {
            $results[] = [
                'id' => $row['body_site_name'],
                'text' => $row['body_site_name'],
                'body_site_code' => $row['body_site_code'],
                'body_site_display' => $row['body_site_display'],
                'body_site_system' => $row['body_site_system'],
            ];
        }
        return ['results' => $results, 'pagination' => ['more' => count($results) === $limit && $offset + count($results) < $total]];
    }

    function procedureSelect2Icd9(string $keyword = '', int $page = 1): array
    {
        global $Conn;
        $limit = 10;
        $offset = ($page - 1) * $limit;
        $where = "WHERE icd = 'ICD9'";
        $params = [];
        if ($keyword !== '') {
            $where .= ' AND (LOWER(long_des) LIKE :kw_description OR LOWER(kode) LIKE :kw_code)';
            $keywordPattern = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
            $params[':kw_description'] = $keywordPattern;
            $params[':kw_code'] = $keywordPattern;
        }
        $countStmt = $Conn->prepare('SELECT COUNT(*) FROM icd ' . $where);
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();
        $stmt = $Conn->prepare('SELECT kode, long_des FROM icd ' . $where . ' ORDER BY id_icd DESC LIMIT :limit OFFSET :offset');
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $results = [];
        foreach ($rows as $row) {
            $results[] = [
                'id' => $row['kode'],
                'text' => $row['long_des'],
                'icd9_code' => $row['kode'],
                'icd9_description' => $row['long_des'],
            ];
        }
        return ['results' => $results, 'pagination' => ['more' => count($results) === $limit && $offset + count($results) < $total]];
    }