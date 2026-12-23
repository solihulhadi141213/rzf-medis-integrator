<?php
/**
 * TabelEpisodeOfCare.php
 * Menampilkan baris tabel referensi episode perawatan beserta metadata paging.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!episodeHasAccess('List Episode Of Care Reference')) {
    echo '<tr><td colspan="6" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Filter, Urutan, dan Paging ----------
$columns = [
    'EpisodeOfCareReferenceId'       => 'EpisodeOfCareReferenceId',
    'EpisodeOfCareReferenceCategory' => 'EpisodeOfCareReferenceCategory',
    'EpisodeOfCareReferenceName'     => 'EpisodeOfCareReferenceName',
    'EpisodeOfCareReferenceDisplay'  => 'EpisodeOfCareReferenceDisplay',
    'EpisodeOfCareReferenceCode'     => 'EpisodeOfCareReferenceCode',
];
$searchFields = [
    'EpisodeOfCareReferenceCategory',
    'EpisodeOfCareReferenceName',
    'EpisodeOfCareReferenceDisplay',
    'EpisodeOfCareReferenceCode',
];
$keywordBy = (string)($_POST['keyword_by'] ?? '');
$keyword   = trim((string)($_POST['keyword'] ?? ''));
$orderBy   = $columns[(string)($_POST['OrderBy'] ?? '')] ?? 'EpisodeOfCareReferenceId';
$direction = strtoupper((string)($_POST['ShortBy'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
$limit     = min(500, max(1, (int)($_POST['batas'] ?? 10)));
$page      = max(1, (int)($_POST['page_filter'] ?? 1));

// ---------- Susun Kondisi Pencarian ----------
$where  = [];
$params = [];
if ($keyword !== '') {
    if ($keywordBy !== '' && isset($columns[$keywordBy]) && in_array($keywordBy, $searchFields, true)) {
        $where[] = 'LOWER(' . $columns[$keywordBy] . ') LIKE :keyword';
        $params[':keyword'] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
    } else {
        $parts = [];
        foreach ($searchFields as $index => $field) {
            $name    = ':search' . $index;
            $parts[] = "LOWER(COALESCE($field, '')) LIKE $name";
            $params[$name] = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// ---------- Query Data ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM episode_of_care_reference' . $whereSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    $pages = max(1, (int)ceil($total / $limit));
    $page  = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT EpisodeOfCareReferenceId, EpisodeOfCareReferenceCategory, EpisodeOfCareReferenceName,
                EpisodeOfCareReferenceDisplay, EpisodeOfCareReferenceCode
         FROM episode_of_care_reference' . $whereSql .
        ' ORDER BY ' . $orderBy . ' ' . $direction . ' LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Episode table] ' . $exception->getMessage());
    echo '<tr><td colspan="6" class="text-center text-danger">Gagal memuat data referensi episode perawatan.</td></tr>';
    exit;
}

// ---------- Baris Kosong ----------
if (!$rows) {
    echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '" data-total-rows="' . $total . '">'
        . '<td colspan="6" class="text-center text-muted py-4">Data referensi episode perawatan tidak ditemukan.</td></tr>';
    exit;
}

// ---------- Render Baris Tabel ----------
$canUpdate = episodeHasAccess('Update Episode Of Care Reference');
$canDelete = episodeHasAccess('Delete Episode Of Care Reference');
foreach ($rows as $index => $row) {
    $id   = (int)$row['EpisodeOfCareReferenceId'];
    $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '" data-total-rows="' . $total . '"' : '';
    echo '<tr' . $attr . '>
        <td class="text-center">' . ($offset + $index + 1) . '</td>
        <td>' . episodeEscape($row['EpisodeOfCareReferenceCategory']) . '</td>
        <td><button type="button" class="btn btn-link p-0 text-start text-decoration-none modal_detail" data-id="' . $id . '" title="Lihat detail">' . episodeEscape($row['EpisodeOfCareReferenceName']) . '</button></td>
        <td>' . episodeEscape($row['EpisodeOfCareReferenceDisplay']) . '</td>
        <td>' . episodeEscape($row['EpisodeOfCareReferenceCode']) . '</td>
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
