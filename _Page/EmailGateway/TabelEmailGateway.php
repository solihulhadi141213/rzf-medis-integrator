<?php
// Mengambil daftar email gateway dengan filter dan paging aman.
require_once __DIR__ . '/Common.php';

global $Conn;

if (!emailGatewayHasAccess()) {
    echo '<tr><td colspan="7" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

$keywordInput = $_POST['email_keyword'] ?? '';
$keyword = is_string($keywordInput) ? trim($keywordInput) : '';

$statusInput = $_POST['email_status'] ?? '';
$status = in_array($statusInput, ['0', '1'], true) ? (int) $statusInput : '';

$limitInput = filter_var($_POST['email_limit'] ?? 10, FILTER_VALIDATE_INT);
$allowedLimits = [5, 10, 25, 50, 100];
$limit = in_array($limitInput, $allowedLimits, true) ? $limitInput : 10;

$pageInput = filter_var($_POST['email_page_filter'] ?? 1, FILTER_VALIDATE_INT);
$page = $pageInput === false ? 1 : max(1, $pageInput);

$where = [];
$params = [];

if ($keyword !== '') {
    $where[] = '(email_gateway LIKE :keyword_email OR nama_pengirim LIKE :keyword_name OR url_provider LIKE :keyword_url)';
    $params[':keyword_email'] = '%' . $keyword . '%';
    $params[':keyword_name'] = '%' . $keyword . '%';
    $params[':keyword_url'] = '%' . $keyword . '%';
}

if ($status !== '') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM setting_email_gateway' . $whereSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $pageCount = max(1, (int) ceil($total / $limit));
    $page = min($page, $pageCount);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT id_setting_email_gateway, email_gateway, nama_pengirim, url_provider, port_gateway, status
         FROM setting_email_gateway
         ' . $whereSql . '
         ORDER BY id_setting_email_gateway DESC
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
        echo '<tr data-page-count="' . $pageCount . '" data-current-page="' . $page . '"><td colspan="7" class="text-center text-muted py-4">Data email gateway tidak ditemukan.</td></tr>';
        exit;
    }

    foreach ($rows as $index => $row) {
        $id = (int) $row['id_setting_email_gateway'];
        $statusBadge = (int) $row['status'] === 1
            ? '<span class="badge text-bg-success">Aktif</span>'
            : '<span class="badge text-bg-secondary">Tidak aktif</span>';

        $attributes = $index === 0
            ? ' data-page-count="' . $pageCount . '" data-current-page="' . $page . '"'
            : '';

        echo '<tr' . $attributes . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td><a href="#" class="email-detail" data-id="' . $id . '">' . emailGatewayEscape($row['email_gateway']) . '</a></td>
            <td>' . emailGatewayEscape($row['nama_pengirim']) . '</td>
            <td class="text-break">' . emailGatewayEscape($row['url_provider']) . '</td>
            <td class="text-center">' . emailGatewayEscape($row['port_gateway']) . '</td>
            <td class="text-center">' . $statusBadge . '</td>
            <td class="text-center">
                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi">
                        <i class="bi bi-three-dots-vertical" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item email-detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>
                        <li><button type="button" class="dropdown-item email-edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</button></li>
                        <li><button type="button" class="dropdown-item email-send" data-id="' . $id . '"><i class="bi bi-send me-1" aria-hidden="true"></i>Kirim Email</button></li>
                        <li><button type="button" class="dropdown-item text-danger email-delete" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button></li>
                    </ul>
                </div>
            </td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Email gateway table] ' . $exception->getMessage());
    echo '<tr><td colspan="7" class="text-center text-danger">Data email gateway gagal dimuat.</td></tr>';
}
