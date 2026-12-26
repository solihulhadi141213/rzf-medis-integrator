<?php
/**
 * DetailSatuSehatConditionResume.php
 * Isi modal Detail Condition (SATUSEHAT): resource Condition berdasarkan ID Condition tersimpan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = conditionLoadForFragment('Detail Condition');

// ---------- Preview data lokal (selalu tampil, termasuk saat SATUSEHAT gagal) ----------
conditionRenderSection('Informasi Diagnosis');
conditionRenderRows([
    'ID Condition' => conditionText($data['idCondition']),
    'No.RM'        => conditionText($data['noMedicalRecord']),
    'Nama Pasien'  => conditionText($data['patientName']),
    'Kode ICD'     => conditionEscape($data['icdVersion'] . ' – ' . $data['icdCode'] . ' ' . $data['icdDescription']),
    'Kategori'     => conditionEscape(conditionLabel(conditionCategories(), $data['category'])),
]);
conditionRenderSection('Resource Condition SATUSEHAT');

$conditionId = trim((string) ($data['idCondition'] ?? ''));
if ($conditionId === '' || !preg_match('/^[A-Za-z0-9\-]{1,50}$/', $conditionId)) {
    exit('<div class="alert alert-danger mb-0">This diagnosis does not have a valid Condition ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
$responseBlock = static function (string $response): string {
    return '<small class="d-block mt-2 fw-semibold">Respons SATUSEHAT:</small>'
        . '<pre class="bg-white border rounded p-2 small mb-0 mt-1 text-dark gc-response-pre">' . conditionEscape($response) . '</pre>';
};
try {
    [$httpCode, $resource, $raw] = conditionSatusehatRequest(conditionSatusehatContext(), 'GET', '/' . rawurlencode($conditionId));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . conditionEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Condition Resume SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'Condition') {
    exit('<div class="alert alert-danger mb-0"><small>' . conditionEscape(conditionErrorMessage($httpCode, $resource)) . '</small>'
        . $responseBlock(conditionRawResponse($resource, $raw)) . '</div>');
}

// ---------- Ringkas data resource ----------
$text = static fn($value): string => is_scalar($value) ? (string) $value : '';
$coding = static function ($concept) use ($text): string {
    $item = is_array($concept) ? ($concept['coding'][0] ?? null) : null;
    if (!is_array($item)) {
        return is_array($concept) ? $text($concept['text'] ?? '') : '';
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

$fields = [
    'ID Condition'        => $text($resource['id'] ?? ''),
    'Identifier'          => implode("\n", $identifiers),
    'Clinical Status'     => $coding($resource['clinicalStatus'] ?? null),
    'Verification Status' => $coding($resource['verificationStatus'] ?? null),
    'Kategori'            => $coding($resource['category'][0] ?? null),
    'Kode Diagnosis'      => $coding($resource['code'] ?? null),
    'Pasien'              => $reference($resource['subject'] ?? null),
    'Encounter'           => $reference($resource['encounter'] ?? null),
    'Pencatat'            => $reference($resource['recorder'] ?? null),
    'Waktu Pencatatan'    => $text($resource['recordedDate'] ?? ''),
    'Catatan'             => $text($resource['note'][0]['text'] ?? ''),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
foreach ($fields as $label => $fieldValue) {
    echo '<div class="row mb-2">'
        . '<div class="col-sm-4 text-muted">' . conditionEscape($label) . '</div>'
        . '<div class="col-sm-8 text-break">' . nl2br(conditionEscape($fieldValue !== '' ? $fieldValue : '-')) . '</div>'
        . '</div>';
}
echo $responseBlock(conditionRawResponse($resource, $raw));
exit;
