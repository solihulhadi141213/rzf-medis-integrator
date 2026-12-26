<?php
/**
 * ModalObservation.php
 * Kumpulan modal untuk fitur Referensi Pemeriksaan.
 */

require_once __DIR__ . '/Common.php';
require_once __DIR__ . '/FormFields.php';

// ---------- Akses ----------
if (!observationHasAccess('List Observation Reference')) {
    return;
}

$observationCsrf = observationEscape(observationCsrfToken());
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
                            <option value="observationName">Nama Pemeriksaan</option>
                            <option value="categoryName">Kategori</option>
                            <option value="unitName">Satuan</option>
                            <option value="resultType">Tipe Hasil</option>
                            <option value="InterpretationType">Interpretasi</option>
                            <option value="status">Status</option>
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
                        <label for="filter_category" class="form-label">Kategori</label>
                        <select name="category" id="filter_category" class="form-select"></select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_result_type" class="form-label">Tipe Hasil</label>
                        <select name="resultType" id="filter_result_type" class="form-select">
                            <option value="">Semua Tipe Hasil</option>
                            <?php foreach (observationResultTypes() as $type => $label): ?>
                                <option value="<?= observationEscape($type) ?>"><?= observationEscape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_interpretation" class="form-label">Interpretasi</label>
                        <select name="InterpretationType" id="filter_interpretation" class="form-select">
                            <option value="">Semua Interpretasi</option>
                            <?php foreach (observationInterpretationTypes() as $type => $label): ?>
                                <option value="<?= observationEscape($type) ?>"><?= observationEscape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_status" class="form-label">Status</label>
                        <select name="status" id="filter_status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="1">Active</option>
                            <option value="0">Deleted</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword_form" class="form-control" maxlength="255" placeholder="Cari nama, kode, atau display pemeriksaan...">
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
<!-- Tambah Referensi Pemeriksaan -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalTambah" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" class="observation-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $observationCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Referensi Pemeriksaan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php observationRenderFormFields('add'); ?>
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
<!-- Detail Referensi Pemeriksaan -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDetail" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Referensi Pemeriksaan</h5>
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
<!-- Edit Referensi Pemeriksaan -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalEdit" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEdit" class="observation-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $observationCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Edit Referensi Pemeriksaan</h5>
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
<!-- Hapus Referensi Pemeriksaan (soft bila Active, permanen bila Deleted) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalHapus" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapus" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $observationCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalHapusLabel"><i class="bi bi-trash"></i> Hapus Referensi Pemeriksaan</h5>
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
<!-- Export -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDownload" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/Observation/ProsesExport.php" method="GET" target="_blank" id="ProsesExport" autocomplete="off">
                <!-- Diisi Observation.js dari filter aktif saat modal dibuka -->
                <input type="hidden" name="keyword" value="">
                <input type="hidden" name="category" value="">
                <input type="hidden" name="resultType" value="">
                <input type="hidden" name="InterpretationType" value="">
                <input type="hidden" name="status" value="">
                <input type="hidden" name="OrderBy" value="">
                <input type="hidden" name="ShortBy" value="">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Export Referensi Pemeriksaan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-3">
                        <b>Jumlah Data</b><br>
                        <h3 class="mb-0" id="total_data_export">-</h3>
                    </div>
                    <div class="alert alert-warning text-center mb-0">
                        <small>
                            <b>PENTING</b><br>
                            Data yang diekspor mengikuti filter yang sedang aktif, lengkap dengan sheet Kelompok Usia, Coded, dan Range.
                            Semakin banyak data, semakin lama waktu yang dibutuhkan untuk memproses permintaan anda.
                        </small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonExport">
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
<!-- Referensi Usia -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalReferensiUsia" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-people"></i> Referensi Kelompok Usia</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="FormReferensiUsia"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>
<!-- Tambah / Edit Kelompok Usia (modal berlapis) -->
<div class="modal fade modal-stacked" id="ModalFormUsia" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesReferensiUsia" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $observationCsrf ?>">
                <input type="hidden" name="action" id="usia_action" value="create">
                <input type="hidden" name="observationReferenceId" id="usia_observation_id" value="">
                <input type="hidden" name="observationReferenceAgeId" id="usia_id" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalFormUsiaLabel"><i class="bi bi-plus"></i> Tambah Kelompok Usia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="usia_category">Kategori Usia <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="usia_category" name="ageCategory" maxlength="255" placeholder="Contoh: Bayi, Anak, Dewasa, Lansia" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="usia_min">Usia Minimum</label>
                        <input type="number" class="form-control" id="usia_min" name="ageMin" min="0" max="999999" step="1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="usia_max">Usia Maksimum</label>
                        <input type="number" class="form-control" id="usia_max" name="ageMax" min="0" max="999999" step="1">
                        <small class="form-text text-muted">Isi minimal salah satu. Kosongkan maksimum untuk "dan seterusnya".</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="usia_unit">Satuan Usia <span class="text-danger">*</span></label>
                        <select class="form-select" id="usia_unit" name="ageUnit" required>
                            <?php foreach (observationAgeUnits() as $unit => $label): ?>
                                <option value="<?= observationEscape($unit) ?>"><?= observationEscape($label . ' (' . $unit . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="NotifikasiUsia"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonUsia">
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
<!-- Referensi Coded -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalReferensiCoded" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-list-check"></i> Referensi Coded</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="FormReferensiCoded"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>
<!-- Tambah / Edit Nilai Coded (modal berlapis) -->
<div class="modal fade modal-stacked" id="ModalFormCoded" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesReferensiCoded" class="observation-ref-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $observationCsrf ?>">
                <input type="hidden" name="action" id="coded_action" value="create">
                <input type="hidden" name="observationReferenceId" id="coded_observation_id" value="">
                <input type="hidden" name="observationReferenceCodedId" id="coded_id" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalFormCodedLabel"><i class="bi bi-plus"></i> Tambah Nilai Coded</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3 ref-age-group">
                        <label class="form-label" for="coded_age">Kelompok Usia <span class="text-danger">*</span></label>
                        <select class="form-select ref-age-select" id="coded_age" name="observationReferenceAgeId"></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="coded_gender">Kelompok Gender <span class="text-danger">*</span></label>
                        <select class="form-select ref-gender-select" id="coded_gender" name="groupGender" required>
                            <?php foreach (observationGenders() as $gender => $label): ?>
                                <option value="<?= observationEscape($gender) ?>"><?= observationEscape($label . ' (' . $gender . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted ref-gender-help">Gender dikunci ke "Semua" karena hasil tidak dikelompokkan berdasarkan gender.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="coded_value">Nilai <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="coded_value" name="valueResult" maxlength="255" placeholder="Contoh: positive, negative, true, false" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="coded_label">Label <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="coded_label" name="labelResult" maxlength="255" placeholder="Interpretasi dalam bahasa Indonesia" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="coded_display"><i>Display</i></label>
                        <input type="text" class="form-control" id="coded_display" name="displayResult" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="coded_code">Kode</label>
                        <input type="text" class="form-control" id="coded_code" name="codeResult" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="coded_system"><i>System</i></label>
                        <div class="position-relative">
                            <input type="url" class="form-control" id="coded_system" name="systemResult" maxlength="1000" placeholder="Contoh: http://snomed.info/sct atau http://loinc.org" aria-describedby="coded_system_help">
                            <!-- Pilihan cepat URL system, tampil saat input diklik 2x -->
                            <div class="list-group observation-system-suggest d-none" id="coded_system_suggest" role="listbox" aria-label="Pilihan system">
                                <button type="button" class="list-group-item list-group-item-action" data-system="http://snomed.info/sct" role="option">
                                    <span class="d-block fw-semibold">SNOMED CT</span><small class="text-muted">http://snomed.info/sct</small>
                                </button>
                                <button type="button" class="list-group-item list-group-item-action" data-system="<?= observationEscape(observationLoincSystem()) ?>" role="option">
                                    <span class="d-block fw-semibold">LOINC</span><small class="text-muted"><?= observationEscape(observationLoincSystem()) ?></small>
                                </button>
                            </div>
                        </div>
                        <small class="form-text text-muted" id="coded_system_help">Klik 2x untuk memilih URL SNOMED CT atau LOINC, atau ketik manual.</small>
                    </div>
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="coded_normal" name="normalResult" value="1">
                            <label class="form-check-label" for="coded_normal">Tetapkan sebagai nilai normal</label>
                        </div>
                    </div>
                    <div id="NotifikasiCoded"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonCoded">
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
<!-- Referensi Range -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalReferensiRange" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-sliders"></i> Referensi Range (Nilai Rujukan)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="FormReferensiRange"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle"></i> Tutup
                </button>
            </div>
        </div>
    </div>
</div>
<!-- Tambah / Edit Nilai Rujukan (modal berlapis) -->
<div class="modal fade modal-stacked" id="ModalFormRange" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesReferensiRange" class="observation-ref-form" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $observationCsrf ?>">
                <input type="hidden" name="action" id="range_action" value="create">
                <input type="hidden" name="observationReferenceId" id="range_observation_id" value="">
                <input type="hidden" name="observationResultRangeId" id="range_id" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalFormRangeLabel"><i class="bi bi-plus"></i> Tambah Nilai Rujukan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3 ref-age-group">
                        <label class="form-label" for="range_age">Kelompok Usia <span class="text-danger">*</span></label>
                        <select class="form-select ref-age-select" id="range_age" name="observationReferenceAgeId"></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="range_gender">Kelompok Gender <span class="text-danger">*</span></label>
                        <select class="form-select ref-gender-select" id="range_gender" name="groupGender" required>
                            <?php foreach (observationGenders() as $gender => $label): ?>
                                <option value="<?= observationEscape($gender) ?>"><?= observationEscape($label . ' (' . $gender . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted ref-gender-help">Gender dikunci ke "Semua" karena hasil tidak dikelompokkan berdasarkan gender.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="range_operator">Operator <span class="text-danger">*</span></label>
                        <select class="form-select" id="range_operator" name="rangeOperator" required>
                            <?php foreach (observationRangeOperators() as $operator => $label): ?>
                                <option value="<?= observationEscape($operator) ?>"<?= $operator === 'Between' ? ' selected' : '' ?>><?= observationEscape($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3" id="range_min_group">
                        <label class="form-label" for="range_min">Nilai Minimum <span class="text-danger">*</span></label>
                        <input type="text" class="form-control observation-number-input" id="range_min" name="minValue" inputmode="decimal" maxlength="22" placeholder="0">
                    </div>
                    <div class="mb-3" id="range_max_group">
                        <label class="form-label" for="range_max">Nilai Maksimum <span class="text-danger">*</span></label>
                        <input type="text" class="form-control observation-number-input" id="range_max" name="maxValue" inputmode="decimal" maxlength="22" placeholder="0">
                        <small class="form-text text-muted" id="range_number_help">Titik ribuan otomatis, koma untuk desimal.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="range_quick">Pilihan Cepat Interpretasi</label>
                        <select class="form-select" id="range_quick">
                            <option value="">Pilih untuk mengisi otomatis...</option>
                            <?php foreach (observationInterpretationOptions() as $code => $option): ?>
                                <option value="<?= observationEscape($code) ?>" data-label="<?= observationEscape($option[0]) ?>" data-display="<?= observationEscape($option[1]) ?>"><?= observationEscape($code . ' - ' . $option[1] . ' (' . $option[0] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">Mengisi Label, <i>Display</i>, Kode, dan <i>System</i> sesuai v3-ObservationInterpretation.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="range_label">Label Interpretasi <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="range_label" name="InterpertationLabel" maxlength="255" placeholder="Contoh: Normal, Rendah, Tinggi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="range_display"><i>Display</i> Interpretasi</label>
                        <input type="text" class="form-control" id="range_display" name="InterpertationDisplay" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="range_code">Kode Interpretasi</label>
                        <input type="text" class="form-control" id="range_code" name="InterpertationCode" maxlength="50">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="range_system"><i>System</i> Interpretasi</label>
                        <input type="url" class="form-control" id="range_system" name="InterpertationSystem" maxlength="1000" placeholder="<?= observationEscape(observationInterpretationSystem()) ?>" data-default-system="<?= observationEscape(observationInterpretationSystem()) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="range_conclusion">Kesimpulan</label>
                        <input type="text" class="form-control" id="range_conclusion" name="InterpertationConclusion" maxlength="255" placeholder="Contoh: Normal, Abnormal">
                    </div>
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="range_normal" name="normalResult" value="1">
                            <label class="form-check-label" for="range_normal">Tetapkan sebagai nilai normal</label>
                        </div>
                    </div>
                    <div id="NotifikasiRange"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonRange">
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
<!-- Hapus Kelompok Usia / Coded / Range (modal berlapis, dipakai bersama) -->
<!-- ================================================================== -->
<div class="modal fade modal-stacked" id="ModalHapusReferensi" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapusReferensi" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $observationCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalHapusReferensiLabel"><i class="bi bi-trash"></i> Hapus Referensi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="hapus_referensi_preview"></div>
                    <div class="alert alert-warning mb-0 mt-2 d-none" id="hapus_referensi_linked"></div>
                    <div class="alert alert-danger mb-0 mt-2">Data yang dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?</div>
                    <div class="mt-2" id="NotifikasiHapusReferensi"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonHapusReferensi">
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
