<?php
/**
 * InfoExportIcd.php
 * Menghitung total baris ICD untuk informasi sebelum ekspor.
 */

require_once __DIR__ . '/Common.php';

if (!icdHasAccess('List ICD')) {
    icdJson(['status' => 'error', 'message' => 'Akses ditolak.'], 403);
}

try {
    $count = (int) $Conn->query('SELECT COUNT(*) FROM icd')->fetchColumn();
    icdJson(['status' => 'success', 'count' => $count]);
} catch (Throwable $exception) {
    error_log('[ICD export count] ' . $exception->getMessage());
    icdJson(['status' => 'error', 'message' => 'Gagal menghitung baris data ICD.'], 500);
}
