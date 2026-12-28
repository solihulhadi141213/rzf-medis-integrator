<?php
/**
 * FormFields.php
 * Field form referensi evaluasi klinis (vertikal) yang dipakai bersama oleh form Tambah dan Edit.
 * Semua field wajib dan ditandai * (K2). System pada form tambah langsung berisi SNOMED CT dan tetap dapat diubah (K8).
 */

require_once __DIR__ . '/Common.php';

// ---------- Render field form; $prefix membedakan ID elemen Tambah dan Edit ----------
function clinicalImpressionReferenceRenderFormFields(string $prefix, array $data = []): void
{
    $value = static fn(string $key): string => clinicalImpressionReferenceEscape($data[$key] ?? '');
    $system = array_key_exists('clinical_impression_system', $data) ? (string) $data['clinical_impression_system'] : clinicalImpressionReferenceDefaultSystem();
    $id = static fn(string $name): string => $name . '_' . $prefix;
    $codeMax = clinicalImpressionReferenceCodeMaxLength();
    $systemMax = clinicalImpressionReferenceSystemMaxLength();
    ?>
    <div class="mb-3">
        <label for="<?= $id('clinical_impression_name') ?>" class="form-label">Nama Evaluasi Klinis <span class="text-danger">*</span></label>
        <input type="text" name="clinical_impression_name" id="<?= $id('clinical_impression_name') ?>" class="form-control" maxlength="255" required value="<?= $value('clinical_impression_name') ?>" placeholder="Nama evaluasi klinis (istilah lokal)">
    </div>
    <div class="mb-3">
        <label for="<?= $id('clinical_impression_code') ?>" class="form-label">Kode Evaluasi Klinis <span class="text-danger">*</span></label>
        <input type="text" name="clinical_impression_code" id="<?= $id('clinical_impression_code') ?>" class="form-control" maxlength="<?= $codeMax ?>" pattern="[A-Za-z0-9.\-]+" required value="<?= $value('clinical_impression_code') ?>" placeholder="Kode sesuai FHIR">
        <small class="text-muted">Sesuai FHIR. Maksimal <?= $codeMax ?> karakter: huruf, angka, titik, dan tanda hubung.</small>
    </div>
    <div class="mb-3">
        <label for="<?= $id('clinical_impression_display') ?>" class="form-label">Display Evaluasi Klinis <span class="text-danger">*</span></label>
        <input type="text" name="clinical_impression_display" id="<?= $id('clinical_impression_display') ?>" class="form-control" maxlength="255" required value="<?= $value('clinical_impression_display') ?>" placeholder="Display sesuai FHIR">
        <small class="text-muted">Sesuai FHIR.</small>
    </div>
    <div class="mb-3">
        <label for="<?= $id('clinical_impression_system') ?>" class="form-label">System Evaluasi Klinis <span class="text-danger">*</span></label>
        <input type="url" name="clinical_impression_system" id="<?= $id('clinical_impression_system') ?>" class="form-control" maxlength="<?= $systemMax ?>" required value="<?= clinicalImpressionReferenceEscape($system) ?>" placeholder="<?= clinicalImpressionReferenceEscape(clinicalImpressionReferenceDefaultSystem()) ?>">
        <small class="text-muted">Sesuai FHIR. Umumnya <?= clinicalImpressionReferenceEscape(clinicalImpressionReferenceDefaultSystem()) ?> (SNOMED CT); dapat diubah. Harus URL http/https, maksimal <?= $systemMax ?> karakter.</small>
    </div>
    <?php
}
