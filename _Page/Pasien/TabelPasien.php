<?php
/**
 * TabelPasien.php
 * Menampilkan baris data master pasien dengan filter dan paging.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('List Patient')) {
    echo '<tr><td colspan="10" class="text-center text-danger">Access denied.</td></tr>';
    exit;
}

// ---------- Peta kolom urutan dan pencarian yang diizinkan ----------
$columns = [
    'noMedicalRecord'     => 'p.noMedicalRecord',
    'name'                => 'p.name',
    'gender'              => 'p.gender',
    'birthDate'           => 'p.birthDate',
    'nik'                 => 'p.nik',
    'satuSehatCode'       => 'p.satuSehatCode',
    'isInfant'            => 'p.isInfant',
    'medicalRecordStatus' => 'p.medicalRecordStatus',
];
$searchFields = [
    'noMedicalRecord'     => 'p.noMedicalRecord',
    'name'                => 'p.name',
    'nik'                 => 'p.nik',
    'satuSehatCode'       => 'p.satuSehatCode',
    'medicalRecordStatus' => 'p.medicalRecordStatus',
];

// ---------- Ambil Input ----------
$keywordByInput = $_POST['keyword_by'] ?? '';
$keywordInput = $_POST['keyword'] ?? '';
$orderByInput = $_POST['OrderBy'] ?? '';
$directionInput = $_POST['ShortBy'] ?? 'DESC';
$limitInput = filter_var($_POST['batas'] ?? 10, FILTER_VALIDATE_INT);
$pageInput = filter_var($_POST['page_filter'] ?? 1, FILTER_VALIDATE_INT);
$keywordBy = is_string($keywordByInput) ? $keywordByInput : '';
$keyword = is_string($keywordInput) ? trim($keywordInput) : '';
$orderBy = $columns[is_string($orderByInput) ? $orderByInput : ''] ?? 'p.patientId';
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
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM patient AS p' . $whereSql);
    $countStmt->execute($parameters);
    $total = (int)$countStmt->fetchColumn();
    $pages = max(1, (int)ceil($total / $limit));
    $page = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT p.patientId, p.noMedicalRecord, p.name, p.gender, p.birthDate, p.nik,
                p.satuSehatCode, p.isInfant, p.medicalRecordStatus
         FROM patient AS p' . $whereSql .
        ' ORDER BY ' . $orderBy . ' ' . $direction . ', p.patientId DESC LIMIT :limit OFFSET :offset'
    );
    foreach ($parameters as $name => $value) {
        $stmt->bindValue($name, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="10" class="text-center text-muted py-4">Data pasien tidak ditemukan.</td></tr>';
        exit;
    }

    $canUpdate = patientHasAccess('Update Patient');
    $canDelete = patientHasAccess('Delete Patient');
    $canIhs = patientHasAccess('Search Patient By IHS');
    $canEncounterHistory = patientHasAccess('Riwayat Kunjungan');

    // ---------- Render Baris ----------
    foreach ($rows as $index => $row) {
        $id = (int)$row['patientId'];
        $rowAttributes = $index === 0
            ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"'
            : '';
        $hasIhs = (string)($row['satuSehatCode'] ?? '') !== '';

        // Gender: badge L/P
        if ($row['gender'] === 'Male') {
            $genderBadge = '<span class="badge text-bg-primary" title="Laki-laki">L</span>';
        } elseif ($row['gender'] === 'Female') {
            $genderBadge = '<span class="badge text-bg-danger" title="Perempuan">P</span>';
        } else {
            $genderBadge = '-';
        }

        // IHS: dapat diklik untuk melihat detail SATUSEHAT
        if ($hasIhs && $canIhs) {
            $ihsCell = '<a href="#" class="patient-ihs text-break" data-id="' . $id . '">' . patientEscape($row['satuSehatCode']) . '</a>';
        } else {
            $ihsCell = '<span class="text-break">' . patientEscape($hasIhs ? $row['satuSehatCode'] : '-') . '</span>';
        }

        $infantBadge = (int)$row['isInfant'] === 1
            ? '<span class="badge text-bg-info">Neonatal</span>'
            : '<span class="badge text-bg-light border">Non-Bayi</span>';
        $statusBadge = '<span class="badge ' . patientStatusBadgeClass($row['medicalRecordStatus']) . '">' . patientEscape($row['medicalRecordStatus']) . '</span>';

        // Dropdown Opsi
        $options = '<li><a href="#" class="dropdown-item patient-detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</a></li>';
        if ($canUpdate) {
            $options .= '<li><a href="#" class="dropdown-item patient-edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a></li>';
        }
        if ($canDelete) {
            $options .= '<li><a href="#" class="dropdown-item text-danger patient-delete" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</a></li>';
        }
        // Pemisah hanya ditampilkan bila kelompok kedua memiliki opsi
        if ($canEncounterHistory || $canIhs) {
            $options .= '<li><hr class="dropdown-divider"></li>';
        }
        if ($canEncounterHistory) {
            $options .= '<li><a href="#" class="dropdown-item patient-encounter" data-id="' . $id . '"><i class="bi bi-clock-history me-1" aria-hidden="true"></i>Riwayat Kunjungan</a></li>';
        }
        if ($canIhs) {
            $options .= $hasIhs
                ? '<li><a href="#" class="dropdown-item patient-ihs" data-id="' . $id . '"><i class="bi bi-cloud-check me-1" aria-hidden="true"></i>IHS Pasien</a></li>'
                : '<li><span class="dropdown-item disabled"><i class="bi bi-cloud-slash me-1" aria-hidden="true"></i>IHS Pasien</span></li>';
        }

        echo '<tr' . $rowAttributes . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td><a href="#" class="patient-detail" data-id="' . $id . '">' . patientEscape($row['noMedicalRecord']) . '</a></td>
            <td>' . patientEscape($row['name']) . '</td>
            <td class="text-center">' . $genderBadge . '</td>
            <td class="text-nowrap">' . patientEscape(patientAge($row['birthDate'])) . '</td>
            <td>' . patientEscape(patientMaskNik($row['nik'])) . '</td>
            <td>' . $ihsCell . '</td>
            <td>' . $infantBadge . '</td>
            <td>' . $statusBadge . '</td>
            <td class="text-center"><div class="dropdown">
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">' . $options . '</ul>
            </div></td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Patient table] ' . $exception->getMessage());
    echo '<tr><td colspan="10" class="text-center text-danger py-4">Gagal memuat data pasien.</td></tr>';
}
