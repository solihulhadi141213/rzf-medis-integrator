<?php
/**
 * FormIhs.php
 * Menampilkan detail pasien dari resource Patient SATUSEHAT berdasarkan satuSehatCode (IHS).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Search Patient By IHS')) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Access denied.</div>');
}

// ---------- Ambil IHS dari database (bukan dari input klien) ----------
$id = filter_var($_POST['patientId'] ?? '', FILTER_VALIDATE_INT);
try {
    $stmt = $Conn->prepare('SELECT noMedicalRecord, name, satuSehatCode FROM patient WHERE patientId = :id LIMIT 1');
    $stmt->execute([':id' => $id && $id > 0 ? (int)$id : 0]);
    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Patient IHS detail] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger">Unable to load the patient record.</div>');
}
if (!$patient) {
    http_response_code(404);
    exit('<div class="alert alert-danger">Patient was not found.</div>');
}
$ihs = (string)($patient['satuSehatCode'] ?? '');
if ($ihs === '' || !preg_match('/^[A-Za-z0-9\-]{1,50}$/', $ihs)) {
    http_response_code(422);
    exit('<div class="alert alert-danger">This patient does not have a valid IHS ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
try {
    [$httpCode, $resource] = patientSatusehatGet('Patient/' . rawurlencode($ihs));
} catch (UnexpectedValueException $exception) {
    http_response_code(502);
    exit('<div class="alert alert-danger">' . patientEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Patient IHS detail] ' . $exception->getMessage());
    http_response_code(502);
    exit('<div class="alert alert-danger">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode === 404) {
    http_response_code(404);
    exit('<div class="alert alert-danger">Patient IHS ' . patientEscape($ihs) . ' was not found in SATUSEHAT.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || !is_array($resource) || ($resource['resourceType'] ?? '') !== 'Patient') {
    http_response_code(502);
    exit('<div class="alert alert-danger">SATUSEHAT returned an invalid response (HTTP ' . (int)$httpCode . ').</div>');
}

// ---------- Ringkas data resource ----------
$text = static fn($value): string => is_scalar($value) ? (string)$value : '';
$identifiers = [];
foreach (($resource['identifier'] ?? []) as $identifier) {
    if (is_array($identifier)) {
        $system = $text($identifier['system'] ?? '');
        $identifiers[] = basename($system) . ': ' . $text($identifier['value'] ?? '');
    }
}
$addresses = [];
foreach (($resource['address'] ?? []) as $address) {
    if (is_array($address)) {
        $lines = array_map($text, is_array($address['line'] ?? null) ? $address['line'] : []);
        $addresses[] = trim(implode(', ', array_filter(array_merge($lines, [$text($address['city'] ?? ''), $text($address['postalCode'] ?? '')]))));
    }
}
$telecoms = [];
foreach (($resource['telecom'] ?? []) as $telecom) {
    if (is_array($telecom)) {
        $telecoms[] = $text($telecom['system'] ?? '') . ': ' . $text($telecom['value'] ?? '');
    }
}
$fields = [
    'IHS (Patient ID)' => $text($resource['id'] ?? ''),
    'Status Aktif'     => array_key_exists('active', $resource) ? (!empty($resource['active']) ? 'Aktif' : 'Tidak aktif') : '',
    'Nama'             => $text($resource['name'][0]['text'] ?? ''),
    'Gender'           => $text($resource['gender'] ?? ''),
    'Tanggal Lahir'    => $text($resource['birthDate'] ?? ''),
    'Meninggal'        => isset($resource['deceasedBoolean']) ? ($resource['deceasedBoolean'] ? 'Ya' : 'Tidak') : $text($resource['deceasedDateTime'] ?? ''),
    'Kelahiran Ganda'  => isset($resource['multipleBirthInteger']) ? $text($resource['multipleBirthInteger']) : (isset($resource['multipleBirthBoolean']) ? ($resource['multipleBirthBoolean'] ? 'Ya' : 'Tidak') : ''),
    'Identifier'       => implode("\n", $identifiers),
    'Kontak'           => implode("\n", $telecoms),
    'Alamat'           => implode("\n", array_filter($addresses)),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
?>
<div class="small text-muted mb-3">
    Data lokal: <?= patientEscape($patient['noMedicalRecord']) ?> - <?= patientEscape($patient['name']) ?>
</div>
<div class="row g-2">
    <?php foreach ($fields as $label => $value): ?>
        <div class="col-md-6">
            <div class="small text-muted"><?= patientEscape($label) ?></div>
            <div class="text-break"><?= nl2br(patientEscape($value !== '' ? $value : '-')) ?></div>
        </div>
    <?php endforeach; ?>
</div>
