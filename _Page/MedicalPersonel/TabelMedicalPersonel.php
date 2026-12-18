<?php
/**
 * TabelMedicalPersonel.php
 * Menampilkan baris data tenaga medis dengan filter dan paging.
 */

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('List Medical Personel')) {
    echo '<tr><td colspan="7" class="text-center text-danger">Access denied.</td></tr>';
    exit;
}

$columns = [
    'medicalPersonelId' => 'mp.medicalPersonelId',
    'medicalPersonelCategory' => 'mp.medicalPersonelCategory',
    'name' => 'mp.name',
    'nik' => 'mp.nik',
    'gender' => 'mp.gender',
    'id_practitioner' => 'mp.id_practitioner',
];
$searchFields = [
    'medicalPersonelCategory' => 'mp.medicalPersonelCategory',
    'name' => 'mp.name',
    'nik' => 'mp.nik',
    'gender' => 'mp.gender',
    'id_practitioner' => 'mp.id_practitioner',
];
$keywordByInput = $_POST['keyword_by'] ?? '';
$keywordInput = $_POST['keyword'] ?? '';
$orderByInput = $_POST['OrderBy'] ?? '';
$directionInput = $_POST['ShortBy'] ?? 'DESC';
$limitInput = filter_var($_POST['batas'] ?? 10, FILTER_VALIDATE_INT);
$pageInput = filter_var($_POST['page_filter'] ?? 1, FILTER_VALIDATE_INT);
$keywordBy = is_string($keywordByInput) ? $keywordByInput : '';
$keyword = is_string($keywordInput) ? trim($keywordInput) : '';
$orderBy = $columns[is_string($orderByInput) ? $orderByInput : ''] ?? 'mp.medicalPersonelId';
$direction = is_string($directionInput) && strtoupper($directionInput) === 'ASC' ? 'ASC' : 'DESC';
$limit = min(500, max(1, $limitInput === false ? 10 : $limitInput));
$page = max(1, $pageInput === false ? 1 : $pageInput);
$where = ['mp.status = 1'];
$parameters = [];

if ($keyword !== '') {
    if ($keywordBy !== '' && isset($searchFields[$keywordBy])) {
        $where[] = 'LOWER(COALESCE(' . $searchFields[$keywordBy] . ', \'\')) LIKE :keyword';
        $parameters[':keyword'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
    } else {
        $parts = [];
        foreach ($searchFields as $index => $field) {
            $parameterName = ':search' . $index;
            $parts[] = 'LOWER(COALESCE(' . $field . ', \'\')) LIKE ' . $parameterName;
            $parameters[$parameterName] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
}
$whereSql = ' WHERE ' . implode(' AND ', $where);

try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM medical_personel AS mp' . $whereSql);
    $countStmt->execute($parameters);
    $total = (int)$countStmt->fetchColumn();
    $pages = max(1, (int)ceil($total / $limit));
    $page = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT mp.medicalPersonelId, mp.medicalPersonelCategory, mp.name, mp.nik, mp.gender, mp.id_practitioner
         FROM medical_personel AS mp' . $whereSql .
        ' ORDER BY ' . $orderBy . ' ' . $direction . ' LIMIT :limit OFFSET :offset'
    );
    foreach ($parameters as $name => $value) {
        $stmt->bindValue($name, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="7" class="text-center text-muted py-4">Data tenaga medis tidak ditemukan.</td></tr>';
        exit;
    }

    $canUpdate = medicalPersonelHasAccess('Update Medical Personel');
    $canDelete = medicalPersonelHasAccess('Delete Medical Personel');
    foreach ($rows as $index => $row) {
        $id = (int)$row['medicalPersonelId'];
        $rowAttributes = $index === 0
            ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"'
            : '';
        $gender = $row['gender'] === 'Male' ? 'Laki-laki' : 'Perempuan';
        echo '<tr' . $rowAttributes . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . medicalPersonelEscape($row['medicalPersonelCategory']) . '</td>
            <td><a href="#" class="medical-personel-detail" data-id="' . $id . '">' . medicalPersonelEscape($row['name']) . '</a></td>
            <td>' . medicalPersonelEscape($row['nik'] ?: '-') . '</td>
            <td>' . medicalPersonelEscape($gender) . '</td>
            <td class="text-break">' . medicalPersonelEscape($row['id_practitioner'] ?: '-') . '</td>
            <td class="text-center"><div class="dropdown">
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a href="#" class="dropdown-item medical-personel-detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</a></li>' .
                    ($canUpdate ? '<li><a href="#" class="dropdown-item medical-personel-edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a></li>' : '') .
                    ($canDelete ? '<li><a href="#" class="dropdown-item text-danger medical-personel-delete" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</a></li>' : '') .
                '</ul>
            </div></td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[MedicalPersonel table] ' . $exception->getMessage());
    echo '<tr><td colspan="7" class="text-center text-danger py-4">Gagal memuat data tenaga medis.</td></tr>';
}
