<?php
/**
 * DetailSatuSehatCarePlanResume.php
 * Isi modal Detail Care Plan (SATUSEHAT): resource CarePlan berdasarkan ID tersimpan dan respons mentah SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = carePlanResumeLoadForFragment('Detail Care Plan');

// ---------- Preview data lokal (selalu tampil, termasuk saat SATUSEHAT gagal) ----------
carePlanResumeRenderSection('Informasi Rencana Perawatan');
carePlanResumeRenderRows([
    'ID Care Plan'      => carePlanResumeText($data['SatuSehatCode']),
    'No.RM'             => carePlanResumeText($data['noMedicalRecord']),
    'Nama Pasien'       => carePlanResumeText($data['patientName']),
    'Rencana Perawatan' => carePlanResumeText($data['CarePlanTitle']),
    'Tujuan'            => carePlanResumeIntentBadge($data['CarePlanIntent']),
    'Status'            => carePlanResumeStatusBadge($data['CarePlanStatus']),
]);
carePlanResumeRenderSection('Resource CarePlan SATUSEHAT');

$carePlanId = trim((string) ($data['SatuSehatCode'] ?? ''));
if ($carePlanId === '' || !preg_match('/^[A-Za-z0-9\-]{1,255}$/', $carePlanId)) {
    exit('<div class="alert alert-danger mb-0">This record does not have a valid Care Plan ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
$responseBlock = static function (string $response): string {
    return '<small class="d-block mt-2 fw-semibold">Respons SATUSEHAT:</small>'
        . '<pre class="bg-white border rounded p-2 small mb-0 mt-1 text-dark gc-response-pre">' . carePlanResumeEscape($response) . '</pre>';
};
try {
    [$httpCode, $resource, $raw] = carePlanResumeSatusehatRequest(carePlanResumeSatusehatContext(), 'GET', '/' . rawurlencode($carePlanId));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . carePlanResumeEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Care Plan Resume SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'CarePlan') {
    exit('<div class="alert alert-danger mb-0"><small>' . carePlanResumeEscape(carePlanResumeErrorMessage($httpCode, $resource)) . '</small>'
        . $responseBlock(carePlanResumeRawResponse($resource, $raw)) . '</div>');
}

// ---------- Ringkas data resource ----------
$text = static fn($value): string => is_scalar($value) ? (is_bool($value) ? ($value ? 'true' : 'false') : (string) $value) : '';
$codings = static function ($concept) use ($text): string {
    if (!is_array($concept)) {
        return '';
    }
    $lines = [];
    foreach (($concept['coding'] ?? []) as $item) {
        if (is_array($item)) {
            $display = $text($item['display'] ?? '');
            $lines[] = trim($text($item['system'] ?? '') . ' | ' . $text($item['code'] ?? '') . ($display !== '' ? ' - ' . $display : ''));
        }
    }
    return $lines ? implode("\n", $lines) : $text($concept['text'] ?? '');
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
    $categories[] = $codings($category);
}

$fields = [
    'ID Care Plan'                    => $text($resource['id'] ?? ''),
    'Identifier'                      => implode("\n", $identifiers),
    'Status'                          => $text($resource['status'] ?? ''),
    'Tujuan (intent)'                 => $text($resource['intent'] ?? ''),
    'Kategori'                        => implode("\n", array_filter($categories)),
    'Judul'                           => $text($resource['title'] ?? ''),
    'Deskripsi'                       => $text($resource['description'] ?? ''),
    'Pasien'                          => $reference($resource['subject'] ?? null),
    'Encounter'                       => $reference($resource['encounter'] ?? null),
    'Dibuat (created)'                => $text($resource['created'] ?? ''),
    'Penulis (author)'                => $reference($resource['author'] ?? null),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
foreach ($fields as $label => $fieldValue) {
    echo '<div class="row mb-2">'
        . '<div class="col-sm-4 text-muted">' . carePlanResumeEscape($label) . '</div>'
        . '<div class="col-sm-8 text-break">' . nl2br(carePlanResumeEscape($fieldValue !== '' ? $fieldValue : '-')) . '</div>'
        . '</div>';
}
echo $responseBlock(carePlanResumeRawResponse($resource, $raw));
exit;
