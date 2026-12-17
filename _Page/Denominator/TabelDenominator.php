<?php
/**
 * TabelDenominator.php
 * Menampilkan baris data tabel referensi denominator beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!denominatorHasAccess('List Medication Denominator')) {
    echo '<tr><td colspan="6" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query & Validasi ----------
$allowedColumns = [
    'medicationDenominatorId'      => 'medicationDenominatorId',
    'medicationDenominatorName'    => 'medicationDenominatorName',
    'medicationDenominatorDisplay' => 'medicationDenominatorDisplay',
    'medicationDenominatorCode'    => 'medicationDenominatorCode',
    'medicationDenominatorSystem'  => 'medicationDenominatorSystem',
];
$searchFields = [
    'medicationDenominatorName',
    'medicationDenominatorDisplay',
    'medicationDenominatorCode',
    'medicationDenominatorSystem',
];

$keywordBy = (string) ($_POST['keyword_by'] ?? '');
$keyword   = trim((string) ($_POST['keyword'] ?? ''));
$orderBy   = $allowedColumns[(string) ($_POST['OrderBy'] ?? '')] ?? 'medicationDenominatorId';
$direction = strtoupper((string) ($_POST['ShortBy'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
$limit     = min(500, max(1, (int) ($_POST['batas'] ?? 10)));
$page      = max(1, (int) ($_POST['page_filter'] ?? 1));

$where  = [];
$params = [];

if ($keyword !== '') {
    if ($keywordBy !== '' && isset($allowedColumns[$keywordBy]) && in_array($keywordBy, $searchFields, true)) {
        $where[]            = 'LOWER(' . $allowedColumns[$keywordBy] . ') LIKE :keyword';
        $params[':keyword'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
    } else {
        $parts = [];
        foreach ($searchFields as $index => $field) {
            $paramName          = ':search' . $index;
            $parts[]            = "LOWER(COALESCE($field, '')) LIKE $paramName";
            $params[$paramName] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM medication_denominator' . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT medicationDenominatorId, medicationDenominatorName, medicationDenominatorDisplay, medicationDenominatorCode, medicationDenominatorSystem
         FROM medication_denominator' . $whereSql . " ORDER BY $orderBy $direction LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="6" class="text-center text-muted py-4">Data referensi denominator tidak ditemukan.</td></tr>';
        exit;
    }

    $canUpdate = denominatorHasAccess('Update Medication Denominator');
    $canDelete = denominatorHasAccess('Delete Medication Denominator');

    foreach ($rows as $index => $row) {
        $id   = (int) $row['medicationDenominatorId'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td><a href="#" class="modal_detail" data-id="' . $id . '">' . denominatorEscape($row['medicationDenominatorName'] ?: '-') . '</a></td>
            <td>' . denominatorEscape($row['medicationDenominatorDisplay'] ?: '-') . '</td>
            <td>' . denominatorEscape($row['medicationDenominatorCode'] ?: '-') . '</td>
            <td>' . denominatorEscape($row['medicationDenominatorSystem'] ?: '-') . '</td>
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
    error_log('[Denominator table] ' . $exception->getMessage());
    echo '<tr><td colspan="6" class="text-center text-danger">Gagal memuat data referensi denominator.</td></tr>';
}
