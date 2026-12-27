<?php
/**
 * TabelImunisasiReference.php
 * Menampilkan baris tabel referensi imunisasi beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiReferenceHasAccess('List Imunisasi Reference')) {
    echo '<tr><td colspan="7" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query ----------
[$whereSql, $params] = imunisasiReferenceBuildFilter($_POST);
$orderSql = imunisasiReferenceBuildOrder($_POST);
$limit = min(500, max(1, (int) imunisasiReferenceInput('batas') ?: 10));
$page  = max(1, (int) imunisasiReferenceInput('page_filter'));

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM imunisasi_referensi r' . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT r.id_imunisasi_referensi, r.nama_vaksin, r.kode_cvx, r.display_vaksin, r.target_penyakit, r.status
         FROM imunisasi_referensi r' . $whereSql . $orderSql . '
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
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="7" class="text-center text-muted py-4">Data referensi imunisasi tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canDetail = imunisasiReferenceHasAccess('Detail Imunisasi Reference');
    $canEdit   = imunisasiReferenceHasAccess('Edit Imunisasi Reference');
    $canDelete = imunisasiReferenceHasAccess('Hapus Imunisasi Reference');

    foreach ($rows as $index => $row) {
        $id       = (int) $row['id_imunisasi_referensi'];
        $isActive = (int) $row['status'] === 1;
        $attr     = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        // ---------- Opsi dropdown sesuai izin dan status ----------
        $options = [];
        if ($canDetail) {
            $options[] = '<li><button type="button" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>';
        }
        if ($canEdit) {
            $options[] = '<li><button type="button" class="dropdown-item modal_edit" data-id="' . $id . '"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</button></li>';
            if (!$isActive) {
                $options[] = '<li><button type="button" class="dropdown-item text-success modal_pulihkan" data-id="' . $id . '"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Pulihkan</button></li>';
            }
        }
        if ($canDelete) {
            if ($options) {
                $options[] = '<li><hr class="dropdown-divider"></li>';
            }
            if ($isActive) {
                $options[] = '<li><button type="button" class="dropdown-item text-danger modal_hapus" data-id="' . $id . '" data-mode="soft"><i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus (Soft)</button></li>';
            }
            $options[] = '<li><button type="button" class="dropdown-item text-danger modal_hapus" data-id="' . $id . '" data-mode="hard"><i class="bi bi-x-octagon me-1" aria-hidden="true"></i>Hapus (Hard)</button></li>';
        }
        $optionCell = $options
            ? '<div class="dropdown">
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">' . implode('', $options) . '</ul>
                </div>'
            : '-';

        // ---------- Nama vaksin membuka detail ----------
        $name = imunisasiReferenceTruncate($row['nama_vaksin']);
        $nameCell = $canDetail
            ? '<button type="button" class="btn btn-link p-0 text-start text-decoration-none text-primary modal_detail" data-id="' . $id . '">' . $name . '</button>'
            : $name;

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $nameCell . '</td>
            <td>' . imunisasiReferenceTruncate($row['kode_cvx']) . '</td>
            <td>' . imunisasiReferenceTruncate($row['display_vaksin']) . '</td>
            <td>' . imunisasiReferenceTruncate($row['target_penyakit']) . '</td>
            <td class="text-center">' . imunisasiReferenceStatusBadge($row['status']) . '</td>
            <td class="text-center">' . $optionCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[ImunisasiReference table] ' . $exception->getMessage());
    echo '<tr><td colspan="7" class="text-center text-danger">Gagal memuat data referensi imunisasi.</td></tr>';
}
