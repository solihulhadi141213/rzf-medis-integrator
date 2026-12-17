<?php
/**
 * TabelIcd.php
 * Menampilkan baris referensi ICD sesuai filter dan halaman.
 */

require_once __DIR__ . '/Common.php';

if (!icdHasAccess('List ICD')) {
    http_response_code(403);
    echo '<tr><td colspan="6" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

$searchColumns = [
    'kode' => 'kode',
    'long_des' => 'long_des',
    'short_des' => 'short_des',
    'icd' => 'icd',
];
$keyword = icdPost('keyword', 255);
$keywordBy = icdPost('keyword_by', 30);
$direction = strtoupper(icdPost('direction', 4)) === 'ASC' ? 'ASC' : 'DESC';
$limit = filter_var($_POST['batas'] ?? 10, FILTER_VALIDATE_INT);
$limit = $limit !== false && in_array($limit, [10, 25, 50, 100], true) ? $limit : 10;
$page = filter_var($_POST['page_filter'] ?? 1, FILTER_VALIDATE_INT);
$page = $page !== false && $page > 0 ? $page : 1;
$whereSql = '';
$params = [];

if ($keyword !== '') {
    if (isset($searchColumns[$keywordBy])) {
        $whereSql = ' WHERE ' . $searchColumns[$keywordBy] . ' LIKE :keyword';
        $params[':keyword'] = '%' . $keyword . '%';
    } else {
        $conditions = [];
        foreach (array_values($searchColumns) as $index => $column) {
            $placeholder = ':search' . $index;
            $conditions[] = $column . ' LIKE ' . $placeholder;
            $params[$placeholder] = '%' . $keyword . '%';
        }
        $whereSql = ' WHERE (' . implode(' OR ', $conditions) . ')';
    }
}

try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM icd' . $whereSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $pages = max(1, (int) ceil($total / $limit));
    $page = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT id_icd, kode, long_des, short_des, icd FROM icd' . $whereSql .
        ' ORDER BY id_icd ' . $direction . ' LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $placeholder => $value) {
        $stmt->bindValue($placeholder, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="6" class="text-center text-muted py-4">Data referensi ICD tidak ditemukan.</td></tr>';
        exit;
    }

    $canUpdate = icdHasAccess('Update ICD');
    $canDelete = icdHasAccess('Delete ICD');
    foreach ($rows as $index => $row) {
        $id = (int) $row['id_icd'];
        $longDescription = (string) $row['long_des'];
        $shortDescription = (string) $row['short_des'];
        $longDisplay = mb_strlen($longDescription, 'UTF-8') > 30 ? mb_substr($longDescription, 0, 27, 'UTF-8') . '...' : $longDescription;
        $shortDisplay = mb_strlen($shortDescription, 'UTF-8') > 30 ? mb_substr($shortDescription, 0, 27, 'UTF-8') . '...' : $shortDescription;
        $metadata = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        echo '<tr' . $metadata . '>';
        echo '<td class="text-center">' . ($offset + $index + 1) . '</td>';
        echo '<td><button type="button" class="btn btn-link p-0 icd-detail" data-id="' . $id . '">' . icdEscape($row['kode']) . '</button></td>';
        echo '<td title="' . icdEscape($longDescription) . '">' . icdEscape($longDisplay) . '</td>';
        echo '<td title="' . icdEscape($shortDescription) . '">' . icdEscape($shortDisplay) . '</td>';
        echo '<td><i>' . icdEscape($row['icd']) . '</i></td>';
        echo '<td class="text-center"><div class="dropdown">';
        echo '<button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Opsi ' . icdEscape($row['kode']) . '"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>';
        echo '<ul class="dropdown-menu dropdown-menu-end"><li><button type="button" class="dropdown-item icd-detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>';
        if ($canUpdate) {
            echo '<li><button type="button" class="dropdown-item icd-edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</button></li>';
        }
        if ($canDelete) {
            echo '<li><button type="button" class="dropdown-item icd-delete" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button></li>';
        }
        echo '</ul></div></td></tr>';
    }
} catch (Throwable $exception) {
    error_log('[ICD table] ' . $exception->getMessage());
    http_response_code(500);
    echo '<tr><td colspan="6" class="text-center text-danger">Gagal memuat data ICD.</td></tr>';
}
