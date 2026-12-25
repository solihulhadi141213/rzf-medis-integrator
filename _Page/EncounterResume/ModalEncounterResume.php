<?php
/**
 * ModalEncounterResume.php
 * Kumpulan modal fitur Encounter Resume.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('List Encounter Resume')) {
    return;
}

$encounterResumeCsrf = patientEscape(encounterResumeCsrfToken());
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
                    <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="batas" class="form-label">Batas Data</label>
                        <select name="batas" id="batas" class="form-select">
                            <option value="5">5</option>
                            <option value="10" selected>10</option>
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
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="patientIhs">ID IHS</option>
                            <option value="name">Nama Pasien</option>
                            <option value="registrationDatetime">Tanggal</option>
                            <option value="destination">Tujuan</option>
                            <option value="polyclinicName">Poliklinik</option>
                            <option value="room">Kelas/Ruangan</option>
                            <option value="satuSehatCode">ID Encounter</option>
                            <option value="status">Status</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ShortBy" class="form-label">Tipe Urutan</label>
                        <select name="ShortBy" id="ShortBy" class="form-select">
                            <option value="ASC">A ke Z</option>
                            <option value="DESC" selected>Z ke A</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_ihs_status" class="form-label">ID IHS</label>
                        <select name="ihs_status" id="filter_ihs_status" class="form-select">
                            <option value="">Semua</option>
                            <option value="filled">Sudah ada ID IHS</option>
                            <option value="empty">Belum ada ID IHS</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="filter_send_status" class="form-label">ID Encounter</label>
                        <select name="send_status" id="filter_send_status" class="form-select">
                            <option value="">Semua</option>
                            <option value="sent">Sudah terkirim (ada ID Encounter)</option>
                            <option value="unsent">Belum terkirim (belum ada ID Encounter)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="keyword_by" class="form-label">Dasar Pencarian</label>
                        <select name="keyword_by" id="keyword_by" class="form-select">
                            <option value="">Semua Kolom</option>
                            <option value="noMedicalRecord">No.RM</option>
                            <option value="patientIhs">ID IHS</option>
                            <option value="name">Nama Pasien</option>
                            <option value="destination">Tujuan</option>
                            <option value="polyclinicName">Poliklinik</option>
                            <option value="room">Kelas/Ruangan</option>
                            <option value="satuSehatCode">ID Encounter</option>
                            <option value="status">Status</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword_form" class="form-control" maxlength="255" placeholder="Cari kunjungan...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-check"></i> Tampilkan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if (encounterHasAccess('List Patient')): ?>
<!-- ================================================================== -->
<!-- Detail Pasien (klik No.RM) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDetailPasien" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-vcard"></i> Detail Pasien</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><div id="FormDetailPasien"></div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (encounterHasAccess('Detail Encounter')): ?>
<!-- ================================================================== -->
<!-- Detail Kunjungan (klik Tanggal, memakai detail fitur Kunjungan) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDetailKunjungan" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-calendar-check"></i> Detail Kunjungan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><div id="FormDetailKunjungan"></div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (encounterHasAccess('Detail Encounter Resume')): ?>
<!-- ================================================================== -->
<!-- Detail Encounter dari SATUSEHAT (klik ID Encounter) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalDetailSatuSehat" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-cloud-check"></i> Detail Encounter (SATUSEHAT)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body"><div id="FormDetailSatuSehat"></div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (encounterHasAccess('Send Encounter Resume') || encounterHasAccess('Update Encounter Resume')): ?>
<!-- ================================================================== -->
<!-- Kirim / Perbarui Encounter SATUSEHAT -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalKirim" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesKirim" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $encounterResumeCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="ModalKirimLabel"><i class="bi bi-send"></i> Kirim Encounter ke SATUSEHAT</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormKirim"></div>
                    <div class="mt-3" id="NotifikasiKirim"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonKirim"><i class="bi bi-send"></i> Kirim</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (encounterHasAccess('Update Patient')): ?>
<!-- ================================================================== -->
<!-- Update ID IHS Pasien (klik No ID pada kolom ID IHS) -->
<!-- ================================================================== -->
<div class="modal fade" id="ModalUpdatePasien" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesUpdatePasien" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $encounterResumeCsrf ?>">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-person-badge"></i> Update ID IHS Pasien</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormUpdatePasien"></div>
                    <div class="mt-3" id="NotifikasiUpdatePasien"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonUpdatePasien"><i class="bi bi-save"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
