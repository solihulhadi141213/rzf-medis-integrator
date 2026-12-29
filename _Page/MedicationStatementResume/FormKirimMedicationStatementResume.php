<?php
/**
 * FormKirimMedicationStatementResume.php
 * Isi modal persiapan kirim medication statement ke SATUSEHAT: ringkasan data lokal, parameter resource
 * MedicationStatement yang akan dikirim (K10), dan hasil pemeriksaan kelengkapan. Tombol kirim hanya aktif bila data lengkap.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = medicationStatementResumeLoadForFragment('Edit Medication Statement');
$missing = medicationStatementResumeMissing($data);
if (trim((string) ($data['SatuSehatCode'] ?? '')) !== '') {
    array_unshift($missing, 'This record already has a Medication Statement ID. Use the edit form to update it on SATUSEHAT.');
}
$resource = medicationStatementResumeResource($data);

// ---------- Baris parameter ----------
$coding = static function (array $concept): string {
    $item = $concept['coding'][0] ?? [];
    return ($item['system'] ?? '') . ' | ' . ($item['code'] ?? '') . ' - ' . ($item['display'] ?? '');
};
$referenceText = static function (array $reference): string {
    return $reference['reference'] . (isset($reference['display']) ? ' (' . $reference['display'] . ')' : '');
};
$fromPatient = medicationStatementResumeFromPatient($data);
$effective = '(tidak dikirim, tanggal mulai kosong)';
if (isset($resource['effectivePeriod'])) {
    $effective = 'start: ' . $resource['effectivePeriod']['start'] . (isset($resource['effectivePeriod']['end']) ? "\nend: " . $resource['effectivePeriod']['end'] : '');
}
$rows = [
    ['status', $resource['status'], 'Status medication statement'],
    ['category', $coding($resource['category']), 'Kategori medication statement'],
    ['medicationCodeableConcept', $coding($resource['medicationCodeableConcept']), 'Kode, Display, dan System KFA'],
    ['subject', $referenceText($resource['subject']), 'ID IHS pasien'],
    ['dosage[0].text', $resource['dosage'][0]['text'], 'Dosis'],
    ['effectivePeriod', $effective, 'Tanggal mulai dan tanggal selesai'],
    ['dateAsserted', $resource['dateAsserted'], 'Waktu pernyataan (UTC)'],
    ['informationSource', $referenceText($resource['informationSource']), $fromPatient ? 'Pasien (kategori Obat Berdasarkan Pernyataan Pasien)' : 'ID Practitioner tenaga kesehatan'],
    ['context', $resource['context']['reference'], 'ID Encounter kunjungan'],
    ['note[0].text', $resource['note'][0]['text'] ?? '(tidak dikirim, keterangan kosong)', 'Keterangan'],
];
?>
<input type="hidden" name="id_medication_statement" value="<?= (int) $data['id_medication_statement'] ?>">
<div class="ms-resume-send-state d-none" data-ready="<?= $missing ? '0' : '1' ?>"></div>
<?php
medicationStatementResumeRenderSection('Informasi Pasien dan Kunjungan');
medicationStatementResumeRenderRows([
    'No.RM'             => medicationStatementResumeText($data['noMedicalRecord']),
    'Nama Pasien'       => medicationStatementResumeText($data['patientName']),
    'Tanggal Kunjungan' => medicationStatementResumeEscape(medicationStatementResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    'Tenaga Kesehatan'  => medicationStatementResumeText($data['personelName']),
]);
medicationStatementResumeRenderSection('Parameter yang Dikirim');
?>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
        <thead class="table-light">
            <tr><th scope="col">Elemen</th><th scope="col">Nilai</th><th scope="col">Sumber Data</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as [$element, $value, $source]): ?>
                <tr>
                    <td><code><?= medicationStatementResumeEscape($element) ?></code></td>
                    <td class="text-break"><?= nl2br(medicationStatementResumeText($value)) ?></td>
                    <td><small class="text-muted"><?= medicationStatementResumeEscape($source) ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<details class="mb-1">
    <summary class="small text-muted">Resource lengkap (<code>POST /fhir-r4/v1/MedicationStatement</code>)</summary>
    <pre class="bg-light border rounded p-2 small mb-0 mt-2 gc-response-pre"><?= medicationStatementResumeEscape(json_encode($resource, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
</details>
<?php medicationStatementResumeRenderSection('Kelengkapan Data'); ?>
<?php if ($missing): ?>
    <div class="alert alert-danger mb-0">
        <small>Data belum layak dikirim ke SATUSEHAT. Lengkapi data berikut:</small>
        <ul class="mb-0 mt-1 small">
            <?php foreach ($missing as $message): ?>
                <li><?= medicationStatementResumeEscape($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success mb-0"><small>Data lengkap dan siap dikirim ke SATUSEHAT.</small></div>
<?php endif; ?>
<?php exit; ?>
