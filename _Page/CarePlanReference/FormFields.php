<?php
/**
 * FormFields.php
 * Field form referensi rencana perawatan (vertikal) yang dipakai bersama oleh form Tambah dan Edit.
 * Semua field wajib. System pada form tambah langsung berisi SNOMED CT (K6) dan tetap dapat diubah;
 * klik 2x pada isian System menampilkan pilihan cepat (ditangani CarePlanReference.js).
 */

require_once __DIR__ . '/Common.php';

// ---------- Render field form; $prefix membedakan ID elemen Tambah dan Edit ----------
function carePlanReferenceRenderFormFields(string $prefix, array $data = []): void
{
    $value = static fn(string $key): string => carePlanReferenceEscape($data[$key] ?? '');
    $system = array_key_exists('CarePlanCategorySystem', $data) ? (string) $data['CarePlanCategorySystem'] : carePlanReferenceDefaultSystem();
    $id = static fn(string $name): string => $name . '_' . $prefix;
    $codeMax = carePlanReferenceCodeMaxLength();
    ?>
    <div class="mb-3">
        <label for="<?= $id('CarePlanCategoryName') ?>" class="form-label">Rencana Perawatan <span class="text-danger">*</span></label>
        <input type="text" name="CarePlanCategoryName" id="<?= $id('CarePlanCategoryName') ?>" class="form-control" maxlength="255" required value="<?= $value('CarePlanCategoryName') ?>" placeholder="Nama rencana perawatan (istilah lokal)">
    </div>
    <div class="mb-3">
        <label for="<?= $id('CarePlanCategoryDisplay') ?>" class="form-label">Display <span class="text-danger">*</span></label>
        <input type="text" name="CarePlanCategoryDisplay" id="<?= $id('CarePlanCategoryDisplay') ?>" class="form-control" maxlength="255" required value="<?= $value('CarePlanCategoryDisplay') ?>" placeholder="Contoh: Discharge care plan">
        <small class="text-muted">Sesuai FHIR.</small>
    </div>
    <div class="mb-3">
        <label for="<?= $id('CarePlanCategoryCode') ?>" class="form-label">Code <span class="text-danger">*</span></label>
        <input type="text" name="CarePlanCategoryCode" id="<?= $id('CarePlanCategoryCode') ?>" class="form-control" maxlength="<?= $codeMax ?>" pattern="[A-Za-z0-9.\-]+" required value="<?= $value('CarePlanCategoryCode') ?>" placeholder="Contoh: 736372004">
        <small class="text-muted">Sesuai FHIR. Maksimal <?= $codeMax ?> karakter: huruf, angka, titik, dan tanda hubung.</small>
    </div>
    <div class="mb-3">
        <label for="<?= $id('CarePlanCategorySystem') ?>" class="form-label">System <span class="text-danger">*</span></label>
        <div class="position-relative">
            <input type="url" name="CarePlanCategorySystem" id="<?= $id('CarePlanCategorySystem') ?>" class="form-control care-plan-reference-system" maxlength="2000" required value="<?= carePlanReferenceEscape($system) ?>" placeholder="<?= carePlanReferenceEscape(carePlanReferenceDefaultSystem()) ?>">
            <!-- Pilihan cepat URL system, tampil saat isian diklik 2x -->
            <div class="list-group care-plan-reference-system-suggest d-none" role="listbox" aria-label="Pilihan system">
                <?php foreach (carePlanReferenceSystemOptions() as $label => $url): ?>
                    <button type="button" class="list-group-item list-group-item-action" data-system="<?= carePlanReferenceEscape($url) ?>" role="option">
                        <span class="d-block fw-semibold"><?= carePlanReferenceEscape($label) ?></span><small class="text-muted"><?= carePlanReferenceEscape($url) ?></small>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <small class="text-muted">Sesuai FHIR. Klik 2x untuk memilih URL alternatif, atau ketik manual.</small>
    </div>
    <?php
}
