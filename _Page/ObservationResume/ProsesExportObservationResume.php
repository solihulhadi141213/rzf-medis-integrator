<?php
/**
 * ProsesExportObservationResume.php
 * Mengekspor seluruh hasil pemeriksaan pasien ke file Excel (.xlsx): pasien, kunjungan, pemeriksaan,
 * hasil & interpretasi, tenaga medis, dan metadata. Waktu ditampilkan pada zona waktu pengguna.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('Export Observation Resume')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Kolom export (judul => field) ----------
$columns = [
    'No'                       => null,
    'ID'                       => 'observationResumeId',
    'No.RM'                    => 'noMedicalRecord',
    'ID IHS Pasien'            => 'patientIhs',
    'NIK'                      => 'patientNik',
    'Nama Pasien'              => 'patientName',
    'Gender'                   => 'genderLabel',
    'Tanggal Lahir'            => 'patientBirthDate',
    'Kode Kunjungan'           => 'EncounterCode',
    'ID Encounter'             => 'encounterIhs',
    'Tgl Kunjungan'            => 'registrationLocal',
    'Tujuan'                   => 'destinationLabel',
    'Usia Saat Periksa'        => 'ageText',
    'Waktu Periksa'            => 'observationLocal',
    'Kategori'                 => 'categoryName',
    'Kode Kategori'            => 'categoryCode',
    'Pemeriksaan'              => 'observationName',
    'Kode Pemeriksaan (LOINC)' => 'observationCode',
    'Tipe Hasil'               => 'resultType',
    'Hasil'                    => 'resultValue',
    'Satuan'                   => 'unitLabel',
    'Kelompok Usia'            => 'ageGroup',
    'Interpretasi'             => 'interpretationLabel',
    'Kode Interpretasi'        => 'interpretationCode',
    'Kesimpulan'               => 'rangeConclusion',
    'Normal'                   => 'normalLabel',
    'Tenaga Medis'             => 'personelLabel',
    'Keterangan'               => 'OtherDetail',
    'ID Observation'           => 'satuSehatCode',
    'Dibuat Pada'              => 'createAtLocal',
    'Dibuat Oleh'              => 'createByLabel',
    'Diubah Pada'              => 'updateAtLocal',
    'Diubah Oleh'              => 'updateByLabel',
];

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $stmt = $Conn->query(observationResumeSelectSql() . ' ORDER BY r.observationResumeId DESC');

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Observation Resume');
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
        $hasRange = !empty($row['InterpertationByRange']);
        $hasCoded = !empty($row['InterpertationByCoded']);
        $value = observationResumeResultText($row, false);
        $unit = in_array($row['resultType'], ['Numeric', 'Decimal'], true) ? trim((string) ($row['unitName'] ?? '')) : '';
        $row['genderLabel']         = observationResumeGenderLabel($row['patientGender']);
        $row['registrationLocal']   = observationResumeFormatDate($row['registrationDatetime']);
        $row['destinationLabel']    = observationResumeDestinationLabel($row['destination']);
        $row['ageText']             = observationResumeAgeText($row['patientBirthDate'], $row['observationAt']);
        $row['observationLocal']    = observationResumeFormatDate($row['observationAt']);
        $row['resultValue']         = $value === '-' ? '' : $value;
        $row['unitLabel']           = $unit;
        $row['ageGroup']            = !empty($row['InterpertationByAge'])
            ? observationAgeLabel(['ageCategory' => $row['ageCategory'], 'ageMin' => $row['ageMin'], 'ageMax' => $row['ageMax'], 'ageUnit' => $row['ageUnit']])
            : '';
        $row['interpretationLabel'] = $hasRange ? (string) $row['rangeLabel'] : ($hasCoded ? (string) $row['codedLabel'] : '');
        $row['interpretationCode']  = $hasRange ? (string) $row['rangeCode'] : ($hasCoded ? (string) $row['codedCode'] : '');
        $row['rangeConclusion']     = $hasRange ? (string) $row['rangeConclusion'] : '';
        $row['normalLabel']         = $hasRange ? ((int) $row['rangeNormal'] === 1 ? 'Ya' : 'Tidak')
            : ($hasCoded ? ((int) $row['codedNormal'] === 1 ? 'Ya' : 'Tidak') : '');
        $row['personelLabel']       = observationResumePersonelName($row);
        $row['createAtLocal']       = observationResumeFormatDate($row['createAt']);
        $row['updateAtLocal']       = observationResumeFormatDate($row['updateAt']);
        $row['createByLabel']       = observationFormatUser($row['createByName'], $row['createBy']);
        $row['updateByLabel']       = observationFormatUser($row['updateByName'], $row['updateBy']);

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
    $filename = 'Observation_Resume_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Observation Resume');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Observation Resume export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
