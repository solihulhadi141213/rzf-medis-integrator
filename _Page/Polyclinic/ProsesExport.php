<?php
/**
 * ProsesExport.php
 * Mengekspor data referensi Poliklinik ke file Excel (.xlsx) sesuai filter aktif.
 */

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!polyclinicHasAccess('List Polyclinic')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    // ---------- Parameter Filter (whitelist kolom) ----------
    $columns = [
        'polyclinicId'     => 'polyclinicId',
        'polyclinicCode'   => 'polyclinicCode',
        'polyclinicName'   => 'polyclinicName',
        'satuSehatCode'    => 'satuSehatCode',
        'polyclinicStatus' => 'polyclinicStatus',
    ];
    $searchFields = ['polyclinicCode', 'polyclinicName', 'satuSehatCode'];

    $keyword   = trim((string)($_GET['keyword'] ?? ''));
    $keywordBy = (string)($_GET['keyword_by'] ?? '');
    $orderBy   = $columns[(string)($_GET['OrderBy'] ?? '')] ?? 'polyclinicId';
    $direction = strtoupper((string)($_GET['ShortBy'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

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

    // ---------- Ambil Seluruh Data Sesuai Filter ----------
    $stmt = $Conn->prepare(
        'SELECT polyclinicCode, polyclinicName, satuSehatCode, polyclinicStatus
         FROM polyclinic' . $whereSql . ' ORDER BY ' . $orderBy . ' ' . $direction
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ---------- Susun Worksheet ----------
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Referensi Poliklinik');

    $sheet->fromArray(['No', 'Kode', 'Nama Poli', 'ID Location', 'Status'], null, 'A1');
    $sheet->getStyle('A1:E1')->applyFromArray([
        'font' => ['bold' => true],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER,
        ],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    $number = 2;
    foreach ($rows as $index => $row) {
        $sheet->fromArray([
            $index + 1,
            $row['polyclinicCode'],
            $row['polyclinicName'],
            $row['satuSehatCode'] ?: '-',
            (int)$row['polyclinicStatus'] === 1 ? 'Active' : 'Inactive',
        ], null, 'A' . $number);

        $sheet->getStyle('A' . $number . ':E' . $number)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $number++;
    }

    foreach (range('A', 'E') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // ---------- Output File Excel ----------
    $filename = 'Referensi_Poliklinik_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Polyclinic');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Polyclinic export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'Gagal membuat file ekspor.';
}
