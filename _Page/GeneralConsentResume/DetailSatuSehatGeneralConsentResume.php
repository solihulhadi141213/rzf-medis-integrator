<?php
/**
 * DetailSatuSehatGeneralConsentResume.php
 * Isi modal detail Consent dari SATUSEHAT: ringkasan data lokal dan resource FHIR Consent
 * berdasarkan ID Consent yang tersimpan (GET /fhir-r4/v1/Consent/{id}).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data lokal (ID diambil dari database, bukan dari input klien) ----------
$data = consentLoadForFragment('Detail General Consent Resume');
$consentId = trim((string) ($data['id_consent'] ?? ''));

consentRenderSection('Data Lokal');
consentRenderRows([
    'ID Consent'       => consentText($consentId),
    'No.RM'            => consentText($data['noMedicalRecord']),
    'Nama Pasien'      => consentText($data['patientName']),
    'ID IHS Pasien'    => consentText($data['patientIhs']),
    'Kode Kunjungan'   => consentText($data['EncounterCode']),
    'Aturan Kebijakan' => consentText($data['policy_rule']),
    'Petugas'          => consentText($data['petugas_edukasi_nama']),
    'Tanggal Dokumen'  => patientEscape(patientFormatDateTime($data['datetime_create'], 'd/m/Y H:i T')),
]);
consentRenderSection('Resource Consent SATUSEHAT');

if ($consentId === '' || !preg_match('/^[A-Za-z0-9\-.]{1,64}$/', $consentId)) {
    exit('<div class="alert alert-danger mb-0">This document does not have a valid Consent ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
try {
    [$httpCode, $resource, $raw] = consentSatusehatRequest(consentSatusehatContext(), 'GET', '/' . rawurlencode($consentId));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . patientEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[General Consent SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'Consent') {
    $message = $httpCode === 404 ? 'Consent ' . $consentId . ' was not found in SATUSEHAT.' : consentSatusehatErrorMessage($resource, $httpCode);
    exit('<div class="alert alert-danger mb-2">' . patientEscape($message) . '</div>'
        . '<small class="text-muted d-block mb-1">Respons SATUSEHAT (HTTP ' . (int) $httpCode . '):</small>'
        . '<pre class="bg-light border rounded p-2 small mb-0 gc-response-pre">' . patientEscape(consentSatusehatRawResponse($resource, $raw)) . '</pre>');
}

// ---------- Ringkasan resource ----------
$text = static fn($value): string => is_scalar($value) ? (string) $value : '';
$codes = static function ($concept) use ($text): string {
    $items = [];
    foreach ((is_array($concept) ? ($concept['coding'] ?? []) : []) as $coding) {
        if (is_array($coding)) {
            $items[] = trim($text($coding['code'] ?? '') . ' ' . $text($coding['display'] ?? ''));
        }
    }
    return implode(', ', array_filter($items));
};
$references = static function ($list) use ($text): string {
    $items = [];
    foreach ((is_array($list) ? $list : []) as $item) {
        if (is_array($item)) {
            $display = $text($item['display'] ?? '');
            $items[] = $text($item['reference'] ?? '') . ($display !== '' ? ' (' . $display . ')' : '');
        }
    }
    return implode(', ', array_filter($items));
};
consentRenderRows([
    'ID Consent'   => consentText($text($resource['id'] ?? '')),
    'Status'       => consentText($text($resource['status'] ?? '')),
    'Scope'        => consentText($codes($resource['scope'] ?? null)),
    'Category'     => consentText($codes($resource['category'][0] ?? null)),
    'Policy Rule'  => consentText($codes($resource['policyRule'] ?? null)),
    'Tanggal'      => consentText($text($resource['dateTime'] ?? '')),
    'Patient'      => consentText($text($resource['patient']['reference'] ?? '')),
    'Performer'    => consentText($references($resource['performer'] ?? [])),
    'Organization' => consentText($references($resource['organization'] ?? [])),
    'Provision'    => consentText($text($resource['provision']['type'] ?? '')),
    'Last Updated' => consentText($text($resource['meta']['lastUpdated'] ?? '')),
]);
?>
<details class="mt-2">
    <summary class="small text-muted">Respons lengkap (JSON)</summary>
    <pre class="bg-light border rounded p-2 small mb-0 mt-2 gc-response-pre"><?= patientEscape(json_encode($resource, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
</details>
<?php exit; ?>
