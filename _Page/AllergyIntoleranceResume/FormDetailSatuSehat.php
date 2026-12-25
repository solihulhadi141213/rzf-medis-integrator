<?php
/**
 * FormDetailSatuSehat.php
 * Isi modal Detail Allergy (SATUSEHAT): resource AllergyIntolerance berdasarkan ID Allergy (satuSehatCode) yang tersimpan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = allergyLoadForFragment('List Allergy');

// ---------- Preview data lokal (selalu tampil, termasuk saat SATUSEHAT gagal) ----------
allergyRenderSection('Informasi Allergy');
allergyRenderRows([
    'ID Allergy'        => allergyText($data['satuSehatCode']),
    'No.RM'             => allergyText($data['noMedicalRecord']),
    'Nama Pasien'       => allergyText($data['patientName']),
    'Kategori Allergen' => allergyEscape(allergyCategoryLabel($data['allergenCategory'])),
    'Nama Allergen'     => allergyText($data['allergenName']),
]);
allergyRenderSection('Resource AllergyIntolerance SATUSEHAT');

$satusehatCode = trim((string) ($data['satuSehatCode'] ?? ''));
if ($satusehatCode === '' || !preg_match('/^[A-Za-z0-9\-]{1,255}$/', $satusehatCode)) {
    exit('<div class="alert alert-danger mb-0">This allergy does not have a valid Allergy ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
try {
    [$httpCode, $resource] = allergySatusehatRequest(allergySatusehatContext(), 'GET', '/fhir-r4/v1/AllergyIntolerance/' . rawurlencode($satusehatCode));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . allergyEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Allergy SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode === 404) {
    exit('<div class="alert alert-danger mb-0">AllergyIntolerance ' . allergyEscape($satusehatCode) . ' was not found in SATUSEHAT.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'AllergyIntolerance') {
    exit('<div class="alert alert-danger mb-0">SATUSEHAT returned an invalid response (HTTP ' . (int) $httpCode . ').</div>');
}

// ---------- Ringkas data resource ----------
$text = static fn($value): string => is_scalar($value) ? (string) $value : '';
$coding = static function ($concept) use ($text): string {
    $item = is_array($concept) ? ($concept['coding'][0] ?? null) : null;
    if (!is_array($item)) {
        return '';
    }
    $code = $text($item['code'] ?? '');
    $display = $text($item['display'] ?? '');
    return trim($code . ($display !== '' ? ' - ' . $display : ''));
};
$reference = static function ($item) use ($text): string {
    if (!is_array($item)) {
        return '';
    }
    $value = $text($item['reference'] ?? '');
    $display = $text($item['display'] ?? '');
    return trim($value . ($display !== '' ? ' (' . $display . ')' : ''));
};

$identifiers = [];
foreach (($resource['identifier'] ?? []) as $identifier) {
    if (is_array($identifier)) {
        $identifiers[] = $text($identifier['system'] ?? '') . ': ' . $text($identifier['value'] ?? '');
    }
}
$categories = [];
foreach (($resource['category'] ?? []) as $category) {
    $categories[] = $text($category);
}
$codeConcept = is_array($resource['code'] ?? null) ? $resource['code'] : [];
$codeSystem = $text($codeConcept['coding'][0]['system'] ?? '');

$fields = [
    'ID AllergyIntolerance' => $text($resource['id'] ?? ''),
    'Identifier'            => implode("\n", $identifiers),
    'Status Klinis'         => $coding($resource['clinicalStatus'] ?? null),
    'Status Verifikasi'     => $coding($resource['verificationStatus'] ?? null),
    'Kategori'              => implode(', ', array_filter($categories)),
    'Kode Allergen'         => $coding($codeConcept),
    'System Allergen'       => $codeSystem,
    'Teks'                  => $text($codeConcept['text'] ?? ''),
    'Pasien'                => $reference($resource['patient'] ?? null),
    'Encounter'             => $reference($resource['encounter'] ?? null),
    'Pencatat (Recorder)'   => $reference($resource['recorder'] ?? null),
    'Tanggal Dicatat'       => $text($resource['recordedDate'] ?? ''),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
foreach ($fields as $label => $value) {
    echo '<div class="row mb-2">'
        . '<div class="col-sm-4 text-muted">' . allergyEscape($label) . '</div>'
        . '<div class="col-sm-8 text-break">' . nl2br(allergyEscape($value !== '' ? $value : '-')) . '</div>'
        . '</div>';
}
exit;
