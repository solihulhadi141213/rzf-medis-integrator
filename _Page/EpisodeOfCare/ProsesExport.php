<?php
/**
 * ProsesExport.php
 * Mengekspor data referensi episode perawatan (episode_of_care_reference) ke file Excel (.xlsx).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!episodeHasAccess('List Episode Of Care Reference')) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// ---------- Proses Ekspor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';

    $stmt = $Conn->prepare(
        'SELECT EpisodeOfCareReferenceName, EpisodeOfCareReferenceDisplay,
                EpisodeOfCareReferenceCode, EpisodeOfCareReferenceSystem
         FROM episode_of_care_reference
         ORDER BY EpisodeOfCareReferenceId DESC'
    );
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Referensi Episode Perawatan');

    // Header kolom (5 kolom)
    $sheet->fromArray([
        'No',
        'Nama Episode Perawatan',
        'Display Episode Perawatan',
        'Kode Episode Perawatan',
        'Sistem Referensi',
    ], null, 'A1');
    $sheet->getStyle('A1:E1')->applyFromArray([
        'font' => ['bold' => true],
        'alignment' => [
            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
        ],
        'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
    ]);

    $number = 2;
    foreach ($rows as $index => $row) {
        $sheet->fromArray([
            $index + 1,
            $row['EpisodeOfCareReferenceName'],
            $row['EpisodeOfCareReferenceDisplay'],
            $row['EpisodeOfCareReferenceCode'],
            $row['EpisodeOfCareReferenceSystem'],
        ], null, 'A' . $number);
        $sheet->getStyle('A' . $number . ':E' . $number)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
        ]);
        $number++;
    }

    // Auto lebar kolom dan freeze header
    foreach (range('A', 'E') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }
    $sheet->freezePane('A2');

    // Output file Excel
    $filename = 'Referensi_Episode_Perawatan_' . gmdate('Ymd_His') . '.xlsx';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'List Episode Of Care Reference');
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
} catch (Throwable $exception) {
    error_log('[Episode export] ' . $exception->getMessage());
    http_response_code(500);
    echo 'Gagal membuat file ekspor.';
}
