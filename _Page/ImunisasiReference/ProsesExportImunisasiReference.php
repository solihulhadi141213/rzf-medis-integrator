<?php
/**
 * ProsesExportImunisasiReference.php
 * Mengekspor seluruh referensi imunisasi (Active dan Deleted) beserta metadata ke file Excel (.xlsx).
 * Waktu ditampilkan pada zona waktu pengguna.
 */

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiReferenceHasAccess('Export Imunisasi Reference')) {
    http_response_code(403);
    exit('Access denied.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $rows = $Conn->query(imunisasiReferenceSelectSql() . ' ORDER BY r.id_imunisasi_referensi DESC')->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Referensi Imunisasi');

    // ---------- Header (13 kolom) ----------
    $headers = [
        'No', 'ID', 'Nama Vaksin', 'Kode CVX', 'Kode Kemenkes (KFA)', 'Display', 'System', 'Target Penyakit',
        'Status', 'Dibuat Pada', 'Dibuat Oleh', 'Diubah Pada', 'Diubah Oleh',
    ];
    $lastColumn = 'M';
    $sheet->fromArray($headers, null, 'A1');
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font'      => ['bold' => true],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    // ---------- Isi ----------
    $rowNumber = 2;
    $text = static fn($value): string => trim((string) ($value ?? '')) === '' ? '-' : (string) $value;
    foreach ($rows as $index => $row) {
        $values = [
            $index + 1,
            (int) $row['id_imunisasi_referensi'],
            $row['nama_vaksin'],
            $text($row['kode_cvx']),
            $text($row['kode_kemenkes']),
            $text($row['display_vaksin']),
            $text($row['system_vaksin']),
            $text($row['target_penyakit']),
            imunisasiReferenceStatusLabel($row['status']),
            imunisasiReferenceFormatDate($row['CreateAt']),
            imunisasiReferenceFormatUser($row['createByName'], $row['CreateBy']),
            imunisasiReferenceFormatDate($row['UpdateAt']),
            imunisasiReferenceFormatUser($row['updateByName'], $row['UpdateBy']),
        ];
        // Kode disimpan sebagai teks agar angka nol di depan (contoh CVX 08) tidak hilang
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
    $filename = 'Referensi_Imunisasi_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Export Imunisasi Reference');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[ImunisasiReference export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'The export file could not be created.';
}
