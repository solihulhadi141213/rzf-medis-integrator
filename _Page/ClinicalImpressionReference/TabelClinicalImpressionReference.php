<?php
/**
 * TabelClinicalImpressionReference.php
 * Menampilkan baris tabel referensi evaluasi klinis beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionReferenceHasAccess('List Clinical Impression Reference')) {
    echo '<tr><td colspan="6" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query ----------
[$whereSql, $params] = clinicalImpressionReferenceBuildFilter($_POST);
$orderSql = clinicalImpressionReferenceBuildOrder($_POST);
$limit = min(500, max(1, (int) clinicalImpressionReferenceInput('batas') ?: 10));
$page  = max(1, (int) clinicalImpressionReferenceInput('page_filter'));

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM clinical_impression_reference r' . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT r.id_clinical_impression_reference, r.clinical_impression_name, r.clinical_impression_code, r.clinical_impression_display, r.clinical_impression_system
         FROM clinical_impression_reference r' . $whereSql . $orderSql . '
         LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="6" class="text-center text-muted py-4">Data referensi evaluasi klinis tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canDetail = clinicalImpressionReferenceHasAccess('Detail Clinical Impression Reference');
    $canEdit   = clinicalImpressionReferenceHasAccess('Edit Clinical Impression Reference');
    $canDelete = clinicalImpressionReferenceHasAccess('Hapus Clinical Impression Reference');

    foreach ($rows as $index => $row) {
        $id   = (int) $row['id_clinical_impression_reference'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        // ---------- Opsi dropdown sesuai izin ----------
        $options = [];
        if ($canDetail) {
            $options[] = '<li><button type="button" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Detail</button></li>';
        }
        if ($canEdit) {
            $options[] = '<li><button type="button" class="dropdown-item modal_edit" data-id="' . $id . '"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</button></li>';
        }
        if ($canDelete) {
            if ($options) {
                $options[] = '<li><hr class="dropdown-divider"></li>';
            }
            $options[] = '<li><button type="button" class="dropdown-item text-danger modal_hapus" data-id="' . $id . '"><i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus</button></li>';
        }
        $optionCell = $options
            ? '<div class="dropdown">
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">' . implode('', $options) . '</ul>
                </div>'
            : '-';

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . clinicalImpressionReferenceTruncate($row['clinical_impression_name']) . '</td>
            <td>' . clinicalImpressionReferenceTruncate($row['clinical_impression_code']) . '</td>
            <td>' . clinicalImpressionReferenceTruncate($row['clinical_impression_display']) . '</td>
            <td>' . clinicalImpressionReferenceTruncate($row['clinical_impression_system']) . '</td>
            <td class="text-center">' . $optionCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[ClinicalImpressionReference table] ' . $exception->getMessage());
    echo '<tr><td colspan="6" class="text-center text-danger">Gagal memuat data referensi evaluasi klinis.</td></tr>';
}
