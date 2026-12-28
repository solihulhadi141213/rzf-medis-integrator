<?php
/**
 * ProsesExport.php
 * Mengekspor data referensi Unit/Satuan ke file Excel (.xlsx) sesuai filter aktif.
 */

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!unitHasAccess('List Unit Reference')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    // ---------- Parameter Filter (whitelist kolom) ----------
    $columns = [
        'unitReferenceId' => 'unitReferenceId',
        'unitName'        => 'unitName',
        'unitDisplay'     => 'unitDisplay',
        'unitCode'        => 'unitCode',
    ];
    $searchFields = ['unitName', 'unitDisplay', 'unitCode'];

    $keyword   = trim((string)($_GET['keyword'] ?? ''));
    $keywordBy = (string)($_GET['keyword_by'] ?? '');
    $orderBy   = $columns[(string)($_GET['OrderBy'] ?? '')] ?? 'unitReferenceId';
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
        'SELECT unitName, unitDisplay, unitCode, unitSystem
         FROM unit_reference' . $whereSql . ' ORDER BY ' . $orderBy . ' ' . $direction
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ---------- Susun Worksheet ----------
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Unit Reference');

    // Header kolom (sesuai urutan template impor)
    $sheet->fromArray(['No', 'Unit/Satuan', 'Display', 'Kode', 'System'], null, 'A1');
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
            $row['unitName'],
            $row['unitDisplay'],
            $row['unitCode'],
            $row['unitSystem'],
        ], null, 'A' . $number);

        $sheet->getStyle('A' . $number . ':E' . $number)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $number++;
    }

    // Auto lebar kolom dan freeze header
    foreach (range('A', 'E') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // ---------- Output File Excel ----------
    $filename = 'Referensi_UnitSatuan_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Unit Reference');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Unit export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'Gagal membuat file ekspor.';
}
