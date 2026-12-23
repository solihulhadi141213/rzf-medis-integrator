<?php
// Memuat daftar kredensial dengan filter dan paging berbasis prepared statement.
require_once __DIR__ . '/Common.php';
if (!satuSehatHasAccess('List Credential Satusehat')) {
    echo '<tr><td colspan="6" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

$keywordValue = $_POST['keyword'] ?? '';
$statusValue = $_POST['status'] ?? '';
$keyword = is_string($keywordValue) ? trim($keywordValue) : '';
$status = is_string($statusValue) ? $statusValue : '';
$allowedLimits = [5, 10, 25, 50, 100];
$limitValue = filter_var($_POST['limit'] ?? 10, FILTER_VALIDATE_INT);
$limit = in_array($limitValue, $allowedLimits, true) ? $limitValue : 10;
$pageValue = filter_var($_POST['page_filter'] ?? 1, FILTER_VALIDATE_INT);
$page = max(1, $pageValue === false ? 1 : $pageValue);
$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = '(credentialName LIKE :keyword_name OR baseUrl LIKE :keyword_url OR organizationId LIKE :keyword_organization)';
    $searchValue = '%' . $keyword . '%';
    $params[':keyword_name'] = $searchValue;
    $params[':keyword_url'] = $searchValue;
    $params[':keyword_organization'] = $searchValue;
}
if ($status === '0' || $status === '1') {
    $where[] = 'status = :status';
    $params[':status'] = (int) $status;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM satusehat' . $whereSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $pageCount = max(1, (int) ceil($total / $limit));
    $page = min($page, $pageCount);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT credentialId, credentialName, baseUrl, organizationId, status
         FROM satusehat' . $whereSql . '
         ORDER BY credentialId DESC
         LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pageCount . '" data-current-page="' . $page . '"><td colspan="6" class="text-center text-muted py-4">Data kredensial tidak ditemukan.</td></tr>';
        exit;
    }

    foreach ($rows as $index => $row) {
        $id = (int) $row['credentialId'];
        $statusBadge = (int) $row['status'] === 1
            ? '<span class="badge text-bg-success">Aktif</span>'
            : '<span class="badge text-bg-secondary">Tidak aktif</span>';
        $pageAttributes = $index === 0
            ? ' data-page-count="' . $pageCount . '" data-current-page="' . $page . '"'
            : '';

        echo '<tr' . $pageAttributes . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td><button type="button" class="btn btn-link p-0 text-start text-decoration-none satu-sehat-detail" data-id="' . $id . '" title="Lihat detail">' . satuSehatEscape($row['credentialName']) . '</button></td>
            <td class="text-break">' . satuSehatEscape($row['baseUrl']) . '</td>
            <td class="text-break">' . satuSehatEscape($row['organizationId']) . '</td>
            <td class="text-center">' . $statusBadge . '</td>
            <td class="text-center"><div class="dropdown">
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><button type="button" class="dropdown-item satu-sehat-detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>
                    <li><button type="button" class="dropdown-item satu-sehat-edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</button></li>
                    <li><button type="button" class="dropdown-item satu-sehat-test" data-id="' . $id . '"><i class="bi bi-plug me-2" aria-hidden="true"></i>Uji Koneksi</button></li>
                    <li><button type="button" class="dropdown-item text-danger satu-sehat-delete" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button></li>
                </ul>
            </div></td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[SATUSEHAT credential list] ' . $exception->getMessage());
    echo '<tr><td colspan="6" class="text-center text-danger">Data kredensial gagal dimuat.</td></tr>';
}
?>
