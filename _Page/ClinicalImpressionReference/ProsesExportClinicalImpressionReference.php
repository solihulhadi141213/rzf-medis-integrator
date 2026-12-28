<?php
/**
 * ProsesExportClinicalImpressionReference.php
 * Mengekspor seluruh referensi evaluasi klinis beserta metadata ke file Excel (.xlsx).
 * Waktu ditampilkan pada zona waktu pengguna.
 */

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionReferenceHasAccess('Export Clinical Impression Reference')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $rows = $Conn->query(clinicalImpressionReferenceSelectSql() . ' ORDER BY r.id_clinical_impression_reference DESC')->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Referensi Evaluasi Klinis');

    // ---------- Header (10 kolom) ----------
    $headers = [
        'No', 'ID', 'Nama', 'Code', 'Display', 'System',
        'Dibuat Pada', 'Dibuat Oleh', 'Diperbarui Pada', 'Diperbarui Oleh',
    ];
    $lastColumn = 'J';
    $sheet->fromArray($headers, null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    // ---------- Isi ----------
    $rowNumber = 2;
    foreach ($rows as $index => $row) {
        $values = [
            $index + 1,
            (int) $row['id_clinical_impression_reference'],
            (string) $row['clinical_impression_name'],
            (string) $row['clinical_impression_code'],
            (string) $row['clinical_impression_display'],
            (string) $row['clinical_impression_system'],
            clinicalImpressionReferenceFormatDate($row['CreateAt']),
            clinicalImpressionReferenceFormatUser($row['createByName']),
            clinicalImpressionReferenceFormatDate($row['UpdateAt']),
            clinicalImpressionReferenceFormatUser($row['updateByName']),
        ];
        // Code disimpan sebagai teks agar angka panjang (SNOMED) tidak berubah menjadi notasi ilmiah
        foreach ($values as $columnIndex => $value) {
            $sheet->setCellValueExplicit(
                chr(65 + $columnIndex) . $rowNumber,
                $value,
                is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING
            );
        }
        $rowNumber++;
    }
    if ($rowNumber > 2) {
        $sheet->getStyle('A2:' . $lastColumn . ($rowNumber - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }

    foreach (range('A', $lastColumn) as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // ---------- Output ----------
    $filename = 'Referensi_Evaluasi_Klinis_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Clinical Impression Reference');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[ClinicalImpressionReference export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
