<?php
/**
 * ProsesExport.php
 * Mengekspor seluruh data obat & alkes ke file Excel (.xlsx) menggunakan PhpSpreadsheet.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationHasAccess('List Medication')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    // Urutan kolom sama dengan template import
    $columns = [
        'No'                     => null,
        'ID Medication'          => 'satuSehatCode',
        'Kode'                   => 'medicationLocalCode',
        'Nama/Merek'             => 'medicationName',
        'Group'                  => 'medicationGroup',
        'Kategori'               => 'medicationCategory',
        'Kode KFA'               => 'kfaCode',
        'Display KFA'            => 'kfaDisplay',
        'Sistem KFA'             => 'kfaSystem',
        'Nama Satuan/Sediaan'    => 'medicationFormName',
        'Kode Satuan/Sediaan'    => 'medicationFormCode',
        'Display Satuan/Sediaan' => 'medicationFormDisplay',
        'Sistem Satuan/Sediaan'  => 'medicationFormSystem',
        'Kode Tipe Racikan'      => 'medicationTypeCode',
        'Display Tipe Racikan'   => 'medicationTypeDisplay',
        'Sistem Tipe Racikan'    => 'medicationTypeSystem',
        'ID Manufaktur'          => 'manufacturerId',
        'Nama Manufaktur'        => 'manufacturerName',
        'Ingridient'             => 'medicationIngredient',
        'Harga Pokok'            => 'CostPrice',
        'Stok Aktual'            => 'ActualStock',
        'Stok Minimum'           => 'MinimumStock',
        'Status'                 => 'medicationStatus',
    ];
    $numericFields = ['CostPrice', 'ActualStock', 'MinimumStock'];
    $lastColumn = Coordinate::stringFromColumnIndex(count($columns));

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Obat & Alkes');

    // Header kolom
    $sheet->fromArray(array_keys($columns), null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    // Isi data; kolom teks ditulis eksplisit sebagai string agar kode berawalan nol tidak berubah
    $fields = array_filter(array_values($columns));
    $stmt = $Conn->query('SELECT ' . implode(', ', $fields) . ' FROM medication ORDER BY medicationId DESC');
    $rowNumber = 2;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $columnIndex = 1;
        foreach ($columns as $field) {
            $cell = Coordinate::stringFromColumnIndex($columnIndex) . $rowNumber;
            if ($field === null) {
                $sheet->setCellValue($cell, $rowNumber - 1);
            } elseif (in_array($field, $numericFields, true)) {
                $sheet->setCellValue($cell, $row[$field] === null ? null : (float) $row[$field]);
            } else {
                $sheet->setCellValueExplicit($cell, (string) ($row[$field] ?? ''), DataType::TYPE_STRING);
            }
            $columnIndex++;
        }
        $rowNumber++;
    }
    if ($rowNumber > 2) {
        $sheet->getStyle('A2:' . $lastColumn . ($rowNumber - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }

    // Lebar kolom otomatis dan freeze header
    for ($index = 1; $index <= count($columns); $index++) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index))->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // Output file Excel
    $filename = 'Obat_Alkes_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Medication');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Medication export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
