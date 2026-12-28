<?php
/**
 * FormKirimCarePlanResume.php
 * Isi modal persiapan kirim rencana perawatan ke SATUSEHAT: ringkasan data lokal, parameter resource CarePlan
 * yang akan dikirim, dan hasil pemeriksaan kelengkapan. Tombol kirim hanya aktif bila data lengkap.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = carePlanResumeLoadForFragment('Update Care Plan');
$missing = carePlanResumeMissing($data);
if (trim((string) ($data['SatuSehatCode'] ?? '')) !== '') {
    array_unshift($missing, 'This record already has a Care Plan ID. Use the edit form to update it on SATUSEHAT.');
}
$resource = carePlanResumeResource($data, carePlanResumeActiveOrganizationId());
$coding = $resource['category'][0]['coding'][0];
$rows = [
    ['identifier[0]', $resource['identifier'][0]['system'] . ' | ' . $resource['identifier'][0]['value'], 'Organization ID kredensial aktif dan kode care plan'],
    ['status', $resource['status'], 'Status rencana perawatan'],
    ['intent', $resource['intent'], 'Tujuan rencana perawatan'],
    ['category[0].coding[0]', trim($coding['system'] . ' | ' . $coding['code'] . ($coding['display'] !== '' ? ' - ' . $coding['display'] : ''), ' |'), 'Display, Code, dan System referensi'],
    ['title', $resource['title'], 'Judul rencana perawatan'],
    ['description', $resource['description'] ?? '(tidak dikirim, deskripsi kosong)', 'Deskripsi rencana perawatan'],
    ['subject', $resource['subject']['reference'] . ' (' . $resource['subject']['display'] . ')', 'ID IHS pasien'],
    ['encounter', $resource['encounter']['reference'], 'ID Encounter kunjungan'],
    ['created', $resource['created'], 'Waktu data dibuat (UTC)'],
    ['author', $resource['author']['reference'] . ' (' . $resource['author']['display'] . ')', 'ID Practitioner tenaga kesehatan'],
];
?>
<input type="hidden" name="CarePlanId" value="<?= (int) $data['CarePlanId'] ?>">
<div class="care-plan-resume-send-state d-none" data-ready="<?= $missing ? '0' : '1' ?>"></div>
<?php
carePlanResumeRenderSection('Informasi Pasien dan Kunjungan');
carePlanResumeRenderRows([
    'No.RM'             => carePlanResumeText($data['noMedicalRecord']),
    'Nama Pasien'       => carePlanResumeText($data['patientName']),
    'Tanggal Kunjungan' => carePlanResumeEscape(carePlanResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    'Tenaga Kesehatan'  => carePlanResumeText($data['personelName']),
]);
carePlanResumeRenderSection('Parameter yang Dikirim');
?>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
        <thead class="table-light">
            <tr><th scope="col">Elemen</th><th scope="col">Nilai</th><th scope="col">Sumber Data</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as [$element, $value, $source]): ?>
                <tr>
                    <td><code><?= carePlanResumeEscape($element) ?></code></td>
                    <td class="text-break"><?= nl2br(carePlanResumeText($value)) ?></td>
                    <td><small class="text-muted"><?= carePlanResumeEscape($source) ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<details class="mb-1">
    <summary class="small text-muted">Resource lengkap (<code>POST /fhir-r4/v1/CarePlan</code>)</summary>
    <pre class="bg-light border rounded p-2 small mb-0 mt-2 gc-response-pre"><?= carePlanResumeEscape(json_encode($resource, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
</details>
<?php carePlanResumeRenderSection('Kelengkapan Data'); ?>
<?php if ($missing): ?>
    <div class="alert alert-danger mb-0">
        <small>Data belum layak dikirim ke SATUSEHAT. Lengkapi data berikut:</small>
        <ul class="mb-0 mt-1 small">
            <?php foreach ($missing as $message): ?>
                <li><?= carePlanResumeEscape($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success mb-0"><small>Data lengkap dan siap dikirim ke SATUSEHAT.</small></div>
<?php endif; ?>
<?php exit; ?>
