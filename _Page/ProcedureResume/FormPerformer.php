<?php
/**
 * FormPerformer.php
 * Form tambah (izin Add Performer) atau edit (izin Update Performer, bila procedurePerformerId dikirim)
 * satu performer pada modal Performer.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$performerId = procedureResumePostId('procedurePerformerId');
$data = procedureResumeLoadForFragment($performerId > 0 ? 'Update Performer' : 'Add Performer');
$performer = [];
if ($performerId > 0) {
    try {
        $stmt = $Conn->prepare('SELECT * FROM procedure_performer WHERE procedurePerformerId = :id AND procedureId = :procedureId LIMIT 1');
        $stmt->execute([':id' => $performerId, ':procedureId' => (int) $data['procedureId']]);
        $performer = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $exception) {
        error_log('[Procedure Resume performer form] ' . $exception->getMessage());
    }
    if (!$performer) {
        exit('<div class="alert alert-danger mb-0">Data performer tidak ditemukan.</div>');
    }
}
$currentType = (string) ($performer['performerType'] ?? '');
?>
<input type="hidden" name="procedureId" value="<?= (int) $data['procedureId'] ?>">
<?php if ($performerId > 0): ?>
    <input type="hidden" name="procedurePerformerId" value="<?= $performerId ?>">
<?php endif; ?>
<h6 class="fw-semibold mb-3"><?= $performerId > 0 ? 'Edit Performer' : 'Tambah Performer' ?></h6>
<div class="row g-3">
    <div class="col-12">
        <label class="form-label" for="performer_type">Tipe Performer <span class="text-danger">*</span></label>
        <select class="form-select" id="performer_type" name="performerType" required>
            <option value="">Pilih Tipe</option>
            <?php foreach (procedureResumePerformerTypes() as $value => $label): ?>
                <option value="<?= procedureResumeEscape($value) ?>"<?= $value === $currentType ? ' selected' : '' ?>><?= procedureResumeEscape($label) ?></option>
            <?php endforeach; ?>
        </select>
        <small class="form-text text-muted">Hanya keterangan lokal peran nakes; tidak dikirim ke SATUSEHAT.</small>
    </div>
    <div class="col-12">
        <label class="form-label" for="performer_personel">Nakes <span class="text-danger">*</span></label>
        <select class="form-select procedure-resume-select-personel" id="performer_personel" name="medicalPersonelId" required>
            <?php if (!empty($performer['medicalPersonelId'])): ?>
                <option value="<?= (int) $performer['medicalPersonelId'] ?>" selected><?= procedureResumeEscape($performer['performerName']) ?></option>
            <?php endif; ?>
        </select>
        <?php if ($performer && empty($performer['medicalPersonelId'])): ?>
            <small class="form-text text-danger">Data tenaga medis performer ini (<?= procedureResumeEscape($performer['performerName']) ?>) sudah dihapus. Pilih ulang nakes.</small>
        <?php else: ?>
            <small class="form-text text-muted">Nama, NIK, dan ID Practitioner disalin dari data tenaga medis saat disimpan.</small>
        <?php endif; ?>
    </div>
    <div class="col-12">
        <label class="form-label" for="performer_note">Catatan</label>
        <textarea class="form-control" id="performer_note" name="performerNote" rows="3" maxlength="2000" placeholder="Catatan performer (opsional)"><?= procedureResumeEscape($performer['performerNote'] ?? '') ?></textarea>
    </div>
</div>
<?php exit; ?>
