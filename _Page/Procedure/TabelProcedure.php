<?php
    require_once __DIR__ . '/Common.php';

    if (!procedureHasAccess('List Procedure Reference')) {
        echo '<tr><td colspan="7" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
        exit;
    }

    $columns = [
        'procedureReferenceId'   => 'procedureReferenceId',
        'procedureCategoryName'  => 'procedureCategoryName',
        'procedureName'          => 'procedureName',
        'bodySiteName'           => 'bodySiteName',
        'icd9Description'        => 'icd9Description',
        'status'                 => 'status',
    ];
    $searchFields = ['procedureCategoryName', 'procedureName', 'bodySiteName', 'icd9Description'];
    $keywordBy = (string)($_POST['keyword_by'] ?? '');
    $keyword = trim((string)($_POST['keyword'] ?? ''));
    $orderBy = $columns[(string)($_POST['OrderBy'] ?? '')] ?? 'procedureReferenceId';
    $direction = strtoupper((string)($_POST['ShortBy'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
    $limit = min(500, max(1, (int)($_POST['batas'] ?? 10)));
    $page = max(1, (int)($_POST['page_filter'] ?? 1));
    $where = [];
    $params = [];

    if ($keyword !== '') {
        if ($keywordBy !== '' && isset($columns[$keywordBy]) && in_array($keywordBy, $searchFields, true)) {
            $where[] = 'LOWER(' . $columns[$keywordBy] . ') LIKE :keyword';
            $params[':keyword'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        } else {
            $parts = [];
            foreach ($searchFields as $index => $field) {
                $name = ':search' . $index;
                $parts[] = "LOWER(COALESCE($field, '')) LIKE $name";
                $params[$name] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    try {
        $countStmt = $Conn->prepare('SELECT COUNT(*) FROM procedure_reference' . $whereSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();
        $pages = max(1, (int)ceil($total / $limit));
        $page = min($page, $pages);
        $offset = ($page - 1) * $limit;

        $stmt = $Conn->prepare(
            'SELECT procedureReferenceId, procedureCategoryName, procedureName, bodySiteName, icd9Description, status
             FROM procedure_reference' . $whereSql . ' ORDER BY ' . $orderBy . ' ' . $direction . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) {
            echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="7" class="text-center text-muted py-4">Data referensi tindakan tidak ditemukan.</td></tr>';
            exit;
        }

        $canUpdate = procedureHasAccess('Update Procedure Reference');
        $canDelete = procedureHasAccess('Delete Procedure Reference');
        foreach ($rows as $index => $row) {
            $id = (int)$row['procedureReferenceId'];
            $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';
            $statusLabel = $row['status'] === 1 ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>';
            echo '<tr' . $attr . '>
                <td class="text-center">' . ($offset + $index + 1) . '</td>
                <td><a href="#" class="modal_detail" data-id="' . $id . '">' . procedureEscape($row['procedureCategoryName']) . '</a></td>
                <td>' . procedureEscape($row['procedureName']) . '</td>
                <td>' . procedureEscape($row['bodySiteName']) . '</td>
                <td>' . procedureEscape($row['icd9Description'] ?: '-') . '</td>
                <td class="text-center">' . $statusLabel . '</td>
                <td class="text-center"><div class="dropdown">
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a href="#" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</a></li>' .
                        ($canUpdate ? '<li><a href="#" class="dropdown-item modal_edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</a></li>' : '') .
                        ($canDelete ? '<li><a href="#" class="dropdown-item text-danger modal_hapus" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</a></li>' : '') .
                    '</ul>
                </div></td>
            </tr>';
        }
    } catch (Throwable $exception) {
        error_log('[Procedure table] ' . $exception->getMessage());
        echo '<tr><td colspan="7" class="text-center text-danger">Gagal memuat data referensi tindakan.</td></tr>';
    }