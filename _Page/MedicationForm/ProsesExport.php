<?php
/**
 * ProsesExport.php
 * Mengekspor seluruh data referensi medication form ke file Excel (.xlsx).
 */

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationFormHasAccess('List Medication Form')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $stmt = $Conn->query(
        'SELECT medicationFormCategory, medicationFormGroup, medicationFormName, medicationFormDisplay, medicationFormCode, medicationFormSystem
         FROM medication_form_reference
         ORDER BY medicationFormId DESC'
    );

    $spreadsheet = new Spreadsheet();
    $sheet       = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Referensi Medication Form');

    // Header kolom
    $sheet->fromArray(
        ['No', 'Kategori', 'Group Sediaan', 'Nama Sediaan', 'Display Sediaan', 'Kode Sediaan', 'Sistem Referensi'],
        null,
        'A1'
    );
    $sheet->getStyle('A1:G1')->applyFromArray([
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
            $row['medicationFormCategory'],
            $row['medicationFormGroup'],
            $row['medicationFormName'],
            $row['medicationFormDisplay'],
            $row['medicationFormCode'],
            $row['medicationFormSystem'],
        ], null, 'A' . $rowNumber);

        $sheet->getStyle('A' . $rowNumber . ':G' . $rowNumber)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $rowNumber++;
    }

    // Auto lebar kolom dan freeze header
    foreach (range('A', 'G') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // Output file Excel
    $filename = 'Referensi_Medication_Form_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Medication Form');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[MedicationForm export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'Gagal membuat file ekspor.';
}
