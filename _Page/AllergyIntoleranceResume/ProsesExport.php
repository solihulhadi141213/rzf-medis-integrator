<?php
/**
 * ProsesExport.php
 * Mengekspor seluruh data alergi pasien ke file Excel (.xlsx): pasien, kunjungan, dokter,
 * informasi allergen, deskripsi, dan metadata.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergyHasAccess('List Allergy')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Kolom export (judul => field) ----------
$columns = [
    'No'                 => null,
    'ID'                 => 'allergyId',
    'No.RM'              => 'noMedicalRecord',
    'ID IHS Pasien'      => 'patientIhs',
    'NIK'                => 'patientNik',
    'Nama Pasien'        => 'patientName',
    'Gender'             => 'genderLabel',
    'Tanggal Lahir'      => 'patientBirthDate',
    'Status Rekam Medis' => 'medicalRecordStatus',
    'Kode Kunjungan'     => 'EncounterCode',
    'ID Encounter'       => 'encounterIhs',
    'Tanggal Kunjungan'  => 'registrationLocal',
    'Tujuan Kunjungan'   => 'destinationLabel',
    'Usia Saat Datang'   => 'ageAtVisit',
    'Kode Dokter'        => 'medicalPersonelCode',
    'ID IHS Dokter'      => 'id_practitioner',
    'Kategori Dokter'    => 'medicalPersonelCategory',
    'Nama Dokter'        => 'medicalPersonelName',
    'Kategori Allergen'  => 'allergenCategory',
    'Nama Allergen'      => 'allergenName',
    'Kode Allergen'      => 'allergenCode',
    'Display Allergen'   => 'allergenDisplay',
    'System Allergen'    => 'allergenSystem',
    'Status Klinis'      => 'clinicalStatus',
    'Status Verifikasi'  => 'verificationStatus',
    'Deskripsi'          => 'allergyDescription',
    'ID Allergy'         => 'satuSehatCode',
    'Dibuat Pada'        => 'createAtLocal',
    'Dibuat Oleh'        => 'createByLabel',
    'Diubah Pada'        => 'updateAtLocal',
    'Diubah Oleh'        => 'updateByLabel',
];

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $stmt = $Conn->query(
        'SELECT a.*,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate, p.medicalRecordStatus,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination,
                m.medicalPersonelCode, m.id_practitioner, m.medicalPersonelCategory, m.name AS medicalPersonelName,
                creator.name AS createByName, updater.name AS updateByName'
        . allergyJoinSql() . '
         LEFT JOIN account creator ON creator.accountId = a.createBy
         LEFT JOIN account updater ON updater.accountId = a.updateBy
         ORDER BY a.allergyId DESC'
    );

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Allergy Intolerance');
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
        $hasEncounter = !empty($row['encounterId']);
        $row['genderLabel']       = allergyGenderLabel($row['patientGender']);
        $row['registrationLocal'] = $hasEncounter ? allergyFormatDate($row['registrationDatetime']) : '';
        $row['destinationLabel']  = $hasEncounter ? allergyDestinationLabel($row['destination']) : '';
        $row['ageAtVisit']        = $hasEncounter ? allergyAgeAtVisit($row['patientBirthDate'], $row['registrationDatetime']) : '';
        $row['createAtLocal']     = allergyFormatDate($row['createAt']);
        $row['updateAtLocal']     = allergyFormatDate($row['updateAt']);
        $row['createByLabel']     = allergyFormatUser($row['createByName'], $row['createBy']);
        $row['updateByLabel']     = allergyFormatUser($row['updateByName'], $row['updateBy']);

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
    $filename = 'Allergy_Intolerance_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Allergy');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Allergy export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
