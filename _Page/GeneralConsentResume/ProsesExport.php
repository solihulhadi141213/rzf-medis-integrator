<?php
/**
 * ProsesExport.php
 * Mengekspor seluruh dokumen General Consent ke file Excel (.xlsx): pasien, kunjungan, consent,
 * petugas, dan pemberi pernyataan. Gambar tanda tangan tidak diekspor, hanya keterangan sudah/belum.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('List General Consent Resume')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Kolom export (judul => field) ----------
$columns = [
    'No'                        => null,
    'ID'                        => 'id_general_consent',
    'No.RM'                     => 'noMedicalRecord',
    'ID IHS Pasien'             => 'patientIhs',
    'NIK Pasien'                => 'patientNik',
    'Nama Pasien'               => 'patientName',
    'Gender'                    => 'genderLabel',
    'Tanggal Lahir'             => 'patientBirthDate',
    'Status Rekam Medis'        => 'medicalRecordStatus',
    'Kode Kunjungan'            => 'EncounterCode',
    'ID Encounter'              => 'encounterIhs',
    'Tanggal Kunjungan'         => 'registrationLocal',
    'Tujuan Kunjungan'          => 'destinationLabel',
    'Usia Saat Datang'          => 'ageAtVisit',
    'Metode'                    => 'metode_consent',
    'ID Consent'                => 'id_consent',
    'Aturan Kebijakan'          => 'policy_rule',
    'Pernyataan Pasien'         => 'statementText',
    'Status'                    => 'statusLabel',
    'Tanggal Dokumen'           => 'createLocal',
    'Nama Petugas'              => 'petugas_edukasi_nama',
    'NIK Petugas'               => 'petugas_edukasi_nik',
    'TTD Petugas'               => 'officerSigned',
    'Pihak Pemberi Pernyataan'  => 'penandatangan_tipe',
    'Nama Pemberi Pernyataan'   => 'penandatangan_nama',
    'NIK Pemberi Pernyataan'    => 'penandatangan_nik',
    'TTD Pemberi Pernyataan'    => 'signerSigned',
];

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    // Kolom tanda tangan (base64) tidak diambil agar memori tetap ringan
    $stmt = $Conn->query(
        "SELECT gc.id_general_consent, gc.id_consent, gc.metode_consent, gc.policy_rule, gc.pernyataan_pasien,
                gc.status, gc.datetime_create, gc.petugas_edukasi_nama, gc.petugas_edukasi_nik,
                gc.penandatangan_tipe, gc.penandatangan_nama, gc.penandatangan_nik,
                (COALESCE(gc.petugas_edukasi_ttd, '') <> '') AS officerHasSignature,
                (COALESCE(gc.penandatangan_ttd, '') <> '') AS signerHasSignature,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate, p.medicalRecordStatus,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination
         FROM general_consent gc
         INNER JOIN patient p ON p.patientId = gc.patientId
         INNER JOIN encounter e ON e.encounterId = gc.encounterId
         ORDER BY gc.id_general_consent DESC"
    );

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('General Consent');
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
        $row['genderLabel']       = patientGenderLabel($row['patientGender']);
        $row['registrationLocal'] = patientFormatDateTime($row['registrationDatetime'], 'd/m/Y H:i T');
        $row['destinationLabel']  = consentDestinationText($row['destination']);
        $row['ageAtVisit']        = encounterAgeAt($row['patientBirthDate'], $row['registrationDatetime']);
        $row['statementText']     = implode("\n", consentStoredStatements($row['pernyataan_pasien']));
        $row['statusLabel']       = (int) $row['status'] === 1 ? 'Active' : 'Inactive';
        $row['createLocal']       = patientFormatDateTime($row['datetime_create'], 'd/m/Y H:i T');
        $row['officerSigned']     = (int) $row['officerHasSignature'] === 1 ? 'Sudah' : 'Belum';
        $row['signerSigned']      = (int) $row['signerHasSignature'] === 1 ? 'Sudah' : 'Belum';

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
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP],
        ]);
        $statementColumn = Coordinate::stringFromColumnIndex(array_search('Pernyataan Pasien', array_keys($columns), true) + 1);
        $sheet->getStyle($statementColumn . '2:' . $statementColumn . ($rowNumber - 1))->getAlignment()->setWrapText(true);
    }
    for ($index = 1; $index <= count($columns); $index++) {
        $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index))->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // ---------- Output file Excel ----------
    $filename = 'General_Consent_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List General Consent Resume');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[General Consent export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
