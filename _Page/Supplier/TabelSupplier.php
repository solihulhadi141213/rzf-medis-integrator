<?php
require_once __DIR__ . '/Common.php';

if (!supplierHasAccess('List Supplier')) {
    echo '<tr><td colspan="6" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// Keep ordering safe by allowing only actual schema columns.
$columns = [
    'id_supplier' => 'id_supplier',
    'company_name' => 'company_name',
    'company_email' => 'company_email',
    'pic_name' => 'pic_name',
    'pic_contact' => 'pic_contact',
    'bank_name' => 'bank_name',
    'account_number' => 'account_number',
    'create_at' => 'create_at',
];
$searchFields = ['company_name', 'company_email', 'pic_name', 'pic_contact', 'bank_name', 'account_number'];
$keywordBy = (string)($_POST['keyword_by'] ?? '');
$keyword = trim((string)($_POST['keyword'] ?? ''));
$orderBy = $columns[(string)($_POST['OrderBy'] ?? '')] ?? 'id_supplier';
$direction = strtoupper((string)($_POST['ShortBy'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
$limit = min(500, max(1, (int)($_POST['batas'] ?? 10)));
$page = max(1, (int)($_POST['page_filter'] ?? 1));
$where = [];
$params = [];

if ($keyword !== '') {
    if ($keywordBy !== '' && isset($columns[$keywordBy]) && in_array($keywordBy, $searchFields, true)) {
        $where[] = 'LOWER(' . $columns[$keywordBy] . ') LIKE :keyword';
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
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM supplier' . $whereSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    $pages = max(1, (int)ceil($total / $limit));
    $page = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT id_supplier, company_name, company_email, pic_name, pic_contact, bank_name, account_number
         FROM supplier' . $whereSql . " ORDER BY $orderBy $direction LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="6" class="text-center text-muted py-4">Data supplier tidak ditemukan.</td></tr>';
        exit;
    }

    $canUpdate = supplierHasAccess('Update Supplier');
    $canDelete = supplierHasAccess('Delete Supplier');
    foreach ($rows as $index => $row) {
        $id = (int)$row['id_supplier'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';
        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td><a href="#" class="modal_detail" data-id="' . $id . '">' . supplierEscape($row['company_name']) . '</a></td>
            <td>' . supplierEscape($row['company_email'] ?: '-') . '</td>
            <td>' . supplierEscape($row['pic_name'] ?: '-') . '</td>
            <td>' . supplierEscape($row['pic_contact'] ?: '-') . '</td>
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
    error_log('[Supplier table] ' . $exception->getMessage());
    echo '<tr><td colspan="6" class="text-center text-danger">Gagal memuat data supplier.</td></tr>';
}
