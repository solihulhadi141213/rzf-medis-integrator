<?php
/**
 * FormFields.php
 * Menampilkan kumpulan field form referensi pemeriksaan yang dipakai bersama oleh form tambah dan form edit.
 * Field disusun vertikal (label di atas kontrol). Logika interaksi ditangani Observation.js.
 */

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function observationRenderFormFields(string $prefix, array $data = []): void
{
    $value = static function (string $field) use ($data): string {
        return observationEscape($data[$field] ?? '');
    };
    $id = static function (string $field) use ($prefix): string {
        return observationEscape($prefix . '_' . $field);
    };
    $isEdit = $prefix === 'edit';
    $resultType = (string) ($data['resultType'] ?? '');
    $interpretation = (string) ($data['InterpretationType'] ?? '');
    $allowedMap = observationEscape(json_encode(observationAllowedInterpretations()));
    ?>
    <div class="row g-3">
        <!-- ========== Kategori ========== -->
        <div class="col-12">
            <h6 class="fw-semibold mb-0">Kategori</h6>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('categoryName') ?>">Kategori Pemeriksaan <span class="text-danger">*</span></label>
            <select class="form-select observation-select-category" id="<?= $id('categoryName') ?>" name="categoryName" required>
                <?php if (($data['categoryName'] ?? '') !== ''): ?>
                    <option value="<?= $value('categoryName') ?>" selected><?= $value('categoryName') ?></option>
                <?php endif; ?>
            </select>
            <small class="form-text text-muted">Pilih kategori yang tersedia atau ketik kategori baru.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('categoryCode') ?>">Kode Kategori</label>
            <input type="text" class="form-control" id="<?= $id('categoryCode') ?>" name="categoryCode" maxlength="20" value="<?= $value('categoryCode') ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('categoryDisplay') ?>"><i>Display</i> Kategori</label>
            <input type="text" class="form-control" id="<?= $id('categoryDisplay') ?>" name="categoryDisplay" maxlength="255" value="<?= $value('categoryDisplay') ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('categorySystem') ?>"><i>System</i> Kategori</label>
            <input type="url" class="form-control" id="<?= $id('categorySystem') ?>" name="categorySystem" maxlength="255" value="<?= $value('categorySystem') ?>" placeholder="<?= observationEscape(observationCategorySystem()) ?>" data-default-system="<?= observationEscape(observationCategorySystem()) ?>">
        </div>

        <!-- ========== Pemeriksaan ========== -->
        <div class="col-12">
            <h6 class="fw-semibold mb-0 mt-2">Pemeriksaan</h6>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('observationName') ?>">Nama Pemeriksaan <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="<?= $id('observationName') ?>" name="observationName" maxlength="255" value="<?= $value('observationName') ?>" data-duplicate-field="observationName" required>
            <div class="observation-duplicate-alert" data-duplicate-for="observationName"></div>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('observationCode') ?>">Kode Pemeriksaan</label>
            <input type="text" class="form-control" id="<?= $id('observationCode') ?>" name="observationCode" maxlength="20" value="<?= $value('observationCode') ?>" data-duplicate-field="observationCode">
            <small class="form-text text-muted">Kode standar FHIR (misalnya kode LOINC), diketik manual.</small>
            <div class="observation-duplicate-alert" data-duplicate-for="observationCode"></div>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('observationDisplay') ?>"><i>Display</i> Pemeriksaan</label>
            <input type="text" class="form-control" id="<?= $id('observationDisplay') ?>" name="observationDisplay" maxlength="255" value="<?= $value('observationDisplay') ?>" data-duplicate-field="observationDisplay">
            <small class="form-text text-muted">Nama baku sesuai LOINC (bahasa Inggris).</small>
            <div class="observation-duplicate-alert" data-duplicate-for="observationDisplay"></div>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('observationSystem') ?>"><i>System</i> Pemeriksaan</label>
            <input type="url" class="form-control" id="<?= $id('observationSystem') ?>" name="observationSystem" maxlength="255" value="<?= $isEdit ? $value('observationSystem') : observationEscape(observationLoincSystem()) ?>" placeholder="<?= observationEscape(observationLoincSystem()) ?>">
        </div>

        <!-- ========== Satuan ========== -->
        <div class="col-12">
            <h6 class="fw-semibold mb-0 mt-2">Satuan</h6>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('unitName') ?>">Satuan/Unit</label>
            <select class="form-select observation-select-unit" id="<?= $id('unitName') ?>" name="unitName">
                <?php if (($data['unitName'] ?? '') !== ''): ?>
                    <option value="<?= $value('unitName') ?>" selected><?= $value('unitName') ?></option>
                <?php endif; ?>
            </select>
            <small class="form-text text-muted">Tidak wajib. Hasil Coded, Boolean, dan Text biasanya tanpa satuan.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('unitCode') ?>">Kode Unit</label>
            <input type="text" class="form-control" id="<?= $id('unitCode') ?>" name="unitCode" maxlength="20" value="<?= $value('unitCode') ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('unitDisplay') ?>"><i>Display</i> Unit</label>
            <input type="text" class="form-control" id="<?= $id('unitDisplay') ?>" name="unitDisplay" maxlength="255" value="<?= $value('unitDisplay') ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('unitSystem') ?>"><i>System</i> Unit</label>
            <input type="url" class="form-control" id="<?= $id('unitSystem') ?>" name="unitSystem" maxlength="255" value="<?= $value('unitSystem') ?>" placeholder="<?= observationEscape(observationUnitSystem()) ?>" data-default-system="<?= observationEscape(observationUnitSystem()) ?>">
        </div>

        <!-- ========== Hasil & Interpretasi ========== -->
        <div class="col-12">
            <h6 class="fw-semibold mb-0 mt-2">Hasil &amp; Interpretasi</h6>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('resultType') ?>">Tipe Hasil <span class="text-danger">*</span></label>
            <select class="form-select observation-result-type" id="<?= $id('resultType') ?>" name="resultType" data-allowed="<?= $allowedMap ?>" required>
                <option value="">Pilih Tipe Hasil</option>
                <?php foreach (observationResultTypes() as $type => $label): ?>
                    <option value="<?= observationEscape($type) ?>"<?= $resultType === $type ? ' selected' : '' ?>><?= observationEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('InterpretationType') ?>">Interpretasi <span class="text-danger">*</span></label>
            <select class="form-select observation-interpretation" id="<?= $id('InterpretationType') ?>" name="InterpretationType" required>
                <option value="">Pilih Interpretasi</option>
                <?php foreach (observationInterpretationTypes() as $type => $label): ?>
                    <option value="<?= observationEscape($type) ?>"<?= $interpretation === $type ? ' selected' : '' ?>><?= observationEscape($label) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">Numeric/Decimal: Range atau None. Coded/Boolean: Coded. Text: None.</small>
        </div>
        <div class="col-12">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="<?= $id('allowSex') ?>" name="allowSex" value="1"<?= (int) ($data['allowSex'] ?? 0) === 1 ? ' checked' : '' ?>>
                <label class="form-check-label" for="<?= $id('allowSex') ?>">Hasil dikelompokkan berdasarkan gender</label>
            </div>
        </div>
        <div class="col-12">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="<?= $id('allowAge') ?>" name="allowAge" value="1"<?= (int) ($data['allowAge'] ?? 0) === 1 ? ' checked' : '' ?>>
                <label class="form-check-label" for="<?= $id('allowAge') ?>">Hasil dikelompokkan berdasarkan kelas usia</label>
            </div>
        </div>
        <?php if ($isEdit): ?>
            <div class="col-12">
                <label class="form-label" for="<?= $id('status') ?>">Status <span class="text-danger">*</span></label>
                <select class="form-select" id="<?= $id('status') ?>" name="status" required>
                    <option value="1"<?= (int) ($data['status'] ?? 1) === 1 ? ' selected' : '' ?>>Active</option>
                    <option value="0"<?= (int) ($data['status'] ?? 1) === 0 ? ' selected' : '' ?>>Deleted</option>
                </select>
            </div>
        <?php endif; ?>
    </div>
    <?php
}
