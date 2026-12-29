<?php
/**
 * CountExport.php
 * Mengembalikan jumlah seluruh baris tabel questionnaire_response untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireResponseResumeHasAccess('Export Questionnaire Response')) {
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM questionnaire_response')->fetchColumn();
    questionnaireResponseResumeJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume count export] ' . $exception->getMessage());
    questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The total could not be calculated.'], 500);
}
