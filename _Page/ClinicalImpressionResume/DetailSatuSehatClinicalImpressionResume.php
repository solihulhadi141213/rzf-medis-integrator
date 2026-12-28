<?php
/**
 * DetailSatuSehatClinicalImpressionResume.php
 * Isi modal Detail Clinical Impression (SATUSEHAT): resource ClinicalImpression berdasarkan ID tersimpan dan respons mentah SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = clinicalImpressionResumeLoadForFragment('Detail Clinical Impression Resume');

// ---------- Preview data lokal (selalu tampil, termasuk saat SATUSEHAT gagal) ----------
clinicalImpressionResumeRenderSection('Informasi Clinical Impression');
clinicalImpressionResumeRenderRows([
    'ID Clinical Impression' => clinicalImpressionResumeText($data['SatuSehatCode']),
    'No.RM'                  => clinicalImpressionResumeText($data['noMedicalRecord']),
    'Nama Pasien'            => clinicalImpressionResumeText($data['patientName']),
    'Evaluasi Klinis'        => clinicalImpressionResumeText($data['clinical_impression_name']),
    'Prognosis'              => clinicalImpressionResumeEscape(clinicalImpressionResumePrognosisLabel($data['prognosis_code'])),
    'Status'                 => clinicalImpressionResumeStatusBadge($data['status']),
]);
clinicalImpressionResumeRenderSection('Resource ClinicalImpression SATUSEHAT');

$satusehatId = trim((string) ($data['SatuSehatCode'] ?? ''));
if ($satusehatId === '' || !preg_match('/^[A-Za-z0-9\-]{1,255}$/', $satusehatId)) {
    exit('<div class="alert alert-danger mb-0">This record does not have a valid Clinical Impression ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
$responseBlock = static function (string $response): string {
    return '<small class="d-block mt-2 fw-semibold">Respons SATUSEHAT:</small>'
        . '<pre class="bg-white border rounded p-2 small mb-0 mt-1 text-dark gc-response-pre">' . clinicalImpressionResumeEscape($response) . '</pre>';
};
try {
    [$httpCode, $resource, $raw] = clinicalImpressionResumeSatusehatRequest(clinicalImpressionResumeSatusehatContext(), 'GET', '/' . rawurlencode($satusehatId));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . clinicalImpressionResumeEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'ClinicalImpression') {
    exit('<div class="alert alert-danger mb-0"><small>' . clinicalImpressionResumeEscape(clinicalImpressionResumeErrorMessage($httpCode, $resource)) . '</small>'
        . $responseBlock(clinicalImpressionResumeRawResponse($resource, $raw)) . '</div>');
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
// Daftar reference (problem, supportingInfo, investigation.item; finding memakai itemReference)
$references = static function ($items) use ($reference): string {
    $lines = [];
    foreach ((is_array($items) ? $items : []) as $item) {
        $line = $reference(is_array($item) && isset($item['itemReference']) ? $item['itemReference'] : $item);
        if ($line !== '') {
            $lines[] = $line;
        }
    }
    return implode("\n", $lines);
};
$investigations = [];
foreach (($resource['investigation'] ?? []) as $group) {
    if (is_array($group)) {
        $investigations[] = $text($group['code']['text'] ?? '') . ': ' . str_replace("\n", ', ', $references($group['item'] ?? []));
    }
}
$findings = [];
foreach (($resource['finding'] ?? []) as $finding) {
    if (is_array($finding)) {
        $concept = $codings($finding['itemCodeableConcept'] ?? null);
        $findings[] = trim($reference($finding['itemReference'] ?? null) . ($concept !== '' ? ' [' . $concept . ']' : ''));
    }
}
$prognoses = [];
foreach (($resource['prognosisCodeableConcept'] ?? []) as $concept) {
    $prognoses[] = $codings($concept);
}

$fields = [
    'ID Clinical Impression'          => $text($resource['id'] ?? ''),
    'Identifier'                      => implode("\n", $identifiers),
    'Status'                          => $text($resource['status'] ?? ''),
    'Kategori (code)'                 => $codings($resource['code'] ?? null),
    'Pasien'                          => $reference($resource['subject'] ?? null),
    'Encounter'                       => $reference($resource['encounter'] ?? null),
    'Waktu Assesment'                 => $text($resource['effectiveDateTime'] ?? ''),
    'Tanggal (date)'                  => $text($resource['date'] ?? ''),
    'Assessor'                        => $reference($resource['assessor'] ?? null),
    'Problem'                         => $references($resource['problem'] ?? []),
    'Investigation'                   => implode("\n", $investigations),
    'Summary'                         => $text($resource['summary'] ?? ''),
    'Finding'                         => implode("\n", array_filter($findings)),
    'Supporting Info'                 => $references($resource['supportingInfo'] ?? []),
    'Prognosis'                       => implode("\n", array_filter($prognoses)),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
foreach ($fields as $label => $fieldValue) {
    echo '<div class="row mb-2">'
        . '<div class="col-sm-4 text-muted">' . clinicalImpressionResumeEscape($label) . '</div>'
        . '<div class="col-sm-8 text-break">' . nl2br(clinicalImpressionResumeEscape($fieldValue !== '' ? $fieldValue : '-')) . '</div>'
        . '</div>';
}
echo $responseBlock(clinicalImpressionResumeRawResponse($resource, $raw));
exit;
