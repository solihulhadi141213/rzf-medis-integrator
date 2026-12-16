<?php
    require_once __DIR__ . '/Common.php';
    $keyword = trim((string)($_GET['keyword'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    header('Content-Type: application/json');
    echo json_encode(procedureSelect2Categories($keyword, $page));