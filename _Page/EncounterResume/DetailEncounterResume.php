<?php
/**
 * DetailEncounterResume.php
 * Isi modal detail Encounter SATUSEHAT: resource Encounter berdasarkan ID Encounter (satuSehatCode) yang tersimpan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Detail Encounter Resume')) {
    echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

// ---------- Data lokal (ID diambil dari database, bukan dari input klien) ----------
$encounterId = encounterResumePostId('encounterId');
try {
    $record = $encounterId > 0 ? encounterGetRecord($encounterId) : null;
} catch (Throwable $exception) {
    error_log('[Encounter Resume detail] ' . $exception->getMessage());
    $record = null;
}
if (!$record) {
    echo '<div class="alert alert-danger mb-0">Data kunjungan tidak ditemukan.</div>';
    exit;
}
$canUpdate = encounterHasAccess('Update Encounter Resume');
$satusehatCode = trim((string) ($record['satuSehatCode'] ?? ''));

encounterResumeRenderSection('Informasi Kunjungan');
encounterResumeRenderRows([
    'No.RM'          => patientEscape($record['noMedicalRecord']),
    'Nama Pasien'    => patientEscape($record['patientName']),
    'Kode Kunjungan' => patientEscape($record['EncounterCode']),
    'Tanggal'        => patientEscape(patientFormatDateTime($record['registrationDatetime'], 'd/m/Y H:i T')),
    'ID Encounter'   => patientEscape($satusehatCode !== '' ? $satusehatCode : '-'),
]);
encounterResumeRenderSection('Resource Encounter SATUSEHAT');

// Tombol perbarui tetap tersedia walaupun SATUSEHAT gagal dibaca
$updateButton = ($canUpdate && $satusehatCode !== '')
    ? '<div class="mt-3"><button type="button" class="btn btn-md btn-primary w-100 er-send" data-id="' . (int) $record['encounterId'] . '" data-mode="update" data-from-detail="1">'
        . '<i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Perbarui di SATUSEHAT</button></div>'
    : '';

if ($satusehatCode === '' || !preg_match('/^[A-Za-z0-9\-]{1,50}$/', $satusehatCode)) {
    exit('<div class="alert alert-danger mb-0">This visit does not have a valid Encounter ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
try {
    [$httpCode, $resource] = patientSatusehatGet('Encounter/' . rawurlencode($satusehatCode));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . patientEscape($exception->getMessage()) . '</div>' . $updateButton);
} catch (Throwable $exception) {
    error_log('[Encounter Resume SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>' . $updateButton);
}
if ($httpCode === 404) {
    exit('<div class="alert alert-danger mb-0">Encounter ' . patientEscape($satusehatCode) . ' was not found in SATUSEHAT.</div>' . $updateButton);
}
if ($httpCode < 200 || $httpCode >= 300 || !is_array($resource) || ($resource['resourceType'] ?? '') !== 'Encounter') {
    exit('<div class="alert alert-danger mb-0">SATUSEHAT returned an invalid response (HTTP ' . (int) $httpCode . ').</div>' . $updateButton);
}

// ---------- Ringkas data resource ----------
$text = static fn($value): string => is_scalar($value) ? (string) $value : '';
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
$participants = [];
foreach (($resource['participant'] ?? []) as $participant) {
    if (is_array($participant)) {
        $participants[] = $reference($participant['individual'] ?? null);
    }
}
$locations = [];
foreach (($resource['location'] ?? []) as $location) {
    if (is_array($location)) {
        $locations[] = $reference($location['location'] ?? null);
    }
}
$history = [];
foreach (($resource['statusHistory'] ?? []) as $item) {
    if (is_array($item)) {
        $history[] = $text($item['status'] ?? '') . ' (' . $text($item['period']['start'] ?? '') . ($text($item['period']['end'] ?? '') !== '' ? ' - ' . $text($item['period']['end'] ?? '') : '') . ')';
    }
}
$class = is_array($resource['class'] ?? null) ? $resource['class'] : [];
$period = is_array($resource['period'] ?? null) ? $resource['period'] : [];

$fields = [
    'ID Encounter'     => $text($resource['id'] ?? ''),
    'Identifier'       => implode("\n", $identifiers),
    'Status'           => $text($resource['status'] ?? ''),
    'Riwayat Status'   => implode("\n", $history),
    'Kelas (Class)'    => trim($text($class['code'] ?? '') . ($text($class['display'] ?? '') !== '' ? ' - ' . $text($class['display'] ?? '') : '')),
    'Pasien (Subject)' => $reference($resource['subject'] ?? null),
    'Participant'      => implode("\n", array_filter($participants)),
    'Periode'          => trim($text($period['start'] ?? '') . ($text($period['end'] ?? '') !== '' ? ' s/d ' . $text($period['end'] ?? '') : '')),
    'Lokasi'           => implode("\n", array_filter($locations)),
    'Service Provider' => $reference($resource['serviceProvider'] ?? null),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
foreach ($fields as $label => $value) {
    echo '<div class="row mb-2">'
        . '<div class="col-sm-4 text-muted">' . patientEscape($label) . '</div>'
        . '<div class="col-sm-8 text-break">' . nl2br(patientEscape($value !== '' ? $value : '-')) . '</div>'
        . '</div>';
}
echo $updateButton;
exit;
