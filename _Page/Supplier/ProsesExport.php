<?php
/**
 * ProsesExport.php
 * Mengekspor data master supplier ke file Excel (.xlsx).
 */

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!supplierHasAccess('List Supplier')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    // Ambil seluruh data supplier; kolom mengikuti urutan template import.
    $stmt = $Conn->prepare(
        'SELECT company_name, company_contact, company_email, company_address, pic_name, pic_contact, bank_name, account_number
         FROM supplier
         ORDER BY id_supplier DESC'
    );
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Master Supplier');

    // Header kolom
    $sheet->fromArray(
        [
            'Nama Perusahaan',
            'No Kontak Perusahaan',
            'Email Perusahaan',
            'Alamat Operasional',
            'Nama Lengkap PIC',
            'No Kontak PIC',
            'Nama Bank',
            'No. Rekening',
        ],
        null,
        'A1'
    );
    $sheet->getStyle('A1:H1')->applyFromArray([
        'font' => ['bold' => true],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical'   => Alignment::VERTICAL_CENTER,
        ],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
    ]);

    // Isi baris data
    $number = 2;
    foreach ($rows as $row) {
        $sheet->fromArray(
            [
                $row['company_name'],
                $row['company_contact'],
                $row['company_email'],
                $row['company_address'],
                $row['pic_name'],
                $row['pic_contact'],
                $row['bank_name'],
                $row['account_number'],
            ],
            null,
            'A' . $number
        );

        $sheet->getStyle('A' . $number . ':H' . $number)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $number++;
    }

    // Auto lebar kolom dan freeze header
    foreach (range('A', 'H') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // Output file Excel
    $filename = 'Master_Supplier_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Supplier');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Supplier export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'Gagal membuat file ekspor.';
}
