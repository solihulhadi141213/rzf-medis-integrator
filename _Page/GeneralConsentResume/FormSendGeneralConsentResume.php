<?php
/**
 * FormSendGeneralConsentResume.php
 * Isi modal persiapan kirim Consent ke SATUSEHAT: ringkasan dokumen, isi resource FHIR Consent
 * yang dikirim, dan daftar kelengkapan. Tombol kirim hanya aktif bila seluruh kelengkapan terpenuhi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = consentLoadForFragment('Update General Consent Resume');
$checklist = consentSendChecklist($data);
$missing = consentMissingMessages($checklist);
$organizationId = consentActiveOrganizationId();
$resource = consentSatusehatResource($data, $organizationId);
$policyCode = consentSatusehatAction($data['policy_rule']);
?>
<input type="hidden" name="id_general_consent" value="<?= (int) $data['id_general_consent'] ?>">
<div class="gc-send-state d-none" data-ready="<?= $missing ? '0' : '1' ?>"></div>
<?php
consentRenderSection('Dokumen General Consent');
consentRenderRows([
    'No.RM'             => consentText($data['noMedicalRecord']),
    'Nama Pasien'       => consentText($data['patientName']),
    'Kode Kunjungan'    => consentText($data['EncounterCode']),
    'Tanggal Kunjungan' => patientEscape(patientFormatDateTime($data['registrationDatetime'], 'd/m/Y H:i T')),
    'Aturan Kebijakan'  => consentText($data['policy_rule']),
    'Tanggal Dokumen'   => patientEscape(patientFormatDateTime($data['datetime_create'], 'd/m/Y H:i T')),
]);

consentRenderSection('Parameter yang Dikirim');
$rows = [
    ['patient.reference', $resource['patient']['reference'], 'ID IHS pasien'],
    ['performer[0].reference', $resource['performer'][0]['reference'], 'Pasien (pemberi persetujuan)'],
    ['performer[0].display', $resource['performer'][0]['display'] ?? '', 'Nama dan pihak pemberi pernyataan'],
    ['identifier[0]', $resource['identifier'][0]['system'] . ' | ' . $resource['identifier'][0]['value'], 'ID dokumen General Consent lokal'],
    ['verification[0]', 'verified true, verifiedWith ' . $resource['verification'][0]['verifiedWith']['reference'], 'Kedua tanda tangan sudah lengkap'],
    ['provision.data[0]', 'related | ' . $resource['provision']['data'][0]['reference']['reference'], 'ID Encounter kunjungan'],
    ['policy[0].uri', $resource['policy'][0]['uri'], 'Nilai tetap SATUSEHAT'],
    ['organization[0].reference', $resource['organization'][0]['reference'], 'Organization ID kredensial SATUSEHAT aktif'],
    ['policyRule', $policyCode, 'Aturan kebijakan (opt-in = OPTIN, opt-out = OPTOUT)'],
    ['dateTime / provision.period.start / verificationDate', $resource['dateTime'], 'Tanggal dokumen (UTC)'],
    ['status / scope / category', 'active / patient-privacy / IDSCL', 'Nilai tetap'],
    ['provision', 'permit, action use, actor CST (organisasi)', 'Nilai tetap'],
];
?>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
        <thead class="table-light">
            <tr><th scope="col">Elemen</th><th scope="col">Nilai</th><th scope="col">Sumber Data</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as [$element, $value, $source]): ?>
                <tr>
                    <td><code><?= patientEscape($element) ?></code></td>
                    <td class="text-break"><?= consentText($value) ?></td>
                    <td><small class="text-muted"><?= patientEscape($source) ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<details class="mb-1">
    <summary class="small text-muted">Resource lengkap (<code>POST /fhir-r4/v1/Consent</code>)</summary>
    <pre class="bg-light border rounded p-2 small mb-0 mt-2 gc-response-pre"><?= patientEscape(json_encode($resource, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
</details>
<?php consentRenderSection('Kelengkapan Data'); ?>
<ul class="list-unstyled mb-3">
    <?php foreach ($checklist as [$label, $ok]): ?>
        <li class="mb-1">
            <i class="bi <?= $ok ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' ?> me-1" aria-hidden="true"></i><?= patientEscape($label) ?>
        </li>
    <?php endforeach; ?>
</ul>
<?php if ($missing): ?>
    <div class="alert alert-danger mb-0">
        <small>Data belum layak dikirim ke SATUSEHAT. Lengkapi data berikut:</small>
        <ul class="mb-0 mt-1 small">
            <?php foreach ($missing as $message): ?>
                <li><?= patientEscape($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success mb-0"><small>Data lengkap dan siap dikirim ke SATUSEHAT.</small></div>
<?php endif; ?>
<?php exit; ?>
