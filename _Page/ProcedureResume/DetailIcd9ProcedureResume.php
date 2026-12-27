<?php
/**
 * DetailIcd9ProcedureResume.php
 * Isi modal detail ICD9 (klik ICD9): data dari tabel icd berdasarkan icd9Code referensi tindakan (K12).
 * Bila kode tidak ditemukan (belum terdaftar atau sudah dihapus), pengguna diberi tahu.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (izin fitur ICD) ----------
$data = procedureResumeLoadForFragment('List ICD');
$code = trim((string) ($data['icd9Code'] ?? ''));

$icd = null;
if ($code !== '') {
    try {
        $stmt = $Conn->prepare('SELECT kode, long_des, short_des, icd FROM icd WHERE kode = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $icd = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $exception) {
        error_log('[Procedure Resume ICD9 detail] ' . $exception->getMessage());
        exit('<div class="alert alert-danger mb-0"><small>Gagal memuat referensi ICD.</small></div>');
    }
}

if (!$icd) {
    exit('<div class="alert alert-warning mb-0"><small>Kode ICD9 <b>' . procedureResumeText($code) . '</b> tidak ditemukan di referensi ICD. '
        . 'Kode mungkin belum terdaftar atau sudah dihapus.</small></div>');
}
procedureResumeRenderRows([
    'Kode'              => procedureResumeText($icd['kode']),
    'Long Description'  => nl2br(procedureResumeText($icd['long_des'])),
    'Short Description' => nl2br(procedureResumeText($icd['short_des'])),
    'ICD'               => procedureResumeText($icd['icd']),
]);
if ((string) $icd['icd'] !== 'ICD9') {
    echo '<div class="alert alert-warning mb-0 mt-2"><small>Kode ini tercatat sebagai ' . procedureResumeText($icd['icd']) . ' pada referensi ICD, bukan ICD9.</small></div>';
}
exit;
