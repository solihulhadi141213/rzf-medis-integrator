<?php
/**
 * CountExport.php
 * Jumlah seluruh baris tabel care_plan_reference untuk modal Export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!carePlanReferenceHasAccess('Export Care Plan Reference')) {
    carePlanReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Hitung ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM care_plan_reference')->fetchColumn();
    carePlanReferenceJson(['status' => 'success', 'total' => $total]);
} catch (Throwable $exception) {
    error_log('[CarePlanReference count export] ' . $exception->getMessage());
    carePlanReferenceJson(['status' => 'error', 'message' => 'The number of rows could not be counted.'], 500);
}
