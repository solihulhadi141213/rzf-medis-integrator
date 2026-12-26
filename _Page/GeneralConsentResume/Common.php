<?php
/**
 * Common.php
 * Helper fitur General Consent (tabel `general_consent`): satu kunjungan memiliki satu dokumen persetujuan umum.
 * Helper pasien dan kunjungan (escape, JSON, format tanggal, usia, tujuan, status) dipakai ulang dari fitur Kunjungan dan Pasien.
 */

require_once __DIR__ . '/../Kunjungan/Common.php';

// ====================================================================
// DAFTAR PILIHAN DAN ISI DOKUMEN
// ====================================================================

// ---------- Pihak pemberi pernyataan (enum penandatangan_tipe) ----------
function consentSignerTypes(): array
{
    return ['Pasien', 'Keluarga', 'Penanggung Jawab'];
}

// ---------- Aturan kebijakan (enum policy_rule => keterangan sesuai komentar skema) ----------
function consentPolicyRules(): array
{
    return [
        'opt-in'  => 'Opt-in: pasien dianggap BELUM menyetujui sampai pasien memberikan persetujuan secara eksplisit.',
        'opt-out' => 'Opt-out: pasien dianggap MENYETUJUI secara default, kecuali pasien menolak.',
    ];
}

// ---------- Butir pernyataan pasien (sesuai komentar kolom pernyataan_pasien) ----------
function consentStatements(): array
{
    return [
        'Saya menyetujui untuk mendapatkan pelayanan kesehatan di rumah sakit.',
        'Saya bersedia memberikan informasi kesehatan yang benar dan lengkap.',
        'Saya memahami hak dan kewajiban sebagai pasien selama mendapatkan pelayanan kesehatan.',
        'Saya memberikan persetujuan penggunaan data medis untuk kepentingan pelayanan kesehatan sesuai ketentuan yang berlaku.',
        'Saya memahami bahwa persetujuan tindakan medis tertentu akan dimintakan secara terpisah.',
    ];
}

// ---------- Metode consent: fitur ini memakai tanda tangan digital ----------
function consentMethod(): string
{
    return 'Digital';
}

// ====================================================================
// HELPER UMUM (CSRF, INPUT, TAMPILAN)
// ====================================================================

function consentCsrfToken(): string
{
    if (empty($_SESSION['csrf_general_consent'])) {
        $_SESSION['csrf_general_consent'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_general_consent'];
}

function consentRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_general_consent'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        patientJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

function consentPostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

function consentInput(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function consentTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $shown = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . patientEscape($text) . '">' . patientEscape($shown) . '</span>';
}

function consentText($value): string
{
    $text = trim((string) ($value ?? ''));
    return patientEscape($text !== '' ? $text : '-');
}

function consentStatusBadge($status): string
{
    if ($status === null || $status === '') {
        return '-';
    }
    return (int) $status === 1
        ? '<span class="badge text-bg-success">Active</span>'
        : '<span class="badge text-bg-secondary">Inactive</span>';
}

function consentPolicyLabel($rule): string
{
    return consentPolicyRules()[(string) $rule] ?? (string) $rule;
}

function consentDestinationText($code): string
{
    $item = encounterDestinations()[(string) $code] ?? null;
    return $item ? $code . ' - ' . $item[0] : '-';
}

// ---------- Daftar pernyataan tersimpan (JSON) ----------
function consentStoredStatements($json): array
{
    $items = json_decode((string) ($json ?? ''), true);
    return is_array($items) ? array_values(array_filter($items, 'is_string')) : [];
}

// ---------- Tanda tangan: hanya data URL PNG yang valid yang ditampilkan ----------
function consentSignatureImage($dataUrl, string $alt): string
{
    $dataUrl = (string) ($dataUrl ?? '');
    if (!preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $dataUrl)) {
        return '';
    }
    return '<img src="' . patientEscape($dataUrl) . '" alt="' . patientEscape($alt) . '" class="gc-signature-image">';
}

// ---------- Validasi tanda tangan dari pad: data URL PNG maksimal 500 KB ----------
// Mengembalikan data URL bila valid, null bila kosong; melempar InvalidArgumentException bila tidak valid.
function consentValidateSignature(string $value, string $label): ?string
{
    if ($value === '') {
        return null;
    }
    $prefix = 'data:image/png;base64,';
    if (strncmp($value, $prefix, strlen($prefix)) !== 0) {
        throw new InvalidArgumentException($label . ' signature must be a PNG image.');
    }
    $binary = base64_decode(substr($value, strlen($prefix)), true);
    if ($binary === false || strlen($binary) < 8 || substr($binary, 0, 8) !== "\x89PNG\r\n\x1a\n") {
        throw new InvalidArgumentException($label . ' signature is not a valid PNG image.');
    }
    if (strlen($binary) > 500 * 1024) {
        throw new InvalidArgumentException($label . ' signature must not exceed 500 KB.');
    }
    $size = @getimagesizefromstring($binary);
    if ($size === false || ($size['mime'] ?? '') !== 'image/png') {
        throw new InvalidArgumentException($label . ' signature is not a valid PNG image.');
    }
    return $prefix . base64_encode($binary);
}

// ---------- Baris label/nilai dan judul segmen ----------
function consentRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . patientEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

function consentRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . patientEscape($title) . '</h6>';
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- Kunjungan beserta pasien (untuk form buat) ----------
function consentGetEncounter(int $encounterId): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT e.encounterId, e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination,
                p.patientId, p.noMedicalRecord, p.name AS patientName, p.nik AS patientNik
         FROM encounter e
         INNER JOIN patient p ON p.patientId = e.patientId
         WHERE e.encounterId = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $encounterId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Satu dokumen consent beserta pasien dan kunjungan ----------
function consentGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT gc.*,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate, p.medicalRecordStatus,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination
         FROM general_consent gc
         INNER JOIN patient p ON p.patientId = gc.patientId
         INNER JOIN encounter e ON e.encounterId = gc.encounterId
         WHERE gc.id_general_consent = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Mengambil dokumen untuk fragmen HTML, berhenti bila tidak valid ----------
function consentLoadForFragment(string $feature): array
{
    if (!patientHasAccess($feature)) {
        echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }
    $id = consentPostId('id_general_consent');
    $record = null;
    try {
        $record = $id > 0 ? consentGetRecord($id) : null;
    } catch (Throwable $exception) {
        error_log('[General Consent fragment] ' . $exception->getMessage());
    }
    if (!$record) {
        echo '<div class="alert alert-danger mb-0">Dokumen General Consent tidak ditemukan.</div>';
        exit;
    }
    return $record;
}

// ---------- Petugas login: nama akun dan NIK tenaga medis yang terhubung ke akun ----------
function consentCurrentOfficer(): array
{
    global $Conn, $SessionIdAkses;
    $accountId = (int) ($SessionIdAkses ?? 0);
    $officer = ['id' => $accountId, 'name' => '', 'nik' => ''];
    if ($accountId < 1) {
        return $officer;
    }
    $stmt = $Conn->prepare(
        'SELECT a.name, (SELECT m.nik FROM medical_personel m WHERE m.accountId = a.accountId ORDER BY m.status DESC, m.medicalPersonelId ASC LIMIT 1) AS nik
         FROM account a WHERE a.accountId = :id LIMIT 1'
    );
    $stmt->execute([':id' => $accountId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $officer['name'] = (string) $row['name'];
        $officer['nik']  = (string) ($row['nik'] ?? '');
    }
    return $officer;
}

// ====================================================================
// RENDER SEGMEN DETAIL (DIPAKAI DETAIL, LENGKAPI, DAN CETAK)
// ====================================================================

// ---------- Segmen informasi pasien, kunjungan, dan consent ----------
function consentRenderInformation(array $data): void
{
    consentRenderSection('Informasi Pasien');
    consentRenderRows([
        'No.RM'            => consentText($data['noMedicalRecord']),
        'ID IHS'           => consentText($data['patientIhs']),
        'NIK'              => consentText($data['patientNik']),
        'Nama Pasien'      => consentText($data['patientName']),
        'Gender'           => patientEscape(patientGenderLabel($data['patientGender'])),
        'Usia Sekarang'    => patientEscape(patientAge($data['patientBirthDate'])),
        'Usia Saat Datang' => patientEscape(encounterAgeAt($data['patientBirthDate'], $data['registrationDatetime'])),
        'Status'           => consentText($data['medicalRecordStatus']),
    ]);

    consentRenderSection('Informasi Kunjungan');
    consentRenderRows([
        'Kode Kunjungan'    => consentText($data['EncounterCode']),
        'ID Encounter'      => consentText($data['encounterIhs']),
        'Tanggal Kunjungan' => patientEscape(patientFormatDateTime($data['registrationDatetime'], 'd/m/Y H:i T')),
        'Tujuan Kunjungan'  => patientEscape(consentDestinationText($data['destination'])),
    ]);

    $statements = '<ol class="mb-0 ps-3">';
    foreach (consentStoredStatements($data['pernyataan_pasien']) as $statement) {
        $statements .= '<li>' . patientEscape($statement) . '</li>';
    }
    $statements .= '</ol>';
    consentRenderSection('Informasi Consent');
    consentRenderRows([
        'Metode'            => consentText($data['metode_consent']),
        'ID Consent'        => consentText($data['id_consent']),
        'Aturan Kebijakan'  => patientEscape(consentPolicyLabel($data['policy_rule'])),
        'Pernyataan Pasien' => $statements,
        'Status'            => consentStatusBadge($data['status']),
        'Tanggal Dokumen'   => patientEscape(patientFormatDateTime($data['datetime_create'], 'd/m/Y H:i T')),
    ]);
}

// ---------- Segmen petugas dan pihak pasien; pad tanda tangan bila $withPad dan belum ditandatangani ----------
function consentRenderSigners(array $data, bool $withPad): void
{
    $signature = static function (string $field, string $label, string $padName) use ($data, $withPad): string {
        $image = consentSignatureImage($data[$field] ?? '', 'Tanda tangan ' . $label);
        if ($image !== '') {
            return '<div class="gc-signature-box gc-signature-box-filled">' . $image . '</div>';
        }
        if (!$withPad) {
            return '<span class="text-muted">Belum ditandatangani</span>';
        }
        return '<div class="gc-signature-wrap" data-target="' . $padName . '">'
            . '<canvas class="gc-signature-pad" aria-label="Kotak tanda tangan ' . patientEscape($label) . '"></canvas>'
            . '<input type="hidden" name="' . $padName . '" value="">'
            . '<div class="d-flex justify-content-between align-items-center mt-1">'
            . '<small class="text-muted">Tanda tangani di dalam kotak.</small>'
            . '<button type="button" class="btn btn-sm btn-outline-secondary gc-signature-clear"><i class="bi bi-eraser me-1" aria-hidden="true"></i>Hapus</button>'
            . '</div></div>';
    };

    consentRenderSection('Petugas');
    consentRenderRows([
        'Nama Petugas'  => consentText($data['petugas_edukasi_nama']),
        'NIK Petugas'   => consentText($data['petugas_edukasi_nik']),
        'Tanda Tangan'  => $signature('petugas_edukasi_ttd', 'petugas', 'petugas_edukasi_ttd'),
    ]);

    consentRenderSection('Pihak Pasien');
    consentRenderRows([
        'Tipe Pemberi Pernyataan' => consentText($data['penandatangan_tipe']),
        'Nama Pemberi Pernyataan' => consentText($data['penandatangan_nama']),
        'NIK Pemberi Pernyataan'  => consentText($data['penandatangan_nik']),
        'Tanda Tangan'            => $signature('penandatangan_ttd', 'pemberi pernyataan', 'penandatangan_ttd'),
    ]);
}

// ====================================================================
// SATUSEHAT CONSENT (resource FHIR /fhir-r4/v1/Consent)
// ====================================================================

// ---------- Kode policyRule (v3-ActCode) dari aturan kebijakan ----------
function consentSatusehatAction($rule): string
{
    return ['opt-in' => 'OPTIN', 'opt-out' => 'OPTOUT'][(string) $rule] ?? '';
}

// ---------- Organization ID kredensial SATUSEHAT aktif (tanpa meminta token) ----------
function consentActiveOrganizationId(): string
{
    global $Conn;
    try {
        return trim((string) $Conn->query('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn());
    } catch (Throwable $exception) {
        error_log('[General Consent organization] ' . $exception->getMessage());
        return '';
    }
}

// ---------- Tanggal UTC tersimpan menjadi format FHIR (ISO 8601) ----------
function consentFhirDateTime($utc): string
{
    try {
        return (new DateTimeImmutable((string) $utc, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:sP');
    } catch (Throwable $exception) {
        return '';
    }
}

// ---------- Resource Consent yang dikirim ke SATUSEHAT ----------
// performer dan verification.verifiedWith selalu merujuk ke pasien; nama pemberi pernyataan dicantumkan sebagai display.
// provision.data merujuk ke Encounter kunjungan, karena persetujuan berlaku untuk data pelayanan kunjungan tersebut.
function consentSatusehatResource(array $data, string $organizationId): array
{
    $patient  = 'Patient/' . trim((string) ($data['patientIhs'] ?? ''));
    $org      = 'Organization/' . $organizationId;
    $code     = consentSatusehatAction($data['policy_rule'] ?? '');
    $dateTime = consentFhirDateTime($data['datetime_create'] ?? '');
    $performer = ['reference' => $patient];
    $signerName = trim((string) ($data['penandatangan_nama'] ?? ''));
    if ($signerName !== '') {
        $performer['display'] = $signerName . ' (' . ($data['penandatangan_tipe'] ?? '') . ')';
    }

    return [
        'resourceType' => 'Consent',
        'identifier'   => [[
            'system' => 'http://sys-ids.kemkes.go.id/consent/' . $organizationId,
            'value'  => (string) ($data['id_general_consent'] ?? ''),
        ]],
        'status'       => 'active',
        'scope'        => ['coding' => [[
            'system'  => 'http://terminology.hl7.org/CodeSystem/consentscope',
            'code'    => 'patient-privacy',
            'display' => 'Privacy Consent',
        ]]],
        'category'     => [['coding' => [[
            'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
            'code'    => 'IDSCL',
            'display' => 'information disclosure',
        ]]]],
        'patient'      => ['reference' => $patient],
        'dateTime'     => $dateTime,
        'performer'    => [$performer],
        'organization' => [['reference' => $org]],
        'policy'       => [['uri' => 'http://satusehat.kemkes.go.id/fhir/consent-policy']],
        'verification' => [[
            'verified'         => true,
            'verifiedWith'     => $performer,
            'verificationDate' => $dateTime,
        ]],
        'policyRule'   => ['coding' => [[
            'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
            'code'    => $code,
            'display' => (string) ($data['policy_rule'] ?? ''),
        ]]],
        'provision'    => [
            'type'   => 'permit',
            'period' => ['start' => $dateTime],
            'actor'  => [[
                'role'      => ['coding' => [[
                    'system' => 'http://terminology.hl7.org/CodeSystem/v3-ParticipationType',
                    'code'   => 'CST',
                ]]],
                'reference' => ['reference' => $org],
            ]],
            'action' => [['coding' => [[
                'system' => 'http://terminology.hl7.org/CodeSystem/consentaction',
                'code'   => 'use',
            ]]]],
            'data'   => [[
                'meaning'   => 'related',
                'reference' => ['reference' => 'Encounter/' . trim((string) ($data['encounterIhs'] ?? ''))],
            ]],
        ],
    ];
}

// ---------- Daftar kelengkapan: [label, terpenuhi, petunjuk] ----------
function consentSendChecklist(array $data): array
{
    global $Conn;
    $hasCredential = false;
    try {
        $hasCredential = (bool) $Conn->query('SELECT 1 FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn();
    } catch (Throwable $exception) {
        error_log('[General Consent checklist] ' . $exception->getMessage());
    }
    return [
        ['ID IHS pasien (patient)', trim((string) ($data['patientIhs'] ?? '')) !== '', 'Pasien belum memiliki ID IHS. Lengkapi lewat fitur Pasien atau Encounter Resume.'],
        ['ID Encounter kunjungan (provision.data)', trim((string) ($data['encounterIhs'] ?? '')) !== '', 'Kunjungan belum terkirim ke SATUSEHAT. Kirim lewat fitur Encounter Resume.'],
        ['Aturan kebijakan (policyRule)', consentSatusehatAction($data['policy_rule'] ?? '') !== '', 'Aturan kebijakan dokumen tidak valid.'],
        ['Tanggal dokumen (dateTime)', consentFhirDateTime($data['datetime_create'] ?? '') !== '', 'Tanggal dokumen tidak valid.'],
        ['Tanda tangan petugas', trim((string) ($data['petugas_edukasi_ttd'] ?? '')) !== '', 'Lengkapi tanda tangan petugas lewat tombol Lengkapi.'],
        ['Tanda tangan pemberi pernyataan', trim((string) ($data['penandatangan_ttd'] ?? '')) !== '', 'Lengkapi tanda tangan pemberi pernyataan lewat tombol Lengkapi.'],
        ['Status dokumen Active', (int) ($data['status'] ?? 0) === 1, 'Dokumen berstatus Inactive.'],
        ['Belum memiliki ID Consent', trim((string) ($data['id_consent'] ?? '')) === '', 'Dokumen ini sudah terkirim ke SATUSEHAT.'],
        ['Kredensial SATUSEHAT aktif', $hasCredential, 'Aktifkan kredensial SATUSEHAT pada menu Setting.'],
        ['Organization ID kredensial aktif (organization)', consentActiveOrganizationId() !== '', 'Lengkapi Organization ID pada kredensial SATUSEHAT aktif.'],
    ];
}

// ---------- Pesan kekurangan (kosong bila semua terpenuhi) ----------
function consentMissingMessages(array $checklist): array
{
    $messages = [];
    foreach ($checklist as [$label, $ok, $hint]) {
        if (!$ok) {
            $messages[] = $label . ': ' . $hint;
        }
    }
    return $messages;
}

// ---------- Token, base URL, dan Organization ID kredensial aktif ----------
function consentSatusehatContext(): array
{
    global $Conn;
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[General Consent SATUSEHAT] Token generation failed.');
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

// ---------- Permintaan HTTP ke resource Consent; mengembalikan [kode HTTP, body JSON, body mentah] ----------
function consentSatusehatRequest(array $context, string $method, string $path = '', ?array $body = null): array
{
    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $context['baseUrl'] . '/fhir-r4/v1/Consent' . $path,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $context['token'],
            'Content-Type: application/json',
            'Accept: application/fhir+json',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    unset($curl);

    if ($response === false) {
        error_log('[General Consent SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('[General Consent SATUSEHAT] ' . $method . ' HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    }
    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : [], (string) $response];
}

// ---------- Respons SATUSEHAT apa adanya untuk ditampilkan (JSON rapi, atau teks mentah bila bukan JSON) ----------
function consentSatusehatRawResponse(array $body, string $raw): string
{
    if ($body) {
        return (string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $raw = trim($raw);
    return $raw !== '' ? mb_substr($raw, 0, 5000, 'UTF-8') : '(empty response body)';
}

// ---------- Pesan error dari respons SATUSEHAT (OperationOutcome atau fault) ----------
function consentSatusehatErrorMessage(array $body, int $httpCode): string
{
    foreach (($body['issue'] ?? []) as $issue) {
        $text = is_array($issue) ? ($issue['details']['text'] ?? $issue['diagnostics'] ?? '') : '';
        if (is_string($text) && trim($text) !== '') {
            return 'SATUSEHAT rejected the request: ' . mb_substr(trim($text), 0, 300, 'UTF-8');
        }
    }
    $fault = $body['fault']['faultstring'] ?? '';
    if (is_string($fault) && trim($fault) !== '') {
        return 'SATUSEHAT rejected the request: ' . mb_substr(trim($fault), 0, 300, 'UTF-8');
    }
    return 'SATUSEHAT rejected the request (HTTP ' . $httpCode . ').';
}
