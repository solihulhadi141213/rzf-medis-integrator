<?php
/**
 * TabelSchedule.php
 * Menampilkan baris tabel jadwal dokter. Satu baris = pasangan poliklinik + dokter,
 * kolom SN..MG berisi jam mulai jadwal pada hari tersebut.
 * Baris pertama membawa atribut data-page-count dan data-current-page.
 */

require_once __DIR__ . '/Common.php';

if (!scheduleHasAccess('List Schedule')) {
    echo '<tr><td colspan="10" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Filter (whitelist kolom) ----------
$orderColumns = [
    ''               => 'lastScheduleId',
    'polyclinicName' => 'pc.polyclinicName',
    'doctorName'     => 'mp.name',
];
$searchFields = [
    'polyclinicName' => 'pc.polyclinicName',
    'doctorName'     => 'mp.name',
];

$keywordBy = (string)($_POST['keyword_by'] ?? '');
$keyword   = trim((string)($_POST['keyword'] ?? ''));
$orderBy   = $orderColumns[(string)($_POST['OrderBy'] ?? '')] ?? 'lastScheduleId';
$direction = strtoupper((string)($_POST['ShortBy'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
$limit     = min(500, max(1, (int)($_POST['batas'] ?? 10)));
$page      = max(1, (int)($_POST['page_filter'] ?? 1));

// ---------- Susun WHERE (prepared statement) ----------
$where  = [];
$params = [];
if ($keyword !== '') {
    $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
    if (isset($searchFields[$keywordBy])) {
        $where[] = 'LOWER(' . $searchFields[$keywordBy] . ') LIKE :keyword';
        $params[':keyword'] = $like;
    } else {
        $where[] = '(LOWER(pc.polyclinicName) LIKE :keyword1 OR LOWER(mp.name) LIKE :keyword2)';
        $params[':keyword1'] = $like;
        $params[':keyword2'] = $like;
    }
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$fromSql = ' FROM schedule AS s
             INNER JOIN polyclinic AS pc ON pc.polyclinicId = s.polyclinicId
             INNER JOIN medical_personel AS mp ON mp.medicalPersonelId = s.medicalPersonelId';
$groupSql = ' GROUP BY s.polyclinicId, s.medicalPersonelId, pc.polyclinicName, mp.name';

try {
    // ---------- Hitung Total Pasangan Poliklinik + Dokter ----------
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM (SELECT 1' . $fromSql . $whereSql . $groupSql . ') AS grouped');
    $countStmt->execute($params);
    $total  = (int)$countStmt->fetchColumn();
    $pages  = max(1, (int)ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    // ---------- Ambil Pasangan pada Halaman Aktif ----------
    // Default urutan: jadwal terbaru (scheduleId terbesar) pada setiap pasangan, descending
    $groupStmt = $Conn->prepare(
        'SELECT s.polyclinicId, s.medicalPersonelId, pc.polyclinicName, mp.name AS doctorName,
                MAX(s.scheduleId) AS lastScheduleId'
        . $fromSql . $whereSql . $groupSql
        . ' ORDER BY ' . $orderBy . ' ' . $direction . ', lastScheduleId DESC LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $key => $value) {
        $groupStmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $groupStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $groupStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $groupStmt->execute();
    $groups = $groupStmt->fetchAll(PDO::FETCH_ASSOC);

    $meta = ' data-page-count="' . $pages . '" data-current-page="' . $page . '"';

    if (!$groups) {
        echo '<tr' . $meta . '><td colspan="10" class="text-center text-muted py-4">Data jadwal dokter tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Ambil Seluruh Jadwal untuk Pasangan Tersebut ----------
    $pairSql    = [];
    $pairParams = [];
    foreach ($groups as $index => $group) {
        $pairSql[] = '(polyclinicId = :p' . $index . ' AND medicalPersonelId = :d' . $index . ')';
        $pairParams[':p' . $index] = (int)$group['polyclinicId'];
        $pairParams[':d' . $index] = (int)$group['medicalPersonelId'];
    }
    $scheduleStmt = $Conn->prepare(
        'SELECT scheduleId, polyclinicId, medicalPersonelId, dayName, timeStart, timeFinish
         FROM schedule WHERE ' . implode(' OR ', $pairSql) . ' ORDER BY timeStart ASC'
    );
    $scheduleStmt->execute($pairParams);

    // Peta jadwal: [polyclinicId-medicalPersonelId][dayName] => daftar jadwal
    $cells = [];
    foreach ($scheduleStmt->fetchAll(PDO::FETCH_ASSOC) as $schedule) {
        $cells[$schedule['polyclinicId'] . '-' . $schedule['medicalPersonelId']][$schedule['dayName']][] = $schedule;
    }

    $canCreate = scheduleHasAccess('Create Schedule');
    $canUpdate = scheduleHasAccess('Update Schedule');
    $canDelete = scheduleHasAccess('Delete Schedule');

    // ---------- Render Baris ----------
    foreach ($groups as $index => $group) {
        $key        = $group['polyclinicId'] . '-' . $group['medicalPersonelId'];
        $polyName   = (string)$group['polyclinicName'];
        $doctorName = (string)$group['doctorName'];

        echo '<tr' . ($index === 0 ? $meta : '') . '>';
        echo '<td class="text-center">' . ($offset + $index + 1) . '</td>';
        echo '<td title="' . scheduleEscape($polyName) . '">' . scheduleEscape(scheduleTruncate($polyName)) . '</td>';
        echo '<td title="' . scheduleEscape($doctorName) . '">' . scheduleEscape(scheduleTruncate($doctorName)) . '</td>';

        foreach (SCHEDULE_DAYS as $dayName => $day) {
            echo '<td class="text-center text-nowrap">';
            if (!empty($cells[$key][$dayName])) {
                // Hari yang memiliki jadwal: jam mulai dengan dropdown Detail / Edit / Hapus
                foreach ($cells[$key][$dayName] as $schedule) {
                    $id = (int)$schedule['scheduleId'];
                    echo '<div class="dropdown d-inline-block">
                        <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown"
                            title="' . scheduleEscape($day['label'] . ' ' . scheduleTime($schedule['timeStart']) . ' - ' . scheduleTime($schedule['timeFinish'])) . '">'
                            . scheduleEscape(scheduleTime($schedule['timeStart'])) . '</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a href="#" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</a></li>' .
                            ($canUpdate ? '<li><a href="#" class="dropdown-item modal_edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a></li>' : '') .
                            ($canDelete ? '<li><a href="#" class="dropdown-item text-danger modal_hapus" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</a></li>' : '') .
                        '</ul>
                    </div>';
                }
            } elseif ($canCreate) {
                // Hari kosong: tombol tambah dengan koordinat poliklinik, dokter, dan hari
                echo '<button type="button" class="btn btn-sm btn-outline-primary modal_tambah"
                    data-polyclinic-id="' . (int)$group['polyclinicId'] . '"
                    data-polyclinic-name="' . scheduleEscape($polyName) . '"
                    data-doctor-id="' . (int)$group['medicalPersonelId'] . '"
                    data-doctor-name="' . scheduleEscape($doctorName) . '"
                    data-day="' . scheduleEscape($dayName) . '"
                    title="Tambah jadwal ' . scheduleEscape($day['label']) . '"><i class="bi bi-plus"></i> Tambah</button>';
            } else {
                echo '<span class="text-muted">-</span>';
            }
            echo '</td>';
        }
        echo '</tr>';
    }
} catch (Throwable $exception) {
    error_log('[Schedule table] ' . $exception->getMessage());
    echo '<tr><td colspan="10" class="text-center text-danger">Gagal memuat data jadwal dokter.</td></tr>';
}
