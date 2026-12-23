<?php
// Memuat daftar kredensial dengan prepared statement, filter, paging, dan output ter-escape.
require_once __DIR__ . '/Common.php';
if (!googleApiHasAccess()) {
    echo '<tr><td colspan="5" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}
$keyword = googleApiPost('keyword', 255);
$status = googleApiPost('status', 1);
$limitValue = filter_var($_POST['limit'] ?? 10, FILTER_VALIDATE_INT);
$limit = in_array($limitValue, [5, 10, 25, 50, 100], true) ? $limitValue : 10;
$pageValue = filter_var($_POST['page_filter'] ?? 1, FILTER_VALIDATE_INT);
$page = max(1, $pageValue === false ? 1 : $pageValue);
$where = [];
$params = [];
if ($keyword !== '') {
    $where[] = '(credential_env LIKE :environment OR client_id LIKE :client_id)';
    $search = '%' . $keyword . '%';
    $params[':environment'] = $search;
    $params[':client_id'] = $search;
}
if ($status === '0' || $status === '1') {
    $where[] = 'status = :status';
    $params[':status'] = (int) $status;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
try {
    $count = $Conn->prepare('SELECT COUNT(*) FROM setting_google' . $whereSql);
    $count->execute($params);
    $pages = max(1, (int) ceil((int) $count->fetchColumn() / $limit));
    $page = min($page, $pages);
    $offset = ($page - 1) * $limit;
    $stmt = $Conn->prepare('SELECT id_setting_google, credential_env, client_id, status FROM setting_google' . $whereSql . ' ORDER BY id_setting_google DESC LIMIT :limit OFFSET :offset');
    foreach ($params as $key => $value) $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="5" class="text-center text-muted py-4">Data Google API tidak ditemukan.</td></tr>';
        exit;
    }
    foreach ($rows as $index => $row) {
        $id = (int) $row['id_setting_google'];
        $badge = (int) $row['status'] === 1 ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Tidak aktif</span>';
        $meta = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';
        echo '<tr' . $meta . '><td class="text-center">' . ($offset + $index + 1) . '</td><td><button type="button" class="btn btn-link p-0 text-start text-decoration-none google-api-detail" data-id="' . $id . '" title="Lihat detail">' . googleApiEscape($row['credential_env']) . '</button></td><td class="text-break">' . googleApiEscape($row['client_id']) . '</td><td class="text-center">' . $badge . '</td><td class="text-center"><div class="dropdown"><button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button><ul class="dropdown-menu dropdown-menu-end"><li><button type="button" class="dropdown-item google-api-detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li><li><button type="button" class="dropdown-item google-api-edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</button></li><li><button type="button" class="dropdown-item text-danger google-api-delete" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button></li></ul></div></td></tr>';
    }
} catch (Throwable $exception) {
    error_log('[Google API list] ' . $exception->getMessage());
    echo '<tr><td colspan="5" class="text-center text-danger">Data Google API gagal dimuat.</td></tr>';
}
?>
