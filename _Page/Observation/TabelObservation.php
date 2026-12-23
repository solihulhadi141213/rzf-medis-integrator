<?php
/**
 * TabelObservation.php
 * Menampilkan baris tabel referensi pemeriksaan beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('List Observation Reference')) {
    echo '<tr><td colspan="10" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query ----------
[$whereSql, $params] = observationBuildFilter($_POST);
$orderSql = observationBuildOrder($_POST);
$limit = min(500, max(1, (int) observationInput('batas') ?: 10));
$page  = max(1, (int) observationInput('page_filter'));

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM observation_reference o' . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    // Jumlah data turunan dihitung per baris yang tampil saja
    $stmt = $Conn->prepare(
        'SELECT o.observationReferenceId, o.observationName, o.categoryName, o.unitName, o.resultType,
                o.InterpretationType, o.allowSex, o.allowAge, o.status,
                (SELECT COUNT(*) FROM observation_reference_age a WHERE a.observationReferenceId = o.observationReferenceId) AS ageCount,
                (SELECT COUNT(*) FROM observation_reference_coded c WHERE c.observationReferenceId = o.observationReferenceId) AS codedCount,
                (SELECT COUNT(*) FROM observation_reference_range r WHERE r.observationReferenceId = o.observationReferenceId) AS rangeCount
         FROM observation_reference o' . $whereSql . $orderSql . '
         LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="10" class="text-center text-muted py-4">Data referensi pemeriksaan tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canDetail = observationHasAccess('Detail Observation Reference');
    $canUpdate = observationHasAccess('Update Observation Reference');
    $canDelete = observationHasAccess('Delete Observation Reference');
    $canAge    = observationHasAccess('List Age Group Reference');
    $canCoded  = observationHasAccess('List Coded Reference');
    $canRange  = observationHasAccess('List Range Reference');

    // Tombol teks (tampil seperti tautan) untuk membuka modal
    $linkButton = static function (string $class, int $id, string $content, string $extraClass = '', string $title = ''): string {
        return '<button type="button" class="btn btn-link p-0 text-start text-decoration-none ' . $extraClass . ' ' . $class . '" data-id="' . $id . '"'
            . ($title !== '' ? ' title="' . observationEscape($title) . '"' : '') . '>' . $content . '</button>';
    };

    foreach ($rows as $index => $row) {
        $id   = (int) $row['observationReferenceId'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';
        $problems = observationProblems($row);

        // Nama pemeriksaan (primary) membuka modal detail
        $name = observationTruncate($row['observationName']);
        $nameCell = $canDetail ? $linkButton('modal_detail', $id, $name, 'text-primary') : '<span class="text-primary">' . $name . '</span>';

        // Tipe hasil: merah bila Boolean/Coded belum konsisten; membuka modal Coded
        $resultType = observationEscape($row['resultType']);
        if (isset($problems['resultType'])) {
            $resultCell = ($canCoded && $row['InterpretationType'] === 'Coded')
                ? $linkButton('modal_ref_coded', $id, $resultType, 'text-danger', $problems['resultType'])
                : '<span class="text-danger" title="' . observationEscape($problems['resultType']) . '">' . $resultType . '</span>';
        } else {
            $resultCell = $resultType;
        }

        // Interpretasi: Range/Coded dapat diklik membuka modal referensinya; merah bila belum ada record
        $interpretation = observationEscape($row['InterpretationType']);
        $interpretationClass = isset($problems['interpretation']) ? 'text-danger' : '';
        $interpretationTitle = $problems['interpretation'] ?? '';
        if ($row['InterpretationType'] === 'Range' && $canRange) {
            $interpretationCell = $linkButton('modal_ref_range', $id, $interpretation, $interpretationClass, $interpretationTitle);
        } elseif ($row['InterpretationType'] === 'Coded' && $canCoded) {
            $interpretationCell = $linkButton('modal_ref_coded', $id, $interpretation, $interpretationClass, $interpretationTitle);
        } else {
            $interpretationCell = '<span class="' . $interpretationClass . '" title="' . observationEscape($interpretationTitle) . '">' . $interpretation . '</span>';
        }

        // Kelas usia: badge; bila aktif dapat diklik membuka modal referensi usia
        [$ageLabel, $ageClass, $ageTitle] = observationAgeBadgeInfo($row['allowAge'], (int) $row['ageCount']);
        $ageCell = ((int) $row['allowAge'] === 1 && $canAge)
            ? '<button type="button" class="badge border-0 ' . $ageClass . ' modal_ref_usia" data-id="' . $id . '" title="' . observationEscape($ageTitle) . '">' . observationEscape($ageLabel) . '</button>'
            : '<span class="badge ' . $ageClass . '" title="' . observationEscape($ageTitle) . '">' . observationEscape($ageLabel) . '</span>';

        // Opsi dropdown sesuai izin; hapus menjadi hapus permanen bila status sudah Deleted
        $options = '';
        if ($canDetail) {
            $options .= '<li><button type="button" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>';
        }
        if ($canUpdate) {
            $options .= '<li><button type="button" class="dropdown-item modal_edit" data-id="' . $id . '"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</button></li>';
        }
        if ($canDelete) {
            $isActive = (int) $row['status'] === 1;
            $options .= '<li><hr class="dropdown-divider"></li>'
                . '<li><button type="button" class="dropdown-item text-danger modal_hapus" data-id="' . $id . '">'
                . '<i class="bi ' . ($isActive ? 'bi-trash' : 'bi-trash3') . ' me-1" aria-hidden="true"></i>' . ($isActive ? 'Hapus' : 'Hapus Permanen') . '</button></li>';
        }
        $optionCell = $options === ''
            ? '-'
            : '<div class="dropdown">
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">' . $options . '</ul>
            </div>';

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $nameCell . '</td>
            <td>' . observationTruncate($row['categoryName']) . '</td>
            <td>' . observationTruncate($row['unitName']) . '</td>
            <td>' . $resultCell . '</td>
            <td>' . $interpretationCell . '</td>
            <td class="text-center">' . observationSexBadge($row['allowSex']) . '</td>
            <td class="text-center">' . $ageCell . '</td>
            <td class="text-center">' . observationStatusBadge($row['status']) . '</td>
            <td class="text-center">' . $optionCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Observation table] ' . $exception->getMessage());
    echo '<tr><td colspan="10" class="text-center text-danger">Gagal memuat data referensi pemeriksaan.</td></tr>';
}
