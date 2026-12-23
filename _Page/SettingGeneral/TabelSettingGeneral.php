<?php
// Mengambil daftar setting dengan filter dan paging aman.
require_once __DIR__ . '/Common.php';
if (!settingGeneralHasAccess()) {
    echo '<tr><td colspan="6" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

$keywordInput = $_POST['keyword'] ?? '';
$environmentInput = $_POST['setting_name'] ?? '';
$statusInput = $_POST['status'] ?? '';
$keyword = is_string($keywordInput) ? trim($keywordInput) : '';
$environment = is_string($environmentInput) ? trim($environmentInput) : '';
$status = is_string($statusInput) ? $statusInput : '';
$allowedEnvironments = ['Development', 'Staging', 'Production'];
$allowedLimits = [5, 10, 25, 50, 100];
$limitValue = $_POST['limit'] ?? 10;
$limitInput = filter_var($limitValue, FILTER_VALIDATE_INT);
$limitInput = $limitInput === false ? 10 : $limitInput;
$limit = in_array($limitInput, $allowedLimits, true) ? $limitInput : 10;
$pageValue = filter_var($_POST['page_filter'] ?? 1, FILTER_VALIDATE_INT);
$page = max(1, $pageValue === false ? 1 : $pageValue);
$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = '(hospital_name LIKE :keyword_name OR hospital_address LIKE :keyword_address OR hospital_contact LIKE :keyword_contact OR hospital_email LIKE :keyword_email OR base_url LIKE :keyword_url)';
    $searchValue = '%' . $keyword . '%';
    $params[':keyword_name'] = $searchValue;
    $params[':keyword_address'] = $searchValue;
    $params[':keyword_contact'] = $searchValue;
    $params[':keyword_email'] = $searchValue;
    $params[':keyword_url'] = $searchValue;
}
if (in_array($environment, $allowedEnvironments, true)) {
    $where[] = 'setting_name = :setting_name';
    $params[':setting_name'] = $environment;
}
if ($status === '0' || $status === '1') {
    $where[] = 'status = :status';
    $params[':status'] = (int) $status;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM setting' . $whereSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $pageCount = max(1, (int) ceil($total / $limit));
    $page = min($page, $pageCount);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT id_setting, setting_name, base_url, hospital_name, status
         FROM setting' . $whereSql . '
         ORDER BY id_setting DESC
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
        echo '<tr data-page-count="' . $pageCount . '" data-current-page="' . $page . '"><td colspan="6" class="text-center text-muted py-4">Data pengaturan tidak ditemukan.</td></tr>';
        exit;
    }

    foreach ($rows as $index => $row) {
        $id = (int) $row['id_setting'];
        $statusBadge = (int) $row['status'] === 1
            ? '<span class="badge text-bg-success">Aktif</span>'
            : '<span class="badge text-bg-secondary">Tidak aktif</span>';
        $pageAttributes = $index === 0
            ? ' data-page-count="' . $pageCount . '" data-current-page="' . $page . '"'
            : '';
        echo '<tr' . $pageAttributes . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td><button type="button" class="btn btn-link p-0 text-start text-decoration-none setting-detail" data-id="' . $id . '" title="Lihat detail"><i>' . settingGeneralEscape($row['setting_name']) . '</i></button></td>
            <td>' . settingGeneralEscape($row['hospital_name']) . '</td>
            <td class="text-break">' . settingGeneralEscape($row['base_url']) . '</td>
            <td class="text-center">' . $statusBadge . '</td>
            <td class="text-center"><div class="dropdown">
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><button type="button" class="dropdown-item setting-detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>
                    <li><button type="button" class="dropdown-item setting-edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</button></li>
                    <li><button type="button" class="dropdown-item text-danger setting-delete" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button></li>
                </ul>
            </div></td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[General setting list] ' . $exception->getMessage());
    echo '<tr><td colspan="6" class="text-center text-danger">Data pengaturan gagal dimuat.</td></tr>';
}
?>
