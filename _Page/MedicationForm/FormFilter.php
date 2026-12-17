<?php
/**
 * FormFilter.php
 * Mengembalikan kontrol input kata kunci dinamis sesuai dasar pencarian yang dipilih.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationFormHasAccess('List Medication Form')) {
    echo '<input type="text" name="keyword" id="keyword_form" class="form-control" disabled>';
    exit;
}

// ---------- Ambil Input ----------
$keywordBy = medicationFormInput('keyword_by');

// ---------- Output HTML ----------
if ($keywordBy === 'medicationFormGroup' || $keywordBy === 'medicationFormCategory'):
    $column      = $keywordBy === 'medicationFormGroup' ? 'medicationFormGroup' : 'medicationFormCategory';
    $placeholder = $keywordBy === 'medicationFormGroup' ? 'Semua Group' : 'Semua Kategori';
    $options     = [];

    try {
        $stmt = $Conn->query(
            "SELECT DISTINCT {$column}
             FROM medication_form_reference
             WHERE {$column} <> ''
             ORDER BY {$column} ASC"
        );
        $options = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $exception) {
        error_log('[MedicationForm filter] ' . $exception->getMessage());
        $options = [];
    }
?>
    <select name="keyword" id="keyword_form" class="form-select">
        <option value=""><?= medicationFormEscape($placeholder) ?></option>
        <?php foreach ($options as $optionValue): ?>
            <option value="<?= medicationFormEscape($optionValue) ?>">
                <?= medicationFormEscape($optionValue) ?>
            </option>
        <?php endforeach; ?>
    </select>
<?php else: ?>
    <input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari data sediaan...">
<?php
endif;
exit;
