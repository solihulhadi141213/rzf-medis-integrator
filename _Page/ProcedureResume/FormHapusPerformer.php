<?php
/**
 * FormHapusPerformer.php
 * Konfirmasi hapus satu performer pada modal Performer.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = procedureResumeLoadForFragment('Delete Performer');
$performerId = procedureResumePostId('procedurePerformerId');
$performer = null;
if ($performerId > 0) {
    try {
        $stmt = $Conn->prepare('SELECT * FROM procedure_performer WHERE procedurePerformerId = :id AND procedureId = :procedureId LIMIT 1');
        $stmt->execute([':id' => $performerId, ':procedureId' => (int) $data['procedureId']]);
        $performer = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $exception) {
        error_log('[Procedure Resume performer delete form] ' . $exception->getMessage());
    }
}
if (!$performer) {
    exit('<div class="alert alert-danger mb-0">Data performer tidak ditemukan.</div>');
}
?>
<input type="hidden" name="procedureId" value="<?= (int) $data['procedureId'] ?>">
<input type="hidden" name="procedurePerformerId" value="<?= $performerId ?>">
<h6 class="fw-semibold mb-3">Hapus Performer</h6>
<?php
procedureResumeRenderRows([
    'Tipe'            => procedureResumeEscape(procedureResumeLabel(procedureResumePerformerTypes(), $performer['performerType'])),
    'Nama'            => procedureResumeText($performer['performerName']),
    'NIK'             => procedureResumeText($performer['performerNik']),
    'ID Practitioner' => procedureResumeText($performer['id_practitioner']),
]);
?>
<div class="alert alert-danger mb-0"><small>Performer ini akan dihapus dari tindakan. Apakah anda yakin?</small></div>
<?php exit; ?>
