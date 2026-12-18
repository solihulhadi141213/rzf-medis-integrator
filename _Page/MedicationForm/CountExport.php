<?php
/**
 * CountExport.php
 * Mengembalikan jumlah total baris data referensi medication form terbaru untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationFormHasAccess('List Medication Form')) {
    medicationFormJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM medication_form_reference')->fetchColumn();
    medicationFormJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[MedicationForm count export] ' . $exception->getMessage());
    medicationFormJson(['status' => 'error', 'message' => 'Gagal menghitung total data.']);
}
