<?php
/**
 * DetailSatuSehatMedicationStatementResume.php
 * Isi modal Detail Medication Statement (SATUSEHAT): resource MedicationStatement berdasarkan ID tersimpan dan respons mentah SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = medicationStatementResumeLoadForFragment('Detail Medication Statement');

// ---------- Preview data lokal (selalu tampil, termasuk saat SATUSEHAT gagal) ----------
medicationStatementResumeRenderSection('Informasi Medication Statement');
medicationStatementResumeRenderRows([
    'ID Medication Statement' => medicationStatementResumeText($data['SatuSehatCode']),
    'No.RM'                   => medicationStatementResumeText($data['noMedicalRecord']),
    'Nama Pasien'             => medicationStatementResumeText($data['patientName']),
    'Obat'                    => medicationStatementResumeText($data['KfaObatDisplay']),
    'Kategori'                => medicationStatementResumeText($data['MedicationStatementCategoryName']),
    'Status'                  => medicationStatementResumeStatusBadge($data['status']),
]);
medicationStatementResumeRenderSection('Resource MedicationStatement SATUSEHAT');

$satusehatId = trim((string) ($data['SatuSehatCode'] ?? ''));
if ($satusehatId === '' || !preg_match('/^[A-Za-z0-9\-.]{1,255}$/', $satusehatId)) {
    exit('<div class="alert alert-danger mb-0">This record does not have a valid Medication Statement ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
$responseBlock = static function (string $response): string {
    return '<small class="d-block mt-2 fw-semibold">Respons SATUSEHAT:</small>'
        . '<pre class="bg-white border rounded p-2 small mb-0 mt-1 text-dark gc-response-pre">' . medicationStatementResumeEscape($response) . '</pre>';
};
try {
    [$httpCode, $resource, $raw] = medicationStatementResumeSatusehatRequest(medicationStatementResumeSatusehatContext(), 'GET', '/' . rawurlencode($satusehatId));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . medicationStatementResumeEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Medication Statement Resume SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'MedicationStatement') {
    exit('<div class="alert alert-danger mb-0"><small>' . medicationStatementResumeEscape(medicationStatementResumeErrorMessage($httpCode, $resource)) . '</small>'
        . $responseBlock(medicationStatementResumeRawResponse($resource, $raw)) . '</div>');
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
$texts = static function ($items, string $key) use ($text): string {
    $lines = [];
    foreach ((is_array($items) ? $items : []) as $item) {
        if (is_array($item) && $text($item[$key] ?? '') !== '') {
            $lines[] = $text($item[$key]);
        }
    }
    return implode("\n", $lines);
};
$effective = $text($resource['effectiveDateTime'] ?? '');
if ($effective === '' && is_array($resource['effectivePeriod'] ?? null)) {
    $effective = $text($resource['effectivePeriod']['start'] ?? '') . ' s.d. ' . ($text($resource['effectivePeriod']['end'] ?? '') ?: '-');
}
$medication = $codings($resource['medicationCodeableConcept'] ?? null);
if ($medication === '' && is_array($resource['medicationReference'] ?? null)) {
    $medication = $reference($resource['medicationReference']);
}

$fields = [
    'ID Medication Statement'         => $text($resource['id'] ?? ''),
    'Status'                          => $text($resource['status'] ?? ''),
    'Kategori'                        => $codings($resource['category'] ?? null),
    'Obat'                            => $medication,
    'Pasien'                          => $reference($resource['subject'] ?? null),
    'Encounter (context)'             => $reference($resource['context'] ?? null),
    'Periode Penggunaan'              => $effective,
    'Tanggal Pernyataan'              => $text($resource['dateAsserted'] ?? ''),
    'Sumber Informasi'                => $reference($resource['informationSource'] ?? null),
    'Dosis'                           => $texts($resource['dosage'] ?? [], 'text'),
    'Catatan'                         => $texts($resource['note'] ?? [], 'text'),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
foreach ($fields as $label => $fieldValue) {
    echo '<div class="row mb-2">'
        . '<div class="col-sm-4 text-muted">' . medicationStatementResumeEscape($label) . '</div>'
        . '<div class="col-sm-8 text-break">' . nl2br(medicationStatementResumeEscape($fieldValue !== '' ? $fieldValue : '-')) . '</div>'
        . '</div>';
}
echo $responseBlock(medicationStatementResumeRawResponse($resource, $raw));
exit;
