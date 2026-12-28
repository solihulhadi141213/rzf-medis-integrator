<?php
/**
 * ProsesExportIcd.php
 * Mengekspor data referensi ICD ke file Excel.
 */

require_once __DIR__ . '/Common.php';

if (!icdHasAccess('List ICD')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $stmt = $Conn->query('SELECT kode, long_des, short_des, icd FROM icd ORDER BY id_icd DESC');
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Referensi ICD');
    $sheet->fromArray(['No', 'Kode', 'Long Description', 'Short Description', 'ICD'], null, 'A1');

    $rowNumber = 2;
    $number = 1;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $sheet->setCellValue('A' . $rowNumber, $number);
        $sheet->setCellValueExplicit('B' . $rowNumber, (string) $row['kode'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('C' . $rowNumber, (string) $row['long_des'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('D' . $rowNumber, (string) $row['short_des'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('E' . $rowNumber, (string) $row['icd'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $rowNumber++;
        $number++;
    }

    foreach (range('A', 'E') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $filename = 'referensi-icd-' . gmdate('Ymd-His') . '.xlsx';
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List ICD');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0, no-store');
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
    exit;
} catch (Throwable $exception) {
    error_log('[ICD export] ' . $exception->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Gagal membuat file ekspor ICD.';
}
