<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');
date_default_timezone_set('UTC');

$respond = static function (string $status, string $message, array $data = [], int $httpCode = 200): void {
    http_response_code($httpCode);
    echo json_encode(['status' => $status, 'message' => $message, 'data' => $data]);
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    $respond('error', 'Metode request tidak diizinkan.', [], 405);
}

try {
    require_once __DIR__ . '/../../_Config/Connection.php';

    // Batasi endpoint dashboard pada sesi akun yang masih berlaku.
    $accountId = filter_var($_COOKIE['accountId'] ?? '', FILTER_VALIDATE_INT);
    $accountToken = trim((string) ($_COOKIE['account_token'] ?? ''));
    if ($accountId === false || $accountId === null || $accountId < 1 || $accountToken === '') {
        $respond('error', 'Sesi login tidak valid. Silakan login kembali.', [], 401);
    }
    $sessionStmt = $Conn->prepare(
        'SELECT id_account_token
         FROM account_token
         WHERE accountId = :accountId
           AND account_token = :accountToken
           AND datetime_expired >= :nowUtc
         LIMIT 1'
    );
    $sessionStmt->execute([
        ':accountId' => $accountId,
        ':accountToken' => $accountToken,
        ':nowUtc' => gmdate('Y-m-d H:i:s'),
    ]);
    if (!$sessionStmt->fetch(PDO::FETCH_ASSOC)) {
        $respond('error', 'Sesi login sudah berakhir. Silakan login kembali.', [], 401);
    }

    $year = (int) gmdate('Y');
    $yearStart = sprintf('%04d-01-01 00:00:00', $year);
    $nextYearStart = sprintf('%04d-01-01 00:00:00', $year + 1);

    // Ambil identitas rumah sakit dan gunakan nilai aman jika belum dikonfigurasi.
    $settingStmt = $Conn->prepare(
        'SELECT base_url, hospital_name, hospital_address, hospital_contact, hospital_email, logo_square
         FROM setting WHERE status = :status ORDER BY id_setting DESC LIMIT 1'
    );
    $settingStmt->execute([':status' => 1]);
    $hospital = $settingStmt->fetch(PDO::FETCH_ASSOC) ?: [
        'base_url' => '',
        'hospital_name' => 'Nama fasilitas kesehatan belum diatur',
        'hospital_address' => '',
        'hospital_contact' => '',
        'hospital_email' => '',
        'logo_square' => 'Default.png',
    ];
    $logoFile = basename(trim((string) ($hospital['logo_square'] ?? '')));
    $logoPath = __DIR__ . '/../../Storage/Img/logo/' . $logoFile;
    $hospital['logoUrl'] = $logoFile !== '' && is_file($logoPath)
        ? 'Storage/Img/logo/' . rawurlencode($logoFile)
        : 'Storage/Img/logo/Default.png';

    // Hitung total data untuk empat kartu ringkasan dashboard.
    $stats = [
        'patients' => (int) $Conn->query('SELECT COUNT(*) FROM patient')->fetchColumn(),
        'encounters' => (int) $Conn->query('SELECT COUNT(*) FROM encounter')->fetchColumn(),
        'medications' => (int) $Conn->query("SELECT COUNT(*) FROM medication WHERE medicationStatus <> 'Deleted'")->fetchColumn(),
        'medicalPersonnel' => (int) $Conn->query('SELECT COUNT(*) FROM medical_personel WHERE status = 1')->fetchColumn(),
    ];

    // Siapkan dua belas bulan dan hitung kunjungan tahun berjalan.
    $monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $monthlyVisits = array_fill(1, 12, 0);
    $monthlyStmt = $Conn->prepare(
        "SELECT MONTH(registrationDatetime) AS month_number, COUNT(*) AS total
         FROM encounter
         WHERE registrationDatetime >= :yearStart
           AND registrationDatetime < :nextYearStart
           AND status NOT IN ('cancelled', 'entered-in-error')
         GROUP BY MONTH(registrationDatetime)"
    );
    $monthlyStmt->execute([':yearStart' => $yearStart, ':nextYearStart' => $nextYearStart]);
    foreach ($monthlyStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $monthlyVisits[(int) $row['month_number']] = (int) $row['total'];
    }

    // Ambil lima kunjungan terbaru beserta pasien, poliklinik, dan dokter penanggung jawab.
    $recentStmt = $Conn->prepare(
        "SELECT e.encounterId, e.EncounterCode, e.registrationDatetime, e.status,
                p.name AS patientName, pc.polyclinicName AS polyclinicName, doctor.doctorName
         FROM encounter AS e
         INNER JOIN patient AS p ON p.patientId = e.patientId
         LEFT JOIN polyclinic AS pc ON pc.polyclinicId = e.polyclinicId
         LEFT JOIN (
             SELECT ep.encounterId, MAX(mp.name) AS doctorName
             FROM encounter_performer AS ep
             INNER JOIN medical_personel AS mp ON mp.medicalPersonelId = ep.medicalPersonelId
             WHERE ep.performerType = 'ATND'
             GROUP BY ep.encounterId
         ) AS doctor ON doctor.encounterId = e.encounterId
         ORDER BY e.registrationDatetime DESC, e.encounterId DESC
         LIMIT 5"
    );
    $recentStmt->execute();
    $recentVisits = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($recentVisits as &$visit) {
        if (!empty($visit['registrationDatetime'])) {
            $visitDate = new DateTimeImmutable((string) $visit['registrationDatetime'], new DateTimeZone('UTC'));
            $visit['registrationDateLabel'] = $visitDate->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i');
        } else {
            $visit['registrationDateLabel'] = '-';
        }
        $visit['patientName'] = (string) ($visit['patientName'] ?? 'Pasien tidak diketahui');
        $visit['polyclinicName'] = (string) ($visit['polyclinicName'] ?? 'Poliklinik belum ditentukan');
        $visit['doctorName'] = (string) ($visit['doctorName'] ?? 'Dokter belum ditentukan');
    }
    unset($visit);

    // Pilih lima poliklinik dengan kunjungan terbanyak pada tahun berjalan.
    $clinicStmt = $Conn->prepare(
        "SELECT pc.polyclinicId, pc.polyclinicName AS name, COUNT(*) AS total
         FROM encounter AS e
         INNER JOIN polyclinic AS pc ON pc.polyclinicId = e.polyclinicId
         WHERE e.registrationDatetime >= :yearStart
           AND e.registrationDatetime < :nextYearStart
           AND e.status NOT IN ('cancelled', 'entered-in-error')
         GROUP BY pc.polyclinicId, pc.polyclinicName
         ORDER BY total DESC, pc.polyclinicName ASC
         LIMIT 5"
    );
    $clinicStmt->execute([':yearStart' => $yearStart, ':nextYearStart' => $nextYearStart]);
    $topClinics = $clinicStmt->fetchAll(PDO::FETCH_ASSOC);
    $clinicSeries = [];
    foreach ($topClinics as $clinic) {
        $clinicMonthly = array_fill(1, 12, 0);
        $clinicMonthlyStmt = $Conn->prepare(
            "SELECT MONTH(registrationDatetime) AS month_number, COUNT(*) AS total
             FROM encounter
             WHERE polyclinicId = :polyclinicId
               AND registrationDatetime >= :yearStart
               AND registrationDatetime < :nextYearStart
               AND status NOT IN ('cancelled', 'entered-in-error')
             GROUP BY MONTH(registrationDatetime)"
        );
        $clinicMonthlyStmt->execute([
            ':polyclinicId' => $clinic['polyclinicId'],
            ':yearStart' => $yearStart,
            ':nextYearStart' => $nextYearStart,
        ]);
        foreach ($clinicMonthlyStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $clinicMonthly[(int) $row['month_number']] = (int) $row['total'];
        }
        $clinicSeries[] = [
            'name' => (string) $clinic['name'],
            'total' => (int) $clinic['total'],
            'data' => array_values($clinicMonthly),
        ];
    }

    // Pilih lima dokter tersibuk, lalu hitung kunjungan bulanan untuk grafik garis.
    $doctorStmt = $Conn->prepare(
        "SELECT mp.medicalPersonelId, mp.name, COUNT(DISTINCT e.encounterId) AS total
         FROM encounter_performer AS ep
         INNER JOIN encounter AS e ON e.encounterId = ep.encounterId
         INNER JOIN medical_personel AS mp ON mp.medicalPersonelId = ep.medicalPersonelId
         WHERE ep.performerType = 'ATND'
           AND mp.status = 1
           AND mp.medicalPersonelCategory LIKE 'Dokter%'
           AND e.registrationDatetime >= :yearStart
           AND e.registrationDatetime < :nextYearStart
           AND e.status NOT IN ('cancelled', 'entered-in-error')
         GROUP BY mp.medicalPersonelId, mp.name
         ORDER BY total DESC, mp.name ASC
         LIMIT 5"
    );
    $doctorStmt->execute([':yearStart' => $yearStart, ':nextYearStart' => $nextYearStart]);
    $topDoctors = $doctorStmt->fetchAll(PDO::FETCH_ASSOC);
    $doctorSeries = [];
    foreach ($topDoctors as $doctor) {
        $doctorMonthly = array_fill(1, 12, 0);
        $doctorMonthlyStmt = $Conn->prepare(
            "SELECT MONTH(e.registrationDatetime) AS month_number,
                    COUNT(DISTINCT e.encounterId) AS total
             FROM encounter_performer AS ep
             INNER JOIN encounter AS e ON e.encounterId = ep.encounterId
             WHERE ep.medicalPersonelId = :medicalPersonelId
               AND ep.performerType = 'ATND'
               AND e.registrationDatetime >= :yearStart
               AND e.registrationDatetime < :nextYearStart
               AND e.status NOT IN ('cancelled', 'entered-in-error')
             GROUP BY MONTH(e.registrationDatetime)"
        );
        $doctorMonthlyStmt->execute([
            ':medicalPersonelId' => $doctor['medicalPersonelId'],
            ':yearStart' => $yearStart,
            ':nextYearStart' => $nextYearStart,
        ]);
        foreach ($doctorMonthlyStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $doctorMonthly[(int) $row['month_number']] = (int) $row['total'];
        }
        $doctorSeries[] = [
            'name' => (string) $doctor['name'],
            'total' => (int) $doctor['total'],
            'data' => array_values($doctorMonthly),
        ];
    }

    $respond('success', 'Data dashboard berhasil dimuat.', [
        'year' => $year,
        'hospital' => $hospital,
        'stats' => $stats,
        'monthlyVisits' => [
            'labels' => $monthLabels,
            'values' => array_values($monthlyVisits),
        ],
        'recentVisits' => $recentVisits,
        'clinicSeries' => $clinicSeries,
        'doctorSeries' => $doctorSeries,
    ]);
} catch (Throwable $exception) {
    error_log('[Dashboard/GetDashboard] ' . $exception->getMessage());
    $respond('error', 'Data dashboard gagal dimuat.', [], 500);
}
