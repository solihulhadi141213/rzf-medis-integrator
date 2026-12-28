<?php
/**
 * Common.php
 * Helper fitur Encounter Resume: memantau dan mengirim kunjungan (tabel `encounter`) ke resource Encounter SATUSEHAT.
 * Helper kunjungan, pasien, dan fungsi kirim Encounter dipakai ulang dari fitur Kunjungan (yang memuat fitur Pasien).
 */

require_once __DIR__ . '/../Kunjungan/Common.php';

// ====================================================================
// HELPER UMUM (CSRF, INPUT, TAMPILAN)
// ====================================================================

function encounterResumeCsrfToken(): string
{
    if (empty($_SESSION['csrf_encounter_resume'])) {
        $_SESSION['csrf_encounter_resume'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_encounter_resume'];
}

function encounterResumeRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_encounter_resume'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        patientJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ---------- ID positif dari POST (0 bila tidak valid) ----------
function encounterResumePostId(string $key): int
{
    $id = filter_var($_POST[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function encounterResumeTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $shown = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . patientEscape($text) . '">' . patientEscape($shown) . '</span>';
}

// ---------- Sensor 3 digit terakhir NIK dengan bintang ----------
function encounterResumeMaskNik($nik): string
{
    $nik = (string) ($nik ?? '');
    if ($nik === '') {
        return '-';
    }
    $visible = max(0, strlen($nik) - 3);
    return substr($nik, 0, $visible) . str_repeat('*', strlen($nik) - $visible);
}

// ---------- Badge "No ID" (dapat diklik bila $class diisi) ----------
function encounterResumeNoIdBadge(string $class = '', string $attributes = '', string $title = ''): string
{
    $content = 'No ID <i class="bi bi-arrow-up-right" aria-hidden="true"></i>';
    if ($class === '') {
        return '<span class="badge text-bg-danger">' . $content . '</span>';
    }
    return '<button type="button" class="badge border-0 text-bg-danger ' . $class . '" ' . $attributes
        . ' title="' . patientEscape($title) . '">' . $content . '</button>';
}

// ---------- Baris label/nilai (nilai sudah aman HTML) ----------
function encounterResumeRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . patientEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

function encounterResumeRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . patientEscape($title) . '</h6>';
}

// ====================================================================
// KELENGKAPAN DATA KIRIM SATUSEHAT
// ====================================================================

// ---------- Daftar kelengkapan: [label, terpenuhi, petunjuk melengkapi] ----------
// $record berasal dari encounterGetRecord(); nilai DPJP/poliklinik dapat ditimpa dari form sebelum disimpan.
function encounterResumeChecklist(array $record): array
{
    global $Conn;

    $organizationId = '';
    try {
        $organizationId = trim((string) $Conn->query('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn());
    } catch (Throwable $exception) {
        error_log('[Encounter Resume checklist] ' . $exception->getMessage());
    }

    $hasBed   = !empty($record['inpatientBedId']);
    $location = $hasBed ? trim((string) ($record['bedIhs'] ?? '')) : trim((string) ($record['polyclinicIhs'] ?? ''));
    $locationHint = $hasBed
        ? 'Tempat tidur ' . ($record['inpatientBedCode'] ?? '') . ' belum memiliki ID Location. Lengkapi pada master tempat tidur.'
        : (empty($record['polyclinicId'])
            ? 'Pilih poliklinik pada form ini.'
            : 'Poliklinik ' . ($record['polyclinicName'] ?? '') . ' belum memiliki ID Location. Pilih poliklinik lain atau lengkapi master poliklinik.');

    return [
        ['ID IHS pasien', trim((string) ($record['patientIhs'] ?? '')) !== '', 'Lengkapi lewat badge No ID pada kolom ID IHS di tabel.'],
        ['DPJP kunjungan', !empty($record['medicalPersonelId']), 'Pilih DPJP pada form ini.'],
        ['ID Practitioner DPJP', trim((string) ($record['attenderIhs'] ?? '')) !== '', 'Pilih DPJP yang memiliki ID SATUSEHAT, atau lengkapi master tenaga medis.'],
        [$hasBed ? 'ID Location tempat tidur' : 'ID Location poliklinik', $location !== '', $locationHint],
        ['Tanggal pendaftaran', !empty($record['registrationDatetime']), 'Tanggal pendaftaran kunjungan kosong. Lengkapi lewat fitur Kunjungan.'],
        ['Organization ID kredensial SATUSEHAT aktif', $organizationId !== '', 'Aktifkan kredensial SATUSEHAT yang memiliki Organization ID.'],
    ];
}

// ---------- Pesan kekurangan (kosong bila semua terpenuhi) ----------
function encounterResumeMissingMessages(array $checklist): array
{
    $messages = [];
    foreach ($checklist as [$label, $ok, $hint]) {
        if (!$ok) {
            $messages[] = $label . ': ' . $hint;
        }
    }
    return $messages;
}

// ---------- Render daftar kelengkapan (ikon centang/silang) ----------
function encounterResumeRenderChecklist(array $checklist): void
{
    echo '<ul class="list-unstyled mb-0">';
    foreach ($checklist as [$label, $ok, $hint]) {
        echo '<li class="mb-1">'
            . ($ok
                ? '<i class="bi bi-check-circle-fill text-success me-1" aria-hidden="true"></i>' . patientEscape($label)
                : '<i class="bi bi-x-circle-fill text-danger me-1" aria-hidden="true"></i>' . patientEscape($label)
                    . '<br><small class="text-muted ms-4 d-inline-block">' . patientEscape($hint) . '</small>')
            . '</li>';
    }
    echo '</ul>';
}

// ====================================================================
// PROSES KIRIM / UPDATE ENCOUNTER (DIPAKAI ProsesSend & ProsesEdit)
// ====================================================================

// ---------- Simpan perubahan form lalu kirim ke SATUSEHAT; selalu berakhir dengan respons JSON ----------
// $isUpdate = false: kirim baru (POST, ID Encounter harus kosong); true: perbarui (PUT, ID Encounter harus ada).
function encounterResumeProcessSend(bool $isUpdate): void
{
    global $Conn;

    // ---------- Ambil Input ----------
    $encounterId = encounterResumePostId('encounterId');
    if ($encounterId < 1) {
        patientJson(['status' => 'error', 'message' => 'The visit ID is invalid.'], 422);
    }
    $medicalPersonelId = encounterResumePostId('medicalPersonelId');
    $polyclinicId      = encounterResumePostId('polyclinicId');
    $status            = is_string($_POST['status'] ?? null) ? trim($_POST['status']) : '';
    if (!isset(encounterStatuses()[$status])) {
        patientJson(['status' => 'error', 'message' => 'The visit status is invalid.'], 422);
    }

    try {
        $record = encounterGetRecord($encounterId);
    } catch (Throwable $exception) {
        error_log('[Encounter Resume load] ' . $exception->getMessage());
        patientJson(['status' => 'error', 'message' => 'The visit could not be loaded.'], 500);
    }
    if (!$record) {
        patientJson(['status' => 'error', 'message' => 'The visit was not found.'], 404);
    }
    $existingId = trim((string) ($record['satuSehatCode'] ?? ''));
    if (!$isUpdate && $existingId !== '') {
        patientJson(['status' => 'error', 'message' => 'This visit already has an Encounter ID. Use the update action instead.'], 409);
    }
    if ($isUpdate && $existingId === '') {
        patientJson(['status' => 'error', 'message' => 'This visit has no Encounter ID yet. Send it first.'], 409);
    }

    // ---------- Terapkan nilai form ke salinan data untuk pemeriksaan kelengkapan ----------
    $originalPersonelId = (int) ($record["medicalPersonelId"] ?? 0);
    try {
        if ($medicalPersonelId > 0) {
            $personel = $Conn->prepare('SELECT medicalPersonelId, name, id_practitioner FROM medical_personel WHERE medicalPersonelId = :id AND status = 1 LIMIT 1');
            $personel->execute([':id' => $medicalPersonelId]);
            $personelRow = $personel->fetch(PDO::FETCH_ASSOC);
            if (!$personelRow) {
                patientJson(['status' => 'error', 'message' => 'The selected practitioner was not found or is inactive.'], 422);
            }
            $record['medicalPersonelId'] = (int) $personelRow['medicalPersonelId'];
            $record['attenderName']      = $personelRow['name'];
            $record['attenderIhs']       = $personelRow['id_practitioner'];
        } else {
            $record['medicalPersonelId'] = null;
            $record['attenderIhs']       = null;
        }

        // Poliklinik hanya dapat diubah bila kunjungan tidak memakai tempat tidur
        if (empty($record['inpatientBedId'])) {
            if ($polyclinicId > 0) {
                $poly = $Conn->prepare('SELECT polyclinicId, polyclinicName, satuSehatCode FROM polyclinic WHERE polyclinicId = :id LIMIT 1');
                $poly->execute([':id' => $polyclinicId]);
                $polyRow = $poly->fetch(PDO::FETCH_ASSOC);
                if (!$polyRow) {
                    patientJson(['status' => 'error', 'message' => 'The selected polyclinic was not found.'], 422);
                }
                $record['polyclinicId']   = (int) $polyRow['polyclinicId'];
                $record['polyclinicName'] = $polyRow['polyclinicName'];
                $record['polyclinicIhs']  = $polyRow['satuSehatCode'];
            } else {
                $record['polyclinicId']  = null;
                $record['polyclinicIhs'] = null;
            }
        }
    } catch (Throwable $exception) {
        error_log('[Encounter Resume validate] ' . $exception->getMessage());
        patientJson(['status' => 'error', 'message' => 'The visit data could not be validated.'], 500);
    }

    // ---------- Pemeriksaan kelengkapan: semua kekurangan dilaporkan sekaligus, tidak ada yang disimpan ----------
    $missing = encounterResumeMissingMessages(encounterResumeChecklist($record));
    if ($missing) {
        patientJson([
            'status'  => 'error',
            'message' => 'The visit is not ready to be sent to SATUSEHAT. Complete the following data: ' . implode(' | ', $missing),
            'missing' => $missing,
        ], 422);
    }

    // ---------- Simpan perubahan DPJP, poliklinik, dan status ----------
    $accountId = (int) ($GLOBALS['SessionIdAkses'] ?? 0);
    try {
        $Conn->beginTransaction();
        $current = $Conn->prepare('SELECT status, polyclinicId, satuSehatCode FROM encounter WHERE encounterId = :id FOR UPDATE');
        $current->execute([':id' => $encounterId]);
        $currentRow = $current->fetch(PDO::FETCH_ASSOC);
        // Cek ulang ID tepat sebelum kirim agar tidak terjadi kirim ganda oleh dua pengguna
        if (!$currentRow || (trim((string) $currentRow['satuSehatCode']) !== '') !== $isUpdate) {
            $Conn->rollBack();
            patientJson(['status' => 'error', 'message' => 'The visit was changed by another user. Reload the table and try again.'], 409);
        }
        $Conn->prepare('UPDATE encounter SET status = :status, polyclinicId = :polyclinicId, updateAt = :updateAt, updateBy = :updateBy WHERE encounterId = :id')
            ->execute([
                ':status'       => $status,
                ':polyclinicId' => empty($record['inpatientBedId']) ? $record['polyclinicId'] : $currentRow['polyclinicId'],
                ':updateAt'     => gmdate('Y-m-d H:i:s'),
                ':updateBy'     => $accountId ?: null,
                ':id'           => $encounterId,
            ]);
        if ($status !== (string) $currentRow['status']) {
            encounterLogStatus($encounterId, $status, $accountId);
        }
        if ((int) $record['medicalPersonelId'] !== $originalPersonelId) {
            encounterSaveAttender($encounterId, (int) $record['medicalPersonelId'], $accountId);
        }
        $Conn->commit();
    } catch (Throwable $exception) {
        if ($Conn->inTransaction()) {
            $Conn->rollBack();
        }
        error_log('[Encounter Resume save] ' . $exception->getMessage());
        patientJson(['status' => 'error', 'message' => 'The visit data could not be saved.'], 500);
    }

    // ---------- Log aktivitas (data lokal sudah tersimpan) ----------
    LogFeatureActivity($Conn, $accountId, $isUpdate ? 'Update Encounter Resume' : 'Send Encounter Resume');

    // ---------- Kirim ke SATUSEHAT memakai fungsi fitur Kunjungan ----------
    try {
        $encounterIhs = encounterSendSatusehat($encounterId);
        patientJson([
            'status'  => 'success',
            'message' => ($isUpdate ? 'Encounter updated in SATUSEHAT' : 'Encounter sent to SATUSEHAT') . ' (ID ' . $encounterIhs . ').',
        ]);
    } catch (UnexpectedValueException $exception) {
        patientJson(['status' => 'error', 'message' => 'The visit data was saved, but SATUSEHAT failed: ' . $exception->getMessage()], 502);
    } catch (Throwable $exception) {
        error_log('[Encounter Resume SATUSEHAT] ' . $exception->getMessage());
        patientJson(['status' => 'error', 'message' => 'The visit data was saved, but sending to SATUSEHAT failed.'], 502);
    }
}
