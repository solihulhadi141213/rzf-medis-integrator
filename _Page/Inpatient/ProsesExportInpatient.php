<?php
/**
 * ProsesExportInpatient.php
 * Menghitung dan mengekspor data rawat inap ke Excel sesuai tab aktif.
 */

require_once __DIR__ . '/Common.php';

$level = trim((string) ($_GET['level'] ?? 'class'));
$classId = filter_var($_GET['class_id'] ?? 0, FILTER_VALIDATE_INT);
$classId = $classId !== false ? (int) $classId : 0;
$roomId = filter_var($_GET['room_id'] ?? 0, FILTER_VALIDATE_INT);
$roomId = $roomId !== false ? (int) $roomId : 0;
$keyword = trim((string) ($_GET['keyword'] ?? ''));
$keyword = mb_check_encoding($keyword, 'UTF-8') ? mb_substr($keyword, 0, 100) : '';

if (!in_array($level, ['class', 'room', 'bed'], true)) {
    inpatientJson(['status' => 'error', 'message' => 'Invalid export level.'], 422);
}
$feature = $level === 'class' ? 'List Class' : ($level === 'room' ? 'List Room' : 'List Bed');
inpatientRequireAccess($feature);

$params = [];
$where = [];
if ($level === 'class') {
    $from = 'inpatient_class AS ic';
    if ($keyword !== '') {
        $where[] = '(ic.inpatientClassCode LIKE :keyword_code OR ic.inpatientClassName LIKE :keyword_name OR ic.satuSehatCode LIKE :keyword_location)';
        $params[':keyword_code'] = '%' . $keyword . '%';
        $params[':keyword_name'] = '%' . $keyword . '%';
        $params[':keyword_location'] = '%' . $keyword . '%';
    }
    $select = 'SELECT ic.inpatientClassCode, ic.inpatientClassName, ic.satuSehatCode, ic.status FROM ' . $from;
} elseif ($level === 'room') {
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
    $select = 'SELECT ir.inpatientRoomCode, ir.inpatientRoomName, ir.satuSehatCode, ir.status, ic.inpatientClassCode, ic.inpatientClassName FROM ' . $from;
} else {
    $from = 'inpatient_bed AS ib INNER JOIN inpatient_room AS ir ON ir.inpatientRoomId = ib.inpatientRoomId INNER JOIN inpatient_class AS ic ON ic.inpatientClassId = ib.inpatientClassId';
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
    $select = 'SELECT ib.inpatientBedCode, ib.satuSehatCode, ib.genderPolicy, ib.status, ir.inpatientRoomCode, ir.inpatientRoomName, ic.inpatientClassCode, ic.inpatientClassName FROM ' . $from;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$countSql = 'SELECT COUNT(*) FROM ' . $from . $whereSql;
$countStmt = $Conn->prepare($countSql);
$countStmt->execute($params);
$count = (int) $countStmt->fetchColumn();

if (isset($_GET['count_only']) && $_GET['count_only'] === '1') {
    inpatientJson(['status' => 'success', 'count' => $count]);
}

require_once __DIR__ . '/../../vendor/autoload.php';

$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Inpatient');

$headers = $level === 'class'
    ? ['No', 'Kode Kelas', 'Nama Kelas', 'ID Location', 'Status']
    : ($level === 'room'
        ? ['No', 'Kode Kelas', 'Nama Kelas', 'Kode Ruangan', 'Nama Ruangan', 'ID Location', 'Status']
        : ['No', 'Kode Kelas', 'Nama Kelas', 'Kode Ruangan', 'Nama Ruangan', 'Kode Tempat Tidur', 'Nama Tempat Tidur', 'Gender', 'ID Location', 'Status']);
foreach ($headers as $column => $header) {
    $sheet->setCellValue([$column + 1, 1], $header);
}

$orderBy = $level === 'class'
    ? ' ORDER BY ic.inpatientClassId DESC'
    : ($level === 'room'
        ? ' ORDER BY ir.inpatientRoomId DESC'
        : ' ORDER BY ib.inpatientBedId DESC');
$stmt = $Conn->prepare($select . $whereSql . $orderBy);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$rowNumber = 2;
foreach ($rows as $index => $row) {
    $status = (int) $row['status'] === 1 ? 'Aktif' : 'Tidak Aktif';
    if ($level === 'class') {
        $values = [$index + 1, $row['inpatientClassCode'], $row['inpatientClassName'], $row['satuSehatCode'], $status];
    } elseif ($level === 'room') {
        $values = [$index + 1, $row['inpatientClassCode'], $row['inpatientClassName'], $row['inpatientRoomCode'], $row['inpatientRoomName'], $row['satuSehatCode'], $status];
    } else {
        $bedName = 'Tempat Tidur ' . $row['inpatientBedCode'] . ' - ' . $row['inpatientRoomName'];
        $values = [$index + 1, $row['inpatientClassCode'], $row['inpatientClassName'], $row['inpatientRoomCode'], $row['inpatientRoomName'], $row['inpatientBedCode'], $bedName, $row['genderPolicy'], $row['satuSehatCode'], $status];
    }
    foreach ($values as $column => $value) {
        $sheet->setCellValue([$column + 1, $rowNumber], $value);
    }
    $rowNumber++;
}

$sheet->freezePane('A2');
$sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->getFont()->setBold(true);
foreach (range('A', $sheet->getHighestColumn()) as $column) {
    $sheet->getColumnDimension($column)->setAutoSize(true);
}

$filename = 'inpatient-' . $level . '-' . gmdate('Ymd-His') . '.xlsx';
while (ob_get_level() > 0) {
    ob_end_clean();
}
LogFeatureActivity($Conn, (int) $SessionIdAkses, $feature);
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
