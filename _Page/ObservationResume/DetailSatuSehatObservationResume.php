<?php
/**
 * DetailSatuSehatObservationResume.php
 * Isi modal Detail Observation (SATUSEHAT): resource Observation berdasarkan ID Observation (satuSehatCode) tersimpan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = observationResumeLoadForFragment('Detail Observation Resume');

// ---------- Preview data lokal (selalu tampil, termasuk saat SATUSEHAT gagal) ----------
observationResumeRenderSection('Informasi Hasil Pemeriksaan');
observationResumeRenderRows([
    'ID Observation' => observationResumeText($data['satuSehatCode']),
    'No.RM'          => observationResumeText($data['noMedicalRecord']),
    'Nama Pasien'    => observationResumeText($data['patientName']),
    'Waktu Periksa'  => observationEscape(observationResumeFormatDate($data['observationAt'])),
    'Pemeriksaan'    => observationResumeText($data['observationName']),
    'Hasil'          => observationEscape(observationResumeResultText($data)),
]);
observationResumeRenderSection('Resource Observation SATUSEHAT');

$satusehatCode = trim((string) ($data['satuSehatCode'] ?? ''));
if ($satusehatCode === '' || !preg_match('/^[A-Za-z0-9\-]{1,50}$/', $satusehatCode)) {
    exit('<div class="alert alert-danger mb-0">This observation result does not have a valid Observation ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
$responseBlock = static function (string $response): string {
    return '<small class="d-block mt-2 fw-semibold">Respons SATUSEHAT:</small>'
        . '<pre class="bg-white border rounded p-2 small mb-0 mt-1 text-dark gc-response-pre">' . observationEscape($response) . '</pre>';
};
try {
    [$httpCode, $resource, $raw] = observationResumeSatusehatRequest(observationResumeSatusehatContext(), 'GET', '/' . rawurlencode($satusehatCode));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . observationEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Observation Resume SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'Observation') {
    exit('<div class="alert alert-danger mb-0"><small>' . observationEscape(observationResumeErrorMessage($httpCode, $resource)) . '</small>'
        . $responseBlock(observationResumeRawResponse($resource, $raw)) . '</div>');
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

$value = '';
if (isset($resource['valueQuantity']) && is_array($resource['valueQuantity'])) {
    $value = trim($text($resource['valueQuantity']['value'] ?? '') . ' ' . $text($resource['valueQuantity']['unit'] ?? $resource['valueQuantity']['code'] ?? ''));
} elseif (array_key_exists('valueBoolean', $resource)) {
    $value = $resource['valueBoolean'] ? 'true' : 'false';
} elseif (isset($resource['valueCodeableConcept'])) {
    $value = $coding($resource['valueCodeableConcept']);
} elseif (isset($resource['valueString'])) {
    $value = $text($resource['valueString']);
}
$performers = [];
foreach (($resource['performer'] ?? []) as $performer) {
    $performers[] = $reference($performer);
}
$identifiers = [];
foreach (($resource['identifier'] ?? []) as $identifier) {
    if (is_array($identifier)) {
        $identifiers[] = $text($identifier['system'] ?? '') . ': ' . $text($identifier['value'] ?? '');
    }
}

$fields = [
    'ID Observation'   => $text($resource['id'] ?? ''),
    'Identifier'       => implode("\n", $identifiers),
    'Status'           => $text($resource['status'] ?? ''),
    'Kategori'         => $coding($resource['category'][0] ?? null),
    'Kode Pemeriksaan' => $coding($resource['code'] ?? null),
    'Pasien'           => $reference($resource['subject'] ?? null),
    'Encounter'        => $reference($resource['encounter'] ?? null),
    'Pemeriksa'        => implode("\n", array_filter($performers)),
    'Waktu Periksa'    => $text($resource['effectiveDateTime'] ?? ''),
    'Nilai'            => $value,
    'Interpretasi'     => $coding($resource['interpretation'][0] ?? null),
    'Catatan'          => $text($resource['note'][0]['text'] ?? ''),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
foreach ($fields as $label => $fieldValue) {
    echo '<div class="row mb-2">'
        . '<div class="col-sm-4 text-muted">' . observationEscape($label) . '</div>'
        . '<div class="col-sm-8 text-break">' . nl2br(observationEscape($fieldValue !== '' ? $fieldValue : '-')) . '</div>'
        . '</div>';
}
echo $responseBlock(observationResumeRawResponse($resource, $raw));
exit;
