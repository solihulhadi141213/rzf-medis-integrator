<?php
/**
 * FormDetailSatuSehat.php
 * Isi modal Detail Medication (SATUSEHAT): resource Medication berdasarkan ID Medication (satuSehatCode) yang tersimpan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = medicationLoadForFragment('Detail Medication');

// ---------- Preview informasi medication lokal (selalu tampil, termasuk saat SATUSEHAT gagal) ----------
medicationRenderSection('Informasi Medication');
medicationRenderRows(medicationGeneralRows($data));
medicationRenderSection('Resource Medication SATUSEHAT');

$satusehatCode = trim((string) ($data['satuSehatCode'] ?? ''));
if ($satusehatCode === '' || !preg_match('/^[A-Za-z0-9\-]{1,100}$/', $satusehatCode)) {
    exit('<div class="alert alert-danger mb-0">This medication does not have a valid Medication ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
try {
    [$httpCode, $resource] = medicationSatusehatRequest('GET', '/fhir-r4/v1/Medication/' . rawurlencode($satusehatCode));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . medicationEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Medication SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode === 404) {
    exit('<div class="alert alert-danger mb-0">Medication ' . medicationEscape($satusehatCode) . ' was not found in SATUSEHAT.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'Medication') {
    exit('<div class="alert alert-danger mb-0">SATUSEHAT returned an invalid response (HTTP ' . (int) $httpCode . ').</div>');
}

// ---------- Ringkas data resource ----------
$text = static fn($value): string => is_scalar($value) ? (string) $value : '';
$coding = static function ($concept) use ($text): string {
    $item = is_array($concept) ? ($concept['coding'][0] ?? null) : null;
    if (!is_array($item)) {
        return '';
    }
    $code = $text($item['code'] ?? '');
    $display = $text($item['display'] ?? '');
    return trim($code . ($display !== '' ? ' - ' . $display : ''));
};
$quantity = static function ($item) use ($text): string {
    if (!is_array($item)) {
        return '';
    }
    return trim($text($item['value'] ?? '') . ' ' . $text($item['code'] ?? ($item['unit'] ?? '')));
};

$identifiers = [];
foreach (($resource['identifier'] ?? []) as $identifier) {
    if (is_array($identifier)) {
        $identifiers[] = $text($identifier['system'] ?? '') . ': ' . $text($identifier['value'] ?? '');
    }
}
$medicationType = '';
foreach (($resource['extension'] ?? []) as $extension) {
    if (is_array($extension) && str_ends_with($text($extension['url'] ?? ''), '/MedicationType')) {
        $medicationType = $coding($extension['valueCodeableConcept'] ?? null);
    }
}
$ingredients = [];
foreach (($resource['ingredient'] ?? []) as $ingredient) {
    if (!is_array($ingredient)) {
        continue;
    }
    $strength = is_array($ingredient['strength'] ?? null) ? $ingredient['strength'] : [];
    $ratio = trim($quantity($strength['numerator'] ?? null) . ' / ' . $quantity($strength['denominator'] ?? null), ' /');
    $ingredients[] = $coding($ingredient['itemCodeableConcept'] ?? null) . ($ratio !== '' ? ' (' . $ratio . ')' : '');
}

$fields = [
    'ID Medication'  => $text($resource['id'] ?? ''),
    'Status'         => $text($resource['status'] ?? ''),
    'Identifier'     => implode("\n", $identifiers),
    'Kode (KFA)'     => $coding($resource['code'] ?? null),
    'Sediaan (Form)' => $coding($resource['form'] ?? null),
    'Tipe Racikan'   => $medicationType,
    'Manufaktur'     => $text($resource['manufacturer']['reference'] ?? ''),
    'Ingredient'     => implode("\n", $ingredients),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
?>
<?php foreach ($fields as $label => $value): ?>
    <div class="row mb-2">
        <div class="col-sm-4 text-muted"><?= medicationEscape($label) ?></div>
        <div class="col-sm-8 text-break"><?= nl2br(medicationEscape($value !== '' ? $value : '-')) ?></div>
    </div>
<?php endforeach; ?>
<?php exit; ?>
