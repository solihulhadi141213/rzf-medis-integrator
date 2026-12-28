<?php
/**
 * ProsesReferensiUsia.php
 * Memproses tambah, edit, dan hapus kelompok usia (tabel observation_reference_age).
 * Rentang usia dibandingkan dalam satuan hari (Tahun = 365, Bulan = 30) dan tidak boleh tumpang tindih.
 */

require_once __DIR__ . '/Common.php';

// ---------- Ambil Input dan Akses Sesuai Aksi ----------
$action = observationInput('action');
$permissions = [
    'create' => 'Create Age Group Reference',
    'update' => 'Update Age Group Reference',
    'delete' => 'Delete Age Group Reference',
];
if (!isset($permissions[$action])) {
    observationJson(['status' => 'error', 'message' => 'The age group request is invalid.'], 422);
}
if (!observationHasAccess($permissions[$action])) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
observationRequireCsrf();

$observationId = observationPostId('observationReferenceId');
$ageId = observationPostId('observationReferenceAgeId');
if ($observationId < 1 || ($action !== 'create' && $ageId < 1)) {
    observationJson(['status' => 'error', 'message' => 'The age group request is invalid.'], 422);
}

// ---------- Konversi usia ke hari ----------
function observationAgeToDays(?int $value, string $unit, bool $isMax): float
{
    if ($value === null) {
        return $isMax ? INF : 0;
    }
    $multiplier = ['Year' => 365, 'Month' => 30, 'Day' => 1][$unit] ?? 1;
    return (float) ($value * $multiplier);
}

try {
    // ---------- Pastikan data induk dan kelompok usia ada ----------
    $parent = $Conn->prepare('SELECT allowAge FROM observation_reference WHERE observationReferenceId = :id LIMIT 1');
    $parent->execute([':id' => $observationId]);
    $allowAge = $parent->fetchColumn();
    if ($allowAge === false) {
        observationJson(['status' => 'error', 'message' => 'The observation reference was not found.'], 404);
    }
    if ($action !== 'create') {
        $owned = $Conn->prepare('SELECT 1 FROM observation_reference_age WHERE observationReferenceAgeId = :id AND observationReferenceId = :observationId LIMIT 1');
        $owned->execute([':id' => $ageId, ':observationId' => $observationId]);
        if (!$owned->fetchColumn()) {
            observationJson(['status' => 'error', 'message' => 'The age group was not found.'], 404);
        }
    }

    // ---------- Hapus (coded/range yang terikat ikut terhapus melalui FK cascade) ----------
    if ($action === 'delete') {
        $Conn->prepare('DELETE FROM observation_reference_age WHERE observationReferenceAgeId = :id AND observationReferenceId = :observationId')
            ->execute([':id' => $ageId, ':observationId' => $observationId]);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, $permissions[$action]);
        observationJson(['status' => 'success', 'message' => 'Age group deleted successfully.']);
    }
    if ((int) $allowAge !== 1) {
        observationJson(['status' => 'error', 'message' => 'Age grouping is turned off for this observation. Turn it on in the edit form first.'], 422);
    }

    // ---------- Validasi Input Tambah/Edit ----------
    $category = observationInput('ageCategory');
    $unit     = observationInput('ageUnit');
    if ($category === '' || mb_strlen($category, 'UTF-8') > 255) {
        observationJson(['status' => 'error', 'message' => 'Age category is required and must not exceed 255 characters.'], 422);
    }
    if (!isset(observationAgeUnits()[$unit])) {
        observationJson(['status' => 'error', 'message' => 'Age unit must be Year, Month, or Day.'], 422);
    }
    $bounds = [];
    foreach (['ageMin' => 'Minimum age', 'ageMax' => 'Maximum age'] as $field => $label) {
        $raw = observationInput($field);
        if ($raw === '') {
            $bounds[$field] = null;
            continue;
        }
        if (!preg_match('/^\d{1,6}$/', $raw)) {
            observationJson(['status' => 'error', 'message' => $label . ' must be a whole number of 0 or more.'], 422);
        }
        $bounds[$field] = (int) $raw;
    }
    if ($bounds['ageMin'] === null && $bounds['ageMax'] === null) {
        observationJson(['status' => 'error', 'message' => 'Fill in at least the minimum or the maximum age.'], 422);
    }
    if ($bounds['ageMin'] !== null && $bounds['ageMax'] !== null && $bounds['ageMin'] > $bounds['ageMax']) {
        observationJson(['status' => 'error', 'message' => 'Minimum age must not be greater than maximum age.'], 422);
    }

    // ---------- Nama kelompok unik dan rentang tidak tumpang tindih ----------
    $newLow  = observationAgeToDays($bounds['ageMin'], $unit, false);
    $newHigh = observationAgeToDays($bounds['ageMax'], $unit, true);
    $others = $Conn->prepare(
        'SELECT ageCategory, ageMin, ageMax, ageUnit FROM observation_reference_age
         WHERE observationReferenceId = :observationId AND observationReferenceAgeId <> :id'
    );
    $others->execute([':observationId' => $observationId, ':id' => $ageId]);
    foreach ($others->fetchAll(PDO::FETCH_ASSOC) as $other) {
        if (mb_strtolower($other['ageCategory'], 'UTF-8') === mb_strtolower($category, 'UTF-8')) {
            observationJson(['status' => 'error', 'message' => 'Age category "' . $category . '" is already registered for this observation.'], 422);
        }
        $low  = observationAgeToDays($other['ageMin'] === null ? null : (int) $other['ageMin'], $other['ageUnit'], false);
        $high = observationAgeToDays($other['ageMax'] === null ? null : (int) $other['ageMax'], $other['ageUnit'], true);
        if ($newLow < $high && $low < $newHigh) {
            observationJson(['status' => 'error', 'message' => 'The age range overlaps with age group "' . $other['ageCategory'] . '".'], 422);
        }
    }

    // ---------- Simpan ----------
    $parameters = [
        ':observationId' => $observationId,
        ':category'      => $category,
        ':ageMin'        => $bounds['ageMin'],
        ':ageMax'        => $bounds['ageMax'],
        ':ageUnit'       => $unit,
    ];
    if ($action === 'create') {
        $Conn->prepare(
            'INSERT INTO observation_reference_age (observationReferenceId, ageCategory, ageMin, ageMax, ageUnit)
             VALUES (:observationId, :category, :ageMin, :ageMax, :ageUnit)'
        )->execute($parameters);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, $permissions[$action]);
        observationJson(['status' => 'success', 'message' => 'Age group added successfully.']);
    }
    $Conn->prepare(
        'UPDATE observation_reference_age SET ageCategory = :category, ageMin = :ageMin, ageMax = :ageMax, ageUnit = :ageUnit
         WHERE observationReferenceAgeId = :id AND observationReferenceId = :observationId'
    )->execute($parameters + [':id' => $ageId]);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, $permissions[$action]);
    observationJson(['status' => 'success', 'message' => 'Age group updated successfully.']);
} catch (Throwable $exception) {
    error_log('[Observation age group] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The age group could not be saved.'], 500);
}
