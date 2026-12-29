<?php
/**
 * CountExport.php
 * Jumlah kuesioner dan pertanyaan untuk modal Export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireReferenceHasAccess('Export Questionnaire Reference')) {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Hitung ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM questionnaire')->fetchColumn();
    $items = (int) $Conn->query('SELECT COUNT(*) FROM questionnaire_item')->fetchColumn();
    questionnaireReferenceJson(['status' => 'success', 'total' => $total, 'items' => $items]);
} catch (Throwable $exception) {
    error_log('[QuestionnaireReference count export] ' . $exception->getMessage());
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The number of rows could not be counted.'], 500);
}
