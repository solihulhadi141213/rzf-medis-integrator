<?php
/**
 * DetailSatuSehatImunisasi.php
 * Isi modal Detail Immunization (SATUSEHAT): resource Immunization berdasarkan ID Immunization tersimpan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = imunisasiLoadForFragment('Detail Imunisasi');

// ---------- Preview data lokal (selalu tampil, termasuk saat SATUSEHAT gagal) ----------
imunisasiRenderSection('Informasi Imunisasi');
imunisasiRenderRows([
    'ID Immunization' => imunisasiText($data['id_immunization']),
    'No.RM'           => imunisasiText($data['noMedicalRecord']),
    'Nama Pasien'     => imunisasiText($data['patientName']),
    'Nama Vaksin'     => imunisasiText($data['vaccineName']),
    'Waktu Pemberian' => imunisasiEscape(imunisasiFormatDate($data['tanggal_pemberian'])),
    'Status'          => imunisasiStatusBadge($data['status_imunisasi']),
]);
imunisasiRenderSection('Resource Immunization SATUSEHAT');

$immunizationId = trim((string) ($data['id_immunization'] ?? ''));
if ($immunizationId === '' || !preg_match('/^[A-Za-z0-9\-]{1,255}$/', $immunizationId)) {
    exit('<div class="alert alert-danger mb-0">This record does not have a valid Immunization ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
$responseBlock = static function (string $response): string {
    return '<small class="d-block mt-2 fw-semibold">Respons SATUSEHAT:</small>'
        . '<pre class="bg-white border rounded p-2 small mb-0 mt-1 text-dark gc-response-pre">' . imunisasiEscape($response) . '</pre>';
};
try {
    [$httpCode, $resource, $raw] = imunisasiSatusehatRequest(imunisasiSatusehatContext(), 'GET', '/' . rawurlencode($immunizationId));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . imunisasiEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Imunisasi SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'Immunization') {
    exit('<div class="alert alert-danger mb-0"><small>' . imunisasiEscape(imunisasiErrorMessage($httpCode, $resource)) . '</small>'
        . $responseBlock(imunisasiRawResponse($resource, $raw)) . '</div>');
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
$performers = [];
foreach (($resource['performer'] ?? []) as $performer) {
    if (is_array($performer)) {
        $performers[] = $reference($performer['actor'] ?? null);
    }
}
$doses = [];
foreach (($resource['protocolApplied'] ?? []) as $protocol) {
    if (is_array($protocol)) {
        $doses[] = $text($protocol['doseNumberPositiveInt'] ?? $protocol['doseNumberString'] ?? '');
    }
}

$fields = [
    'ID Immunization'  => $text($resource['id'] ?? ''),
    'Identifier'       => implode("\n", $identifiers),
    'Status'           => $text($resource['status'] ?? ''),
    'Kode Vaksin'      => $codings($resource['vaccineCode'] ?? null),
    'Pasien'           => $reference($resource['patient'] ?? null),
    'Encounter'        => $reference($resource['encounter'] ?? null),
    'Waktu Pemberian'  => $text($resource['occurrenceDateTime'] ?? ''),
    'Dicatat'          => $text($resource['recorded'] ?? ''),
    'Primary Source'   => $text($resource['primarySource'] ?? ''),
    'Nomor Batch'      => $text($resource['lotNumber'] ?? ''),
    'Kedaluwarsa'      => $text($resource['expirationDate'] ?? ''),
    'Lokasi Tubuh'     => $codings($resource['site'] ?? null),
    'Performer'        => implode("\n", array_filter($performers)),
    'Dosis Ke'         => implode("\n", array_filter($doses)),
    'Catatan'          => $text($resource['note'][0]['text'] ?? ''),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
foreach ($fields as $label => $fieldValue) {
    echo '<div class="row mb-2">'
        . '<div class="col-sm-4 text-muted">' . imunisasiEscape($label) . '</div>'
        . '<div class="col-sm-8 text-break">' . nl2br(imunisasiEscape($fieldValue !== '' ? $fieldValue : '-')) . '</div>'
        . '</div>';
}
echo $responseBlock(imunisasiRawResponse($resource, $raw));
exit;
