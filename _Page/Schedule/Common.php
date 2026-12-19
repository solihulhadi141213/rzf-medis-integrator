<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk halaman Jadwal Dokter (tabel schedule).
 */

// ---------- Bootstrap ----------
if (ob_get_level() === 0) {
    ob_start();
}
require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ---------- Konstanta ----------
// Urutan kolom hari pada tabel beserta singkatan dan nama Indonesia
const SCHEDULE_DAYS = [
    'Monday'    => ['short' => 'SN', 'label' => 'Senin'],
    'Tuesday'   => ['short' => 'SL', 'label' => 'Selasa'],
    'Wednesday' => ['short' => 'RB', 'label' => 'Rabu'],
    'Thursday'  => ['short' => 'KM', 'label' => 'Kamis'],
    'Friday'    => ['short' => 'JM', 'label' => 'Jumat'],
    'Saturday'  => ['short' => 'SB', 'label' => 'Sabtu'],
    'Sunday'    => ['short' => 'MG', 'label' => 'Minggu'],
];

// ---------- Helper Keamanan dan Output ----------
function scheduleEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function scheduleHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int)$SessionIdAkses, $feature);
}

function scheduleJson(array $payload): void
{
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function scheduleInput(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

// Memotong teks maksimal $max karakter (teks lengkap ditampilkan melalui atribut title)
function scheduleTruncate(string $text, int $max = 30): string
{
    return mb_strlen($text, 'UTF-8') > $max ? mb_substr($text, 0, $max, 'UTF-8') . '…' : $text;
}

// Format jam dari database (HH:MM:SS) menjadi HH:MM
function scheduleTime($value): string
{
    return $value ? substr((string)$value, 0, 5) : '-';
}

function scheduleDayLabel(string $dayName): string
{
    return SCHEDULE_DAYS[$dayName]['label'] ?? $dayName;
}

// ---------- Helper Data ----------
// Mengambil satu jadwal beserta data poliklinik dan dokter (JOIN)
function scheduleGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT s.scheduleId, s.polyclinicId, s.medicalPersonelId, s.dayName, s.timeStart, s.timeFinish,
                s.quotaAssurance, s.quotaGeneral,
                pc.polyclinicCode, pc.polyclinicName,
                mp.medicalPersonelCode, mp.medicalPersonelCategory, mp.name AS doctorName
         FROM schedule AS s
         INNER JOIN polyclinic AS pc ON pc.polyclinicId = s.polyclinicId
         INNER JOIN medical_personel AS mp ON mp.medicalPersonelId = s.medicalPersonelId
         WHERE s.scheduleId = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// Membaca dan memvalidasi input form tambah/edit.
// Mengembalikan ['error' => string] atau ['data' => array] yang siap disimpan.
function scheduleReadForm(): array
{
    global $Conn;

    $polyclinicId = filter_var(scheduleInput('id_poliklinik'), FILTER_VALIDATE_INT);
    $doctorId     = filter_var(scheduleInput('id_dokter'), FILTER_VALIDATE_INT);
    $dayName      = scheduleInput('hari');
    $timeStart    = scheduleInput('jam_mulai');
    $timeFinish   = scheduleInput('jam_selesai');
    $quotaInputs  = [
        'quotaAssurance' => scheduleInput('kuota_asuransi'),
        'quotaGeneral'   => scheduleInput('kuota_umum'),
    ];

    if (!$polyclinicId || $polyclinicId < 1) {
        return ['error' => 'Poliklinik wajib dipilih.'];
    }
    if (!$doctorId || $doctorId < 1) {
        return ['error' => 'Dokter wajib dipilih.'];
    }
    if (!isset(SCHEDULE_DAYS[$dayName])) {
        return ['error' => 'Hari tidak valid.'];
    }

    // Jam harus berformat HH:MM dan jam mulai harus lebih kecil dari jam selesai
    $start  = DateTime::createFromFormat('!H:i', $timeStart);
    $finish = DateTime::createFromFormat('!H:i', $timeFinish);
    if (!$start || $start->format('H:i') !== $timeStart || !$finish || $finish->format('H:i') !== $timeFinish) {
        return ['error' => 'Jam mulai dan jam selesai wajib diisi dengan format yang valid.'];
    }
    if ($timeStart >= $timeFinish) {
        return ['error' => 'Jam mulai harus lebih kecil dari jam selesai.'];
    }

    // Kuota boleh kosong; jika diisi harus bilangan bulat >= 0
    $quotas = [];
    foreach ($quotaInputs as $key => $value) {
        if ($value === '') {
            $quotas[$key] = null;
            continue;
        }
        if (!ctype_digit($value) || (int)$value > 4294967295) {
            return ['error' => 'Kuota harus berupa bilangan bulat 0 atau lebih.'];
        }
        $quotas[$key] = (int)$value;
    }

    // Pastikan poliklinik dan dokter benar-benar ada
    $polyStmt = $Conn->prepare('SELECT 1 FROM polyclinic WHERE polyclinicId = :id LIMIT 1');
    $polyStmt->execute([':id' => $polyclinicId]);
    if (!$polyStmt->fetchColumn()) {
        return ['error' => 'Poliklinik tidak ditemukan.'];
    }
    $doctorStmt = $Conn->prepare("SELECT 1 FROM medical_personel WHERE medicalPersonelId = :id AND medicalPersonelCategory LIKE 'Dokter%' LIMIT 1");
    $doctorStmt->execute([':id' => $doctorId]);
    if (!$doctorStmt->fetchColumn()) {
        return ['error' => 'Dokter tidak ditemukan.'];
    }

    return ['data' => [
        'polyclinicId'   => (int)$polyclinicId,
        'doctorId'       => (int)$doctorId,
        'dayName'        => $dayName,
        'timeStart'      => $timeStart . ':00',
        'timeFinish'     => $timeFinish . ':00',
        'quotaAssurance' => $quotas['quotaAssurance'],
        'quotaGeneral'   => $quotas['quotaGeneral'],
    ]];
}

// Mengecek jadwal dokter yang beririsan pada hari yang sama (di poliklinik mana pun).
// Mengembalikan jadwal yang bentrok atau null jika tidak ada.
function scheduleFindOverlap(array $data, int $exceptId = 0): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT s.timeStart, s.timeFinish, pc.polyclinicName
         FROM schedule AS s
         INNER JOIN polyclinic AS pc ON pc.polyclinicId = s.polyclinicId
         WHERE s.medicalPersonelId = :doctorId
           AND s.dayName = :dayName
           AND s.timeStart < :timeFinish
           AND s.timeFinish > :timeStart
           AND s.scheduleId <> :exceptId
         LIMIT 1'
    );
    $stmt->execute([
        ':doctorId'   => $data['doctorId'],
        ':dayName'    => $data['dayName'],
        ':timeFinish' => $data['timeFinish'],
        ':timeStart'  => $data['timeStart'],
        ':exceptId'   => $exceptId,
    ]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// Menampilkan detail jadwal (dipakai oleh modal detail dan modal hapus)
function scheduleRenderDetail(array $data): void
{
    $sections = [
        'Poliklinik' => [
            'Kode Poliklinik' => $data['polyclinicCode'],
            'Nama Poliklinik' => $data['polyclinicName'],
        ],
        'Dokter' => [
            'Kode Dokter' => $data['medicalPersonelCode'],
            'Kategori'    => $data['medicalPersonelCategory'],
            'Nama Dokter' => $data['doctorName'],
        ],
        'Jadwal' => [
            'Hari'        => scheduleDayLabel((string)$data['dayName']),
            'Jam Mulai'   => scheduleTime($data['timeStart']),
            'Jam Selesai' => scheduleTime($data['timeFinish']),
        ],
        'Kuota Pasien' => [
            'Kuota Asuransi' => $data['quotaAssurance'] ?? '-',
            'Kuota Umum'     => $data['quotaGeneral'] ?? '-',
        ],
    ];

    foreach ($sections as $title => $rows) {
        echo '<h6 class="fw-semibold mt-2 mb-2">' . scheduleEscape($title) . '</h6>';
        foreach ($rows as $label => $value) {
            $text = ($value === null || $value === '') ? '-' : (string)$value;
            echo '<div class="row mb-1">
                <div class="col-sm-4 text-muted">' . scheduleEscape($label) . '</div>
                <div class="col-sm-8">' . scheduleEscape($text) . '</div>
            </div>';
        }
    }
}

// Pesan bentrok jadwal yang mudah dipahami pengguna
function scheduleOverlapMessage(array $overlap, string $dayName): string
{
    return 'Jadwal dokter beririsan dengan jadwal ' . scheduleDayLabel($dayName) . ' '
        . scheduleTime($overlap['timeStart']) . ' - ' . scheduleTime($overlap['timeFinish'])
        . ' di ' . $overlap['polyclinicName'] . '.';
}
