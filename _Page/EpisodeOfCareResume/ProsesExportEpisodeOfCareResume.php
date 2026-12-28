<?php
/**
 * ProsesExportEpisodeOfCareResume.php
 * Mengekspor seluruh data episode of care ke file Excel (.xlsx), satu baris per episode of care.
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
if (!eocResumeHasAccess('Export Episode Of Care')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Kolom export (judul => field) ----------
$columns = [
    'No'                   => null,
    'ID'                   => 'episodeOfCareId',
    'Kode Lokal EOC'       => 'episodeOfCareCode',
    'ID Episode Of Care'   => 'satuSehatCode',
    'No.RM'                => 'noMedicalRecord',
    'ID IHS Pasien'        => 'patientIhs',
    'Nama Pasien'          => 'patientName',
    'Kode Kunjungan Awal'  => 'EncounterCode',
    'ID Encounter'         => 'encounterIhs',
    'Tgl Kunjungan Awal'   => 'registrationLocal',
    'Tujuan'               => 'destinationLabel',
    'Versi ICD'            => 'icdVersion',
    'Kode ICD'             => 'icdCode',
    'Diagnosis'            => 'icdDescription',
    'Kategori Diagnosis'   => 'diagnosisCategoryLabel',
    'ID Condition'         => 'idCondition',
    'Tenaga Medis'         => 'personelName',
    'ID Practitioner'      => 'id_practitioner',
    'Episode Of Care'      => 'referenceName',
    'Tipe System'          => 'episodeOfCareTypeSystem',
    'Tipe Kode'            => 'episodeOfCareTypeCode',
    'Tipe Display'         => 'episodeOfCareTypeDisplay',
    'Status'               => 'statusLabel',
    'Tanggal Mulai'        => 'startLabel',
    'Tanggal Selesai'      => 'endLabel',
    'Jumlah Kunjungan'     => 'linkedCount',
    'Dibuat Pada'          => 'createAtLocal',
    'Dibuat Oleh'          => 'createByLabel',
    'Diubah Pada'          => 'updateAtLocal',
    'Diubah Oleh'          => 'updateByLabel',
];

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Episode Of Care');
    $lastColumn = Coordinate::stringFromColumnIndex(count($columns));
    $sheet->fromArray(array_keys($columns), null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    $statuses = eocResumeStatuses();
    $stmt = $Conn->query(eocResumeSelectSql() . ' ORDER BY c.episodeOfCareId DESC');
    $rowNumber = 2;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['registrationLocal']      = eocResumeFormatDate($row['registrationDatetime']);
        $row['destinationLabel']       = eocResumeDestinationLabel($row['destination']);
        $row['diagnosisCategoryLabel'] = eocResumeLabel(eocResumeDiagnosisCategories(), $row['diagnosisCategory']);
        $row['statusLabel']            = $statuses[$row['episodeOfCareStatus']] ?? $row['episodeOfCareStatus'];
        $row['startLabel']             = eocResumeFormatDay($row['episodeOfCareStart']);
        $row['endLabel']               = empty($row['episodeOfCareEnd']) ? '' : eocResumeFormatDay($row['episodeOfCareEnd']);
        $row['createAtLocal']          = eocResumeFormatDate($row['createAt']);
        $row['updateAtLocal']          = eocResumeFormatDate($row['updateAt']);
        $row['createByLabel']          = eocResumeFormatUser($row['createByName'], $row['createBy']);
        $row['updateByLabel']          = eocResumeFormatUser($row['updateByName'], $row['updateBy']);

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
    $filename = 'EpisodeOfCare_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Episode Of Care');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[EOC Resume export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
