<?php
/**
 * ProsesReferensiRange.php
 * Memproses tambah, edit, dan hapus nilai rujukan (tabel observation_reference_range).
 * Less hanya memakai nilai maksimum, More hanya nilai minimum, Between memakai keduanya (min < maks).
 * Rentang pada kelompok usia + gender yang sama tidak boleh tumpang tindih.
 */

require_once __DIR__ . '/Common.php';

// ---------- Ambil Input dan Akses Sesuai Aksi ----------
$action = observationInput('action');
$permissions = [
    'create' => 'Create Range Reference',
    'update' => 'Update Range Reference',
    'delete' => 'Delete Range Reference',
];
if (!isset($permissions[$action])) {
    observationJson(['status' => 'error', 'message' => 'The range request is invalid.'], 422);
}
if (!observationHasAccess($permissions[$action])) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
observationRequireCsrf();

$observationId = observationPostId('observationReferenceId');
$rangeId = observationPostId('observationResultRangeId');
if ($observationId < 1 || ($action !== 'create' && $rangeId < 1)) {
    observationJson(['status' => 'error', 'message' => 'The range request is invalid.'], 422);
}

// ---------- Batas bawah/atas rentang untuk cek tumpang tindih ----------
function observationRangeBounds(string $operator, $min, $max): array
{
    if ($operator === 'Less') {
        return [-INF, (float) $max];
    }
    if ($operator === 'More') {
        return [(float) $min, INF];
    }
    return [(float) $min, (float) $max];
}

try {
    // ---------- Pastikan data induk dan nilai rujukan ada ----------
    $parent = observationLoadParentForReference($observationId);
    if ($action !== 'create') {
        $owned = $Conn->prepare('SELECT 1 FROM observation_reference_range WHERE observationResultRangeId = :id AND observationReferenceId = :observationId LIMIT 1');
        $owned->execute([':id' => $rangeId, ':observationId' => $observationId]);
        if (!$owned->fetchColumn()) {
            observationJson(['status' => 'error', 'message' => 'The range value was not found.'], 404);
        }
    }

    // ---------- Hapus ----------
    if ($action === 'delete') {
        $Conn->prepare('DELETE FROM observation_reference_range WHERE observationResultRangeId = :id AND observationReferenceId = :observationId')
            ->execute([':id' => $rangeId, ':observationId' => $observationId]);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, $permissions[$action]);
        observationJson(['status' => 'success', 'message' => 'Range value deleted successfully.']);
    }
    if ($parent['InterpretationType'] !== 'Range') {
        observationJson(['status' => 'error', 'message' => 'Range values can only be added when the interpretation is Range.'], 422);
    }

    // ---------- Validasi Input Tambah/Edit ----------
    try {
        [$ageId, $gender] = observationValidateGroupTarget($parent, observationInput('observationReferenceAgeId'), observationInput('groupGender'));
        $operator = observationInput('rangeOperator');
        if (!isset(observationRangeOperators()[$operator])) {
            throw new InvalidArgumentException('Range operator must be Less, Between, or More.');
        }
        $integerOnly = $parent['resultType'] === 'Numeric';
        $min = $operator === 'Less' ? null : observationParseDecimal(observationInput('minValue'), 'Minimum value', $integerOnly);
        $max = $operator === 'More' ? null : observationParseDecimal(observationInput('maxValue'), 'Maximum value', $integerOnly);
        if ($operator !== 'Less' && $min === null) {
            throw new InvalidArgumentException('Minimum value is required for the ' . $operator . ' operator.');
        }
        if ($operator !== 'More' && $max === null) {
            throw new InvalidArgumentException('Maximum value is required for the ' . $operator . ' operator.');
        }
        if ($operator === 'Between' && (float) $min >= (float) $max) {
            throw new InvalidArgumentException('Minimum value must be less than maximum value.');
        }
        $label      = observationReadText('InterpertationLabel', 'Interpretation label', 255, true);
        $display    = observationReadText('InterpertationDisplay', 'Interpretation display', 255);
        $code       = observationReadText('InterpertationCode', 'Interpretation code', 50);
        $system     = observationReadText('InterpertationSystem', 'Interpretation system', 1000);
        $conclusion = observationReadText('InterpertationConclusion', 'Conclusion', 255);
        if ($system !== null && !observationIsUrl($system)) {
            throw new InvalidArgumentException('Interpretation system must be a valid URL.');
        }
    } catch (InvalidArgumentException $exception) {
        observationJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }
    $normal = observationInput('normalResult') === '1' ? 1 : 0;

    // ---------- Rentang tidak boleh tumpang tindih pada kelompok yang sama ----------
    [$newLow, $newHigh] = observationRangeBounds($operator, $min, $max);
    $others = $Conn->prepare(
        'SELECT observationReferenceAgeId, groupGender, rangeOperator, `minValue`, `maxValue`, InterpertationLabel
         FROM observation_reference_range
         WHERE observationReferenceId = :observationId AND observationResultRangeId <> :id'
    );
    $others->execute([':observationId' => $observationId, ':id' => $rangeId]);
    foreach ($others->fetchAll(PDO::FETCH_ASSOC) as $other) {
        if (!observationSameGroup($ageId, $gender, $other['observationReferenceAgeId'], $other['groupGender'])) {
            continue;
        }
        [$low, $high] = observationRangeBounds($other['rangeOperator'], $other['minValue'], $other['maxValue']);
        // Between bersifat inklusif (min <= x <= maks), sehingga dua Between tidak boleh berbagi batas
        $sharesBoundary = $operator === 'Between' && $other['rangeOperator'] === 'Between'
            && ($newLow == $high || $low == $newHigh);
        if (($newLow < $high && $low < $newHigh) || $sharesBoundary) {
            observationJson([
                'status'  => 'error',
                'message' => 'The range overlaps with "' . ($other['InterpertationLabel'] ?: $other['rangeOperator']) . '" ('
                    . observationRangeText($other) . ') in the same age and gender group.'
                    . ($sharesBoundary ? ' Two Between ranges cannot share the same boundary value.' : ''),
            ], 422);
        }
    }

    // ---------- Simpan ----------
    $parameters = [
        ':observationId' => $observationId,
        ':ageId'         => $ageId,
        ':gender'        => $gender,
        ':min'           => $min,
        ':max'           => $max,
        ':operator'      => $operator,
        ':label'         => $label,
        ':display'       => $display,
        ':code'          => $code,
        ':system'        => $system,
        ':conclusion'    => $conclusion,
        ':normal'        => $normal,
    ];
    if ($action === 'create') {
        $Conn->prepare(
            'INSERT INTO observation_reference_range
                (observationReferenceId, observationReferenceAgeId, groupGender, `minValue`, `maxValue`, rangeOperator,
                 InterpertationLabel, InterpertationDisplay, InterpertationCode, InterpertationSystem, InterpertationConclusion, normalResult)
             VALUES (:observationId, :ageId, :gender, :min, :max, :operator, :label, :display, :code, :system, :conclusion, :normal)'
        )->execute($parameters);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, $permissions[$action]);
        observationJson(['status' => 'success', 'message' => 'Range value added successfully.']);
    }
    $Conn->prepare(
        'UPDATE observation_reference_range
         SET observationReferenceAgeId = :ageId, groupGender = :gender, `minValue` = :min, `maxValue` = :max, rangeOperator = :operator,
             InterpertationLabel = :label, InterpertationDisplay = :display, InterpertationCode = :code,
             InterpertationSystem = :system, InterpertationConclusion = :conclusion, normalResult = :normal
         WHERE observationResultRangeId = :id AND observationReferenceId = :observationId'
    )->execute($parameters + [':id' => $rangeId]);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, $permissions[$action]);
    observationJson(['status' => 'success', 'message' => 'Range value updated successfully.']);
} catch (Throwable $exception) {
    error_log('[Observation range] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The range value could not be saved.'], 500);
}
