<?php
/**
 * FormKirimProcedureResume.php
 * Isi modal persiapan kirim tindakan ke SATUSEHAT: ringkasan data lokal, parameter resource Procedure
 * yang akan dikirim, dan hasil pemeriksaan kelengkapan. Tombol kirim hanya aktif bila data lengkap.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = procedureResumeLoadForFragment('Update Procedure');
try {
    $performers = procedureResumePerformers((int) $data['procedureId']);
} catch (Throwable $exception) {
    error_log('[Procedure Resume send form] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Gagal memuat data performer tindakan ini.</div>');
}
$missing = procedureResumeMissing($data, $performers);
if (trim((string) ($data['satusehatCode'] ?? '')) !== '') {
    array_unshift($missing, 'This procedure already has a Procedure ID. Use the edit form to update it on SATUSEHAT.');
}
$resource = procedureResumeResource($data, $performers, procedureResumeActiveOrganizationId());
$coding = static function (array $concept): string {
    $item = $concept['coding'][0] ?? [];
    return trim(($item['system'] ?? '') . ' | ' . ($item['code'] ?? '') . (($item['display'] ?? '') !== '' ? ' - ' . $item['display'] : ''), ' |');
};
$rows = [
    ['identifier[0]', $resource['identifier'][0]['system'] . ' | ' . $resource['identifier'][0]['value'], 'Organization ID kredensial aktif dan ID tindakan lokal'],
    ['status', $resource['status'], 'Waktu selesai terisi = completed, kosong = preparation (masih rencana)'],
];
if (isset($resource['category'])) {
    $rows[] = ['category', $coding($resource['category']), 'Kategori referensi tindakan (SNOMED CT)'];
}
$rows[] = ['code', $coding($resource['code']), 'ICD-9 CM referensi tindakan'];
$rows[] = ['subject.reference', $resource['subject']['reference'], 'ID IHS pasien'];
$rows[] = ['encounter.reference', $resource['encounter']['reference'], 'ID Encounter kunjungan'];
$rows[] = ['performedPeriod.start', $resource['performedPeriod']['start'], 'Waktu mulai (UTC)'];
if (isset($resource['performedPeriod']['end'])) {
    $rows[] = ['performedPeriod.end', $resource['performedPeriod']['end'], 'Waktu selesai (UTC)'];
}
foreach ($resource['performer'] as $index => $performer) {
    $rows[] = ['performer[' . $index . '].actor', $performer['actor']['reference'] . ' (' . $performer['actor']['display'] . ')', 'ID Practitioner performer'];
}
if (isset($resource['reasonCode'])) {
    $rows[] = ['reasonCode[0]', $coding($resource['reasonCode'][0]), 'Kode alasan (ICD10)'];
}
if (isset($resource['bodySite'])) {
    $rows[] = ['bodySite[0]', $coding($resource['bodySite'][0]), 'Lokasi tubuh referensi tindakan (SNOMED CT)'];
}
if (isset($resource['note'])) {
    $rows[] = ['note[0].text', $resource['note'][0]['text'], 'Kondisi setelah tindakan'];
}
$skipped = count($performers) - count($resource['performer']);
?>
<input type="hidden" name="procedureId" value="<?= (int) $data['procedureId'] ?>">
<div class="procedure-resume-send-state d-none" data-ready="<?= $missing ? '0' : '1' ?>"></div>
<?php procedureResumeRenderSummary($data); ?>
<?php procedureResumeRenderSection('Parameter yang Dikirim'); ?>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
        <thead class="table-light">
            <tr><th scope="col">Elemen</th><th scope="col">Nilai</th><th scope="col">Sumber Data</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as [$element, $value, $source]): ?>
                <tr>
                    <td><code><?= procedureResumeEscape($element) ?></code></td>
                    <td class="text-break"><?= procedureResumeText($value) ?></td>
                    <td><small class="text-muted"><?= procedureResumeEscape($source) ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php if ($skipped > 0): ?>
    <div class="alert alert-warning mb-2"><small><?= (int) $skipped ?> performer tanpa ID Practitioner tidak ikut dikirim.</small></div>
<?php endif; ?>
<?php if ($resource['status'] === 'preparation'): ?>
    <div class="alert alert-info mb-2"><small>Tindakan belum memiliki waktu selesai, sehingga dikirim sebagai rencana (<code>preparation</code>).</small></div>
<?php endif; ?>
<details class="mb-1">
    <summary class="small text-muted">Resource lengkap (<code>POST /fhir-r4/v1/Procedure</code>)</summary>
    <pre class="bg-light border rounded p-2 small mb-0 mt-2 gc-response-pre"><?= procedureResumeEscape(json_encode($resource, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
</details>
<?php procedureResumeRenderSection('Kelengkapan Data'); ?>
<?php if ($missing): ?>
    <div class="alert alert-danger mb-0">
        <small>Data belum layak dikirim ke SATUSEHAT. Lengkapi data berikut:</small>
        <ul class="mb-0 mt-1 small">
            <?php foreach ($missing as $message): ?>
                <li><?= procedureResumeEscape($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success mb-0"><small>Data lengkap dan siap dikirim ke SATUSEHAT.</small></div>
<?php endif; ?>
<?php exit; ?>
