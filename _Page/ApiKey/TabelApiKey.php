<?php
// Menampilkan data API Key dengan filter, paging, dan output HTML yang di-escape.
require_once __DIR__ . '/Common.php';
if (!apiKeyHasAccess('List Credential')) {
    echo '<tr><td colspan="5" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}
$keyword = apiKeyPost('keyword', 255);
$status = apiKeyPost('status', 1);
$limitValue = filter_var($_POST['limit'] ?? 10, FILTER_VALIDATE_INT);
$limit = in_array($limitValue, [5, 10, 25, 50, 100], true) ? $limitValue : 10;
$pageValue = filter_var($_POST['page_filter'] ?? 1, FILTER_VALIDATE_INT);
$page = max(1, $pageValue === false ? 1 : $pageValue);
$conditions = [];
$params = [];
if ($keyword !== '') {
    $conditions[] = '(api_name LIKE :name OR api_description LIKE :description OR client_id LIKE :client_id)';
    $search = '%' . $keyword . '%';
    $params[':name'] = $search;
    $params[':description'] = $search;
    $params[':client_id'] = $search;
}
if ($status === '0' || $status === '1') {
    $conditions[] = 'status = :status';
    $params[':status'] = (int) $status;
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
try {
    $count = $Conn->prepare('SELECT COUNT(*) FROM api_key' . $where);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / $limit));
    $page = min($page, $pages);
    $offset = ($page - 1) * $limit;
    $stmt = $Conn->prepare('SELECT id_api_key, api_name, client_id, status FROM api_key' . $where . ' ORDER BY id_api_key DESC LIMIT :limit OFFSET :offset');
    foreach ($params as $key => $value) $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="5" class="text-center text-muted py-4">Data API Key tidak ditemukan.</td></tr>';
        exit;
    }
    foreach ($rows as $index => $row) {
        $id = (int) $row['id_api_key'];
        $badge = (int) $row['status'] === 1 ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Tidak aktif</span>';
        $meta = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';
        echo '<tr' . $meta . '><td class="text-center">' . ($offset + $index + 1) . '</td><td><button type="button" class="btn btn-link p-0 text-start text-decoration-none api-key-detail" data-id="' . $id . '" title="Lihat detail">' . apiKeyEscape($row['api_name']) . '</button></td><td class="font-monospace text-break">' . apiKeyEscape($row['client_id']) . '</td><td class="text-center">' . $badge . '</td><td class="text-center"><div class="dropdown"><button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button><ul class="dropdown-menu dropdown-menu-end"><li><button type="button" class="dropdown-item api-key-detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li><li><button type="button" class="dropdown-item api-key-edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</button></li><li><button type="button" class="dropdown-item text-danger api-key-delete" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button></li></ul></div></td></tr>';
    }
} catch (Throwable $exception) {
    error_log('[API Key list] ' . $exception->getMessage());
    echo '<tr><td colspan="5" class="text-center text-danger">Data API Key gagal dimuat.</td></tr>';
}
?>
