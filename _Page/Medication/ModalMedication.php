<?php
/**
 * ModalMedication.php
 * Kumpulan modal untuk fitur Master Obat & Alkes.
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!medicationHasAccess('List Medication')) {
    return;
}

$medicationCsrf = medicationEscape(medicationCsrfToken());

// Hitung total baris untuk informasi awal modal export (diperbarui lagi saat modal dibuka).
$totalMedicationRows = 0;
try {
    $totalMedicationRows = (int) $Conn->query('SELECT COUNT(*) FROM medication')->fetchColumn();
} catch (Throwable $exception) {
    $totalMedicationRows = 0;
}
?>
<!-- ================================================================== -->
<!-- Filter Data -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalFilter" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilter" autocomplete="off">
                <input type="hidden" name="page_filter" id="page_filter" value="1">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="batas" class="form-label">Batas Data</label>
                        <select name="batas" id="batas" class="form-select">
                            <option value="5">5</option>
                            <option selected value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="OrderBy" class="form-label">Dasar Urutan</label>
                        <select name="OrderBy" id="OrderBy" class="form-select">
                            <option value="">Terbaru (ID)</option>
                            <option value="medicationLocalCode">Kode</option>
                            <option value="medicationName">Nama/Merek</option>
                            <option value="medicationGroup">Group</option>
                            <option value="medicationCategory">Kategori</option>
                            <option value="ActualStock">Stok</option>
                            <option value="medicationStatus">Status</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ShortBy" class="form-label">Tipe Urutan</label>
                        <select name="ShortBy" id="ShortBy" class="form-select">
                            <option value="ASC">A To Z</option>
                            <option selected value="DESC">Z To A</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_group" class="form-label">Group</label>
                        <select name="group" id="filter_group" class="form-select">
                            <option value="">Semua Group</option>
                            <?php foreach (medicationGroups() as $groupValue => $groupLabel): ?>
                                <option value="<?= medicationEscape($groupValue) ?>"><?= medicationEscape($groupLabel . ' (' . $groupValue . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_status" class="form-label">Status</label>
                        <select name="status" id="filter_status" class="form-select">
                            <option value="">Semua Status</option>
                            <?php foreach (medicationStatuses() as $statusValue => $statusItem): ?>
                                <option value="<?= medicationEscape($statusValue) ?>"><?= medicationEscape($statusItem[0]) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="keyword_by" class="form-label">Dasar Pencarian</label>
                        <select name="keyword_by" id="keyword_by" class="form-select">
                            <option value="">Semua Kolom</option>
                            <option value="medicationLocalCode">Kode</option>
                            <option value="medicationName">Nama/Merek</option>
                            <option value="medicationCategory">Kategori</option>
                            <option value="kfaCode">Kode KFA</option>
                            <option value="satuSehatCode">ID Medication</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword_form" class="form-control" maxlength="255" placeholder="Cari obat atau alkes...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded">
                        <i class="bi bi-check"></i> Tampilkan
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================================================================== -->
<!-- Tambah Obat & Alkes -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalTambah" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" class="medication-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $medicationCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Obat &amp; Alkes</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php medicationRenderFormFields('add'); ?>
                    <div class="mt-3" id="NotifikasiTambah"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonTambah">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================================================================== -->
<!-- Tambah Ingredient (modal berlapis di atas form tambah/edit) -->
<!-- ================================================================== -->
<div class="modal fade modal-stacked" id="ModalIngredient" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesIngredient" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-capsule"></i> Tambah <i>Ingredient</i></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="ingredient_kfa">Nama/Zat Kandungan <span class="text-danger">*</span></label>
                        <select class="form-select" id="ingredient_kfa" required></select>
                        <small class="form-text text-muted">Pencarian zat aktif dari <i>resource</i> KFA SATUSEHAT.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="ingredient_numerator_amount">Jumlah <i>Numerator</i> <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="ingredient_numerator_amount" min="0.0001" step="any" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="ingredient_numerator">Satuan <i>Numerator</i> <span class="text-danger">*</span></label>
                        <select class="form-select" id="ingredient_numerator" required></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="ingredient_denominator_amount">Jumlah <i>Denominator</i> <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="ingredient_denominator_amount" min="0.0001" step="any" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="ingredient_denominator">Satuan <i>Denominator</i> <span class="text-danger">*</span></label>
                        <select class="form-select" id="ingredient_denominator" required></select>
                    </div>
                    <div id="NotifikasiIngredient"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================================================================== -->
<!-- Detail Obat & Alkes -->
<!-- ================================================================== -->
<!-- Detail Medication (resource SATUSEHAT) -->
<div class="modal fade" id="ModalDetailSatuSehat" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cloud-check"></i> Detail Medication (SATUSEHAT)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="FormDetailSatuSehat"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalDetail" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Obat &amp; Alkes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="FormDetail"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ================================================================== -->
<!-- Edit Obat & Alkes -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalEdit" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEdit" class="medication-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $medicationCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Obat &amp; Alkes</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEdit"></div>
                    <div class="mt-3" id="NotifikasiEdit"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonEdit">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================================================================== -->
<!-- Hapus (Soft) Obat & Alkes -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalHapus" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapus" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $medicationCsrf ?>">
                <input type="hidden" name="mode" value="soft">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Obat &amp; Alkes</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapus"></div>
                    <div class="mt-2" id="NotifikasiHapus"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonHapus">
                        <i class="bi bi-check"></i> Ya, Hapus
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================================================================== -->
<!-- Hapus (Hard) Obat & Alkes -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalHapusPermanen" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusPermanen" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $medicationCsrf ?>">
                <input type="hidden" name="mode" value="hard">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash3"></i> Hapus Permanen Obat &amp; Alkes</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapusPermanen"></div>
                    <div class="mt-2" id="NotifikasiHapusPermanen"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonHapusPermanen">
                        <i class="bi bi-check"></i> Ya, Hapus Permanen
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================================================================== -->
<!-- Multi Satuan -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalMultiSatuan" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-boxes"></i> Multi Satuan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="FormMultiSatuan"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Tambah / Edit Multi Satuan (modal berlapis) -->
<div class="modal fade modal-stacked" id="ModalFormMultiSatuan" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesMultiSatuan" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $medicationCsrf ?>">
                <input type="hidden" name="action" id="multi_form_action" value="create">
                <input type="hidden" name="medicationId" id="multi_form_medication_id" value="">
                <input type="hidden" name="medicationMultiFormId" id="multi_form_id" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalFormMultiSatuanLabel"><i class="bi bi-plus"></i> Tambah Multi Satuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="multi_form_name">Nama Satuan/Sediaan <span class="text-danger">*</span></label>
                        <select class="form-select" id="multi_form_name" name="medicationFormName" required></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="multi_form_code">Kode Satuan/Sediaan</label>
                        <input type="text" class="form-control" id="multi_form_code" name="medicationFormCode" maxlength="50" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="multi_form_display"><i>Display</i> Satuan/Sediaan</label>
                        <input type="text" class="form-control" id="multi_form_display" name="medicationFormDisplay" maxlength="255" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="multi_form_system"><i>System</i> Satuan/Sediaan</label>
                        <input type="text" class="form-control" id="multi_form_system" name="medicationFormSystem" maxlength="255" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="multi_form_factor">Faktor Konversi <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="multi_form_factor" name="conversionFactor" min="0.01" max="9999999999999.99" step="0.01" required>
                        <small class="form-text text-muted">Jumlah satuan ini untuk setiap 1 satuan utama. Stok = Stok Aktual × Faktor Konversi. Faktor konversi 1 hanya untuk satuan default (satu per obat/alkes).</small>
                    </div>
                    <div id="NotifikasiMultiSatuan"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonMultiSatuan">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Hapus Multi Satuan (modal berlapis) -->
<div class="modal fade modal-stacked" id="ModalHapusMultiSatuan" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusMultiSatuan" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $medicationCsrf ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="medicationId" id="delete_multi_form_medication_id" value="">
                <input type="hidden" name="medicationMultiFormId" id="delete_multi_form_id" value="">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Multi Satuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="delete_multi_form_preview"></div>
                    <div class="alert alert-danger mb-0 mt-2">Satuan yang dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus satuan ini?</div>
                    <div class="mt-2" id="NotifikasiHapusMultiSatuan"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonHapusMultiSatuan">
                        <i class="bi bi-check"></i> Ya, Hapus
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================================================================== -->
<!-- Harga Jual -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalHargaJual" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-tags"></i> Harga Jual</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="FormHargaJual"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Tambah / Edit Harga Jual (modal berlapis) -->
<div class="modal fade modal-stacked" id="ModalFormHargaJual" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHargaJual" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $medicationCsrf ?>">
                <input type="hidden" name="action" id="price_action" value="create">
                <input type="hidden" name="medicationId" id="price_medication_id" value="">
                <input type="hidden" name="medicationSellingPriceId" id="price_id" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalFormHargaJualLabel"><i class="bi bi-plus"></i> Tambah Harga Jual</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="price_name">Kategori Harga <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="price_name" name="medicationSellingPriceName" maxlength="100" placeholder="Contoh: Umum, BPJS, Asuransi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="price_description">Deskripsi</label>
                        <input type="text" class="form-control" id="price_description" name="medicationSellingPriceDescription" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="price_value">Harga Jual <span class="text-danger">*</span></label>
                        <input type="text" class="form-control medication-number-input" id="price_value" name="medicationSellingPrice" inputmode="decimal" autocomplete="off" maxlength="20" placeholder="0" required>
                        <small class="form-text text-muted">Harga jual dalam Rupiah (titik ribuan otomatis).</small>
                    </div>
                    <div id="NotifikasiHargaJual"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonHargaJual">
                        <i class="bi bi-save"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Detail Harga Jual (modal berlapis) -->
<div class="modal fade modal-stacked" id="ModalDetailHargaJual" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Harga Jual</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="FormDetailHargaJual"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Hapus Harga Jual (modal berlapis) -->
<div class="modal fade modal-stacked" id="ModalHapusHargaJual" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusHargaJual" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $medicationCsrf ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="medicationId" id="delete_price_medication_id" value="">
                <input type="hidden" name="medicationSellingPriceId" id="delete_price_id" value="">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Harga Jual</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="delete_price_preview"></div>
                    <div class="alert alert-danger mb-0 mt-2">Harga jual yang dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus harga jual ini?</div>
                    <div class="mt-2" id="NotifikasiHapusHargaJual"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonHapusHargaJual">
                        <i class="bi bi-check"></i> Ya, Hapus
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================================================================== -->
<!-- Export -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDownload" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/Medication/ProsesExport.php" method="GET" target="_blank" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Export Obat &amp; Alkes</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <b>Jumlah Data</b><br>
                        <h3 class="mb-0" id="total_data_export"><?= number_format($totalMedicationRows, 0, ',', '.') ?></h3>
                    </div>
                    <div class="alert alert-warning text-center mb-0">
                        <small>
                            <b>PENTING</b><br>
                            Semua baris data akan diekspor. Semakin banyak data, semakin lama waktu yang dibutuhkan untuk memproses permintaan anda.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded">
                        <i class="bi bi-download"></i> Export Excel
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================================================================== -->
<!-- Import -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalUpload" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesUpload" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $medicationCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-upload"></i> Import Obat &amp; Alkes</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <small><b>Petunjuk Import</b></small>
                    <ol class="mb-3">
                        <li>Download template file excel <a href="_Page/Medication/TemplateMedication.xlsx" target="_blank" class="text-primary text-decoration-underline">berikut ini</a>.</li>
                        <li>Isi data mulai baris ke-2 sesuai urutan kolom pada template. Jangan mengubah urutan kolom.</li>
                        <li>Kolom wajib: Kode, Nama/Merek, Group (<i>Medication</i>/<i>Device</i>), Kategori, Nama Satuan/Sediaan, dan Status (<i>Available</i>/<i>Registered</i>/<i>Deleted</i>).</li>
                        <li>Kode, Nama/Merek, Kode KFA, dan ID Medication tidak boleh duplikat.</li>
                        <li>Kolom <i>Ingredient</i> diisi JSON <i>list</i> dan hanya disimpan untuk obat racikan (Tipe SD atau EP).</li>
                        <li>Simpan file, kemudian unggah pada form di bawah ini.</li>
                    </ol>
                    <input type="file" name="file_medication" id="file_medication" class="d-none" accept=".xlsx,.xls">
                    <div class="dropzone-alergen mb-2" id="dropzoneMedication" role="button" tabindex="0">
                        <i class="bi bi-cloud-upload"></i>
                        <div class="dropzone-text" id="dropzoneTextMedication">Seret file Excel ke sini atau klik untuk memilih</div>
                    </div>
                    <div id="NotifikasiUpload"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonUpload">
                        <i class="bi bi-upload"></i> Import Data
                    </button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
