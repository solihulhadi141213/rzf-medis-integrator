<?php
/**
 * FormDetailEncounter.php
 * Isi modal Detail Encounter: resource Encounter dari SATUSEHAT berdasarkan ID Encounter (satuSehatCode) yang tersimpan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Search Encounter By satuSehatCode')) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Access denied.</div>');
}

// ---------- Ambil ID Encounter dari database (bukan dari input klien) ----------
$id = filter_var($_POST['encounterId'] ?? '', FILTER_VALIDATE_INT);
try {
    $stmt = $Conn->prepare('SELECT EncounterCode, satuSehatCode FROM encounter WHERE encounterId = :id LIMIT 1');
    $stmt->execute([':id' => $id && $id > 0 ? (int)$id : 0]);
    $encounter = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Encounter IHS detail] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger">Unable to load the visit record.</div>');
}
if (!$encounter) {
    http_response_code(404);
    exit('<div class="alert alert-danger">Visit was not found.</div>');
}
$encounterIhs = (string)($encounter['satuSehatCode'] ?? '');
if ($encounterIhs === '' || !preg_match('/^[A-Za-z0-9\-]{1,50}$/', $encounterIhs)) {
    http_response_code(422);
    exit('<div class="alert alert-danger">This visit does not have a valid Encounter ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
try {
    [$httpCode, $resource] = patientSatusehatGet('Encounter/' . rawurlencode($encounterIhs));
} catch (UnexpectedValueException $exception) {
    http_response_code(502);
    exit('<div class="alert alert-danger">' . patientEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Encounter IHS detail] ' . $exception->getMessage());
    http_response_code(502);
    exit('<div class="alert alert-danger">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode === 404) {
    http_response_code(404);
    exit('<div class="alert alert-danger">Encounter ' . patientEscape($encounterIhs) . ' was not found in SATUSEHAT.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || !is_array($resource) || ($resource['resourceType'] ?? '') !== 'Encounter') {
    http_response_code(502);
    exit('<div class="alert alert-danger">SATUSEHAT returned an invalid response (HTTP ' . (int)$httpCode . ').</div>');
}

// ---------- Ringkas data resource ----------
$text = static fn($value): string => is_scalar($value) ? (string)$value : '';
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
    return $start . ($end !== '' ? ' s.d. ' . $end : '');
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
        $type = $text($participant['type'][0]['coding'][0]['code'] ?? '');
        $participants[] = ($type !== '' ? $type . ': ' : '') . $reference($participant['individual'] ?? null);
    }
}
$locations = [];
foreach (($resource['location'] ?? []) as $location) {
    if (is_array($location)) {
        $locations[] = $reference($location['location'] ?? null);
    }
}
$histories = [];
foreach (($resource['statusHistory'] ?? []) as $history) {
    if (is_array($history)) {
        $histories[] = $text($history['status'] ?? '') . ' - ' . $period($history['period'] ?? null);
    }
}
$class = is_array($resource['class'] ?? null) ? $resource['class'] : [];

$fields = [
    'ID Encounter'       => $text($resource['id'] ?? ''),
    'Status'             => $text($resource['status'] ?? ''),
    'Kelas (Class)'      => trim($text($class['code'] ?? '') . ' ' . ($text($class['display'] ?? '') !== '' ? '(' . $text($class['display']) . ')' : '')),
    'Prioritas'          => $text($resource['priority']['coding'][0]['code'] ?? ''),
    'Pasien (Subject)'   => $reference($resource['subject'] ?? null),
    'Periode'            => $period($resource['period'] ?? null),
    'Identifier'         => implode("\n", $identifiers),
    'Participant'        => implode("\n", array_filter($participants)),
    'Lokasi'             => implode("\n", array_filter($locations)),
    'Riwayat Status'     => implode("\n", $histories),
    'Service Provider'   => $reference($resource['serviceProvider'] ?? null),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
?>
<div class="small text-muted mb-3">
    Data lokal: No.Kunjungan <?= patientEscape($encounter['EncounterCode']) ?>
</div>
<?php foreach ($fields as $label => $value): ?>
    <div class="row mb-2">
        <div class="col-sm-4 text-muted"><?= patientEscape($label) ?></div>
        <div class="col-sm-8 text-break"><?= nl2br(patientEscape($value !== '' ? $value : '-')) ?></div>
    </div>
<?php endforeach; ?>
