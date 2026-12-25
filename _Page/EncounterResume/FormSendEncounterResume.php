<?php
/**
 * FormSendEncounterResume.php
 * Isi modal kirim (POST) / perbarui (PUT) Encounter SATUSEHAT: informasi kunjungan,
 * field yang dibutuhkan resource Encounter (DPJP, poliklinik, status), dan daftar kelengkapan data.
 */

require_once __DIR__ . '/Common.php';

// ---------- Mode dan Akses ----------
$mode = ($_POST['mode'] ?? '') === 'update' ? 'update' : 'send';
if (!encounterHasAccess($mode === 'update' ? 'Update Encounter Resume' : 'Send Encounter Resume')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

// ---------- Ambil Data ----------
$encounterId = encounterResumePostId('encounterId');
$record = null;
$polyclinics = [];
try {
    $record = $encounterId > 0 ? encounterGetRecord($encounterId) : null;
    $polyclinics = $Conn->query('SELECT polyclinicId, polyclinicName, satuSehatCode, polyclinicStatus FROM polyclinic ORDER BY polyclinicName ASC')
        ->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Encounter Resume send form] ' . $exception->getMessage());
}
if (!$record) {
    echo '<div class="alert alert-danger mb-0">Data kunjungan tidak ditemukan.</div>';
    exit;
}
$hasId = trim((string) ($record['satuSehatCode'] ?? '')) !== '';
if ($mode === 'send' && $hasId) {
    echo '<div class="alert alert-warning mb-0">Kunjungan ini sudah memiliki ID Encounter. Gunakan menu perbarui dari detail SATUSEHAT.</div>';
    exit;
}
if ($mode === 'update' && !$hasId) {
    echo '<div class="alert alert-warning mb-0">Kunjungan ini belum memiliki ID Encounter. Kirim terlebih dahulu.</div>';
    exit;
}
$hasBed = !empty($record['inpatientBedId']);
$checklist = encounterResumeChecklist($record);
$ready = !encounterResumeMissingMessages($checklist);
?>
<input type="hidden" name="encounterId" value="<?= (int) $record['encounterId'] ?>">
<input type="hidden" name="mode" value="<?= $mode ?>">
<div class="er-send-state d-none" data-mode="<?= $mode ?>" data-ready="<?= $ready ? '1' : '0' ?>"></div>

<!-- ========== Informasi Kunjungan (readonly) ========== -->
<?php
encounterResumeRenderSection('Informasi Kunjungan');
encounterResumeRenderRows([
    'No.RM'          => patientEscape($record['noMedicalRecord']),
    'ID IHS'         => patientEscape(($record['patientIhs'] ?? '') !== '' ? $record['patientIhs'] : '-'),
    'Nama Pasien'    => patientEscape($record['patientName']),
    'Tanggal/Jam'    => patientEscape(patientFormatDateTime($record['registrationDatetime'], 'd/m/Y H:i T')),
    'Kode Kunjungan' => patientEscape($record['EncounterCode']),
    'ID Encounter'   => patientEscape($hasId ? $record['satuSehatCode'] : '-'),
    'Tujuan'         => patientEscape(encounterDestinationLabel($record['destination'])),
    'Prioritas'      => patientEscape(encounterPriorityLabel($record['priority'])),
    'Kelas/Ruangan'  => patientEscape(encounterRoomLabel($record)),
    'Tempat Tidur'   => patientEscape($hasBed ? (string) $record['inpatientBedCode'] : '-'),
]);
?>

<!-- ========== Data yang dikirim ke resource Encounter ========== -->
<?php encounterResumeRenderSection('Data Encounter'); ?>
<div class="row g-3">
    <div class="col-12">
        <label class="form-label" for="er_medicalPersonelId">DPJP <span class="text-danger">*</span></label>
        <select class="form-select er-select-dpjp" id="er_medicalPersonelId" name="medicalPersonelId" required>
            <?php if (!empty($record['medicalPersonelId'])): ?>
                <option value="<?= (int) $record['medicalPersonelId'] ?>" selected><?= patientEscape($record['attenderName'] . (($record['attenderIhs'] ?? '') === '' ? ' [tanpa ID SATUSEHAT]' : '')) ?></option>
            <?php endif; ?>
        </select>
        <small class="form-text text-muted">Dikirim sebagai participant (attender). Hanya tenaga medis berstatus terdaftar.</small>
    </div>
    <?php if (!$hasBed): ?>
        <div class="col-12">
            <label class="form-label" for="er_polyclinicId">Poliklinik <span class="text-danger">*</span></label>
            <select class="form-select" id="er_polyclinicId" name="polyclinicId" required>
                <option value="">Pilih Poliklinik</option>
                <?php foreach ($polyclinics as $poly): ?>
                    <?php
                    $isCurrent = (int) $poly['polyclinicId'] === (int) ($record['polyclinicId'] ?? 0);
                    if (!$isCurrent && (int) $poly['polyclinicStatus'] !== 1) {
                        continue; // poliklinik nonaktif hanya tampil bila sedang dipakai kunjungan ini
                    }
                    $label = $poly['polyclinicName'] . (trim((string) $poly['satuSehatCode']) === '' ? ' [tanpa ID Location]' : '');
                    ?>
                    <option value="<?= (int) $poly['polyclinicId'] ?>"<?= $isCurrent ? ' selected' : '' ?>><?= patientEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">Dikirim sebagai location kunjungan.</small>
        </div>
    <?php else: ?>
        <div class="col-12">
            <label class="form-label">Lokasi</label>
            <input type="text" class="form-control" value="<?= patientEscape('Tempat tidur ' . $record['inpatientBedCode']) ?>" readonly>
            <small class="form-text text-muted">Kunjungan rawat inap memakai ID Location tempat tidur dan diubah lewat fitur Kunjungan.</small>
        </div>
    <?php endif; ?>
    <div class="col-12">
        <label class="form-label" for="er_status">Status Kunjungan <span class="text-danger">*</span></label>
        <select class="form-select" id="er_status" name="status" required>
            <?php foreach (encounterStatuses() as $code => $item): ?>
                <option value="<?= patientEscape($code) ?>"<?= $code === $record['status'] ? ' selected' : '' ?>><?= patientEscape($item[0] . ' (' . $code . ')') ?></option>
            <?php endforeach; ?>
        </select>
        <small class="form-text text-muted">Perubahan status dicatat pada riwayat status kunjungan.</small>
    </div>
</div>

<!-- ========== Kelengkapan data ========== -->
<?php encounterResumeRenderSection('Kelengkapan Data'); ?>
<?php encounterResumeRenderChecklist($checklist); ?>
<small class="form-text text-muted d-block mt-2">Kelengkapan diperiksa ulang oleh sistem saat data dikirim, termasuk perubahan DPJP dan poliklinik pada form ini.</small>
<?php exit; ?>
