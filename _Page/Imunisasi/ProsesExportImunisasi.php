<?php
/**
 * ProsesExportImunisasi.php
 * Mengekspor seluruh data imunisasi pasien ke file Excel (.xlsx), satu baris per imunisasi (K15).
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
if (!imunisasiHasAccess('Export Imunisasi')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Kolom export (judul => field) ----------
$columns = [
    'No'                  => null,
    'ID'                  => 'id_imunisasi',
    'No.RM'               => 'noMedicalRecord',
    'ID IHS Pasien'       => 'patientIhs',
    'Nama Pasien'         => 'patientName',
    'Kode Kunjungan'      => 'EncounterCode',
    'ID Encounter'        => 'encounterIhs',
    'Tgl Kunjungan'       => 'registrationLocal',
    'Tujuan'              => 'destinationLabel',
    'Nama Vaksin'         => 'vaccineName',
    'Kode CVX'            => 'kode_cvx',
    'Kode KFA'            => 'kode_kemenkes',
    'Waktu Pemberian'     => 'givenLocal',
    'Status'              => 'statusLabel',
    'Dosis Ke'            => 'dosis_ke',
    'Nomor Batch'         => 'nomor_batch',
    'Tanggal Kedaluwarsa' => 'expiryLabel',
    'Produsen Vaksin'     => 'produsen_vaksin',
    'Body Site'           => 'body_site_nama',
    'Kode Body Site'      => 'body_site_code',
    'System Body Site'    => 'body_site_system',
    'Tenaga Medis'        => 'personelName',
    'ID Practitioner'     => 'id_practitioner',
    'Catatan'             => 'catatan',
    'ID Immunization'     => 'id_immunization',
    'Dibuat Pada'         => 'createAtLocal',
    'Dibuat Oleh'         => 'createByLabel',
    'Diubah Pada'         => 'updateAtLocal',
    'Diubah Oleh'         => 'updateByLabel',
];

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Imunisasi');
    $lastColumn = Coordinate::stringFromColumnIndex(count($columns));
    $sheet->fromArray(array_keys($columns), null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    $statuses = ['completed' => 'Selesai', 'not-done' => 'Tidak Diberikan', 'entered-in-error' => 'Salah Input'];
    $stmt = $Conn->query(imunisasiSelectSql() . ' ORDER BY i.id_imunisasi DESC');
    $rowNumber = 2;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['registrationLocal'] = imunisasiFormatDate($row['registrationDatetime']);
        $row['destinationLabel']  = imunisasiDestinationLabel($row['destination']);
        $row['givenLocal']        = imunisasiFormatDate($row['tanggal_pemberian']);
        $row['statusLabel']       = $statuses[$row['status_imunisasi']] ?? $row['status_imunisasi'];
        $row['expiryLabel']       = empty($row['tanggal_kedaluwarsa']) ? '' : imunisasiFormatDay($row['tanggal_kedaluwarsa']);
        $row['createAtLocal']     = imunisasiFormatDate($row['CreateAt']);
        $row['updateAtLocal']     = empty($row['UpdateAt']) ? '' : imunisasiFormatDate($row['UpdateAt']);
        $row['createByLabel']     = imunisasiFormatUser($row['createByName'], $row['CreateBy']);
        $row['updateByLabel']     = empty($row['UpdateAt']) ? '' : imunisasiFormatUser($row['updateByName'], $row['UpdateBy']);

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
    $filename = 'Imunisasi_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Imunisasi');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Imunisasi export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
