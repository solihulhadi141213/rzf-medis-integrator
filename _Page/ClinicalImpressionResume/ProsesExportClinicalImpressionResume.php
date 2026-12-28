<?php
/**
 * ProsesExportClinicalImpressionResume.php
 * Mengekspor seluruh data clinical impression ke file Excel (.xlsx), satu baris per clinical impression.
 * Investigasi digabung dalam satu sel (satu baris per investigasi). Waktu ditampilkan pada zona waktu pengguna;
 * kode disimpan sebagai teks.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionResumeHasAccess('Export Clinical Impression Resume')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Kolom export (judul => field) ----------
$columns = [
    'No'                       => null,
    'ID'                       => 'id_clinical_impression',
    'Kode Clinical Impression' => 'ClinicalImpressionCode',
    'ID Clinical Impression'   => 'SatuSehatCode',
    'No.RM'                    => 'noMedicalRecord',
    'ID IHS Pasien'            => 'patientIhs',
    'Nama Pasien'              => 'patientName',
    'Kode Kunjungan'           => 'EncounterCode',
    'ID Encounter'             => 'encounterIhs',
    'Tgl Kunjungan'            => 'registrationLocal',
    'Tujuan Kunjungan'         => 'destinationLabel',
    'Tenaga Kesehatan'         => 'personelName',
    'ID Practitioner'          => 'id_practitioner',
    'Nama Referensi'           => 'referenceName',
    'Nama Kategori'            => 'clinical_impression_name',
    'Code'                     => 'clinical_impression_code',
    'Display'                  => 'clinical_impression_display',
    'System'                   => 'clinical_impression_system',
    'Waktu Assesment'          => 'assessmentLocal',
    'Status'                   => 'statusLabel',
    'Prognosis'                => 'prognosisLabel',
    'Prognosis Code'           => 'prognosis_code',
    'Prognosis Display'        => 'prognosis_display',
    'Prognosis System'         => 'prognosis_system',
    'Summary'                  => 'summary',
    'Investigasi'              => 'investigationText',
    'Dibuat Pada'              => 'createAtLocal',
    'Dibuat Oleh'              => 'createByLabel',
    'Diubah Pada'              => 'updateAtLocal',
    'Diubah Oleh'              => 'updateByLabel',
];

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Clinical Impression');
    $lastColumn = Coordinate::stringFromColumnIndex(count($columns));
    $sheet->fromArray(array_keys($columns), null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    // Investigasi seluruh clinical impression, dikelompokkan per ID (format: tipe/ID - keterangan)
    $investigations = [];
    $investigationStmt = $Conn->query(
        'SELECT id_clinical_impression, resource_type, resource_id, keterangan
         FROM clinical_impression_investigation
         ORDER BY id_clinical_impression ASC, id_clinical_impression_investigation ASC'
    );
    while ($investigation = $investigationStmt->fetch(PDO::FETCH_ASSOC)) {
        $investigations[(int) $investigation['id_clinical_impression']][] = $investigation['resource_type'] . '/'
            . $investigation['resource_id'] . ' - ' . $investigation['keterangan'];
    }

    $statuses = clinicalImpressionResumeStatuses();
    $stmt = $Conn->query(clinicalImpressionResumeSelectSql() . ' ORDER BY c.id_clinical_impression DESC');
    $rowNumber = 2;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['registrationLocal'] = clinicalImpressionResumeFormatDate($row['registrationDatetime']);
        $row['destinationLabel']  = clinicalImpressionResumeDestinationLabel($row['destination']);
        $row['assessmentLocal']   = clinicalImpressionResumeFormatDate($row['DatetimeAssesment']);
        $row['statusLabel']       = $statuses[$row['status']] ?? $row['status'];
        $row['prognosisLabel']    = trim((string) $row['prognosis_code']) !== '' ? clinicalImpressionResumePrognosisLabel($row['prognosis_code']) : '';
        $row['investigationText'] = implode("\n", $investigations[(int) $row['id_clinical_impression']] ?? []);
        $row['createAtLocal']     = clinicalImpressionResumeFormatDate($row['CreateAt']);
        $row['updateAtLocal']     = clinicalImpressionResumeFormatDate($row['UpdateAt']);
        $row['createByLabel']     = clinicalImpressionResumeFormatUser($row['createByName'], $row['CreateBy']);
        $row['updateByLabel']     = clinicalImpressionResumeFormatUser($row['updateByName'], $row['UpdateBy']);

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
    $filename = 'ClinicalImpression_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Clinical Impression Resume');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
