<?php
/**
 * ProsesPertanyaanQuestionnaireReference.php
 * Tambah, ubah, atau hapus satu pertanyaan beserta pilihan jawabannya dalam satu transaksi
 * (pola ProsesReferensiCoded pada fitur Observation). Memakai izin Edit Questionnaire Reference (K2).
 * Aturan K3: pertanyaan yang sudah dijawab tidak dapat dihapus dan linkId/tipenya tidak dapat diubah;
 * pilihan yang sudah dipakai jawaban tidak dapat dihapus dan kode/system-nya tidak dapat diubah.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireReferenceHasAccess('Edit Questionnaire Reference')) {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
questionnaireReferenceRequireCsrf();

// ---------- Ambil Input ----------
$questionnaireId = questionnaireReferencePostId('id_questionnaire');
$action = questionnaireReferenceInput('action');
if ($questionnaireId < 1 || !in_array($action, ['create', 'update', 'delete'], true)) {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The request is invalid.'], 422);
}
$optionRows = isset($_POST['options']) && is_array($_POST['options']) ? array_values(array_filter($_POST['options'], 'is_array')) : [];

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    if (!questionnaireReferenceGetRecord($questionnaireId, true)) {
        $Conn->rollBack();
        questionnaireReferenceJson(['status' => 'error', 'message' => 'The questionnaire was not found.'], 404);
    }

    $item = null;
    if ($action !== 'create') {
        $item = questionnaireReferenceGetItem($questionnaireId, questionnaireReferencePostId('item_id'));
        if (!$item) {
            $Conn->rollBack();
            questionnaireReferenceJson(['status' => 'error', 'message' => 'The question was not found.'], 404);
        }
    }
    $itemId = $item ? (int) $item['id_questionnaire_item'] : 0;
    $tree = questionnaireReferenceItemTree(questionnaireReferenceItems($questionnaireId));

    // ---------- Hapus (sub-pertanyaan ikut terhapus lewat FK CASCADE) ----------
    if ($action === 'delete') {
        $ids = array_merge([$itemId], questionnaireReferenceDescendantIds($tree, $itemId));
        $answerStmt = $Conn->prepare('SELECT COUNT(*) FROM questionnaire_response_answer WHERE id_questionnaire_item IN (' . implode(',', array_map('intval', $ids)) . ')');
        $answerStmt->execute();
        $answers = (int) $answerStmt->fetchColumn();
        if ($answers > 0) {
            $Conn->rollBack();
            questionnaireReferenceJson(['status' => 'error', 'message' => 'The question or its sub-questions already have ' . $answers . ' answer(s) and cannot be deleted.'], 409);
        }
        $Conn->prepare('DELETE FROM questionnaire_item WHERE id_questionnaire_item = :id AND id_questionnaire = :questionnaire')
            ->execute([':id' => $itemId, ':questionnaire' => $questionnaireId]);
        questionnaireReferenceTouch($questionnaireId);
        $Conn->commit();
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Questionnaire Reference');
        questionnaireReferenceJson(['status' => 'success', 'message' => 'Pertanyaan berhasil dihapus' . (count($ids) > 1 ? ' beserta ' . (count($ids) - 1) . ' sub-pertanyaan.' : '.')]);
    }

    // ---------- Induk pertanyaan ----------
    $parent = null;
    if ($action === 'create') {
        $parentId = questionnaireReferencePostId('parent_item_id');
        if ($parentId > 0) {
            $parent = questionnaireReferenceGetItem($questionnaireId, $parentId);
            if (!$parent) {
                $Conn->rollBack();
                questionnaireReferenceJson(['status' => 'error', 'message' => 'The parent question was not found.'], 404);
            }
        }
    } elseif (!empty($item['parent_item_id'])) {
        $parent = questionnaireReferenceGetItem($questionnaireId, (int) $item['parent_item_id']);
    }

    // ---------- Validasi item dan pilihan ----------
    try {
        $data = questionnaireReferenceValidateItem($_POST, $item, $parent, $itemId > 0 && !empty($tree[$itemId]));
        if (questionnaireReferenceLinkIdUsed($questionnaireId, $data['linkId'], $itemId)) {
            throw new InvalidArgumentException('The linkId "' . $data['linkId'] . '" is already used in this questionnaire.');
        }
        $existingOptions = $itemId > 0 ? questionnaireReferenceItemOptions($itemId) : [];
        $options = questionnaireReferenceValidateOptions($optionRows, $existingOptions, $data['itemType']);
    } catch (InvalidArgumentException $exception) {
        $Conn->rollBack();
        questionnaireReferenceJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }

    // ---------- Simpan ----------
    if ($action === 'create') {
        $itemId = questionnaireReferenceInsertItem($questionnaireId, $parent ? (int) $parent['id_questionnaire_item'] : null, $data);
    } else {
        $Conn->prepare(
            'UPDATE questionnaire_item SET linkId = :linkId, itemText = :itemText, itemType = :itemType, isRequired = :isRequired,
                isRepeats = :isRepeats, maxLength = :maxLength, referenceResource = :referenceResource, quantityUnit = :quantityUnit,
                quantityUnitCode = :quantityUnitCode, quantityUnitSystem = :quantityUnitSystem, sortOrder = :sortOrder
             WHERE id_questionnaire_item = :id AND id_questionnaire = :questionnaire'
        )->execute([
            ':linkId'             => $data['linkId'],
            ':itemText'           => $data['itemText'],
            ':itemType'           => $data['itemType'],
            ':isRequired'         => $data['isRequired'],
            ':isRepeats'          => $data['isRepeats'],
            ':maxLength'          => $data['maxLength'],
            ':referenceResource'  => $data['referenceResource'],
            ':quantityUnit'       => $data['quantityUnit'],
            ':quantityUnitCode'   => $data['quantityUnitCode'],
            ':quantityUnitSystem' => $data['quantityUnitSystem'],
            ':sortOrder'          => $data['sortOrder'] ?? (int) $item['sortOrder'],
            ':id'                 => $itemId,
            ':questionnaire'      => $questionnaireId,
        ]);
    }
    questionnaireReferenceSaveOptions($itemId, $options);
    questionnaireReferenceTouch($questionnaireId);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Questionnaire Reference');
    questionnaireReferenceJson(['status' => 'success', 'message' => $action === 'create' ? 'Pertanyaan berhasil ditambahkan.' : 'Pertanyaan berhasil diperbarui.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[QuestionnaireReference item ' . $action . '] ' . $exception->getMessage());
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The question could not be saved.'], 500);
}
