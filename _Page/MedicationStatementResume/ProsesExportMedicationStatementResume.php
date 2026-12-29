<?php
/**
 * ProsesExportMedicationStatementResume.php
 * Mengekspor seluruh data medication statement ke file Excel (.xlsx), satu baris per medication statement.
 * Waktu ditampilkan pada zona waktu pengguna; kode disimpan sebagai teks.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationStatementResumeHasAccess('Export Medication Statement')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Kolom export (judul => field) ----------
$columns = [
    'No'                        => null,
    'ID'                        => 'id_medication_statement',
    'Kode Medication Statement' => 'MedicationStatementCode',
    'ID Medication Statement'   => 'SatuSehatCode',
    'No.RM'                     => 'noMedicalRecord',
    'ID IHS Pasien'             => 'patientIhs',
    'Nama Pasien'               => 'patientName',
    'Kode Kunjungan'            => 'EncounterCode',
    'ID Encounter'              => 'encounterIhs',
    'Tgl Kunjungan'             => 'registrationLocal',
    'Tujuan Kunjungan'          => 'destinationLabel',
    'Tenaga Kesehatan'          => 'personelName',
    'ID Practitioner'           => 'id_practitioner',
    'Nama Kategori'             => 'MedicationStatementCategoryName',
    'Display Kategori'          => 'MedicationStatementCategoryDisplay',
    'Code Kategori'             => 'MedicationStatementCategoryCode',
    'System Kategori'           => 'MedicationStatementCategorySystem',
    'Kode KFA'                  => 'KfaObatCode',
    'Display KFA'               => 'KfaObatDisplay',
    'System KFA'                => 'KfaObatSystem',
    'Tanggal Mulai'             => 'startLocal',
    'Tanggal Selesai'           => 'endLocal',
    'Tanggal Pernyataan'        => 'assertedLocal',
    'Dosis'                     => 'dosis',
    'Keterangan'                => 'Keterangan',
    'Status'                    => 'statusLabel',
    'Dibuat Pada'               => 'createAtLocal',
    'Dibuat Oleh'               => 'createByLabel',
    'Diubah Pada'               => 'updateAtLocal',
    'Diubah Oleh'               => 'updateByLabel',
];

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Medication Statement');
    $lastColumn = Coordinate::stringFromColumnIndex(count($columns));
    $sheet->fromArray(array_keys($columns), null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    $statuses = medicationStatementResumeStatuses();
    $stmt = $Conn->query(medicationStatementResumeSelectSql() . ' ORDER BY s.id_medication_statement DESC');
    $rowNumber = 2;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['registrationLocal'] = medicationStatementResumeFormatDate($row['registrationDatetime']);
        $row['destinationLabel']  = medicationStatementResumeDestinationLabel($row['destination']);
        $row['startLocal']        = !empty($row['effectivePeriodStart']) ? medicationStatementResumeFormatDay($row['effectivePeriodStart']) : '';
        $row['endLocal']          = !empty($row['effectivePeriodEnd']) ? medicationStatementResumeFormatDay($row['effectivePeriodEnd']) : '';
        $row['assertedLocal']     = medicationStatementResumeFormatDate($row['dateAsserted']);
        $row['statusLabel']       = $statuses[$row['status']] ?? $row['status'];
        $row['createAtLocal']     = medicationStatementResumeFormatDate($row['CreateAt']);
        $row['updateAtLocal']     = medicationStatementResumeFormatDate($row['UpdateAt']);
        $row['createByLabel']     = medicationStatementResumeFormatUser($row['createByName'], $row['CreateBy']);
        $row['updateByLabel']     = medicationStatementResumeFormatUser($row['updateByName'], $row['UpdateBy']);

        $columnIndex = 1;
        foreach ($columns as $field) {
            $cell = Coordinate::stringFromColumnIndex($columnIndex) . $rowNumber;
            if ($field === null) {
                $sheet->setCellValue($cell, $rowNumber - 1);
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
    for ($index = 1; $index <= count($columns); $index++) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index))->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // ---------- Output file Excel ----------
    $filename = 'MedicationStatement_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Medication Statement');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Medication Statement Resume export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
