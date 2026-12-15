<?php
    // Shared bootstrap and helpers for allergen endpoints.
    if (ob_get_level() === 0) {
        ob_start();
    }
    require_once __DIR__ . '/../../_Config/Connection.php';
    require_once __DIR__ . '/../../_Config/Session.php';
    require_once __DIR__ . '/../../_Config/Helper.php';

    function allergenEscape($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    function allergenHasAccess(string $feature): bool
    {
        global $Conn, $SessionIdAkses;
        return !empty($SessionIdAkses)
            && GetStatusAccess($Conn, (int)$SessionIdAkses, $feature);
    }

    function allergenJson(array $payload): void
    {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    function allergenInput(string $key): string
    {
        return trim((string)($_POST[$key] ?? ''));
    }

    function allergenGetRecord(int $id): ?array
    {
        global $Conn;
        $stmt = $Conn->prepare('SELECT * FROM allergen WHERE AllergenId = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
