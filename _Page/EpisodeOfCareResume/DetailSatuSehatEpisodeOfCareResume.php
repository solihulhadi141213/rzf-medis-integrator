<?php
/**
 * DetailSatuSehatEpisodeOfCareResume.php
 * Isi modal Detail Episode Of Care (SATUSEHAT): resource EpisodeOfCare berdasarkan ID tersimpan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = eocResumeLoadForFragment('Detail Episode Of Care');

// ---------- Preview data lokal (selalu tampil, termasuk saat SATUSEHAT gagal) ----------
eocResumeRenderSection('Informasi Episode Of Care');
eocResumeRenderRows([
    'ID Episode Of Care' => eocResumeText($data['satuSehatCode']),
    'No.RM'              => eocResumeText($data['noMedicalRecord']),
    'Nama Pasien'        => eocResumeText($data['patientName']),
    'Episode Of Care'    => eocResumeText($data['referenceName']),
    'Periode'            => eocResumeEscape(eocResumePeriodLabel($data['episodeOfCareStart'], $data['episodeOfCareEnd'])),
    'Status'             => eocResumeStatusBadge($data['episodeOfCareStatus']),
]);
eocResumeRenderSection('Resource EpisodeOfCare SATUSEHAT');

$episodeId = trim((string) ($data['satuSehatCode'] ?? ''));
if ($episodeId === '' || !preg_match('/^[A-Za-z0-9\-]{1,255}$/', $episodeId)) {
    exit('<div class="alert alert-danger mb-0">This record does not have a valid Episode Of Care ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
$responseBlock = static function (string $response): string {
    return '<small class="d-block mt-2 fw-semibold">Respons SATUSEHAT:</small>'
        . '<pre class="bg-white border rounded p-2 small mb-0 mt-1 text-dark gc-response-pre">' . eocResumeEscape($response) . '</pre>';
};
try {
    [$httpCode, $resource, $raw] = eocResumeSatusehatRequest(eocResumeSatusehatContext(), 'GET', '/' . rawurlencode($episodeId));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . eocResumeEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[EOC Resume SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'EpisodeOfCare') {
    exit('<div class="alert alert-danger mb-0"><small>' . eocResumeEscape(eocResumeErrorMessage($httpCode, $resource)) . '</small>'
        . $responseBlock(eocResumeRawResponse($resource, $raw)) . '</div>');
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
$period = static function ($item) use ($text): string {
    if (!is_array($item)) {
        return '';
    }
    $start = $text($item['start'] ?? '');
    $end = $text($item['end'] ?? '');
    return $start === '' && $end === '' ? '' : ($start !== '' ? $start : '-') . ' s/d ' . ($end !== '' ? $end : '-');
};
$identifiers = [];
foreach (($resource['identifier'] ?? []) as $identifier) {
    if (is_array($identifier)) {
        $identifiers[] = $text($identifier['system'] ?? '') . ': ' . $text($identifier['value'] ?? '');
    }
}
$history = [];
foreach (($resource['statusHistory'] ?? []) as $entry) {
    if (is_array($entry)) {
        $history[] = $text($entry['status'] ?? '') . ' (' . $period($entry['period'] ?? null) . ')';
    }
}
$types = [];
foreach (($resource['type'] ?? []) as $type) {
    $types[] = $codings($type);
}
$diagnoses = [];
foreach (($resource['diagnosis'] ?? []) as $diagnosis) {
    if (is_array($diagnosis)) {
        $role = $codings($diagnosis['role'] ?? null);
        $diagnoses[] = $reference($diagnosis['condition'] ?? null)
            . ($role !== '' ? ' [' . $role . ']' : '')
            . (isset($diagnosis['rank']) ? ' rank ' . $text($diagnosis['rank']) : '');
    }
}

$fields = [
    'ID Episode Of Care'    => $text($resource['id'] ?? ''),
    'Identifier'            => implode("\n", $identifiers),
    'Status'                => $text($resource['status'] ?? ''),
    'Riwayat Status'        => implode("\n", $history),
    'Tipe'                  => implode("\n", array_filter($types)),
    'Diagnosis'             => implode("\n", array_filter($diagnoses)),
    'Pasien'                => $reference($resource['patient'] ?? null),
    'Organisasi Pengelola'  => $reference($resource['managingOrganization'] ?? null),
    'Periode'               => $period($resource['period'] ?? null),
    'Care Manager'          => $reference($resource['careManager'] ?? null),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
foreach ($fields as $label => $fieldValue) {
    echo '<div class="row mb-2">'
        . '<div class="col-sm-4 text-muted">' . eocResumeEscape($label) . '</div>'
        . '<div class="col-sm-8 text-break">' . nl2br(eocResumeEscape($fieldValue !== '' ? $fieldValue : '-')) . '</div>'
        . '</div>';
}
echo $responseBlock(eocResumeRawResponse($resource, $raw));
exit;
