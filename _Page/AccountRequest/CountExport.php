<?php
/**
 * CountExport.php
 * Mengembalikan jumlah total baris data permintaan akses terbaru untuk modal export.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!accountRequestHasAccess('List Account')) {
    accountRequestJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Query Database ----------
try {
    $total = (int) $Conn->query('SELECT COUNT(*) FROM account_request')->fetchColumn();
    accountRequestJson([
        'status'    => 'success',
        'total'     => $total,
        'formatted' => number_format($total, 0, ',', '.'),
    ]);
} catch (Throwable $exception) {
    error_log('[AccountRequest count export] ' . $exception->getMessage());
    accountRequestJson(['status' => 'error', 'message' => 'Gagal menghitung total data.']);
}
