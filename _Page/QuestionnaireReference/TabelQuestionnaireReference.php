<?php
/**
 * TabelQuestionnaireReference.php
 * Menampilkan baris tabel referensi kuesioner beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireReferenceHasAccess('List Questionnaire Reference')) {
    echo '<tr><td colspan="8" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query ----------
[$whereSql, $params] = questionnaireReferenceBuildFilter($_POST);
$orderSql = questionnaireReferenceBuildOrder($_POST);
$limit = min(500, max(1, (int) questionnaireReferenceInput('batas') ?: 10));
$page  = max(1, (int) questionnaireReferenceInput('page_filter'));

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM questionnaire q' . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT q.id_questionnaire, q.questionnaireSource, q.questionnaireCode, q.questionnaireTitle, q.questionnaireVersion, q.status,
                (SELECT COUNT(*) FROM questionnaire_item i WHERE i.id_questionnaire = q.id_questionnaire) AS itemCount
         FROM questionnaire q' . $whereSql . $orderSql . '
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
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="8" class="text-center text-muted py-4">Data referensi kuesioner tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canDetail = questionnaireReferenceHasAccess('Detail Questionnaire Reference');
    $canEdit   = questionnaireReferenceHasAccess('Edit Questionnaire Reference');
    $canDelete = questionnaireReferenceHasAccess('Hapus Questionnaire Reference');

    foreach ($rows as $index => $row) {
        $id   = (int) $row['id_questionnaire'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        // ---------- Opsi dropdown sesuai izin (kelola pertanyaan memakai izin Edit, K2) ----------
        $options = [];
        if ($canDetail) {
            $options[] = '<li><button type="button" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Detail</button></li>';
        }
        if ($canEdit) {
            $options[] = '<li><button type="button" class="dropdown-item modal_pertanyaan" data-id="' . $id . '"><i class="bi bi-list-check me-1" aria-hidden="true"></i>Kelola Pertanyaan</button></li>';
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

        // Jumlah pertanyaan dapat diklik untuk membuka kelola pertanyaan
        $itemCount = (int) $row['itemCount'];
        $itemCell = $canEdit
            ? '<button type="button" class="btn btn-link p-0 text-decoration-none modal_pertanyaan" data-id="' . $id . '">' . $itemCount . '</button>'
            : (string) $itemCount;

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . questionnaireReferenceTruncate($row['questionnaireCode']) . '</td>
            <td>' . questionnaireReferenceTruncate($row['questionnaireTitle'], 40) . '</td>
            <td>' . questionnaireReferenceSourceBadge($row['questionnaireSource']) . '</td>
            <td>' . questionnaireReferenceTruncate($row['questionnaireVersion']) . '</td>
            <td class="text-center">' . $itemCell . '</td>
            <td>' . questionnaireReferenceStatusBadge($row['status']) . '</td>
            <td class="text-center">' . $optionCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[QuestionnaireReference table] ' . $exception->getMessage());
    echo '<tr><td colspan="8" class="text-center text-danger">Gagal memuat data referensi kuesioner.</td></tr>';
}
