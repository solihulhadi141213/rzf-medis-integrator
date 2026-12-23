<?php
/**
 * FormFields.php
 * Menampilkan kumpulan field form obat/alkes yang dipakai bersama oleh form tambah dan form edit.
 * Field disusun vertikal (label di atas kontrol). Logika interaksi ditangani Medication.js.
 */

// ---------- Render field form; $prefix membedakan id antara form tambah dan edit ----------
function medicationRenderFormFields(string $prefix, array $data = []): void
{
    $value = static function (string $field) use ($data): string {
        return medicationEscape($data[$field] ?? '');
    };
    $id = static function (string $field) use ($prefix): string {
        return medicationEscape($prefix . '_' . $field);
    };
    $selected = static function (string $field, string $option, string $default = '') use ($data): string {
        $current = (string) ($data[$field] ?? $default);
        return $current === $option ? ' selected' : '';
    };

    $group       = (string) ($data['medicationGroup'] ?? '');
    $isDevice    = $group === 'Device';
    $typeCode    = (string) ($data['medicationTypeCode'] ?? '');
    $ingredients = medicationDecodeIngredients($data['medicationIngredient'] ?? null);
    $hasSatusehatCode = trim((string) ($data['satuSehatCode'] ?? '')) !== '';
    ?>
    <div class="row g-3">
        <!-- Group -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationGroup') ?>">Group <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('medicationGroup') ?>" name="medicationGroup" required>
                <option value="">Pilih Group</option>
                <option value="Medication"<?= $selected('medicationGroup', 'Medication') ?>>Obat (Medication)</option>
                <option value="Device"<?= $selected('medicationGroup', 'Device') ?>>Alkes (Device)</option>
            </select>
        </div>

        <!-- Kode lokal -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationLocalCode') ?>">Kode <span class="text-danger">*</span></label>
            <div class="input-group">
                <input type="text" class="form-control" id="<?= $id('medicationLocalCode') ?>" name="medicationLocalCode" maxlength="50" value="<?= $value('medicationLocalCode') ?>" data-duplicate-field="medicationLocalCode" required>
                <button type="button" class="btn btn-outline-secondary medication-generate-code" title="Generate kode">
                    <i class="bi bi-magic" aria-hidden="true"></i> Generate
                </button>
            </div>
            <small class="form-text text-muted">Format generate: MED-[12 digit] untuk obat atau DEV-[12 digit] untuk alkes.</small>
            <div class="medication-duplicate-alert" data-duplicate-for="medicationLocalCode"></div>
        </div>

        <!-- Nama/Merek -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationName') ?>">Nama/Merek <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="<?= $id('medicationName') ?>" name="medicationName" maxlength="255" value="<?= $value('medicationName') ?>" data-duplicate-field="medicationName" required>
            <div class="medication-duplicate-alert" data-duplicate-for="medicationName"></div>
        </div>

        <!-- Kategori -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationCategory') ?>">Kategori <span class="text-danger">*</span></label>
            <select class="form-select medication-select-category" id="<?= $id('medicationCategory') ?>" name="medicationCategory" required>
                <?php if (($data['medicationCategory'] ?? '') !== ''): ?>
                    <option value="<?= $value('medicationCategory') ?>" selected><?= $value('medicationCategory') ?></option>
                <?php endif; ?>
            </select>
            <small class="form-text text-muted">Pilih kategori yang tersedia atau ketik kategori baru.</small>
        </div>

        <!-- KFA -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('kfaCode') ?>">Kode KFA</label>
            <select class="form-select medication-select-kfa" id="<?= $id('kfaCode') ?>" name="kfaCode" data-duplicate-field="kfaCode">
                <?php if (($data['kfaCode'] ?? '') !== ''): ?>
                    <option value="<?= $value('kfaCode') ?>" selected><?= $value('kfaCode') ?> - <?= $value('kfaDisplay') ?></option>
                <?php endif; ?>
            </select>
            <small class="form-text text-muted">Cari berdasarkan nama obat/alkes atau kandungan dari <i>resource</i> KFA SATUSEHAT.</small>
            <div class="medication-duplicate-alert" data-duplicate-for="kfaCode"></div>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('kfaDisplay') ?>">Nama KFA</label>
            <input type="text" class="form-control" id="<?= $id('kfaDisplay') ?>" name="kfaDisplay" maxlength="255" value="<?= $value('kfaDisplay') ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('kfaSystem') ?>"><i>System</i> KFA</label>
            <input type="url" class="form-control" id="<?= $id('kfaSystem') ?>" name="kfaSystem" maxlength="255" value="<?= $value('kfaSystem') ?>" placeholder="<?= medicationEscape(medicationKfaSystem()) ?>">
        </div>

        <!-- Sediaan -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationFormName') ?>">Nama Sediaan <span class="text-danger">*</span></label>
            <select class="form-select medication-select-form" id="<?= $id('medicationFormName') ?>" name="medicationFormName" required>
                <?php if (($data['medicationFormName'] ?? '') !== ''): ?>
                    <option value="<?= $value('medicationFormName') ?>" selected><?= $value('medicationFormName') ?></option>
                <?php endif; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationFormCode') ?>">Kode Sediaan</label>
            <input type="text" class="form-control" id="<?= $id('medicationFormCode') ?>" name="medicationFormCode" maxlength="50" value="<?= $value('medicationFormCode') ?>" readonly>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationFormDisplay') ?>"><i>Display</i> Sediaan</label>
            <input type="text" class="form-control" id="<?= $id('medicationFormDisplay') ?>" name="medicationFormDisplay" maxlength="255" value="<?= $value('medicationFormDisplay') ?>" readonly>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationFormSystem') ?>"><i>System</i> Sediaan</label>
            <input type="text" class="form-control" id="<?= $id('medicationFormSystem') ?>" name="medicationFormSystem" maxlength="255" value="<?= $value('medicationFormSystem') ?>" readonly>
        </div>

        <!-- Tipe racikan -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationTypeCode') ?>">Tipe Racikan <span class="text-danger">*</span></label>
            <select class="form-select medication-type-code" id="<?= $id('medicationTypeCode') ?>" name="medicationTypeCode" required<?= $isDevice ? ' disabled' : '' ?>>
                <option value=""<?= $typeCode === '' ? ' selected' : '' ?>>Tidak Ditentukan</option>
                <?php foreach (medicationTypes() as $code => $type): ?>
                    <option value="<?= medicationEscape($code) ?>" data-display="<?= medicationEscape($type[0]) ?>"<?= $typeCode === $code ? ' selected' : '' ?>>
                        <?= medicationEscape($code . ' - ' . $type[0] . ' (' . $type[1] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">Group Alkes selalu memakai tipe NC (Non Racikan).</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationTypeDisplay') ?>"><i>Display</i> Racikan</label>
            <input type="text" class="form-control" id="<?= $id('medicationTypeDisplay') ?>" name="medicationTypeDisplay" maxlength="255" value="<?= $value('medicationTypeDisplay') ?>"<?= $isDevice ? ' readonly' : '' ?>>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationTypeSystem') ?>"><i>System</i> Racikan</label>
            <input type="url" class="form-control" id="<?= $id('medicationTypeSystem') ?>" name="medicationTypeSystem" maxlength="255" value="<?= $value('medicationTypeSystem') ?>" placeholder="<?= medicationEscape(medicationTypeSystem()) ?>" data-default-system="<?= medicationEscape(medicationTypeSystem()) ?>"<?= $isDevice ? ' readonly' : '' ?>>
        </div>

        <!-- Manufaktur -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('manufacturerId') ?>">ID Manufaktur</label>
            <select class="form-select medication-select-manufacturer" id="<?= $id('manufacturerId') ?>" name="manufacturerId">
                <?php if (($data['manufacturerId'] ?? '') !== ''): ?>
                    <option value="<?= $value('manufacturerId') ?>" selected><?= $value('manufacturerId') ?> - <?= $value('manufacturerName') ?></option>
                <?php endif; ?>
            </select>
            <small class="form-text text-muted">Cari nama manufaktur dari <i>resource Organization</i> SATUSEHAT.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('manufacturerName') ?>">Nama Manufaktur</label>
            <input type="text" class="form-control" id="<?= $id('manufacturerName') ?>" name="manufacturerName" maxlength="255" value="<?= $value('manufacturerName') ?>">
        </div>

        <!-- Ingredient (khusus racikan) -->
        <div class="col-12 medication-ingredient-section<?= (!$isDevice && in_array($typeCode, ['SD', 'EP'], true)) ? '' : ' d-none' ?>">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="form-label mb-0"><i>Ingredient</i> / Kandungan</span>
                <button type="button" class="btn btn-sm btn-outline-primary medication-add-ingredient">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Ingredient
                </button>
            </div>
            <input type="hidden" name="medicationIngredient" class="medication-ingredient-input" value="<?= medicationEscape($ingredients ? json_encode($ingredients, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '') ?>">
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center">No</th>
                            <th scope="col">Kode KFA</th>
                            <th scope="col">Nama Zat/Kandungan</th>
                            <th scope="col">Numerator</th>
                            <th scope="col">Denominator</th>
                            <th scope="col" class="text-center">Opsi</th>
                        </tr>
                    </thead>
                    <tbody class="medication-ingredient-list">
                        <tr><td colspan="6" class="text-center text-muted">Belum ada ingredient.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Harga dan stok -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('CostPrice') ?>">Harga Pokok</label>
            <input type="text" class="form-control medication-number-input" id="<?= $id('CostPrice') ?>" name="CostPrice" inputmode="decimal" autocomplete="off" maxlength="20" placeholder="0" value="<?= medicationEscape(medicationFormatInputNumber($data['CostPrice'] ?? null)) ?>">
            <small class="form-text text-muted">Harga pokok penjualan (Rp).</small>
        </div>
        <?php if ($prefix === 'add'): ?>
            <!-- Harga jual dasar (disimpan ke medication_selling_price bila diisi) -->
            <div class="col-12">
                <label class="form-label" for="<?= $id('sellingPrice') ?>">Harga Jual</label>
                <input type="text" class="form-control medication-number-input" id="<?= $id('sellingPrice') ?>" name="sellingPrice" inputmode="decimal" autocomplete="off" maxlength="20" placeholder="0">
                <small class="form-text text-muted">Harga dasar penjualan (Rp). Kosongkan bila belum ditentukan.</small>
            </div>
        <?php endif; ?>
        <div class="col-12">
            <label class="form-label" for="<?= $id('ActualStock') ?>">Stok Aktual</label>
            <input type="text" class="form-control medication-number-input" id="<?= $id('ActualStock') ?>" name="ActualStock" inputmode="decimal" autocomplete="off" maxlength="20" placeholder="0" value="<?= medicationEscape(medicationFormatInputNumber($data['ActualStock'] ?? null)) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('MinimumStock') ?>">Stok Minimum</label>
            <input type="text" class="form-control medication-number-input" id="<?= $id('MinimumStock') ?>" name="MinimumStock" inputmode="decimal" autocomplete="off" maxlength="20" placeholder="0" value="<?= medicationEscape(medicationFormatInputNumber($data['MinimumStock'] ?? null)) ?>">
            <small class="form-text text-muted">Batas stok minimal sebagai acuan peringatan stok hampir habis.</small>
        </div>

        <?php if ($prefix === 'add'): ?>
            <!-- Satuan default (disimpan ke medication_multi_form dengan faktor konversi 1) -->
            <div class="col-12">
                <label class="form-label" for="<?= $id('defaultUnitName') ?>">Satuan <span class="text-danger">*</span></label>
                <select class="form-select medication-select-unit" id="<?= $id('defaultUnitName') ?>" name="defaultUnitName" required></select>
                <small class="form-text text-muted">Satuan default (faktor konversi 1). Pilih dari referensi atau ketik manual bila tidak ditemukan (mis. Strip, Dus, Box).</small>
            </div>
        <?php endif; ?>

        <!-- Status -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('medicationStatus') ?>">Status <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('medicationStatus') ?>" name="medicationStatus" required>
                <?php foreach (medicationStatuses() as $status => $item): ?>
                    <option value="<?= medicationEscape($status) ?>"<?= $selected('medicationStatus', $status, 'Available') ?>><?= medicationEscape($item[0] . ' (' . $status . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- ID Medication SATUSEHAT -->
        <div class="col-12">
            <label class="form-label" for="<?= $id('satuSehatCode') ?>">ID Medication</label>
            <input type="text" class="form-control" id="<?= $id('satuSehatCode') ?>" name="satuSehatCode" maxlength="100" value="<?= $value('satuSehatCode') ?>" data-duplicate-field="satuSehatCode">
            <div class="form-check mt-2">
                <input class="form-check-input medication-send-satusehat" type="checkbox" value="1" id="<?= $id('send_satusehat') ?>" name="send_satusehat"<?= $hasSatusehatCode ? ' checked' : '' ?>>
                <label class="form-check-label" for="<?= $id('send_satusehat') ?>">
                    <?= $hasSatusehatCode ? 'Perbarui data pada' : 'Kirim data ke' ?> <i>resource Medication</i> SATUSEHAT
                </label>
            </div>
            <small class="form-text text-muted">Jika dicentang, ID Medication diisi otomatis dari SATUSEHAT. Jika tidak, ID Medication dapat diisi manual.</small>
            <div class="medication-duplicate-alert" data-duplicate-for="satuSehatCode"></div>
        </div>
    </div>
    <?php
}
