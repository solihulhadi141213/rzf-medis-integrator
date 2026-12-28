<?php
/**
 * ProsesExport.php
 * Mengekspor seluruh data referensi numerator ke file Excel (.xlsx).
 */

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!numeratorHasAccess('List Medication Numerator')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $stmt = $Conn->query(
        'SELECT medicationNumeratorName, medicationNumeratorUnit, medicationNumeratorCode, medicationNumeratorSystem
         FROM medication_numerator
         ORDER BY medicationNumeratorId DESC'
    );

    $spreadsheet = new Spreadsheet();
    $sheet       = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Referensi Numerator');

    // Header kolom
    $sheet->fromArray(
        ['No', 'Nama Numerator', 'Unit', 'Code', 'System'],
        null,
        'A1'
    );
    $sheet->getStyle('A1:E1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical'   => Alignment::VERTICAL_CENTER,
        ],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    $rowNumber = 2;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $index => $row) {
        $sheet->fromArray([
            $index + 1,
            $row['medicationNumeratorName'],
            $row['medicationNumeratorUnit'],
            $row['medicationNumeratorCode'],
            $row['medicationNumeratorSystem'],
        ], null, 'A' . $rowNumber);

        $sheet->getStyle('A' . $rowNumber . ':E' . $rowNumber)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $rowNumber++;
    }

    // Auto lebar kolom dan freeze header
    foreach (range('A', 'E') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // Output file Excel
    $filename = 'Referensi_Numerator_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Medication Numerator');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Numerator export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'Gagal membuat file ekspor.';
}
