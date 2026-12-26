<?php
/**
 * FormKirimObservationResume.php
 * Isi modal persiapan kirim hasil pemeriksaan ke SATUSEHAT: ringkasan data lokal, parameter resource
 * Observation yang akan dikirim, dan hasil pemeriksaan kelengkapan. Tombol kirim hanya aktif bila data lengkap.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = observationResumeLoadForFragment('Edit Observation Resume');
$alreadySent = trim((string) ($data['satuSehatCode'] ?? '')) !== '';
$missing = observationResumeMissing($data);
if ($alreadySent) {
    array_unshift($missing, 'This observation result already has an Observation ID. Use the edit form to update it on SATUSEHAT.');
}
$organizationId = observationResumeActiveOrganizationId();
$resource = observationResumeResource($data, $organizationId);
?>
<input type="hidden" name="observationResumeId" value="<?= (int) $data['observationResumeId'] ?>">
<div class="observation-resume-send-state d-none" data-ready="<?= $missing ? '0' : '1' ?>"></div>
<?php
observationResumeRenderSection('Informasi Hasil Pemeriksaan');
observationResumeRenderRows([
    'No.RM'          => observationResumeText($data['noMedicalRecord']),
    'Nama Pasien'    => observationResumeText($data['patientName']),
    'Kunjungan'      => observationEscape(observationResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    'Waktu Periksa'  => observationEscape(observationResumeFormatDate($data['observationAt'])),
    'Pemeriksaan'    => observationResumeText($data['observationName']),
    'Hasil'          => observationEscape(observationResumeResultText($data)),
]);

// ---------- Parameter yang dikirim (diringkas dari resource) ----------
$coding = static function (array $concept): string {
    $item = $concept['coding'][0] ?? [];
    return trim(($item['system'] ?? '') . ' | ' . ($item['code'] ?? '') . (($item['display'] ?? '') !== '' ? ' - ' . $item['display'] : ''), ' |');
};
$rows = [
    ['identifier[0]', $resource['identifier'][0]['system'] . ' | ' . $resource['identifier'][0]['value'], 'Organization ID kredensial aktif dan ID hasil pemeriksaan lokal'],
    ['status', $resource['status'], 'Nilai tetap'],
    ['category[0]', $coding($resource['category'][0]), 'Kategori referensi pemeriksaan'],
    ['code', $coding($resource['code']), 'Kode FHIR referensi pemeriksaan'],
    ['subject.reference', $resource['subject']['reference'], 'ID IHS pasien'],
    ['encounter.reference', $resource['encounter']['reference'], 'ID Encounter kunjungan'],
    ['performer[0].reference', $resource['performer'][0]['reference'], 'ID Practitioner tenaga medis pemeriksa'],
    ['effectiveDateTime / issued', $resource['effectiveDateTime'], 'Waktu periksa (UTC)'],
];
if (isset($resource['valueQuantity'])) {
    $quantity = $resource['valueQuantity'];
    $rows[] = ['valueQuantity', $quantity['value'] . ' ' . $quantity['unit'] . ' (' . $quantity['system'] . ' | ' . $quantity['code'] . ')', 'Hasil dan satuan referensi'];
} elseif (array_key_exists('valueBoolean', $resource)) {
    $rows[] = ['valueBoolean', $resource['valueBoolean'] ? 'true' : 'false', 'Hasil pemeriksaan'];
} elseif (isset($resource['valueCodeableConcept'])) {
    $rows[] = ['valueCodeableConcept', $coding($resource['valueCodeableConcept']), 'Nilai coded referensi'];
} else {
    $rows[] = ['valueString', $resource['valueString'] ?? '', 'Hasil pemeriksaan'];
}
if (isset($resource['interpretation'])) {
    $rows[] = ['interpretation[0]', $coding($resource['interpretation'][0]), 'Interpretasi range referensi'];
}
if (isset($resource['note'])) {
    $rows[] = ['note[0].text', $resource['note'][0]['text'], 'Keterangan lain'];
}

observationResumeRenderSection('Parameter yang Dikirim');
?>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
        <thead class="table-light">
            <tr><th scope="col">Elemen</th><th scope="col">Nilai</th><th scope="col">Sumber Data</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as [$element, $value, $source]): ?>
                <tr>
                    <td><code><?= observationEscape($element) ?></code></td>
                    <td class="text-break"><?= observationResumeText($value) ?></td>
                    <td><small class="text-muted"><?= observationEscape($source) ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<details class="mb-1">
    <summary class="small text-muted">Resource lengkap (<code>POST /fhir-r4/v1/Observation</code>)</summary>
    <pre class="bg-light border rounded p-2 small mb-0 mt-2 gc-response-pre"><?= observationEscape(json_encode($resource, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
</details>
<?php observationResumeRenderSection('Kelengkapan Data'); ?>
<?php if ($missing): ?>
    <div class="alert alert-danger mb-0">
        <small>Data belum layak dikirim ke SATUSEHAT. Lengkapi data berikut:</small>
        <ul class="mb-0 mt-1 small">
            <?php foreach ($missing as $message): ?>
                <li><?= observationEscape($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success mb-0"><small>Data lengkap dan siap dikirim ke SATUSEHAT.</small></div>
<?php endif; ?>
<?php exit; ?>
