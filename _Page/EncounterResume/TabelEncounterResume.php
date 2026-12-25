<?php
/**
 * TabelEncounterResume.php
 * Menampilkan baris data kunjungan beserta status kirim ke SATUSEHAT, dengan filter dan paging.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('List Encounter Resume')) {
    echo '<tr><td colspan="10" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Peta kolom urutan dan pencarian (mengacu pada kolom tabel) ----------
$roomSql = "CONCAT_WS(' / ', ic.inpatientClassName, ir.inpatientRoomName)";
$columns = [
    'noMedicalRecord'      => 'p.noMedicalRecord',
    'patientIhs'           => 'p.satuSehatCode',
    'name'                 => 'p.name',
    'registrationDatetime' => 'e.registrationDatetime',
    'destination'          => 'e.destination',
    'polyclinicName'       => 'po.polyclinicName',
    'room'                 => $roomSql,
    'satuSehatCode'        => 'e.satuSehatCode',
    'status'               => 'e.status',
];
$searchFields = [
    'noMedicalRecord' => 'p.noMedicalRecord',
    'patientIhs'      => 'p.satuSehatCode',
    'name'            => 'p.name',
    'destination'     => 'e.destination',
    'polyclinicName'  => 'po.polyclinicName',
    'room'            => $roomSql,
    'satuSehatCode'   => 'e.satuSehatCode',
    'status'          => 'e.status',
];
$fromSql = ' FROM encounter AS e
    INNER JOIN patient AS p ON p.patientId = e.patientId
    LEFT JOIN polyclinic AS po ON po.polyclinicId = e.polyclinicId
    LEFT JOIN inpatient_class AS ic ON ic.inpatientClassId = e.inpatientClassId
    LEFT JOIN inpatient_room AS ir ON ir.inpatientRoomId = e.inpatientRoomId';

// ---------- Ambil Input ----------
$text = static function (string $key, string $default = ''): string {
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
};
$keywordBy = $text('keyword_by');
$keyword   = mb_substr($text('keyword'), 0, 255, 'UTF-8');
$orderBy   = $columns[$text('OrderBy')] ?? 'e.encounterId';
$direction = strtoupper($text('ShortBy', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
$limitInput = filter_var($_POST['batas'] ?? 10, FILTER_VALIDATE_INT);
$pageInput  = filter_var($_POST['page_filter'] ?? 1, FILTER_VALIDATE_INT);
$limit = min(500, max(1, $limitInput === false ? 10 : $limitInput));
$page  = max(1, $pageInput === false ? 1 : $pageInput);

// ---------- Susun kondisi ----------
$where = [];
$parameters = [];
if ($keyword !== '') {
    $keywordValue = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
    if ($keywordBy !== '' && isset($searchFields[$keywordBy])) {
        $where[] = 'LOWER(COALESCE(' . $searchFields[$keywordBy] . ", '')) LIKE :keyword";
        $parameters[':keyword'] = $keywordValue;
    } else {
        $parts = [];
        foreach ($searchFields as $index => $field) {
            $parameterName = ':search_' . $index;
            $parts[] = 'LOWER(COALESCE(' . $field . ", '')) LIKE " . $parameterName;
            $parameters[$parameterName] = $keywordValue;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
}
// Status ID IHS (kolom ID IHS) dan status kirim (kolom ID Encounter)
$ihsFilter = $text('ihs_status');
if ($ihsFilter === 'filled') {
    $where[] = "COALESCE(p.satuSehatCode, '') <> ''";
} elseif ($ihsFilter === 'empty') {
    $where[] = "COALESCE(p.satuSehatCode, '') = ''";
}
$sendFilter = $text('send_status');
if ($sendFilter === 'sent') {
    $where[] = "COALESCE(e.satuSehatCode, '') <> ''";
} elseif ($sendFilter === 'unsent') {
    $where[] = "COALESCE(e.satuSehatCode, '') = ''";
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// ---------- Proses Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
    $countStmt->execute($parameters);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT e.encounterId, e.patientId, e.registrationDatetime, e.destination, e.satuSehatCode, e.status,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.name,
                po.polyclinicName, ic.inpatientClassName, ir.inpatientRoomName'
        . $fromSql . $whereSql
        . ' ORDER BY ' . $orderBy . ' ' . $direction . ', e.encounterId DESC LIMIT :limit OFFSET :offset'
    );
    foreach ($parameters as $name => $value) {
        $stmt->bindValue($name, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="10" class="text-center text-muted py-4">Data kunjungan tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canPatientDetail   = encounterHasAccess('List Patient');
    $canEncounterDetail = encounterHasAccess('Detail Encounter');
    $canUpdatePatient   = encounterHasAccess('Update Patient');
    $canSend            = encounterHasAccess('Send Encounter Resume');
    $canSatusehatDetail = encounterHasAccess('Detail Encounter Resume');
    $destinations = encounterDestinations();

    $linkButton = static function (string $class, string $attributes, string $content, string $extraClass = 'text-primary'): string {
        return '<button type="button" class="btn btn-link p-0 text-start text-decoration-none ' . $extraClass . ' ' . $class . '" ' . $attributes . '>' . $content . '</button>';
    };

    // ---------- Render Baris ----------
    foreach ($rows as $index => $row) {
        $id = (int) $row['encounterId'];
        $patientId = (int) $row['patientId'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        // No.RM: detail pasien
        $rm = encounterResumeTruncate($row['noMedicalRecord']);
        $rmCell = $canPatientDetail ? $linkButton('er-patient-detail', 'data-patient-id="' . $patientId . '"', $rm) : $rm;

        // ID IHS: kosong => badge No ID untuk melengkapi IHS pasien
        if (trim((string) ($row['patientIhs'] ?? '')) !== '') {
            $ihsCell = encounterResumeTruncate($row['patientIhs']);
        } else {
            $ihsCell = $canUpdatePatient
                ? encounterResumeNoIdBadge('er-patient-ihs', 'data-patient-id="' . $patientId . '"', 'Lengkapi ID IHS pasien')
                : encounterResumeNoIdBadge();
        }

        // Tanggal: detail kunjungan
        $date = patientEscape(patientFormatDateTime($row['registrationDatetime'], 'd/m/Y H:i T'));
        $dateCell = $canEncounterDetail ? $linkButton('er-encounter-detail', 'data-id="' . $id . '"', $date) : $date;

        // Tujuan: kode dan artinya
        $destination = $destinations[$row['destination']] ?? null;
        $destinationCell = $destination
            ? '<span class="badge text-bg-light border" title="' . patientEscape($destination[1]) . '">' . patientEscape($row['destination']) . '</span> <small class="text-muted">' . patientEscape($destination[0]) . '</small>'
            : '-';

        // ID Encounter: kosong => badge No ID untuk kirim; terisi => detail resource SATUSEHAT
        $encounterIhs = trim((string) ($row['satuSehatCode'] ?? ''));
        if ($encounterIhs !== '') {
            $encounterCell = $canSatusehatDetail
                ? $linkButton('er-satusehat-detail', 'data-id="' . $id . '"', encounterResumeTruncate($encounterIhs), 'text-success')
                : '<span class="text-success">' . encounterResumeTruncate($encounterIhs) . '</span>';
        } else {
            $encounterCell = $canSend
                ? encounterResumeNoIdBadge('er-send', 'data-id="' . $id . '" data-mode="send"', 'Kirim kunjungan ke SATUSEHAT')
                : encounterResumeNoIdBadge();
        }

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $rmCell . '</td>
            <td>' . $ihsCell . '</td>
            <td>' . encounterResumeTruncate($row['name']) . '</td>
            <td>' . $dateCell . '</td>
            <td>' . $destinationCell . '</td>
            <td>' . encounterResumeTruncate($row['polyclinicName']) . '</td>
            <td>' . encounterResumeTruncate(encounterRoomLabel($row) === '-' ? '' : encounterRoomLabel($row)) . '</td>
            <td>' . $encounterCell . '</td>
            <td class="text-center">' . encounterStatusBadge($row['status']) . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Encounter Resume table] ' . $exception->getMessage());
    echo '<tr><td colspan="10" class="text-center text-danger">Gagal memuat data kunjungan.</td></tr>';
}
