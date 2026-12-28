<?php
/**
 * ProsesExportCarePlanResume.php
 * Mengekspor seluruh data rencana perawatan ke file Excel (.xlsx), satu baris per care plan.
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
if (!carePlanResumeHasAccess('Export Care Plan')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Kolom export (judul => field) ----------
$columns = [
    'No'                 => null,
    'ID'                 => 'CarePlanId',
    'Kode Care Plan'     => 'CarePlanCode',
    'ID Care Plan'       => 'SatuSehatCode',
    'No.RM'              => 'noMedicalRecord',
    'ID IHS Pasien'      => 'patientIhs',
    'Nama Pasien'        => 'patientName',
    'Kode Kunjungan'     => 'EncounterCode',
    'ID Encounter'       => 'encounterIhs',
    'Tgl Kunjungan'      => 'registrationLocal',
    'Tujuan Kunjungan'   => 'destinationLabel',
    'Tenaga Kesehatan'   => 'personelName',
    'ID Practitioner'    => 'id_practitioner',
    'Judul'              => 'CarePlanTitle',
    'Nama Referensi'     => 'CarePlanCategoryName',
    'Display'            => 'CarePlanCategoryDisplay',
    'Code'               => 'CarePlanCategoryCode',
    'System'             => 'CarePlanCategorySystem',
    'Tujuan'             => 'intentLabel',
    'Status'             => 'statusLabel',
    'Deskripsi'          => 'CarePlanDescription',
    'Dibuat Pada'        => 'createAtLocal',
    'Dibuat Oleh'        => 'createByLabel',
    'Diubah Pada'        => 'updateAtLocal',
    'Diubah Oleh'        => 'updateByLabel',
];

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Care Plan');
    $lastColumn = Coordinate::stringFromColumnIndex(count($columns));
    $sheet->fromArray(array_keys($columns), null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    $statuses = carePlanResumeStatuses();
    $intents = carePlanResumeIntents();
    $stmt = $Conn->query(carePlanResumeSelectSql() . ' ORDER BY c.CarePlanId DESC');
    $rowNumber = 2;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['registrationLocal'] = carePlanResumeFormatDate($row['registrationDatetime']);
        $row['destinationLabel']  = carePlanResumeDestinationLabel($row['destination']);
        $row['intentLabel']       = $intents[$row['CarePlanIntent']] ?? $row['CarePlanIntent'];
        $row['statusLabel']       = $statuses[$row['CarePlanStatus']] ?? $row['CarePlanStatus'];
        $row['createAtLocal']     = carePlanResumeFormatDate($row['createAt']);
        $row['updateAtLocal']     = carePlanResumeFormatDate($row['updateAt']);
        $row['createByLabel']     = carePlanResumeFormatUser($row['createByName'], $row['createBy']);
        $row['updateByLabel']     = carePlanResumeFormatUser($row['updateByName'], $row['updateBy']);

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
    $filename = 'CarePlan_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Care Plan');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Care Plan Resume export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
