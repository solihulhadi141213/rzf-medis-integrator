<?php
/**
 * FormKirimConditionResume.php
 * Isi modal persiapan kirim diagnosis ke SATUSEHAT: ringkasan data lokal, parameter resource Condition
 * yang akan dikirim, dan hasil pemeriksaan kelengkapan. Tombol kirim hanya aktif bila data lengkap.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = conditionLoadForFragment('Update Condition');
$missing = conditionMissing($data);
if (trim((string) ($data['idCondition'] ?? '')) !== '') {
    array_unshift($missing, 'This diagnosis already has a Condition ID. Use the edit form to update it on SATUSEHAT.');
}
$resource = conditionResource($data, conditionActiveOrganizationId());
$coding = static function (array $concept): string {
    $item = $concept['coding'][0] ?? [];
    return trim(($item['system'] ?? '') . ' | ' . ($item['code'] ?? '') . (($item['display'] ?? '') !== '' ? ' - ' . $item['display'] : ''), ' |');
};
$rows = [
    ['identifier[0]', $resource['identifier'][0]['system'] . ' | ' . $resource['identifier'][0]['value'], 'Organization ID kredensial aktif dan ID diagnosis lokal'],
    ['clinicalStatus', $coding($resource['clinicalStatus']), 'Nilai tetap (active)'],
    ['verificationStatus', $coding($resource['verificationStatus']), 'Status kepastian (Sementara = provisional, Tetap = confirmed)'],
    ['category[0]', $coding($resource['category'][0]), 'Nilai tetap (encounter-diagnosis)'],
    ['code', $coding($resource['code']), 'Versi, kode, dan deskripsi ICD'],
    ['subject.reference', $resource['subject']['reference'], 'ID IHS pasien'],
    ['encounter.reference', $resource['encounter']['reference'], 'ID Encounter kunjungan'],
    ['recorder.reference', $resource['recorder']['reference'], 'ID Practitioner dokter'],
    ['recordedDate', $resource['recordedDate'], 'Waktu diagnosis / pencatatan (UTC)'],
];
if (isset($resource['note'])) {
    $rows[] = ['note[0].text', $resource['note'][0]['text'], 'Keterangan dokter'];
}
?>
<input type="hidden" name="diagnosisId" value="<?= (int) $data['diagnosisId'] ?>">
<div class="condition-resume-send-state d-none" data-ready="<?= $missing ? '0' : '1' ?>"></div>
<?php conditionRenderSummary($data); ?>
<?php conditionRenderSection('Parameter yang Dikirim'); ?>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
        <thead class="table-light">
            <tr><th scope="col">Elemen</th><th scope="col">Nilai</th><th scope="col">Sumber Data</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as [$element, $value, $source]): ?>
                <tr>
                    <td><code><?= conditionEscape($element) ?></code></td>
                    <td class="text-break"><?= conditionText($value) ?></td>
                    <td><small class="text-muted"><?= conditionEscape($source) ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<details class="mb-1">
    <summary class="small text-muted">Resource lengkap (<code>POST /fhir-r4/v1/Condition</code>)</summary>
    <pre class="bg-light border rounded p-2 small mb-0 mt-2 gc-response-pre"><?= conditionEscape(json_encode($resource, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
</details>
<?php conditionRenderSection('Kelengkapan Data'); ?>
<?php if ($missing): ?>
    <div class="alert alert-danger mb-0">
        <small>Data belum layak dikirim ke SATUSEHAT. Lengkapi data berikut:</small>
        <ul class="mb-0 mt-1 small">
            <?php foreach ($missing as $message): ?>
                <li><?= conditionEscape($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success mb-0"><small>Data lengkap dan siap dikirim ke SATUSEHAT.</small></div>
<?php endif; ?>
<?php exit; ?>
