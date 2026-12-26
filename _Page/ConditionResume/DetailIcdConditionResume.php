<?php
/**
 * DetailIcdConditionResume.php
 * Isi modal detail ICD (klik ICD Code): data referensi dari tabel icd berdasarkan kode tersimpan.
 * Bila kode sudah tidak ada di referensi, ditampilkan data ICD yang tersimpan pada diagnosis.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (izin detail fitur ICD) ----------
$data = conditionLoadForFragment('List ICD');

$icd = null;
try {
    $stmt = $Conn->prepare('SELECT kode, long_des, short_des, icd FROM icd WHERE kode = :code LIMIT 1');
    $stmt->execute([':code' => (string) $data['icdCode']]);
    $icd = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (Throwable $exception) {
    error_log('[Condition Resume ICD detail] ' . $exception->getMessage());
}

if ($icd) {
    conditionRenderRows([
        'Kode'                     => conditionText($icd['kode']),
        'Long Description'  => nl2br(conditionText($icd['long_des'])),
        'Short Description' => nl2br(conditionText($icd['short_des'])),
        'ICD'                      => conditionText($icd['icd']),
    ]);
    exit;
}
?>
<div class="alert alert-warning small">Kode <b><?= conditionEscape($data['icdCode']) ?></b> sudah tidak ditemukan pada referensi ICD. Data berikut adalah salinan yang tersimpan pada diagnosis.</div>
<?php
conditionRenderRows([
    'Kode'      => conditionText($data['icdCode']),
    'Deskripsi' => conditionText($data['icdDescription']),
    'ICD'       => conditionText($data['icdVersion']),
]);
exit;
