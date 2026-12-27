<?php
/**
 * FormFields.php
 * Field form referensi imunisasi (vertikal) yang dipakai bersama oleh form Tambah dan Edit.
 * Hanya Nama Vaksin yang wajib (K3); System terisi default CVX dan tetap dapat diubah (K4).
 */

require_once __DIR__ . '/Common.php';

// ---------- Render field form; $prefix membedakan ID elemen Tambah dan Edit ----------
function imunisasiReferenceRenderFormFields(string $prefix, array $data = []): void
{
    $value = static fn(string $key): string => imunisasiReferenceEscape($data[$key] ?? '');
    $system = array_key_exists('system_vaksin', $data) ? (string) ($data['system_vaksin'] ?? '') : imunisasiReferenceDefaultSystem();
    $id = static fn(string $name): string => $name . '_' . $prefix;
    ?>
    <div class="mb-3">
        <label for="<?= $id('nama_vaksin') ?>" class="form-label">Nama Vaksin <span class="text-danger">*</span></label>
        <input type="text" name="nama_vaksin" id="<?= $id('nama_vaksin') ?>" class="form-control" maxlength="255" required value="<?= $value('nama_vaksin') ?>" placeholder="Contoh: BCG">
    </div>
    <div class="mb-3">
        <label for="<?= $id('kode_cvx') ?>" class="form-label">Kode CVX</label>
        <input type="text" name="kode_cvx" id="<?= $id('kode_cvx') ?>" class="form-control" maxlength="50" pattern="[A-Za-z0-9.\-]+" value="<?= $value('kode_cvx') ?>" placeholder="Contoh: 19">
        <small class="text-muted">Huruf, angka, titik, dan tanda hubung.</small>
    </div>
    <div class="mb-3">
        <label for="<?= $id('kode_kemenkes') ?>" class="form-label">Kode Kemenkes (KFA)</label>
        <input type="text" name="kode_kemenkes" id="<?= $id('kode_kemenkes') ?>" class="form-control" maxlength="50" inputmode="numeric" pattern="[0-9]+" value="<?= $value('kode_kemenkes') ?>" placeholder="Kode produk KFA, contoh: 93xxxxxx">
        <small class="text-muted">Hanya angka.</small>
    </div>
    <div class="mb-3">
        <label for="<?= $id('display_vaksin') ?>" class="form-label">Display</label>
        <input type="text" name="display_vaksin" id="<?= $id('display_vaksin') ?>" class="form-control" maxlength="255" value="<?= $value('display_vaksin') ?>" placeholder="Contoh: Bacillus Calmette-Guerin vaccine">
    </div>
    <div class="mb-3">
        <label for="<?= $id('system_vaksin') ?>" class="form-label">System</label>
        <input type="url" name="system_vaksin" id="<?= $id('system_vaksin') ?>" class="form-control" value="<?= imunisasiReferenceEscape($system) ?>" placeholder="<?= imunisasiReferenceEscape(imunisasiReferenceDefaultSystem()) ?>">
    </div>
    <div class="mb-3">
        <label for="<?= $id('target_penyakit') ?>" class="form-label">Target Penyakit</label>
        <input type="text" name="target_penyakit" id="<?= $id('target_penyakit') ?>" class="form-control" maxlength="255" value="<?= $value('target_penyakit') ?>" placeholder="Contoh: Tuberculosis">
    </div>
    <div class="alert alert-info mb-0">
        <small>Hanya <b>Nama Vaksin</b> yang wajib diisi. Kode CVX, Kode KFA, Display, dan System disarankan dilengkapi agar data imunisasi pasien dapat dikirim ke SATUSEHAT.</small>
    </div>
    <?php
}
