<?php
/**
 * RiwayatEpisodeOfCare.php
 * Riwayat EpisodeOfCare pasien dari SATUSEHAT (GET /EpisodeOfCare?patient={ID IHS pasien}; dokumentasi menyebut `subject`, tetapi server meminta `patient`) untuk form tambah dan edit.
 * Mengembalikan fragmen HTML list group: tanggal mulai, ID EOC SATUSEHAT, dan status (badge).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses (form tambah atau form edit) ----------
if (!eocResumeHasAccess('Create Episode Of Care') && !eocResumeHasAccess('Update Episode Of Care')) {
    http_response_code(403);
    exit('<div class="alert alert-danger small mb-0">Access denied.</div>');
}

// ---------- Ambil Input ----------
$patientId = eocResumePostId('patientId');
if ($patientId < 1) {
    http_response_code(422);
    exit('<div class="alert alert-danger small mb-0">The patient ID is invalid.</div>');
}

// ---------- ID IHS pasien diambil dari database ----------
try {
    $patientStmt = $Conn->prepare('SELECT satuSehatCode FROM patient WHERE patientId = :id LIMIT 1');
    $patientStmt->execute([':id' => $patientId]);
    $patientIhs = $patientStmt->fetchColumn();
} catch (Throwable $exception) {
    error_log('[EOC Resume history] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger small mb-0">The patient could not be loaded.</div>');
}
if ($patientIhs === false) {
    http_response_code(404);
    exit('<div class="alert alert-danger small mb-0">Patient not found.</div>');
}
$patientIhs = trim((string) $patientIhs);
if ($patientIhs === '' || !preg_match('/^[A-Za-z0-9\-]{1,64}$/', $patientIhs)) {
    exit('<div class="alert alert-warning small mb-0">The patient has no IHS ID yet, so the SATUSEHAT episode of care history cannot be searched.</div>');
}

// ---------- Pencarian ke SATUSEHAT: 10 riwayat dengan tanggal mulai terbaru (_sort=-date) ----------
$historyLimit = 10;
try {
    [$httpCode, $bundle] = eocResumeSatusehatRequest(eocResumeSatusehatContext(), 'GET', '?patient=' . rawurlencode($patientIhs) . '&_sort=-date&_count=' . $historyLimit);
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-warning small mb-0">' . eocResumeEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[EOC Resume history] ' . $exception->getMessage());
    exit('<div class="alert alert-warning small mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($bundle['resourceType'] ?? '') !== 'Bundle') {
    exit('<div class="alert alert-warning small mb-0">' . eocResumeEscape(eocResumeErrorMessage($httpCode, $bundle)) . '</div>');
}

// ---------- Ringkas entri Bundle ----------
$episodes = [];
foreach (($bundle['entry'] ?? []) as $entry) {
    $resource = is_array($entry) ? ($entry['resource'] ?? null) : null;
    if (!is_array($resource) || ($resource['resourceType'] ?? '') !== 'EpisodeOfCare') {
        continue;
    }
    $start = is_scalar($resource['period']['start'] ?? null) ? (string) $resource['period']['start'] : '';
    $episodes[] = [
        'id'     => is_scalar($resource['id'] ?? null) ? (string) $resource['id'] : '',
        'status' => is_scalar($resource['status'] ?? null) ? (string) $resource['status'] : '',
        'start'  => $start,
    ];
}
// Urutan mengikuti SATUSEHAT (sudah terbaru di atas)

// Tanggal mulai: dateTime dikonversi ke zona waktu pengguna, tanggal saja ditampilkan apa adanya
$startLabel = static function (string $start): string {
    if ($start === '') {
        return '-';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
        return eocResumeFormatDay($start);
    }
    try {
        return (new DateTimeImmutable($start))->setTimezone(eocResumeUserTimezone())->format('d/m/Y');
    } catch (Throwable $exception) {
        return $start;
    }
};

// ---------- Tampilan ----------
// Tautan "next" menandakan masih ada riwayat yang lebih lama
$hasMore = false;
foreach (($bundle['link'] ?? []) as $link) {
    if (is_array($link) && ($link['relation'] ?? '') === 'next') {
        $hasMore = true;
    }
}
?>
<div class="small fw-semibold mb-1">Riwayat Episode Of Care (SATUSEHAT)</div>
<?php if (!$episodes): ?>
    <div class="alert alert-light border small mb-0">Pasien belum memiliki riwayat episode of care di SATUSEHAT.</div>
<?php else: ?>
    <div class="list-group">
        <?php foreach ($episodes as $episode): ?>
            <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div class="small">
                    <div class="fw-semibold"><i class="bi bi-calendar-event"></i> <?= eocResumeEscape($startLabel($episode['start'])) ?></div>
                    <div class="text-muted text-break"><?= eocResumeEscape($episode['id'] !== '' ? $episode['id'] : '-') ?></div>
                </div>
                <?= eocResumeStatusBadge($episode['status']) ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($hasMore): ?>
        <small class="form-text text-muted">Menampilkan <?= count($episodes) ?> riwayat dengan tanggal mulai terbaru. Masih ada riwayat lain di SATUSEHAT.</small>
    <?php endif; ?>
<?php endif; ?>
