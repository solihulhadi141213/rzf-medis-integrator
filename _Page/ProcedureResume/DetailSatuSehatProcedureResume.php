<?php
/**
 * DetailSatuSehatProcedureResume.php
 * Isi modal Detail Procedure (SATUSEHAT): resource Procedure berdasarkan ID Procedure tersimpan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = procedureResumeLoadForFragment('Detail Procedure');

// ---------- Preview data lokal (selalu tampil, termasuk saat SATUSEHAT gagal) ----------
procedureResumeRenderSection('Informasi Tindakan');
procedureResumeRenderRows([
    'ID Procedure' => procedureResumeText($data['satusehatCode']),
    'No.RM'        => procedureResumeText($data['noMedicalRecord']),
    'Nama Pasien'  => procedureResumeText($data['patientName']),
    'Tindakan'     => procedureResumeText($data['procedureName']),
    'ICD-9 CM'     => procedureResumeCodeText($data['icd9Code'], $data['icd9Description']),
    'Status'       => procedureResumeStatusBadge($data),
]);
procedureResumeRenderSection('Resource Procedure SATUSEHAT');

$procedureCode = trim((string) ($data['satusehatCode'] ?? ''));
if ($procedureCode === '' || !preg_match('/^[A-Za-z0-9\-]{1,50}$/', $procedureCode)) {
    exit('<div class="alert alert-danger mb-0">This procedure does not have a valid Procedure ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
$responseBlock = static function (string $response): string {
    return '<small class="d-block mt-2 fw-semibold">Respons SATUSEHAT:</small>'
        . '<pre class="bg-white border rounded p-2 small mb-0 mt-1 text-dark gc-response-pre">' . procedureResumeEscape($response) . '</pre>';
};
try {
    [$httpCode, $resource, $raw] = procedureResumeSatusehatRequest(procedureResumeSatusehatContext(), 'GET', '/' . rawurlencode($procedureCode));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . procedureResumeEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Procedure Resume SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'Procedure') {
    exit('<div class="alert alert-danger mb-0"><small>' . procedureResumeEscape(procedureResumeErrorMessage($httpCode, $resource)) . '</small>'
        . $responseBlock(procedureResumeRawResponse($resource, $raw)) . '</div>');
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
$performerList = [];
foreach (($resource['performer'] ?? []) as $performer) {
    if (is_array($performer)) {
        $performerList[] = $reference($performer['actor'] ?? null);
    }
}
$reasons = [];
foreach (($resource['reasonCode'] ?? []) as $reason) {
    $reasons[] = $coding($reason);
}
$bodySites = [];
foreach (($resource['bodySite'] ?? []) as $bodySite) {
    $bodySites[] = $coding($bodySite);
}

$fields = [
    'ID Procedure'   => $text($resource['id'] ?? ''),
    'Identifier'     => implode("\n", $identifiers),
    'Status'         => $text($resource['status'] ?? ''),
    'Kategori'       => $coding($resource['category'] ?? null),
    'Kode Tindakan'  => $coding($resource['code'] ?? null),
    'Pasien'         => $reference($resource['subject'] ?? null),
    'Encounter'      => $reference($resource['encounter'] ?? null),
    'Mulai'          => $text($resource['performedPeriod']['start'] ?? ''),
    'Selesai'        => $text($resource['performedPeriod']['end'] ?? ''),
    'Performer'      => implode("\n", array_filter($performerList)),
    'Alasan'         => implode("\n", array_filter($reasons)),
    'Lokasi Tubuh'   => implode("\n", array_filter($bodySites)),
    'Catatan'        => $text($resource['note'][0]['text'] ?? ''),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
foreach ($fields as $label => $fieldValue) {
    echo '<div class="row mb-2">'
        . '<div class="col-sm-4 text-muted">' . procedureResumeEscape($label) . '</div>'
        . '<div class="col-sm-8 text-break">' . nl2br(procedureResumeEscape($fieldValue !== '' ? $fieldValue : '-')) . '</div>'
        . '</div>';
}
echo $responseBlock(procedureResumeRawResponse($resource, $raw));
exit;
