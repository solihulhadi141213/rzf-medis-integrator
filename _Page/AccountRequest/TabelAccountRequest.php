<?php
/**
 * TabelAccountRequest.php
 * Menampilkan baris data tabel permintaan akses beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!accountRequestHasAccess('List Account')) {
    echo '<tr><td colspan="6" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query & Validasi ----------
$allowedColumns = [
    'id_account_request' => 'id_account_request',
    'nik'                => 'nik',
    'nama'               => 'nama',
    'kontak'             => 'kontak',
    'email'              => 'email',
    'status'             => 'status',
];
$searchFields = ['nik', 'nama', 'kontak', 'email', 'status'];

$keywordBy = (string) ($_POST['keyword_by'] ?? '');
$keyword   = trim((string) ($_POST['keyword'] ?? ''));
$orderBy   = $allowedColumns[(string) ($_POST['OrderBy'] ?? '')] ?? 'id_account_request';
$direction = strtoupper((string) ($_POST['ShortBy'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
$limit     = min(500, max(1, (int) ($_POST['batas'] ?? 10)));
$page      = max(1, (int) ($_POST['page_filter'] ?? 1));

$where  = [];
$params = [];

if ($keyword !== '') {
    if ($keywordBy === 'status') {
        $where[]           = 'status = :statusKeyword';
        $params[':statusKeyword'] = $keyword;
    } elseif ($keywordBy !== '' && isset($allowedColumns[$keywordBy]) && in_array($keywordBy, $searchFields, true)) {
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
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM account_request' . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT id_account_request, nama, kontak, email, status
         FROM account_request' . $whereSql . " ORDER BY $orderBy $direction LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="6" class="text-center text-muted py-4">Data permintaan akses tidak ditemukan.</td></tr>';
        exit;
    }

    $canDecide = accountRequestHasAccess('Create Account') || accountRequestHasAccess('Update Account');
    $canUpdate = accountRequestHasAccess('Update Account');
    $canDelete = accountRequestHasAccess('Delete Account');

    $badgeMap = [
        'Pending'  => 'bg-warning text-dark',
        'Diterima' => 'bg-success',
        'Ditolak'  => 'bg-danger',
    ];

    foreach ($rows as $index => $row) {
        $id         = (int) $row['id_account_request'];
        $status     = (string) ($row['status'] ?? 'Pending');
        $badgeClass = $badgeMap[$status] ?? 'bg-secondary';
        $isAccepted = $status === 'Diterima';
        $attr       = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td><a href="#" class="modal_detail" data-id="' . $id . '">' . accountRequestEscape($row['nama'] ?: '-') . '</a></td>
            <td>' . accountRequestEscape($row['kontak'] ?: '-') . '</td>
            <td>' . accountRequestEscape($row['email'] ?: '-') . '</td>
            <td class="text-center"><span class="badge ' . $badgeClass . '">' . accountRequestEscape($status) . '</span></td>
            <td class="text-center"><div class="dropdown">
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a href="#" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-info-circle me-2" aria-hidden="true"></i>Detail</a></li>' .
                    (!$isAccepted && $canDecide ? '<li><a href="#" class="dropdown-item modal_keputusan" data-id="' . $id . '"><i class="bi bi-check2-square me-2" aria-hidden="true"></i>Terima / Tolak</a></li>' : '') .
                    (!$isAccepted && $canUpdate ? '<li><a href="#" class="dropdown-item modal_edit" data-id="' . $id . '"><i class="bi bi-pencil me-2" aria-hidden="true"></i>Edit</a></li>' : '') .
                    (!$isAccepted && $canDelete ? '<li><a href="#" class="dropdown-item modal_hapus" data-id="' . $id . '"><i class="bi bi-trash me-2" aria-hidden="true"></i>Hapus</a></li>' : '') .
                '</ul>
            </div></td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[AccountRequest table] ' . $exception->getMessage());
    echo '<tr><td colspan="6" class="text-center text-danger">Gagal memuat data permintaan akses.</td></tr>';
}
