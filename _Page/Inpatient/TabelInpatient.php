<?php
/**
 * TabelInpatient.php
 * Menampilkan baris tabel kelas, ruangan, atau tempat tidur.
 */

require_once __DIR__ . '/Common.php';

$level = inpatientPostGet('level', 'class');
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = $page !== false && $page > 0 ? $page : 1;
$limit = 25;
$keyword = trim((string) ($_GET['keyword'] ?? ''));
$keyword = mb_check_encoding($keyword, 'UTF-8') ? mb_substr($keyword, 0, 100) : '';
$classId = filter_var($_GET['class_id'] ?? 0, FILTER_VALIDATE_INT);
$classId = $classId !== false ? (int) $classId : 0;
$roomId = filter_var($_GET['room_id'] ?? 0, FILTER_VALIDATE_INT);
$roomId = $roomId !== false ? (int) $roomId : 0;

function inpatientPostGet(string $key, string $default): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? $value : $default;
}

$permissions = [];
$from = '';
$where = [];
$params = [];
if ($level === 'room') {
    inpatientRequireAccess('List Room');
    $permissions = [
        'detail' => inpatientHasAccess('List Room'),
        'edit' => inpatientHasAccess('Update Room'),
        'delete' => inpatientHasAccess('Delete Room')
    ];
    $from = 'inpatient_room AS ir INNER JOIN inpatient_class AS ic ON ic.inpatientClassId = ir.inpatientClassId';
    if ($classId > 0) {
        $where[] = 'ir.inpatientClassId = :class_id';
        $params[':class_id'] = $classId;
    }
    if ($keyword !== '') {
        $where[] = '(ir.inpatientRoomCode LIKE :keyword_code OR ir.inpatientRoomName LIKE :keyword_name OR ir.satuSehatCode LIKE :keyword_location)';
        $params[':keyword_code'] = '%' . $keyword . '%';
        $params[':keyword_name'] = '%' . $keyword . '%';
        $params[':keyword_location'] = '%' . $keyword . '%';
    }
} elseif ($level === 'bed') {
    inpatientRequireAccess('List Bed');
    $permissions = [
        'detail' => inpatientHasAccess('List Bed'),
        'edit' => inpatientHasAccess('Update Bed'),
        'delete' => inpatientHasAccess('Delete Bed')
    ];
    $from = 'inpatient_bed AS ib
             INNER JOIN inpatient_room AS ir ON ir.inpatientRoomId = ib.inpatientRoomId
             INNER JOIN inpatient_class AS ic ON ic.inpatientClassId = ib.inpatientClassId';
    if ($roomId > 0) {
        $where[] = 'ib.inpatientRoomId = :room_id';
        $params[':room_id'] = $roomId;
    }
    if ($keyword !== '') {
        $where[] = '(ib.inpatientBedCode LIKE :keyword_code OR ib.satuSehatCode LIKE :keyword_location OR ir.inpatientRoomName LIKE :keyword_room)';
        $params[':keyword_code'] = '%' . $keyword . '%';
        $params[':keyword_location'] = '%' . $keyword . '%';
        $params[':keyword_room'] = '%' . $keyword . '%';
    }
} else {
    $level = 'class';
    inpatientRequireAccess('List Class');
    $permissions = [
        'detail' => inpatientHasAccess('List Class'),
        'edit' => inpatientHasAccess('Update Class'),
        'delete' => inpatientHasAccess('Delete Class')
    ];
    $from = 'inpatient_class AS ic';
    if ($keyword !== '') {
        $where[] = '(ic.inpatientClassCode LIKE :keyword_code OR ic.inpatientClassName LIKE :keyword_name OR ic.satuSehatCode LIKE :keyword_location)';
        $params[':keyword_code'] = '%' . $keyword . '%';
        $params[':keyword_name'] = '%' . $keyword . '%';
        $params[':keyword_location'] = '%' . $keyword . '%';
    }
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$count = $Conn->prepare('SELECT COUNT(*) FROM ' . $from . $whereSql);
$count->execute($params);
$total = (int) $count->fetchColumn();
$pages = max(1, (int) ceil($total / $limit));
$page = min($page, $pages);
$offset = ($page - 1) * $limit;

if ($level === 'room') {
    $sql = 'SELECT ir.*, ic.inpatientClassCode, ic.inpatientClassName FROM ' . $from . $whereSql . ' ORDER BY ir.inpatientRoomId DESC LIMIT :limit OFFSET :offset';
} elseif ($level === 'bed') {
    $sql = 'SELECT ib.*, ir.inpatientRoomCode, ir.inpatientRoomName, ic.inpatientClassCode, ic.inpatientClassName FROM ' . $from . $whereSql . ' ORDER BY ib.inpatientBedId DESC LIMIT :limit OFFSET :offset';
} else {
    $sql = 'SELECT ic.* FROM ' . $from . $whereSql . ' ORDER BY ic.inpatientClassId DESC LIMIT :limit OFFSET :offset';
}

$stmt = $Conn->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="7" class="text-center text-muted py-4">Belum ada data.</td></tr>';
    exit;
}

foreach ($rows as $index => $row) {
    echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '">';
    echo '<td class="text-center">' . ($offset + $index + 1) . '</td>';
    if ($level === 'class') {
        $id = (int) $row['inpatientClassId'];
        echo '<td>' . inpatientEscape($row['inpatientClassCode']) . '</td>';
        echo '<td><button type="button" class="btn btn-link p-0 text-start inpatient-open-room" data-id="' . $id . '" data-name="' . inpatientEscape($row['inpatientClassName']) . '">' . inpatientEscape($row['inpatientClassName']) . '</button></td>';
        echo '<td>' . inpatientEscape($row['satuSehatCode']) . '</td>';
        echo '<td>' . ((int) $row['status'] === 1 ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Tidak Aktif</span>') . '</td>';
    } elseif ($level === 'room') {
        $id = (int) $row['inpatientRoomId'];
        echo '<td>' . inpatientEscape($row['inpatientRoomCode']) . '</td>';
        echo '<td><button type="button" class="btn btn-link p-0 text-start inpatient-open-bed" data-id="' . $id . '" data-name="' . inpatientEscape($row['inpatientRoomName']) . '">' . inpatientEscape($row['inpatientRoomName']) . '</button></td>';
        echo '<td>' . inpatientEscape($row['satuSehatCode']) . '</td>';
        echo '<td>' . ((int) $row['status'] === 1 ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Tidak Aktif</span>') . '</td>';
    } else {
        echo '<td>' . inpatientEscape($row['inpatientBedCode']) . '</td>';
        echo '<td>' . inpatientEscape('Tempat Tidur ' . $row['inpatientBedCode'] . ' - ' . $row['inpatientRoomName']) . '</td>';
        echo '<td>' . inpatientEscape($row['genderPolicy']) . '</td>';
        echo '<td>' . inpatientEscape($row['satuSehatCode']) . '</td>';
        echo '<td>' . ((int) $row['status'] === 1 ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Tidak Aktif</span>') . '</td>';
        $id = (int) $row['inpatientBedId'];
    }
    echo '<td class="text-center">';
    if (array_filter($permissions)) {
        echo '<div class="dropdown"><button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-three-dots-vertical"></i></button><ul class="dropdown-menu dropdown-menu-end">';
        if ($permissions['detail']) {
            echo '<li><button type="button" class="dropdown-item inpatient-detail" data-level="' . inpatientEscape($level) . '" data-id="' . $id . '"><i class="bi bi-eye me-2"></i>Detail</button></li>';
        }
        if ($permissions['edit']) {
            echo '<li><button type="button" class="dropdown-item inpatient-edit" data-level="' . inpatientEscape($level) . '" data-id="' . $id . '"><i class="bi bi-pencil me-2"></i>Edit</button></li>';
        }
        if ($permissions['delete']) {
            echo '<li><button type="button" class="dropdown-item inpatient-delete" data-level="' . inpatientEscape($level) . '" data-id="' . $id . '"><i class="bi bi-trash me-2"></i>Hapus</button></li>';
        }
        echo '</ul></div>';
    }
    echo '</td></tr>';
}
