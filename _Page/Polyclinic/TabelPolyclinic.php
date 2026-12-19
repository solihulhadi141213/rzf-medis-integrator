<?php
/**
 * TabelPolyclinic.php
 * Menampilkan baris tabel Poliklinik dengan filter, urutan, dan paging.
 * Baris pertama membawa atribut data-page-count, data-current-page, dan data-total-rows.
 */

require_once __DIR__ . '/Common.php';

if (!polyclinicHasAccess('List Polyclinic')) {
    echo '<tr><td colspan="6" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Filter (whitelist kolom) ----------
$columns = [
    'polyclinicId'   => 'polyclinicId',
    'polyclinicCode' => 'polyclinicCode',
    'polyclinicName' => 'polyclinicName',
    'satuSehatCode'  => 'satuSehatCode',
    'polyclinicStatus' => 'polyclinicStatus',
];
$searchFields = ['polyclinicCode', 'polyclinicName', 'satuSehatCode'];

$keywordBy = (string)($_POST['keyword_by'] ?? '');
$keyword   = trim((string)($_POST['keyword'] ?? ''));
$orderBy   = $columns[(string)($_POST['OrderBy'] ?? '')] ?? 'polyclinicId';
$direction = strtoupper((string)($_POST['ShortBy'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
$limit     = min(500, max(1, (int)($_POST['batas'] ?? 10)));
$page      = max(1, (int)($_POST['page_filter'] ?? 1));

// ---------- Susun WHERE (prepared statement) ----------
$where  = [];
$params = [];

if ($keyword !== '') {
    if ($keywordBy !== '' && in_array($keywordBy, $searchFields, true)) {
        $where[] = 'LOWER(' . $keywordBy . ') LIKE :keyword';
        $params[':keyword'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
    } else {
        $parts = [];
        foreach ($searchFields as $index => $field) {
            $name = ':search' . $index;
            $parts[] = "LOWER(COALESCE($field, '')) LIKE $name";
            $params[$name] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

try {
    // ---------- Hitung Total dan Halaman ----------
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM polyclinic' . $whereSql);
    $countStmt->execute($params);
    $total  = (int)$countStmt->fetchColumn();
    $pages  = max(1, (int)ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    // ---------- Ambil Data Halaman Aktif ----------
    $stmt = $Conn->prepare(
        'SELECT polyclinicId, polyclinicCode, polyclinicName, satuSehatCode, polyclinicStatus
         FROM polyclinic' . $whereSql . ' ORDER BY ' . $orderBy . ' ' . $direction . ' LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $meta = ' data-page-count="' . $pages . '" data-current-page="' . $page . '" data-total-rows="' . $total . '"';

    if (!$rows) {
        echo '<tr' . $meta . '><td colspan="6" class="text-center text-muted py-4">Data poliklinik tidak ditemukan.</td></tr>';
        exit;
    }

    $canUpdate = polyclinicHasAccess('Update Polyclinic');
    $canDelete = polyclinicHasAccess('Delete Polyclinic');

    foreach ($rows as $index => $row) {
        $id     = (int)$row['polyclinicId'];
        $active = (int)$row['polyclinicStatus'] === 1;
        $attr   = $index === 0 ? $meta : '';
        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td><a href="#" class="modal_detail" data-id="' . $id . '">' . polyclinicEscape($row['polyclinicCode']) . '</a></td>
            <td>' . polyclinicEscape($row['polyclinicName']) . '</td>
            <td>' . polyclinicEscape($row['satuSehatCode'] ?: '-') . '</td>
            <td><span class="badge ' . ($active ? 'text-bg-success' : 'text-bg-secondary') . '">' . ($active ? 'Active' : 'Inactive') . '</span></td>
            <td class="text-center"><div class="dropdown">
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a href="#" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</a></li>' .
                    ($canUpdate ? '<li><a href="#" class="dropdown-item modal_edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a></li>' : '') .
                    ($canDelete ? '<li><a href="#" class="dropdown-item text-danger modal_hapus" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</a></li>' : '') .
                '</ul>
            </div></td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Polyclinic table] ' . $exception->getMessage());
    echo '<tr><td colspan="6" class="text-center text-danger">Gagal memuat data poliklinik.</td></tr>';
}
