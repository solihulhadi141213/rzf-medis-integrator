<?php
/**
 * ProsesExportConditionResume.php
 * Mengekspor seluruh diagnosis pasien ke file Excel (.xlsx): pasien, kunjungan, dokter, diagnosis ICD,
 * status, ID Condition, dan metadata. Waktu ditampilkan pada zona waktu pengguna.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!conditionHasAccess('Export Condition')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Kolom export (judul => field) ----------
$columns = [
    'No'                => null,
    'ID'                => 'diagnosisId',
    'No.RM'             => 'noMedicalRecord',
    'ID IHS Pasien'     => 'patientIhs',
    'Nama Pasien'       => 'patientName',
    'Kode Kunjungan'    => 'EncounterCode',
    'ID Encounter'      => 'encounterIhs',
    'Tgl Kunjungan'     => 'registrationLocal',
    'Tujuan'            => 'destinationLabel',
    'Waktu Diagnosis'   => 'createAtLocal',
    'Dokter'            => 'doctorLabel',
    'Kategori'          => 'categoryLabel',
    'Versi ICD'         => 'icdVersion',
    'Kode ICD'          => 'icdCode',
    'Deskripsi'         => 'icdDescription',
    'Keterangan Dokter' => 'diagnosisText',
    'Status Kasus'      => 'caseStatus',
    'Status Kepastian'  => 'certaintyLabel',
    'ID Condition'      => 'idCondition',
    'Dibuat Oleh'       => 'createByLabel',
    'Diubah Pada'       => 'updateAtLocal',
    'Diubah Oleh'       => 'updateByLabel',
];

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $stmt = $Conn->query(conditionSelectSql() . ' ORDER BY d.diagnosisId DESC');

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Condition Resume');
    $lastColumn = Coordinate::stringFromColumnIndex(count($columns));
    $sheet->fromArray(array_keys($columns), null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    // ---------- Isi baris (semua sebagai teks eksplisit) ----------
    $rowNumber = 2;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['registrationLocal'] = conditionFormatDate($row['registrationDatetime']);
        $row['destinationLabel']  = conditionDestinationLabel($row['destination']);
        $row['createAtLocal']     = conditionFormatDate($row['createAt']);
        $row['updateAtLocal']     = conditionFormatDate($row['updateAt']);
        $row['doctorLabel']       = conditionDoctorName($row) === '-' ? '' : conditionDoctorName($row);
        $row['categoryLabel']     = conditionLabel(conditionCategories(), $row['category']);
        $row['certaintyLabel']    = conditionLabel(conditionCertaintyStatuses(), $row['certaintyStatus']);
        $row['createByLabel']     = conditionFormatUser($row['createByName'], $row['createBy']);
        $row['updateByLabel']     = conditionFormatUser($row['updateByName'], $row['updateBy']);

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
    $filename = 'Condition_Resume_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Condition');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Condition Resume export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
