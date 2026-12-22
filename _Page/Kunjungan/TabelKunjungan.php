<?php
/**
 * TabelKunjungan.php
 * Menampilkan baris data kunjungan dengan filter dan paging.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('List Encounter')) {
    echo '<tr><td colspan="10" class="text-center text-danger">Access denied.</td></tr>';
    exit;
}

// ---------- Peta kolom urutan dan pencarian yang diizinkan ----------
$columns = [
    'registrationDatetime' => 'e.registrationDatetime',
    'noMedicalRecord'      => 'p.noMedicalRecord',
    'name'                 => 'p.name',
    'destination'          => 'e.destination',
    'polyclinicName'       => 'po.polyclinicName',
    'assuranceName'        => 'e.assuranceName',
    'status'               => 'e.status',
];
$searchFields = [
    'EncounterCode'   => 'e.EncounterCode',
    'noMedicalRecord' => 'p.noMedicalRecord',
    'name'            => 'p.name',
    'destination'     => 'e.destination',
    'polyclinicName'  => 'po.polyclinicName',
    'assuranceName'   => 'e.assuranceName',
    'status'          => 'e.status',
];
$fromSql = ' FROM encounter AS e
    INNER JOIN patient AS p ON p.patientId = e.patientId
    LEFT JOIN polyclinic AS po ON po.polyclinicId = e.polyclinicId
    LEFT JOIN inpatient_class AS ic ON ic.inpatientClassId = e.inpatientClassId
    LEFT JOIN inpatient_room AS ir ON ir.inpatientRoomId = e.inpatientRoomId';

// ---------- Ambil Input ----------
$keywordByInput = $_POST['keyword_by'] ?? '';
$keywordInput = $_POST['keyword'] ?? '';
$orderByInput = $_POST['OrderBy'] ?? '';
$directionInput = $_POST['ShortBy'] ?? 'DESC';
$limitInput = filter_var($_POST['batas'] ?? 10, FILTER_VALIDATE_INT);
$pageInput = filter_var($_POST['page_filter'] ?? 1, FILTER_VALIDATE_INT);
$keywordBy = is_string($keywordByInput) ? $keywordByInput : '';
$keyword = is_string($keywordInput) ? trim($keywordInput) : '';
$orderBy = $columns[is_string($orderByInput) ? $orderByInput : ''] ?? 'e.encounterId';
$direction = is_string($directionInput) && strtoupper($directionInput) === 'ASC' ? 'ASC' : 'DESC';
$limit = min(500, max(1, $limitInput === false ? 10 : $limitInput));
$page = max(1, $pageInput === false ? 1 : $pageInput);

// ---------- Susun kondisi pencarian ----------
$where = [];
$parameters = [];
if ($keyword !== '') {
    $keywordValue = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
    if ($keywordBy !== '' && isset($searchFields[$keywordBy])) {
        $where[] = 'LOWER(COALESCE(' . $searchFields[$keywordBy] . ', \'\')) LIKE :keyword';
        $parameters[':keyword'] = $keywordValue;
    } else {
        $parts = [];
        foreach ($searchFields as $index => $field) {
            $parameterName = ':search_' . $index;
            $parts[] = 'LOWER(COALESCE(' . $field . ', \'\')) LIKE ' . $parameterName;
            $parameters[$parameterName] = $keywordValue;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// ---------- Proses Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
    $countStmt->execute($parameters);
    $total = (int)$countStmt->fetchColumn();
    $pages = max(1, (int)ceil($total / $limit));
    $page = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT e.encounterId, e.patientId, e.registrationDatetime, e.destination, e.assurance,
                e.assuranceName, e.status, p.noMedicalRecord, p.name,
                po.polyclinicName, ic.inpatientClassName, ir.inpatientRoomName' .
        $fromSql . $whereSql .
        ' ORDER BY ' . $orderBy . ' ' . $direction . ', e.encounterId DESC LIMIT :limit OFFSET :offset'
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

    $canDetail = encounterHasAccess('Detail Encounter');
    $canUpdate = encounterHasAccess('Update Encounter');
    $canDelete = encounterHasAccess('Delete Encounter');
    $canPatientDetail = encounterHasAccess('List Patient');
    $destinations = encounterDestinations();

    // ---------- Render Baris ----------
    foreach ($rows as $index => $row) {
        $id = (int)$row['encounterId'];
        $rowAttributes = $index === 0
            ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"'
            : '';

        // No.RM dapat diklik untuk menampilkan detail pasien
        $rmCell = $canPatientDetail
            ? '<a href="#" class="encounter-patient-detail" data-patient-id="' . (int)$row['patientId'] . '">' . patientEscape($row['noMedicalRecord']) . '</a>'
            : patientEscape($row['noMedicalRecord']);

        // Tanggal kunjungan dapat diklik untuk menampilkan detail kunjungan
        $dateText = patientEscape(patientFormatDateTime($row['registrationDatetime'], 'd/m/Y H:i T'));
        $dateCell = $canDetail
            ? '<a href="#" class="encounter-detail" data-id="' . $id . '">' . $dateText . '</a>'
            : $dateText;

        // Tujuan: kode dan artinya
        $destination = $destinations[$row['destination']] ?? null;
        $destinationCell = $destination
            ? '<span class="badge text-bg-light border" title="' . patientEscape($destination[1]) . '">' . patientEscape($row['destination']) . '</span> <small class="text-muted">' . patientEscape($destination[0]) . '</small>'
            : '-';

        $assuranceCell = (int)$row['assurance'] === 1
            ? patientEscape(($row['assuranceName'] ?? '') !== '' ? $row['assuranceName'] : 'Asuransi')
            : '<span class="text-muted">Umum</span>';

        // Dropdown Opsi
        $options = '';
        if ($canDetail) {
            $options .= '<li><a href="#" class="dropdown-item encounter-detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</a></li>';
        }
        if ($canUpdate) {
            $options .= '<li><a href="#" class="dropdown-item encounter-edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a></li>';
        }
        if ($canDelete) {
            $options .= '<li><a href="#" class="dropdown-item text-danger encounter-delete" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</a></li>';
        }
        $optionsCell = $options !== ''
            ? '<div class="dropdown">
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">' . $options . '</ul>
            </div>'
            : '-';

        echo '<tr' . $rowAttributes . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $rmCell . '</td>
            <td>' . patientEscape($row['name']) . '</td>
            <td class="text-nowrap">' . $dateCell . '</td>
            <td class="text-nowrap">' . $destinationCell . '</td>
            <td>' . patientEscape(($row['polyclinicName'] ?? '') !== '' ? $row['polyclinicName'] : '-') . '</td>
            <td>' . patientEscape(encounterRoomLabel($row)) . '</td>
            <td>' . $assuranceCell . '</td>
            <td>' . encounterStatusBadge($row['status']) . '</td>
            <td class="text-center">' . $optionsCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Encounter table] ' . $exception->getMessage());
    echo '<tr><td colspan="10" class="text-center text-danger py-4">Gagal memuat data kunjungan.</td></tr>';
}
