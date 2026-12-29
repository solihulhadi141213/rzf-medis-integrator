<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur rekam medis Questionnaire Response (tabel `questionnaire_response` dan
 * `questionnaire_response_answer`): daftar pilihan, format tampilan, akses data, filter, validasi jawaban per tipe,
 * dan integrasi resource QuestionnaireResponse SATUSEHAT. Hanya jawaban kuesioner sumber Kemenkes yang dapat dikirim (K1 desain).
 * Keputusan tercatat di `.agent/Prompt/questionnaire.md` dan `.agent/Prompt/QuestionnaireDbDesign.md`.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ====================================================================
// DAFTAR PILIHAN
// ====================================================================

// ---------- Status pengisian (nilai simpan => label); amended dan entered-in-error hanya pada edit ----------
function questionnaireResponseResumeStatuses(bool $isEdit = true): array
{
    $statuses = [
        'completed'   => 'Selesai (completed)',
        'in-progress' => 'Sedang Diisi (in-progress)',
        'stopped'     => 'Dihentikan (stopped)',
    ];
    if ($isEdit) {
        $statuses['amended'] = 'Diubah (amended)';
        $statuses['entered-in-error'] = 'Salah Input (entered-in-error)';
    }
    return $statuses;
}

// ---------- Status default saat tambah (K5) ----------
function questionnaireResponseResumeDefaultStatus(): string
{
    return 'completed';
}

// ---------- Status yang mewajibkan semua pertanyaan wajib terjawab ----------
function questionnaireResponseResumeCompleteStatuses(): array
{
    return ['completed', 'amended'];
}

// ---------- Sumber jawaban (source); default Patient (K5 desain) ----------
function questionnaireResponseResumeSourceTypes(): array
{
    return [
        'Patient'       => 'Pasien',
        'Practitioner'  => 'Tenaga Kesehatan',
        'RelatedPerson' => 'Keluarga/Pendamping (tidak dikirim)',
    ];
}

// ---------- Tipe item tanpa jawaban ----------
function questionnaireResponseResumeNonAnswerTypes(): array
{
    return ['group', 'display'];
}

// ---------- Tujuan kunjungan (sama dengan fitur Kunjungan) ----------
function questionnaireResponseResumeDestinations(): array
{
    return [
        'AMB'    => 'Rawat Jalan',
        'IMP'    => 'Rawat Inap',
        'EMER'   => 'IGD',
        'OBSENC' => 'Observasi',
        'VR'     => 'Virtual',
        'HH'     => 'Home Care',
    ];
}

// ---------- Batas tanggal terlama yang diterima SATUSEHAT ----------
function questionnaireResponseResumeMinimumDate(): string
{
    return '2014-06-03';
}

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, INPUT, CSRF)
// ====================================================================

function questionnaireResponseResumeEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function questionnaireResponseResumeHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function questionnaireResponseResumeAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function questionnaireResponseResumeJson(array $payload, int $httpCode = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function questionnaireResponseResumeInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function questionnaireResponseResumePostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

function questionnaireResponseResumeCsrfToken(): string
{
    if (empty($_SESSION['csrf_questionnaire_response_resume'])) {
        $_SESSION['csrf_questionnaire_response_resume'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_questionnaire_response_resume'];
}

function questionnaireResponseResumeRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_questionnaire_response_resume'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        questionnaireResponseResumeJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN DAN WAKTU
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function questionnaireResponseResumeTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . questionnaireResponseResumeEscape($text) . '">' . questionnaireResponseResumeEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function questionnaireResponseResumeText($value): string
{
    $text = trim((string) ($value ?? ''));
    return questionnaireResponseResumeEscape($text !== '' ? $text : '-');
}

function questionnaireResponseResumeDestinationLabel($code): string
{
    $code = (string) ($code ?? '');
    return $code === '' ? '-' : (questionnaireResponseResumeDestinations()[$code] ?? $code);
}

function questionnaireResponseResumeGenderLabel($gender): string
{
    return ['Male' => 'Laki-laki', 'Female' => 'Perempuan'][(string) $gender] ?? '-';
}

// ---------- NIK disensor 3 digit terakhir ----------
function questionnaireResponseResumeMaskNik($nik): string
{
    $nik = trim((string) ($nik ?? ''));
    if ($nik === '') {
        return '-';
    }
    $visible = max(0, strlen($nik) - 3);
    return substr($nik, 0, $visible) . str_repeat('*', strlen($nik) - $visible);
}

// ---------- Badge status pengisian ----------
function questionnaireResponseResumeStatusBadge($status): string
{
    $badges = [
        'completed'        => ['success', 'Selesai'],
        'in-progress'      => ['primary', 'Sedang Diisi'],
        'amended'          => ['info', 'Diubah'],
        'stopped'          => ['secondary', 'Dihentikan'],
        'entered-in-error' => ['danger', 'Salah Input'],
    ];
    [$color, $label] = $badges[(string) $status] ?? ['light', (string) $status];
    return '<span class="badge text-bg-' . $color . '" title="' . questionnaireResponseResumeEscape($status) . '">' . questionnaireResponseResumeEscape($label) . '</span>';
}

// ---------- Badge sumber kuesioner ----------
function questionnaireResponseResumeQuestionnaireSourceBadge($source): string
{
    return (string) $source === 'Kemenkes'
        ? '<span class="badge text-bg-primary">Kemenkes</span>'
        : '<span class="badge text-bg-secondary">Internal</span>';
}

// ---------- Label sumber jawaban ----------
function questionnaireResponseResumeSourceTypeLabel($type): string
{
    return questionnaireResponseResumeSourceTypes()[(string) $type] ?? (string) $type;
}

// ---------- Zona waktu pengguna ----------
function questionnaireResponseResumeUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function questionnaireResponseResumeFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(questionnaireResponseResumeUserTimezone())->format($format) : '-';
}

// ---------- Tanggal tanpa jam ----------
function questionnaireResponseResumeFormatDay($value): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($value ?? ''));
    return $date ? $date->format('d/m/Y') : '-';
}

// ---------- Label kunjungan: tanggal (tujuan) ----------
function questionnaireResponseResumeEncounterLabel($registrationUtc, $destination): string
{
    return questionnaireResponseResumeFormatDate($registrationUtc) . ' (' . questionnaireResponseResumeDestinationLabel($destination) . ')';
}

function questionnaireResponseResumeFormatUser($name, $userId): string
{
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    return !empty($userId) ? 'Account #' . (int) $userId : '-';
}

// ---------- ID SATUSEHAT berwarna hijau, '-' bila kosong ----------
function questionnaireResponseResumeSatusehatId($value): string
{
    $value = trim((string) ($value ?? ''));
    return $value !== '' ? '<span class="text-success">' . questionnaireResponseResumeEscape($value) . '</span>' : '-';
}

// ---------- Angka desimal tanpa nol berlebih ----------
function questionnaireResponseResumeNumber($value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $text = (string) $value;
    return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- JOIN standar: pasien, kunjungan, kuesioner, dan tenaga medis (boleh kosong) ----------
function questionnaireResponseResumeJoinSql(): string
{
    return ' FROM questionnaire_response r
             INNER JOIN patient p ON p.patientId = r.patientId
             INNER JOIN encounter e ON e.encounterId = r.encounterId
             INNER JOIN questionnaire q ON q.id_questionnaire = r.id_questionnaire
             LEFT JOIN medical_personel m ON m.medicalPersonelId = r.medicalPersonelId';
}

// ---------- SELECT lengkap satu pengisian ----------
function questionnaireResponseResumeSelectSql(): string
{
    return 'SELECT r.*,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination, e.status AS encounterStatus,
                pc.polyclinicName,
                q.questionnaireSource, q.questionnaireCode, q.questionnaireTitle, q.questionnaireVersion, q.status AS questionnaireStatus,
                COALESCE(m.name, r.medicalPersonelName) AS personelName, m.nik AS personelNik, m.id_practitioner,
                m.medicalPersonelCategory, m.status AS personelStatus,
                creator.name AS createByName, updater.name AS updateByName,
                (SELECT COUNT(*) FROM questionnaire_response_answer a WHERE a.id_questionnaire_response = r.id_questionnaire_response) AS answerCount'
        . questionnaireResponseResumeJoinSql() . '
             LEFT JOIN polyclinic pc ON pc.polyclinicId = e.polyclinicId
             LEFT JOIN account creator ON creator.accountId = r.CreateBy
             LEFT JOIN account updater ON updater.accountId = r.UpdateBy';
}

function questionnaireResponseResumeGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(questionnaireResponseResumeSelectSql() . ' WHERE r.id_questionnaire_response = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Mengambil data untuk fragmen HTML, berhenti bila tidak valid ----------
function questionnaireResponseResumeLoadForFragment(string $feature): array
{
    if (!questionnaireResponseResumeHasAccess($feature)) {
        http_response_code(403);
        echo '<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>';
        exit;
    }
    $id = questionnaireResponseResumePostId('id_questionnaire_response');
    $record = null;
    if ($id > 0) {
        try {
            $record = questionnaireResponseResumeGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[Questionnaire Response Resume fragment] ' . $exception->getMessage());
        }
    }
    if (!$record) {
        http_response_code(404);
        echo '<div class="alert alert-danger mb-0"><small>Data questionnaire response tidak ditemukan.</small></div>';
        exit;
    }
    return $record;
}

// ---------- Daftar kunjungan milik pasien (terbaru lebih dulu) ----------
function questionnaireResponseResumePatientEncounters(int $patientId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT encounterId, EncounterCode, registrationDatetime, destination
         FROM encounter WHERE patientId = :id
         ORDER BY registrationDatetime DESC, encounterId DESC'
    );
    $stmt->execute([':id' => $patientId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Tenaga medis berdasarkan ID ----------
function questionnaireResponseResumePersonel(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT medicalPersonelId, name, nik, id_practitioner, medicalPersonelCategory, status FROM medical_personel WHERE medicalPersonelId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Kuesioner berdasarkan ID ----------
function questionnaireResponseResumeQuestionnaire(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT q.*, (SELECT COUNT(*) FROM questionnaire_item i WHERE i.id_questionnaire = q.id_questionnaire) AS itemCount
         FROM questionnaire q WHERE q.id_questionnaire = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Pertanyaan kuesioner, urut sortOrder lalu ID ----------
function questionnaireResponseResumeItems(int $questionnaireId): array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT * FROM questionnaire_item WHERE id_questionnaire = :id ORDER BY sortOrder ASC, id_questionnaire_item ASC');
    $stmt->execute([':id' => $questionnaireId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Pilihan jawaban per item ----------
function questionnaireResponseResumeOptions(int $questionnaireId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT o.* FROM questionnaire_item_option o
         INNER JOIN questionnaire_item i ON i.id_questionnaire_item = o.id_questionnaire_item
         WHERE i.id_questionnaire = :id
         ORDER BY o.sortOrder ASC, o.id_questionnaire_item_option ASC'
    );
    $stmt->execute([':id' => $questionnaireId]);
    $grouped = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $grouped[(int) $row['id_questionnaire_item']][] = $row;
    }
    return $grouped;
}

// ---------- Jawaban tersimpan per item ----------
function questionnaireResponseResumeAnswers(int $responseId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT * FROM questionnaire_response_answer WHERE id_questionnaire_response = :id
         ORDER BY id_questionnaire_item ASC, answerIndex ASC'
    );
    $stmt->execute([':id' => $responseId]);
    $grouped = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $grouped[(int) $row['id_questionnaire_item']][] = $row;
    }
    return $grouped;
}

// ---------- Item menjadi pohon: [parentId => [item, ...]] (0 = tingkat atas) ----------
function questionnaireResponseResumeItemTree(array $items): array
{
    $tree = [];
    foreach ($items as $item) {
        $tree[(int) ($item['parent_item_id'] ?? 0)][] = $item;
    }
    return $tree;
}

// ====================================================================
// FILTER DAN URUTAN TABEL
// ====================================================================

function questionnaireResponseResumeBuildFilter(array $source): array
{
    $where  = [];
    $params = [];

    $keyword = mb_substr(questionnaireResponseResumeInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $searchColumns = [
            'noMedicalRecord'           => 'p.noMedicalRecord',
            'patientName'               => 'p.name',
            'personelName'              => 'COALESCE(m.name, r.medicalPersonelName)',
            'questionnaireTitle'        => 'q.questionnaireTitle',
            'SatuSehatCode'             => 'r.SatuSehatCode',
            'QuestionnaireResponseCode' => 'r.QuestionnaireResponseCode',
        ];
        $basis = questionnaireResponseResumeInput('keyword_by', $source);
        $columns = isset($searchColumns[$basis]) ? [$searchColumns[$basis]] : array_values($searchColumns);
        $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach ($columns as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    $questionnaireId = questionnaireResponseResumePostId('id_questionnaire', $source);
    if ($questionnaireId > 0) {
        $where[] = 'r.id_questionnaire = :questionnaireId';
        $params[':questionnaireId'] = (string) $questionnaireId;
    }
    $questionnaireSource = questionnaireResponseResumeInput('questionnaire_source', $source);
    if (in_array($questionnaireSource, ['Kemenkes', 'Internal'], true)) {
        $where[] = 'q.questionnaireSource = :questionnaireSource';
        $params[':questionnaireSource'] = $questionnaireSource;
    }
    $status = questionnaireResponseResumeInput('status', $source);
    if (isset(questionnaireResponseResumeStatuses()[$status])) {
        $where[] = 'r.status = :status';
        $params[':status'] = $status;
    }
    $sent = questionnaireResponseResumeInput('satusehat_status', $source);
    if ($sent === 'sent') {
        $where[] = "COALESCE(r.SatuSehatCode, '') <> ''";
    } elseif ($sent === 'unsent') {
        $where[] = "COALESCE(r.SatuSehatCode, '') = ''";
    }

    // Rentang tanggal pengisian (tanggal lokal pengguna, dibandingkan dalam UTC)
    $timezone = questionnaireResponseResumeUserTimezone();
    $utc = new DateTimeZone('UTC');
    $from = DateTimeImmutable::createFromFormat('!Y-m-d', questionnaireResponseResumeInput('date_from', $source), $timezone);
    if ($from) {
        $where[] = 'r.authored >= :dateFrom';
        $params[':dateFrom'] = $from->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    $to = DateTimeImmutable::createFromFormat('!Y-m-d', questionnaireResponseResumeInput('date_to', $source), $timezone);
    if ($to) {
        $where[] = 'r.authored < :dateTo';
        $params[':dateTo'] = $to->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

// ---------- Urutan data (default id_questionnaire_response terbaru) ----------
function questionnaireResponseResumeBuildOrder(array $source): string
{
    $columns = [
        'noMedicalRecord'      => 'p.noMedicalRecord',
        'patientName'          => 'p.name',
        'registrationDatetime' => 'e.registrationDatetime',
        'questionnaireTitle'   => 'q.questionnaireTitle',
        'authored'             => 'r.authored',
        'personelName'         => 'COALESCE(m.name, r.medicalPersonelName)',
        'SatuSehatCode'        => 'r.SatuSehatCode',
        'status'               => 'r.status',
    ];
    $orderBy   = $columns[questionnaireResponseResumeInput('OrderBy', $source)] ?? 'r.id_questionnaire_response';
    $direction = strtoupper(questionnaireResponseResumeInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ', r.id_questionnaire_response DESC';
}

// ====================================================================
// VALIDASI
// ====================================================================

// ---------- Teks bersih: tolak karakter kontrol, rapikan spasi (baris baru dipertahankan bila $multiline) ----------
function questionnaireResponseResumeClean(string $value, string $label, bool $multiline = false): string
{
    $pattern = $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
    if (preg_match($pattern, $value)) {
        throw new InvalidArgumentException($label . ' contains invalid characters.');
    }
    $clean = $multiline
        ? preg_replace(['/\r\n?/', '/[ \t]+/u', '/\n{3,}/'], ["\n", ' ', "\n\n"], trim($value))
        : preg_replace('/\s+/u', ' ', trim($value));
    if ($clean === null) {
        throw new InvalidArgumentException($label . ' must be valid UTF-8 text.');
    }
    return $clean;
}

// ---------- Teks dengan panjang maksimal ----------
function questionnaireResponseResumeLimitedText(string $value, string $label, int $max = 255, bool $multiline = false): string
{
    $value = questionnaireResponseResumeClean($value, $label, $multiline);
    if (mb_strlen($value, 'UTF-8') > $max) {
        throw new InvalidArgumentException($label . ' must not exceed ' . number_format($max, 0, ',', '.') . ' characters.');
    }
    return $value;
}

// ---------- URL http(s) ----------
function questionnaireResponseResumeIsUrl(string $value): bool
{
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    return filter_var($value, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true);
}

// ---------- Waktu pengisian (tanggal + jam lokal pengguna) menjadi UTC; tidak di masa depan (K6 desain) ----------
function questionnaireResponseResumeAuthoredUtc(string $date, string $time): string
{
    if ($date === '' || $time === '') {
        throw new InvalidArgumentException('Answer date and time are required.');
    }
    $local = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . substr($time, 0, 5), questionnaireResponseResumeUserTimezone());
    $errors = DateTimeImmutable::getLastErrors();
    if (!$local || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        throw new InvalidArgumentException('Answer date or time is invalid.');
    }
    $utc = $local->setTimezone(new DateTimeZone('UTC'));
    if ($utc > new DateTimeImmutable('now', new DateTimeZone('UTC'))) {
        throw new InvalidArgumentException('Answer time cannot be in the future.');
    }
    if ($utc->format('Y-m-d') < questionnaireResponseResumeMinimumDate()) {
        throw new InvalidArgumentException('Answer time cannot be earlier than 3 June 2014.');
    }
    return $utc->format('Y-m-d H:i:s');
}

// ---------- Nilai jawaban mentah per item dari form: answer[itemId][] ----------
function questionnaireResponseResumeRawAnswers(int $itemId): array
{
    $all = $_POST['answer'] ?? [];
    $values = is_array($all) ? ($all[$itemId] ?? ($all[(string) $itemId] ?? [])) : [];
    $values = is_array($values) ? $values : [$values];
    $clean = [];
    foreach ($values as $value) {
        if (is_string($value) && trim($value) !== '') {
            $clean[] = trim($value);
        }
    }
    return $clean;
}

// ---------- Baris jawaban kosong (semua kolom nilai NULL) ----------
function questionnaireResponseResumeBlankAnswer(array $item, string $valueType): array
{
    return [
        'id_questionnaire_item' => (int) $item['id_questionnaire_item'],
        'linkId'                => (string) $item['linkId'],
        'itemText'              => mb_substr((string) $item['itemText'], 0, 1000, 'UTF-8'),
        'valueType'             => $valueType,
        'valueBoolean' => null, 'valueInteger' => null, 'valueDecimal' => null, 'valueDate' => null,
        'valueDateTime' => null, 'valueTime' => null, 'valueString' => null,
        'valueCodingSystem' => null, 'valueCodingCode' => null, 'valueCodingDisplay' => null,
        'valueQuantity' => null, 'valueQuantityUnit' => null, 'valueQuantityCode' => null, 'valueQuantitySystem' => null,
        'valueReference' => null,
    ];
}

// ---------- Angka dari isian (koma desimal diterima) ----------
function questionnaireResponseResumeParseNumber(string $value, string $label, bool $integer): string
{
    $normalized = str_replace(',', '.', str_replace(' ', '', $value));
    if ($integer) {
        if (!preg_match('/^-?\d{1,15}$/', $normalized)) {
            throw new InvalidArgumentException($label . ' must be a whole number.');
        }
        return (string) (int) $normalized;
    }
    if (!preg_match('/^-?\d{1,12}(\.\d{1,6})?$/', $normalized)) {
        throw new InvalidArgumentException($label . ' must be a number with at most 12 digits before and 6 digits after the decimal point.');
    }
    return $normalized;
}

// ---------- Validasi seluruh jawaban sesuai pohon pertanyaan; mengembalikan baris siap simpan ----------
// Pertanyaan wajib harus dijawab bila status completed/amended; status in-progress/stopped boleh belum lengkap.
function questionnaireResponseResumeValidateAnswers(array $items, array $optionsByItem, string $status): array
{
    $rows = [];
    $requireAll = in_array($status, questionnaireResponseResumeCompleteStatuses(), true);
    $others = isset($_POST['answer_other']) && is_array($_POST['answer_other']) ? $_POST['answer_other'] : [];

    foreach ($items as $item) {
        $type = (string) $item['itemType'];
        if (in_array($type, questionnaireResponseResumeNonAnswerTypes(), true)) {
            continue;
        }
        $itemId = (int) $item['id_questionnaire_item'];
        $label = 'Question ' . $item['linkId'];
        $values = questionnaireResponseResumeRawAnswers($itemId);
        $other = $type === 'open-choice' && is_string($others[$itemId] ?? null) ? trim((string) $others[$itemId]) : '';
        if ((int) $item['isRepeats'] !== 1 && count($values) + ($other !== '' ? 1 : 0) > 1) {
            throw new InvalidArgumentException($label . ' accepts only one answer.');
        }

        $itemRows = [];
        foreach ($values as $value) {
            switch ($type) {
                case 'boolean':
                    if (!in_array($value, ['true', 'false'], true)) {
                        throw new InvalidArgumentException($label . ' must be Yes or No.');
                    }
                    $row = questionnaireResponseResumeBlankAnswer($item, 'boolean');
                    $row['valueBoolean'] = $value === 'true' ? 1 : 0;
                    break;
                case 'integer':
                    $row = questionnaireResponseResumeBlankAnswer($item, 'integer');
                    $row['valueInteger'] = questionnaireResponseResumeParseNumber($value, $label, true);
                    break;
                case 'decimal':
                    $row = questionnaireResponseResumeBlankAnswer($item, 'decimal');
                    $row['valueDecimal'] = questionnaireResponseResumeParseNumber($value, $label, false);
                    break;
                case 'date':
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                    if (!$date || $date->format('Y-m-d') !== $value) {
                        throw new InvalidArgumentException($label . ' must be a valid date.');
                    }
                    $row = questionnaireResponseResumeBlankAnswer($item, 'date');
                    $row['valueDate'] = $value;
                    break;
                case 'dateTime':
                    $local = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', substr($value, 0, 16), questionnaireResponseResumeUserTimezone());
                    if (!$local || $local->format('Y-m-d\TH:i') !== substr($value, 0, 16)) {
                        throw new InvalidArgumentException($label . ' must be a valid date and time.');
                    }
                    $row = questionnaireResponseResumeBlankAnswer($item, 'dateTime');
                    $row['valueDateTime'] = $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                    break;
                case 'time':
                    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value)) {
                        throw new InvalidArgumentException($label . ' must be a valid time.');
                    }
                    $row = questionnaireResponseResumeBlankAnswer($item, 'time');
                    $row['valueTime'] = strlen($value) === 5 ? $value . ':00' : $value;
                    break;
                case 'string':
                case 'text':
                    $max = !empty($item['maxLength']) ? (int) $item['maxLength'] : 5000;
                    $row = questionnaireResponseResumeBlankAnswer($item, 'string');
                    $row['valueString'] = questionnaireResponseResumeLimitedText($value, $label, $max, $type === 'text');
                    break;
                case 'url':
                    if (!questionnaireResponseResumeIsUrl($value) || mb_strlen($value, 'UTF-8') > 2000) {
                        throw new InvalidArgumentException($label . ' must be a valid http:// or https:// URL.');
                    }
                    $row = questionnaireResponseResumeBlankAnswer($item, 'uri');
                    $row['valueString'] = $value;
                    break;
                case 'choice':
                case 'open-choice':
                    $option = null;
                    foreach ($optionsByItem[$itemId] ?? [] as $candidate) {
                        if ((string) $candidate['id_questionnaire_item_option'] === $value) {
                            $option = $candidate;
                            break;
                        }
                    }
                    if ($option === null) {
                        throw new InvalidArgumentException($label . ' has an answer option that is not on its list.');
                    }
                    $row = questionnaireResponseResumeBlankAnswer($item, 'coding');
                    $row['valueCodingSystem'] = $option['optionSystem'];
                    $row['valueCodingCode'] = $option['optionCode'];
                    $row['valueCodingDisplay'] = $option['optionDisplay'];
                    break;
                case 'quantity':
                    $row = questionnaireResponseResumeBlankAnswer($item, 'quantity');
                    $row['valueQuantity'] = questionnaireResponseResumeParseNumber($value, $label, false);
                    $row['valueQuantityUnit'] = $item['quantityUnit'];
                    $row['valueQuantityCode'] = $item['quantityUnitCode'];
                    $row['valueQuantitySystem'] = $item['quantityUnitSystem'];
                    break;
                case 'reference':
                    $resource = (string) ($item['referenceResource'] ?? '');
                    if (!preg_match('/^' . preg_quote($resource, '/') . '\/[A-Za-z0-9\-.]{1,64}$/', $value)) {
                        throw new InvalidArgumentException($label . ' must be written as ' . $resource . '/ID.');
                    }
                    $row = questionnaireResponseResumeBlankAnswer($item, 'reference');
                    $row['valueReference'] = $value;
                    break;
                default:
                    throw new InvalidArgumentException($label . ' has an unsupported type.');
            }
            $itemRows[] = $row;
        }
        // Isian bebas pada Pilihan + Isian Bebas disimpan sebagai valueString
        if ($other !== '') {
            $row = questionnaireResponseResumeBlankAnswer($item, 'string');
            $row['valueString'] = questionnaireResponseResumeLimitedText($other, $label . ' (other answer)', 1000);
            $itemRows[] = $row;
        }
        // Pilihan ganda yang sama tidak boleh dipilih dua kali
        $keys = array_map(static fn(array $row): string => json_encode([$row['valueType'], $row['valueCodingCode'], $row['valueCodingSystem'], $row['valueString']]), $itemRows);
        if (count($keys) !== count(array_unique($keys)) && in_array($type, ['choice', 'open-choice'], true)) {
            throw new InvalidArgumentException($label . ' has the same option selected more than once.');
        }
        if (!$itemRows && $requireAll && (int) $item['isRequired'] === 1) {
            throw new InvalidArgumentException($label . ' (' . mb_substr((string) $item['itemText'], 0, 80, 'UTF-8') . ') is required.');
        }
        foreach ($itemRows as $index => $row) {
            $row['answerIndex'] = $index;
            $rows[] = $row;
        }
    }
    return $rows;
}

// ---------- Validasi lengkap; mengembalikan [data induk, baris jawaban, kuesioner] ----------
// $existing berisi data tersimpan saat edit (pasien, kunjungan, dan kuesioner tidak dapat diubah).
function questionnaireResponseResumeValidate(?array $existing, bool $sendSatusehat): array
{
    global $Conn;
    $data = [];
    $excludeId = $existing ? (int) $existing['id_questionnaire_response'] : 0;

    // ---------- Pasien, kunjungan, dan kuesioner (tetap saat edit) ----------
    if ($existing) {
        $data['patientId'] = (int) $existing['patientId'];
        $data['encounterId'] = (int) $existing['encounterId'];
        $data['id_questionnaire'] = (int) $existing['id_questionnaire'];
    } else {
        $data['patientId'] = questionnaireResponseResumePostId('patientId');
        if ($data['patientId'] < 1) {
            throw new InvalidArgumentException('Patient is required.');
        }
        $data['encounterId'] = questionnaireResponseResumePostId('encounterId');
        if ($data['encounterId'] < 1) {
            throw new InvalidArgumentException('Visit is required.');
        }
        $data['id_questionnaire'] = questionnaireResponseResumePostId('id_questionnaire');
        if ($data['id_questionnaire'] < 1) {
            throw new InvalidArgumentException('Questionnaire is required.');
        }
    }
    $encounterStmt = $Conn->prepare('SELECT 1 FROM encounter WHERE encounterId = :encounterId AND patientId = :patientId LIMIT 1');
    $encounterStmt->execute([':encounterId' => $data['encounterId'], ':patientId' => $data['patientId']]);
    if ($encounterStmt->fetchColumn() === false) {
        throw new InvalidArgumentException('The selected visit does not belong to the selected patient.');
    }
    $questionnaire = questionnaireResponseResumeQuestionnaire($data['id_questionnaire']);
    if (!$questionnaire) {
        throw new InvalidArgumentException('The selected questionnaire was not found.');
    }
    if (!$existing && (string) $questionnaire['status'] !== 'active') {
        throw new InvalidArgumentException('Only active questionnaires can be answered.');
    }
    $data['questionnaireUrl'] = (string) $questionnaire['questionnaireSource'] === 'Kemenkes' ? $questionnaire['questionnaireUrl'] : null;
    if ($existing && trim((string) ($existing['questionnaireUrl'] ?? '')) !== '') {
        $data['questionnaireUrl'] = $existing['questionnaireUrl']; // salinan URL saat pengisian dipertahankan
    }

    // ---------- Duplikat: satu kuesioner sekali per pasien + kunjungan (K4 desain) ----------
    $duplicate = $Conn->prepare(
        'SELECT QuestionnaireResponseCode FROM questionnaire_response
         WHERE id_questionnaire = :questionnaire AND patientId = :patient AND encounterId = :encounter AND id_questionnaire_response <> :id LIMIT 1'
    );
    $duplicate->execute([
        ':questionnaire' => $data['id_questionnaire'],
        ':patient'       => $data['patientId'],
        ':encounter'     => $data['encounterId'],
        ':id'            => $excludeId,
    ]);
    if ($duplicate->fetchColumn() !== false) {
        throw new InvalidArgumentException('This questionnaire has already been answered for this patient and visit. Edit the existing answer instead.');
    }

    // ---------- Tenaga kesehatan (opsional; yang dihapus ditolak kecuali nilai lama) ----------
    $personelId = questionnaireResponseResumePostId('medicalPersonelId');
    $data['medicalPersonelId'] = null;
    $data['medicalPersonelName'] = '';
    if ($personelId > 0) {
        $personel = questionnaireResponseResumePersonel($personelId);
        $keepsPersonel = $existing && (int) ($existing['medicalPersonelId'] ?? 0) === $personelId;
        if (!$personel || (!$keepsPersonel && (int) ($personel['status'] ?? 1) === 0)) {
            throw new InvalidArgumentException('The selected health worker was not found or has been deleted.');
        }
        $data['medicalPersonelId'] = $personelId;
        $data['medicalPersonelName'] = mb_substr((string) $personel['name'], 0, 255, 'UTF-8');
    }

    // ---------- Sumber jawaban (default Patient) ----------
    $sourceType = questionnaireResponseResumeInput('sourceType');
    $sourceType = $sourceType === '' ? 'Patient' : $sourceType;
    if (!isset(questionnaireResponseResumeSourceTypes()[$sourceType])) {
        throw new InvalidArgumentException('The answer source is invalid.');
    }
    if ($sourceType === 'Practitioner' && $data['medicalPersonelId'] === null) {
        throw new InvalidArgumentException('Select the health worker when the answer source is Practitioner.');
    }
    $data['sourceType'] = $sourceType;

    // ---------- Waktu pengisian ----------
    $data['authored'] = questionnaireResponseResumeAuthoredUtc(
        questionnaireResponseResumeInput('authored_date'),
        questionnaireResponseResumeInput('authored_time')
    );

    // ---------- Status; data yang sudah terkirim berubah menjadi amended saat disimpan ulang sebagai completed ----------
    $status = questionnaireResponseResumeInput('status');
    if (!isset(questionnaireResponseResumeStatuses($existing !== null)[$status])) {
        throw new InvalidArgumentException('Questionnaire response status is invalid.');
    }
    if ($existing && $status === 'completed' && trim((string) ($existing['SatuSehatCode'] ?? '')) !== '') {
        $status = 'amended';
    }
    $data['status'] = $status;

    // ---------- Catatan lokal ----------
    $note = questionnaireResponseResumeLimitedText(questionnaireResponseResumeInput('note'), 'Note', 5000, true);
    $data['note'] = $note !== '' ? $note : null;

    // ---------- ID SATUSEHAT manual (hanya kuesioner Kemenkes; dikosongkan bila dikirim) ----------
    $code = ($sendSatusehat || (string) $questionnaire['questionnaireSource'] !== 'Kemenkes') ? '' : questionnaireResponseResumeInput('SatuSehatCode');
    if ($code !== '') {
        if (!preg_match('/^[A-Za-z0-9\-.]{1,255}$/', $code)) {
            throw new InvalidArgumentException('Questionnaire response ID may only contain letters, numbers, dots, and hyphens.');
        }
        $used = $Conn->prepare('SELECT 1 FROM questionnaire_response WHERE SatuSehatCode = :code AND id_questionnaire_response <> :id LIMIT 1');
        $used->execute([':code' => $code, ':id' => $excludeId]);
        if ($used->fetchColumn()) {
            throw new InvalidArgumentException('Questionnaire response ID "' . $code . '" is already used by another record.');
        }
    }
    $data['SatuSehatCode'] = $code;

    // ---------- Jawaban ----------
    $items = questionnaireResponseResumeItems($data['id_questionnaire']);
    $answers = questionnaireResponseResumeValidateAnswers($items, questionnaireResponseResumeOptions($data['id_questionnaire']), $data['status']);
    if (!$answers && in_array($data['status'], questionnaireResponseResumeCompleteStatuses(), true)) {
        throw new InvalidArgumentException('Fill in at least one answer.');
    }
    return [$data, $answers, $questionnaire];
}

// ---------- Kode lokal: UUID v4 acak, diperiksa unik ----------
function questionnaireResponseResumeGenerateCode(): string
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT 1 FROM questionnaire_response WHERE QuestionnaireResponseCode = :code LIMIT 1');
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $code = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        $stmt->execute([':code' => $code]);
        if (!$stmt->fetchColumn()) {
            return $code;
        }
    }
    throw new RuntimeException('Unable to generate a unique questionnaire response code.');
}

// ---------- Kunci bernama (GET_LOCK) agar dua penyimpanan bersamaan tidak sama-sama lolos cek duplikat ----------
function questionnaireResponseResumeAcquireLock(string $name, int $timeout = 5): bool
{
    global $Conn;
    try {
        return (int) $Conn->query('SELECT GET_LOCK(' . $Conn->quote($name) . ', ' . $timeout . ')')->fetchColumn() === 1;
    } catch (Throwable $exception) {
        error_log('[Questionnaire Response Resume lock] ' . $exception->getMessage());
        return false;
    }
}

function questionnaireResponseResumeReleaseLock(string $name): void
{
    global $Conn;
    try {
        $Conn->query('SELECT RELEASE_LOCK(' . $Conn->quote($name) . ')');
    } catch (Throwable $exception) {
        error_log('[Questionnaire Response Resume unlock] ' . $exception->getMessage());
    }
}

// ---------- Kolom induk yang ditulis saat insert/update ----------
function questionnaireResponseResumeWritableColumns(): array
{
    return [
        'id_questionnaire', 'questionnaireUrl', 'patientId', 'encounterId', 'medicalPersonelId', 'medicalPersonelName',
        'sourceType', 'authored', 'status', 'note', 'SatuSehatCode',
    ];
}

function questionnaireResponseResumeWritableParameters(array $data): array
{
    $parameters = [];
    foreach (questionnaireResponseResumeWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ---------- Simpan ulang seluruh jawaban sebuah pengisian ----------
function questionnaireResponseResumeSaveAnswers(int $responseId, array $answers): void
{
    global $Conn;
    $Conn->prepare('DELETE FROM questionnaire_response_answer WHERE id_questionnaire_response = :id')->execute([':id' => $responseId]);
    $columns = [
        'id_questionnaire_item', 'linkId', 'itemText', 'answerIndex', 'valueType', 'valueBoolean', 'valueInteger', 'valueDecimal',
        'valueDate', 'valueDateTime', 'valueTime', 'valueString', 'valueCodingSystem', 'valueCodingCode', 'valueCodingDisplay',
        'valueQuantity', 'valueQuantityUnit', 'valueQuantityCode', 'valueQuantitySystem', 'valueReference',
    ];
    $insert = $Conn->prepare(
        'INSERT INTO questionnaire_response_answer (id_questionnaire_response, ' . implode(', ', $columns) . ')
         VALUES (:responseId, :' . implode(', :', $columns) . ')'
    );
    foreach ($answers as $answer) {
        $params = [':responseId' => $responseId];
        foreach ($columns as $column) {
            $params[':' . $column] = $answer[$column] ?? null;
        }
        $insert->execute($params);
    }
}

// ====================================================================
// SATUSEHAT: RESOURCE QUESTIONNAIRERESPONSE
// ====================================================================

// ---------- Organization ID dari kredensial SATUSEHAT aktif (tanpa membuat token) ----------
function questionnaireResponseResumeActiveOrganizationId(): string
{
    global $Conn;
    try {
        return trim((string) $Conn->query('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn());
    } catch (Throwable $exception) {
        error_log('[Questionnaire Response Resume organization] ' . $exception->getMessage());
        return '';
    }
}

// ---------- Daftar kekurangan data sebelum dikirim ke SATUSEHAT (kosong = siap) ----------
function questionnaireResponseResumeMissing(array $record, array $items, array $answersByItem): array
{
    $missing = [];
    $empty = static fn($value): bool => trim((string) ($value ?? '')) === '';
    if ((string) ($record['questionnaireSource'] ?? '') !== 'Kemenkes') {
        $missing[] = 'This answer uses an internal questionnaire. Internal questionnaires are stored locally only and cannot be sent to SATUSEHAT.';
        return $missing;
    }
    if ($empty($record['questionnaireUrl'] ?? null)) {
        $missing[] = 'The questionnaire has no canonical URL. Complete it in the questionnaire reference.';
    }
    if ($empty($record['patientIhs'] ?? null)) {
        $missing[] = 'The patient has no IHS ID yet.';
    }
    if ($empty($record['encounterIhs'] ?? null)) {
        $missing[] = 'The visit has no SATUSEHAT Encounter ID yet. Send the visit first.';
    }
    if (!empty($record['medicalPersonelId']) && $empty($record['id_practitioner'] ?? null)) {
        $missing[] = 'The health worker has no SATUSEHAT practitioner ID. It is sent as the author.';
    }
    if ((string) ($record['sourceType'] ?? '') === 'Practitioner' && $empty($record['id_practitioner'] ?? null)) {
        $missing[] = 'The answer source is Practitioner, but the health worker has no SATUSEHAT practitioner ID (or the record no longer exists).';
    }
    if (!$answersByItem) {
        $missing[] = 'There are no answers to send.';
    }
    if (in_array((string) ($record['status'] ?? ''), questionnaireResponseResumeCompleteStatuses(), true)) {
        foreach ($items as $item) {
            if ((int) $item['isRequired'] === 1 && !in_array((string) $item['itemType'], questionnaireResponseResumeNonAnswerTypes(), true)
                && empty($answersByItem[(int) $item['id_questionnaire_item']])) {
                $missing[] = 'Required question ' . $item['linkId'] . ' has no answer. Complete it through the edit form.';
            }
        }
    }
    if (($record['status'] ?? '') === 'entered-in-error' && $empty($record['SatuSehatCode'] ?? null)) {
        $missing[] = 'Records marked entered-in-error that were never sent do not need to be sent to SATUSEHAT.';
    }
    if (questionnaireResponseResumeActiveOrganizationId() === '') {
        $missing[] = 'There is no active SATUSEHAT credential with an Organization ID.';
    }
    return $missing;
}

// ---------- Waktu UTC tersimpan menjadi dateTime FHIR UTC ----------
function questionnaireResponseResumeFhirDateTime($utc): string
{
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($utc ?? ''), new DateTimeZone('UTC'));
    return $date ? $date->format('Y-m-d\TH:i:sP') : '';
}

// ---------- Satu baris jawaban menjadi elemen answer FHIR (value[x]) ----------
function questionnaireResponseResumeFhirAnswer(array $answer): array
{
    switch ((string) $answer['valueType']) {
        case 'boolean':
            return ['valueBoolean' => (int) $answer['valueBoolean'] === 1];
        case 'integer':
            return ['valueInteger' => (int) $answer['valueInteger']];
        case 'decimal':
            return ['valueDecimal' => (float) $answer['valueDecimal']];
        case 'date':
            return ['valueDate' => (string) $answer['valueDate']];
        case 'dateTime':
            return ['valueDateTime' => questionnaireResponseResumeFhirDateTime($answer['valueDateTime'])];
        case 'time':
            return ['valueTime' => (string) $answer['valueTime']];
        case 'uri':
            return ['valueUri' => (string) $answer['valueString']];
        case 'coding':
            $coding = [];
            if (trim((string) ($answer['valueCodingSystem'] ?? '')) !== '') {
                $coding['system'] = (string) $answer['valueCodingSystem'];
            }
            $coding['code'] = (string) $answer['valueCodingCode'];
            $coding['display'] = (string) $answer['valueCodingDisplay'];
            return ['valueCoding' => $coding];
        case 'quantity':
            $quantity = ['value' => (float) $answer['valueQuantity']];
            foreach (['unit' => 'valueQuantityUnit', 'system' => 'valueQuantitySystem', 'code' => 'valueQuantityCode'] as $key => $column) {
                if (trim((string) ($answer[$column] ?? '')) !== '') {
                    $quantity[$key] = (string) $answer[$column];
                }
            }
            return ['valueQuantity' => $quantity];
        case 'reference':
            return ['valueReference' => ['reference' => (string) $answer['valueReference']]];
        default:
            return ['valueString' => (string) $answer['valueString']];
    }
}

// ---------- Susun item bertingkat; grup tanpa jawaban dan pertanyaan tanpa jawaban tidak dikirim ----------
function questionnaireResponseResumeFhirItems(array $tree, array $answersByItem, int $parentId = 0): array
{
    $result = [];
    foreach ($tree[$parentId] ?? [] as $item) {
        $itemId = (int) $item['id_questionnaire_item'];
        $type = (string) $item['itemType'];
        if ($type === 'display') {
            continue;
        }
        if ($type === 'group') {
            $children = questionnaireResponseResumeFhirItems($tree, $answersByItem, $itemId);
            if ($children) {
                $result[] = ['linkId' => (string) $item['linkId'], 'text' => (string) $item['itemText'], 'item' => $children];
            }
            continue;
        }
        if (empty($answersByItem[$itemId])) {
            continue;
        }
        $answers = [];
        foreach ($answersByItem[$itemId] as $answer) {
            $answers[] = questionnaireResponseResumeFhirAnswer($answer);
        }
        $first = $answersByItem[$itemId][0];
        $result[] = ['linkId' => (string) $first['linkId'], 'text' => (string) $first['itemText'], 'answer' => $answers];
    }
    return $result;
}

// ---------- Menyusun resource QuestionnaireResponse dari data tersimpan (contoh payload bagian I desain) ----------
function questionnaireResponseResumeResource(array $record, array $items, array $answersByItem): array
{
    $patientReference = ['reference' => 'Patient/' . ($record['patientIhs'] ?? ''), 'display' => (string) $record['patientName']];
    $resource = [
        'resourceType'  => 'QuestionnaireResponse',
        'questionnaire' => (string) ($record['questionnaireUrl'] ?? ''),
        'status'        => (string) $record['status'],
        'subject'       => $patientReference,
        'encounter'     => ['reference' => 'Encounter/' . ($record['encounterIhs'] ?? '')],
        'authored'      => questionnaireResponseResumeFhirDateTime($record['authored'] ?? null),
    ];
    $practitioner = trim((string) ($record['id_practitioner'] ?? '')) !== ''
        ? ['reference' => 'Practitioner/' . $record['id_practitioner'], 'display' => (string) $record['personelName']]
        : null;
    if (!empty($record['medicalPersonelId']) && $practitioner !== null) {
        $resource['author'] = $practitioner;
    }
    // Sumber jawaban: Patient (default) atau Practitioner; RelatedPerson belum punya resource sehingga tidak dikirim
    if ((string) $record['sourceType'] === 'Patient') {
        $resource['source'] = $patientReference;
    } elseif ((string) $record['sourceType'] === 'Practitioner' && $practitioner !== null) {
        $resource['source'] = $practitioner;
    }
    $resource['item'] = questionnaireResponseResumeFhirItems(questionnaireResponseResumeItemTree($items), $answersByItem);
    return $resource;
}

// ---------- Token, base URL, dan organisasi dari kredensial SATUSEHAT aktif ----------
function questionnaireResponseResumeSatusehatContext(): array
{
    global $Conn;
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[Questionnaire Response Resume SATUSEHAT] Token generation failed.');
        throw new UnexpectedValueException('SATUSEHAT is unavailable. Check its active credentials.');
    }
    $organizationStmt = $Conn->prepare('SELECT organizationId FROM satusehat WHERE credentialId = :id LIMIT 1');
    $organizationStmt->execute([':id' => (int) ($tokenResult['credentialId'] ?? 0)]);
    $context = [
        'organizationId' => trim((string) $organizationStmt->fetchColumn()),
        'baseUrl'        => rtrim((string) ($tokenResult['baseUrl'] ?? ''), '/'),
        'token'          => (string) ($tokenResult['token'] ?? ''),
    ];
    if ($context['baseUrl'] === '' || $context['token'] === '') {
        throw new UnexpectedValueException('SATUSEHAT is unavailable. Check its active credentials.');
    }
    return $context;
}

// ---------- Permintaan HTTP ke /fhir-r4/v1/QuestionnaireResponse. Mengembalikan [kode HTTP, body JSON, body mentah] ----------
function questionnaireResponseResumeSatusehatRequest(array $context, string $method, string $path = '', ?array $body = null): array
{
    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $context['baseUrl'] . '/fhir-r4/v1/QuestionnaireResponse' . $path,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $context['token'],
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    unset($curl);

    if ($response === false) {
        error_log('[Questionnaire Response Resume SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('[Questionnaire Response Resume SATUSEHAT] ' . $method . ' ' . $path . ' HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    }
    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : [], (string) $response];
}

// ---------- Respons SATUSEHAT apa adanya untuk ditampilkan (JSON rapi, atau teks mentah) ----------
function questionnaireResponseResumeRawResponse(array $body, string $raw): string
{
    if ($body) {
        return (string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $raw = trim($raw);
    return $raw !== '' ? mb_substr($raw, 0, 5000, 'UTF-8') : '(empty response body)';
}

// ---------- Pesan singkat dari OperationOutcome / fault SATUSEHAT ----------
function questionnaireResponseResumeErrorMessage(int $httpCode, array $body): string
{
    $detail = '';
    if (!empty($body['issue'][0]) && is_array($body['issue'][0])) {
        $issue = $body['issue'][0];
        $detail = (string) ($issue['details']['text'] ?? $issue['diagnostics'] ?? $issue['code'] ?? '');
    } elseif (!empty($body['fault']['faultstring'])) {
        $detail = (string) $body['fault']['faultstring'];
    }
    return 'SATUSEHAT rejected the request (HTTP ' . $httpCode . ')' . ($detail !== '' ? ': ' . mb_substr($detail, 0, 200) : '.');
}

// ---------- Kirim questionnaire response (POST baru atau PUT bila sudah memiliki ID) ----------
// Mengembalikan ['ok' => bool, 'id' => string, 'message' => string, 'http_code' => int, 'response' => string, 'missing' => array].
function questionnaireResponseResumeSend(int $id): array
{
    global $Conn;
    $record = questionnaireResponseResumeGetRecord($id);
    if (!$record) {
        return ['ok' => false, 'message' => 'The questionnaire response record was not found.'];
    }
    $items = questionnaireResponseResumeItems((int) $record['id_questionnaire']);
    $answersByItem = questionnaireResponseResumeAnswers($id);
    $missing = questionnaireResponseResumeMissing($record, $items, $answersByItem);
    if ($missing) {
        return ['ok' => false, 'message' => 'The data is not complete for SATUSEHAT.', 'missing' => $missing];
    }
    try {
        $context = questionnaireResponseResumeSatusehatContext();
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }

    $resource = questionnaireResponseResumeResource($record, $items, $answersByItem);
    $existingId = trim((string) ($record['SatuSehatCode'] ?? ''));
    $path = '';
    if ($existingId !== '') {
        $resource = ['resourceType' => 'QuestionnaireResponse', 'id' => $existingId] + $resource;
        $path = '/' . rawurlencode($existingId);
    }
    try {
        [$httpCode, $body, $raw] = questionnaireResponseResumeSatusehatRequest($context, $existingId !== '' ? 'PUT' : 'POST', $path, $resource);
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if (($httpCode !== 200 && $httpCode !== 201) || ($body['resourceType'] ?? '') !== 'QuestionnaireResponse' || empty($body['id'])) {
        return [
            'ok'        => false,
            'message'   => questionnaireResponseResumeErrorMessage($httpCode, $body),
            'http_code' => $httpCode,
            'response'  => questionnaireResponseResumeRawResponse($body, $raw),
        ];
    }
    $satusehatId = mb_substr((string) $body['id'], 0, 255, 'UTF-8');
    $Conn->prepare('UPDATE questionnaire_response SET SatuSehatCode = :code WHERE id_questionnaire_response = :id')
        ->execute([':code' => $satusehatId, ':id' => $id]);
    return ['ok' => true, 'id' => $satusehatId];
}

// ====================================================================
// RENDER FRAGMEN
// ====================================================================

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function questionnaireResponseResumeRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . questionnaireResponseResumeEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function questionnaireResponseResumeRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . questionnaireResponseResumeEscape($title) . '</h6>';
}

// ---------- Informasi pasien ----------
function questionnaireResponseResumeRenderPatient(array $data): void
{
    questionnaireResponseResumeRenderSection('Informasi Pasien');
    questionnaireResponseResumeRenderRows([
        'No.RM'         => questionnaireResponseResumeText($data['noMedicalRecord']),
        'ID IHS Pasien' => questionnaireResponseResumeText($data['patientIhs']),
        'NIK'           => questionnaireResponseResumeText($data['patientNik']),
        'Nama Pasien'   => questionnaireResponseResumeText($data['patientName']),
        'Gender'        => questionnaireResponseResumeEscape(questionnaireResponseResumeGenderLabel($data['patientGender'])),
        'Tanggal Lahir' => questionnaireResponseResumeEscape(questionnaireResponseResumeFormatDay($data['patientBirthDate'])),
    ]);
}

// ---------- Informasi kunjungan ----------
function questionnaireResponseResumeRenderEncounter(array $data): void
{
    questionnaireResponseResumeRenderSection('Informasi Kunjungan');
    questionnaireResponseResumeRenderRows([
        'Kode Kunjungan'    => questionnaireResponseResumeText($data['EncounterCode']),
        'ID Encounter'      => questionnaireResponseResumeText($data['encounterIhs']),
        'Tanggal Kunjungan' => questionnaireResponseResumeEscape(questionnaireResponseResumeFormatDate($data['registrationDatetime'])),
        'Tujuan Kunjungan'  => questionnaireResponseResumeEscape(questionnaireResponseResumeDestinationLabel($data['destination'])),
        'Poliklinik'        => questionnaireResponseResumeText($data['polyclinicName']),
        'Status Kunjungan'  => questionnaireResponseResumeText($data['encounterStatus']),
    ]);
}

// ---------- Informasi tenaga kesehatan ----------
function questionnaireResponseResumeRenderPersonel(array $data): void
{
    questionnaireResponseResumeRenderSection('Informasi Tenaga Kesehatan');
    if (empty($data['medicalPersonelId']) && trim((string) $data['medicalPersonelName']) === '') {
        questionnaireResponseResumeRenderRows(['Nama' => '-']);
        return;
    }
    $name = questionnaireResponseResumeText($data['personelName']);
    if (empty($data['medicalPersonelId'])) {
        $name .= ' <small class="text-muted">(data tenaga kesehatan sudah tidak ada; nama dari data pengisian)</small>';
    } elseif ((int) ($data['personelStatus'] ?? 1) === 0) {
        $name .= ' <span class="badge text-bg-danger">Dihapus</span>';
    }
    questionnaireResponseResumeRenderRows([
        'Nama'            => $name,
        'Kategori'        => questionnaireResponseResumeText($data['medicalPersonelCategory']),
        'NIK'             => questionnaireResponseResumeEscape(questionnaireResponseResumeMaskNik($data['personelNik'])),
        'ID Practitioner' => questionnaireResponseResumeText($data['id_practitioner']),
    ]);
}

// ---------- Informasi kuesioner dan pengisian ----------
function questionnaireResponseResumeRenderResponse(array $data): void
{
    questionnaireResponseResumeRenderSection('Informasi Kuesioner');
    questionnaireResponseResumeRenderRows([
        'Judul'  => questionnaireResponseResumeText($data['questionnaireTitle']),
        'Kode'   => questionnaireResponseResumeText($data['questionnaireCode']),
        'Sumber' => questionnaireResponseResumeQuestionnaireSourceBadge($data['questionnaireSource']),
        'URL'    => questionnaireResponseResumeText($data['questionnaireUrl']),
        'Versi'  => questionnaireResponseResumeText($data['questionnaireVersion']),
    ]);
    questionnaireResponseResumeRenderSection('Informasi Pengisian');
    questionnaireResponseResumeRenderRows([
        'Kode Pengisian'              => questionnaireResponseResumeText($data['QuestionnaireResponseCode']),
        'Status'                      => questionnaireResponseResumeStatusBadge($data['status']),
        'Sumber Jawaban'              => questionnaireResponseResumeEscape(questionnaireResponseResumeSourceTypeLabel($data['sourceType'])),
        'Waktu Pengisian'             => questionnaireResponseResumeEscape(questionnaireResponseResumeFormatDate($data['authored'])),
        'Catatan'                     => nl2br(questionnaireResponseResumeText($data['note'])),
        'ID Questionnaire Response'   => questionnaireResponseResumeSatusehatId($data['SatuSehatCode']),
    ]);
}

// ---------- Teks tampilan satu baris jawaban ----------
function questionnaireResponseResumeAnswerText(array $answer, array $optionsByItem = []): string
{
    switch ((string) $answer['valueType']) {
        case 'boolean':
            return (int) $answer['valueBoolean'] === 1 ? 'Ya' : 'Tidak';
        case 'integer':
            return (string) $answer['valueInteger'];
        case 'decimal':
            return questionnaireResponseResumeNumber($answer['valueDecimal']);
        case 'date':
            return questionnaireResponseResumeFormatDay($answer['valueDate']);
        case 'dateTime':
            return questionnaireResponseResumeFormatDate($answer['valueDateTime']);
        case 'time':
            return substr((string) $answer['valueTime'], 0, 5);
        case 'coding':
            $label = (string) $answer['valueCodingDisplay'];
            foreach ($optionsByItem[(int) $answer['id_questionnaire_item']] ?? [] as $option) {
                if ($option['optionCode'] === $answer['valueCodingCode'] && trim((string) ($option['optionLabel'] ?? '')) !== '') {
                    $label = (string) $option['optionLabel'];
                }
            }
            return $label . ' (' . $answer['valueCodingCode'] . ')';
        case 'quantity':
            return trim(questionnaireResponseResumeNumber($answer['valueQuantity']) . ' ' . ($answer['valueQuantityUnit'] ?? ''));
        case 'reference':
            return (string) $answer['valueReference'];
        default:
            return (string) $answer['valueString'];
    }
}

// ---------- Jawaban bertingkat (read-only) ----------
function questionnaireResponseResumeRenderAnswerTree(array $tree, array $answersByItem, array $optionsByItem, int $parentId = 0): void
{
    if (empty($tree[$parentId])) {
        return;
    }
    echo '<ul class="list-group qr-resume-answer-tree' . ($parentId > 0 ? ' qr-resume-answer-tree-child' : '') . '">';
    foreach ($tree[$parentId] as $item) {
        $itemId = (int) $item['id_questionnaire_item'];
        $type = (string) $item['itemType'];
        echo '<li class="list-group-item">';
        echo '<div><code>' . questionnaireResponseResumeEscape($item['linkId']) . '</code> '
            . ($type === 'group' ? '<b>' . questionnaireResponseResumeEscape($item['itemText']) . '</b>' : questionnaireResponseResumeEscape($item['itemText']))
            . ((int) $item['isRequired'] === 1 ? ' <span class="text-danger">*</span>' : '') . '</div>';
        if (!in_array($type, questionnaireResponseResumeNonAnswerTypes(), true)) {
            $texts = [];
            foreach ($answersByItem[$itemId] ?? [] as $answer) {
                $texts[] = questionnaireResponseResumeEscape(questionnaireResponseResumeAnswerText($answer, $optionsByItem));
            }
            echo '<div class="small mt-1">' . ($texts ? '<span class="text-success">' . implode('<br>', $texts) . '</span>' : '<span class="text-muted">Tidak dijawab</span>') . '</div>';
        }
        questionnaireResponseResumeRenderAnswerTree($tree, $answersByItem, $optionsByItem, $itemId);
        echo '</li>';
    }
    echo '</ul>';
}

// ---------- Metadata ----------
function questionnaireResponseResumeRenderMetadata(array $data): void
{
    questionnaireResponseResumeRenderSection('Metadata');
    questionnaireResponseResumeRenderRows([
        'Dibuat' => questionnaireResponseResumeEscape(questionnaireResponseResumeFormatDate($data['CreateAt']) . ' oleh ' . questionnaireResponseResumeFormatUser($data['createByName'], $data['CreateBy'])),
        'Diubah' => questionnaireResponseResumeEscape(questionnaireResponseResumeFormatDate($data['UpdateAt']) . ' oleh ' . questionnaireResponseResumeFormatUser($data['updateByName'], $data['UpdateBy'])),
    ]);
}
