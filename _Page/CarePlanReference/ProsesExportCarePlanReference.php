<?php
/**
 * ProsesExportCarePlanReference.php
 * Mengekspor seluruh referensi rencana perawatan beserta metadata ke file Excel (.xlsx).
 * Waktu ditampilkan pada zona waktu pengguna.
 */

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanReferenceHasAccess('Export Care Plan Reference')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $rows = $Conn->query(carePlanReferenceSelectSql() . ' ORDER BY r.CarePlanReferenceId DESC')->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Referensi Rencana Perawatan');

    // ---------- Header (10 kolom) ----------
    $headers = [
        'No', 'ID', 'Rencana Perawatan', 'Display', 'Code', 'System',
        'Dibuat Pada', 'Dibuat Oleh', 'Diperbarui Pada', 'Diperbarui Oleh',
    ];
    $lastColumn = 'J';
    $sheet->fromArray($headers, null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    // ---------- Isi ----------
    $rowNumber = 2;
    foreach ($rows as $index => $row) {
        $values = [
            $index + 1,
            (int) $row['CarePlanReferenceId'],
            (string) $row['CarePlanCategoryName'],
            (string) $row['CarePlanCategoryDisplay'],
            (string) $row['CarePlanCategoryCode'],
            (string) $row['CarePlanCategorySystem'],
            carePlanReferenceFormatDate($row['CreateAt']),
            carePlanReferenceFormatUser($row['createByName']),
            carePlanReferenceFormatDate($row['UpdateAt']),
            carePlanReferenceFormatUser($row['updateByName']),
        ];
        // Code disimpan sebagai teks agar angka panjang (SNOMED) tidak berubah menjadi notasi ilmiah
        foreach ($values as $columnIndex => $value) {
            $sheet->setCellValueExplicit(
                chr(65 + $columnIndex) . $rowNumber,
                $value,
                is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING
            );
        }
        $rowNumber++;
    }
    if ($rowNumber > 2) {
        $sheet->getStyle('A2:' . $lastColumn . ($rowNumber - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }

    foreach (range('A', $lastColumn) as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // ---------- Output ----------
    $filename = 'Referensi_Rencana_Perawatan_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Care Plan Reference');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[CarePlanReference export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
