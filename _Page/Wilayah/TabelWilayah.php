<?php
/**
 * TabelWilayah.php
 * Menampilkan daftar wilayah sesuai tingkat dan induk yang dipilih.
 */
require_once __DIR__ . '/Common.php';

$level = (string) ($_GET['level'] ?? 'province');
$levels = wilayahLevels();
if (!isset($levels[$level])) {
    http_response_code(400);
    exit;
}
wilayahRequireAccess('List ' . $levels[$level]['permission']);
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = $page !== false && $page > 0 ? $page : 1;
$limit = 25;
$parentId = filter_var($_GET['parent_id'] ?? 0, FILTER_VALIDATE_INT);
$parentId = $parentId !== false && $parentId > 0 ? $parentId : 0;
$meta = $levels[$level];
if ($meta['parent'] !== null && $parentId < 1) {
    echo '<tr data-page-count="0" data-current-page="1"><td colspan="4" class="text-center text-muted py-4">Pilih wilayah induk terlebih dahulu.</td></tr>';
    exit;
}

$where = $meta['parent'] !== null ? ' WHERE ' . $meta['parent'] . ' = :parent_id' : '';
$count = $Conn->prepare('SELECT COUNT(*) FROM ' . $meta['table'] . $where);
if ($meta['parent'] !== null) {
    $count->bindValue(':parent_id', $parentId, PDO::PARAM_INT);
}
$count->execute();
$total = (int) $count->fetchColumn();
$pages = max(1, (int) ceil($total / $limit));
$page = min($page, $pages);
$offset = ($page - 1) * $limit;
$stmt = $Conn->prepare('SELECT ' . $meta['id'] . ' AS id, name, bps FROM ' . $meta['table'] . $where . ' ORDER BY name ASC, ' . $meta['id'] . ' ASC LIMIT :limit OFFSET :offset');
if ($meta['parent'] !== null) {
    $stmt->bindValue(':parent_id', $parentId, PDO::PARAM_INT);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$permissions = [
    'detail' => wilayahHasAccess('List ' . $meta['permission']),
    'edit' => wilayahHasAccess('Update ' . $meta['permission']),
    'delete' => wilayahHasAccess('Delete ' . $meta['permission']),
];
if (!$rows) {
    echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="4" class="text-center text-muted py-4">Belum ada data wilayah.</td></tr>';
    exit;
}
foreach ($rows as $index => $row) {
    $id = (int) $row['id'];
    echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '">';
    echo '<td class="text-center">' . ($offset + $index + 1) . '</td>';
    echo '<td>';
    if ($level !== 'village') {
        echo '<button type="button" class="btn btn-link p-0 text-start wilayah-open-child" data-level="' . wilayahEscape($level) . '" data-id="' . $id . '" data-name="' . wilayahEscape($row['name']) . '">' . wilayahEscape($row['name']) . '</button>';
    } else {
        echo wilayahEscape($row['name']);
    }
    echo '</td><td>' . wilayahEscape($row['bps']) . '</td><td class="text-center">';
    if (array_filter($permissions)) {
        echo '<div class="dropdown"><button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opsi ' . wilayahEscape($row['name']) . '"><i class="bi bi-three-dots-vertical"></i></button><ul class="dropdown-menu dropdown-menu-end">';
        if ($permissions['detail']) echo '<li><button type="button" class="dropdown-item wilayah-detail" data-level="' . wilayahEscape($level) . '" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>';
        if ($permissions['edit']) echo '<li><button type="button" class="dropdown-item wilayah-edit" data-level="' . wilayahEscape($level) . '" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</button></li>';
        if ($permissions['delete']) echo '<li><button type="button" class="dropdown-item wilayah-delete" data-level="' . wilayahEscape($level) . '" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button></li>';
        echo '</ul></div>';
    }
    echo '</td></tr>';
}
