<?php
/**
 * TabelMedication.php
 * Menampilkan baris tabel data obat & alkes beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationHasAccess('List Medication')) {
    echo '<tr><td colspan="11" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query & Validasi ----------
$orderColumns = [
    'medicationId'        => 'm.medicationId',
    'medicationLocalCode' => 'm.medicationLocalCode',
    'medicationName'      => 'm.medicationName',
    'medicationGroup'     => 'm.medicationGroup',
    'medicationCategory'  => 'm.medicationCategory',
    'ActualStock'         => 'm.ActualStock',
    'medicationStatus'    => 'm.medicationStatus',
];
$searchColumns = [
    'medicationLocalCode' => 'm.medicationLocalCode',
    'medicationName'      => 'm.medicationName',
    'medicationCategory'  => 'm.medicationCategory',
    'kfaCode'             => 'm.kfaCode',
    'satuSehatCode'       => 'm.satuSehatCode',
];

$keywordBy = medicationInput('keyword_by');
$keyword   = mb_substr(medicationInput('keyword'), 0, 255, 'UTF-8');
$group     = medicationInput('group');
$status    = medicationInput('status');
$orderBy   = $orderColumns[medicationInput('OrderBy')] ?? 'm.medicationId';
$direction = strtoupper(medicationInput('ShortBy')) === 'ASC' ? 'ASC' : 'DESC';
$limit     = min(500, max(1, (int) medicationInput('batas') ?: 10));
$page      = max(1, (int) medicationInput('page_filter'));

$where  = [];
$params = [];

if ($keyword !== '') {
    $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
    if (isset($searchColumns[$keywordBy])) {
        $where[] = 'LOWER(COALESCE(' . $searchColumns[$keywordBy] . ", '')) LIKE :keyword";
        $params[':keyword'] = $like;
    } else {
        $parts = [];
        foreach (array_values($searchColumns) as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :search" . $index;
            $params[':search' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
}
if (isset(medicationGroups()[$group])) {
    $where[] = 'm.medicationGroup = :group';
    $params[':group'] = $group;
}
if (isset(medicationStatuses()[$status])) {
    $where[] = 'm.medicationStatus = :status';
    $params[':status'] = $status;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM medication m' . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    // Harga terendah dan tertinggi diambil per baris yang tampil saja
    $stmt = $Conn->prepare(
        'SELECT m.medicationId, m.medicationLocalCode, m.medicationName, m.medicationGroup, m.medicationCategory,
                m.ActualStock, m.medicationStatus, m.satuSehatCode,
                (SELECT f.medicationFormName FROM medication_multi_form f WHERE f.medicationId = m.medicationId AND f.conversionFactor = 1 ORDER BY f.medicationMultiFormId ASC LIMIT 1) AS defaultUnit,
                (SELECT MIN(p.medicationSellingPrice) FROM medication_selling_price p WHERE p.medicationId = m.medicationId) AS minPrice,
                (SELECT MAX(p.medicationSellingPrice) FROM medication_selling_price p WHERE p.medicationId = m.medicationId) AS maxPrice
         FROM medication m' . $whereSql . '
         ORDER BY ' . $orderBy . ' ' . $direction . ', m.medicationId DESC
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
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="11" class="text-center text-muted py-4">Data obat &amp; alkes tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses opsi ----------
    $canDetail = medicationHasAccess('Detail Medication');
    $canUpdate = medicationHasAccess('Update Medication');
    $canDelete = medicationHasAccess('Delete Medication');

    foreach ($rows as $index => $row) {
        $id   = (int) $row['medicationId'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';
        // Kode membuka modal detail; ID Medication (hijau) membuka detail resource Medication SATUSEHAT
        $code = medicationTruncate($row['medicationLocalCode']);
        $codeCell = $canDetail
            ? '<button type="button" class="btn btn-link p-0 text-start text-decoration-none modal_detail" data-id="' . $id . '">' . $code . '</button>'
            : $code;
        $satusehatCode = trim((string) ($row['satuSehatCode'] ?? ''));
        $satusehatCell = medicationTruncate($satusehatCode);
        if ($satusehatCode !== '' && $canDetail) {
            $satusehatCell = '<button type="button" class="btn btn-link p-0 text-start text-decoration-none text-success modal_detail_satusehat" data-id="' . $id . '">' . $satusehatCell . '</button>';
        } elseif ($satusehatCode !== '') {
            $satusehatCell = '<span class="text-success">' . $satusehatCell . '</span>';
        }

        // Satuan membuka modal multi satuan; harga membuka modal harga jual.
        // Nilai kosong ditampilkan sebagai label "+ Tambah" (outline merah) agar langsung dapat dilengkapi.
        $unitCell  = medicationTruncate($row['defaultUnit']);
        $priceCell = medicationEscape(medicationPriceRange($row['minPrice'], $row['maxPrice']));
        if ($canDetail) {
            $addLabel = static function (string $class) use ($id): string {
                return '<button type="button" class="badge border border-danger text-danger bg-transparent ' . $class . '" data-id="' . $id . '">+ Tambah</button>';
            };
            $unitCell = $unitCell === '-'
                ? $addLabel('modal_multi_satuan')
                : '<button type="button" class="btn btn-link p-0 text-start text-decoration-none modal_multi_satuan" data-id="' . $id . '">' . $unitCell . '</button>';
            $priceCell = $priceCell === '-'
                ? $addLabel('modal_harga_jual')
                : '<button type="button" class="btn btn-link p-0 text-start text-decoration-none text-nowrap modal_harga_jual" data-id="' . $id . '">' . $priceCell . '</button>';
        }

        // Susun opsi dropdown sesuai izin
        $options = '';
        if ($canDetail) {
            $options .= '<li><button type="button" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>';
        }
        if ($canUpdate) {
            $options .= '<li><button type="button" class="dropdown-item modal_edit" data-id="' . $id . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit</button></li>';
        }
        if ($canDetail) {
            $options .= '<li><button type="button" class="dropdown-item modal_multi_satuan" data-id="' . $id . '"><i class="bi bi-boxes me-1" aria-hidden="true"></i>Multi Satuan</button></li>';
            $options .= '<li><button type="button" class="dropdown-item modal_harga_jual" data-id="' . $id . '"><i class="bi bi-tags me-1" aria-hidden="true"></i>Harga Jual</button></li>';
        }
        if ($canDelete) {
            $options .= '<li><hr class="dropdown-divider"></li>';
            if ($row['medicationStatus'] !== 'Deleted') {
                $options .= '<li><button type="button" class="dropdown-item text-danger modal_hapus" data-id="' . $id . '"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus</button></li>';
            }
            $options .= '<li><button type="button" class="dropdown-item text-danger modal_hapus_permanen" data-id="' . $id . '"><i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus Permanen</button></li>';
        }
        $optionCell = $options === ''
            ? '-'
            : '<div class="dropdown">
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                <ul class="dropdown-menu dropdown-menu-end">' . $options . '</ul>
            </div>';

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $codeCell . '</td>
            <td>' . medicationTruncate($row['medicationName']) . '</td>
            <td>' . medicationGroupBadge($row['medicationGroup']) . '</td>
            <td>' . medicationTruncate($row['medicationCategory']) . '</td>
            <td class="text-end">' . medicationEscape(medicationNumber($row['ActualStock'])) . '</td>
            <td>' . $unitCell . '</td>
            <td class="text-nowrap">' . $priceCell . '</td>
            <td>' . $satusehatCell . '</td>
            <td class="text-center">' . medicationStatusBadge($row['medicationStatus']) . '</td>
            <td class="text-center">' . $optionCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Medication table] ' . $exception->getMessage());
    echo '<tr><td colspan="11" class="text-center text-danger">Gagal memuat data obat &amp; alkes.</td></tr>';
}
