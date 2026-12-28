<?php
/**
 * FormKirimClinicalImpressionResume.php
 * Isi modal persiapan kirim clinical impression ke SATUSEHAT: ringkasan data lokal, parameter resource
 * ClinicalImpression yang akan dikirim, penjelasan penempatan investigasi (K2), dan hasil pemeriksaan kelengkapan.
 * Tombol kirim hanya aktif bila data lengkap.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = clinicalImpressionResumeLoadForFragment('Edit Clinical Impression Resume');
$missing = clinicalImpressionResumeMissing($data);
if (trim((string) ($data['SatuSehatCode'] ?? '')) !== '') {
    array_unshift($missing, 'This record already has a Clinical Impression ID. Use the edit form to update it on SATUSEHAT.');
}
$resource = clinicalImpressionResumeResource($data, clinicalImpressionResumeActiveOrganizationId());

// ---------- Baris parameter ----------
$references = static function (array $items): string {
    $lines = [];
    foreach ($items as $item) {
        $reference = $item['itemReference'] ?? $item;
        $line = (string) ($reference['reference'] ?? '');
        if (!empty($item['itemCodeableConcept']['coding'][0])) {
            $coding = $item['itemCodeableConcept']['coding'][0];
            $line .= ' [' . $coding['code'] . ' - ' . $coding['display'] . ']';
        }
        $lines[] = $line;
    }
    return implode("\n", $lines);
};
$investigationText = [];
foreach (($resource['investigation'] ?? []) as $group) {
    $investigationText[] = $group['code']['text'] . ': ' . $references($group['item']);
}
$code = $resource['code']['coding'][0] ?? null;
$prognosis = $resource['prognosisCodeableConcept'][0]['coding'][0] ?? null;
$rows = [
    ['identifier[0]', $resource['identifier'][0]['system'] . ' | ' . $resource['identifier'][0]['value'], 'Organization ID kredensial aktif dan kode clinical impression'],
    ['status', $resource['status'], 'Status clinical impression'],
    ['code', $code ? $code['system'] . ' | ' . $code['code'] . ' - ' . $code['display'] : '(tidak dikirim, kategori kosong)', 'Code, Display, dan System kategori'],
    ['subject', $resource['subject']['reference'] . ' (' . $resource['subject']['display'] . ')', 'ID IHS pasien'],
    ['encounter', $resource['encounter']['reference'] . ' (' . $resource['encounter']['display'] . ')', 'ID Encounter kunjungan'],
    ['effectiveDateTime', $resource['effectiveDateTime'], 'Waktu assesment (UTC)'],
    ['date', $resource['date'], 'Waktu data dibuat (UTC)'],
    ['assessor', $resource['assessor']['reference'] . ' (' . $resource['assessor']['display'] . ')', 'ID Practitioner tenaga kesehatan'],
    ['problem', $references($resource['problem'] ?? []) ?: '(tidak dikirim)', 'Investigasi Condition dan AllergyIntolerance'],
    ['investigation', $investigationText ? implode("\n", $investigationText) : '(tidak ada)', 'Investigasi Observation dan DiagnosticReport, dikelompokkan per keterangan'],
    ['summary', $resource['summary'], 'Summary'],
    ['finding', $references($resource['finding'] ?? []) ?: '(tidak dikirim)', 'Investigasi Condition (beserta kode ICD-10 bila ada)'],
    ['supportingInfo', $references($resource['supportingInfo'] ?? []) ?: '(tidak dikirim)', 'Investigasi Procedure'],
    ['prognosisCodeableConcept', $prognosis ? $prognosis['system'] . ' | ' . $prognosis['code'] . ' - ' . $prognosis['display'] : '(tidak dikirim, prognosis kosong)', 'Prognosis'],
];
?>
<input type="hidden" name="id_clinical_impression" value="<?= (int) $data['id_clinical_impression'] ?>">
<div class="ci-resume-send-state d-none" data-ready="<?= $missing ? '0' : '1' ?>"></div>
<?php
clinicalImpressionResumeRenderSection('Informasi Pasien dan Kunjungan');
clinicalImpressionResumeRenderRows([
    'No.RM'             => clinicalImpressionResumeText($data['noMedicalRecord']),
    'Nama Pasien'       => clinicalImpressionResumeText($data['patientName']),
    'Tanggal Kunjungan' => clinicalImpressionResumeEscape(clinicalImpressionResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    'Tenaga Kesehatan'  => clinicalImpressionResumeText($data['personelName']),
]);
clinicalImpressionResumeRenderSection('Parameter yang Dikirim');
?>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
        <thead class="table-light">
            <tr><th scope="col">Elemen</th><th scope="col">Nilai</th><th scope="col">Sumber Data</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as [$element, $value, $source]): ?>
                <tr>
                    <td><code><?= clinicalImpressionResumeEscape($element) ?></code></td>
                    <td class="text-break"><?= nl2br(clinicalImpressionResumeText($value)) ?></td>
                    <td><small class="text-muted"><?= clinicalImpressionResumeEscape($source) ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="alert alert-info mb-2">
    <small>
        Sesuai aturan SATUSEHAT, elemen <code>investigation.item</code> hanya menerima Observation dan DiagnosticReport.
        Investigasi Condition dan AllergyIntolerance dikirim sebagai <code>problem</code> (Condition juga sebagai <code>finding</code>),
        dan Procedure sebagai <code>supportingInfo</code>. Seluruh investigasi tetap tersimpan di data lokal.
    </small>
</div>
<details class="mb-1">
    <summary class="small text-muted">Resource lengkap (<code>POST /fhir-r4/v1/ClinicalImpression</code>)</summary>
    <pre class="bg-light border rounded p-2 small mb-0 mt-2 gc-response-pre"><?= clinicalImpressionResumeEscape(json_encode($resource, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
</details>
<?php clinicalImpressionResumeRenderSection('Kelengkapan Data'); ?>
<?php if ($missing): ?>
    <div class="alert alert-danger mb-0">
        <small>Data belum layak dikirim ke SATUSEHAT. Lengkapi data berikut:</small>
        <ul class="mb-0 mt-1 small">
            <?php foreach ($missing as $message): ?>
                <li><?= clinicalImpressionResumeEscape($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success mb-0"><small>Data lengkap dan siap dikirim ke SATUSEHAT.</small></div>
<?php endif; ?>
<?php exit; ?>
