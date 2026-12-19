<?php echo "<i></i>"; ?>
<!-- Filter Data -->
<div class="modal fade" id="ModalFilter" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilter" autocomplete="off">
                <input type="hidden" name="page_filter" id="page_filter" value="1">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-funnel"></i> Filter Data</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-4"><label for="batas">Limit</label></div>
                        <div class="col-8"><select name="batas" id="batas" class="form-control"><option value="5">5</option><option selected value="10">10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option><option value="250">250</option><option value="500">500</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="OrderBy">Dasar Urutan</label></div>
                        <div class="col-8"><select name="OrderBy" id="OrderBy" class="form-control"><option value="">Pilih</option><option value="polyclinicCode">Kode</option><option value="polyclinicName">Nama Poli</option><option value="satuSehatCode">ID Location</option><option value="polyclinicStatus">Status</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="ShortBy">Tipe Urutan</label></div>
                        <div class="col-8"><select name="ShortBy" id="ShortBy" class="form-control"><option value="ASC">A To Z</option><option selected value="DESC">Z To A</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="keyword_by">Dasar Pencarian</label></div>
                        <div class="col-8"><select name="keyword_by" id="keyword_by" class="form-control"><option value="">Semua Kolom</option><option value="polyclinicCode">Kode</option><option value="polyclinicName">Nama Poli</option><option value="satuSehatCode">ID Location</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="keyword_form">Kata Kunci</label></div>
                        <div class="col-8"><input type="text" name="keyword" id="keyword_form" class="form-control"></div>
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

<!-- Tambah -->
<div class="modal fade" id="ModalTambah" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Referensi Poliklinik</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-12">
                            <label for="kode_poli_tambah">Kode Poliklinik <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" name="kode_poli" id="kode_poli_tambah" class="form-control" required maxlength="255">
                                <button type="button" class="btn btn-outline-secondary" id="btnGenerateKodeTambah" title="Generate kode otomatis"><i class="bi bi-magic"></i> Generate</button>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12"><label for="nama_poli_tambah">Nama Poliklinik <span class="text-danger">*</span></label><input type="text" name="nama_poli" id="nama_poli_tambah" class="form-control" required maxlength="255"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <label for="id_location_tambah">ID Location (SATUSEHAT)</label>
                            <input type="text" name="id_location" id="id_location_tambah" class="form-control" maxlength="255">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="generate_satusehat" value="1" id="chk_generate_tambah">
                                <label class="form-check-label" for="chk_generate_tambah">Generate ID Location dari SATUSEHAT</label>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <label class="form-label d-block">Status</label>
                            <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="status_poli" id="status_active_tambah" value="1" checked><label class="form-check-label" for="status_active_tambah">Active</label></div>
                            <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="status_poli" id="status_inactive_tambah" value="0"><label class="form-check-label" for="status_inactive_tambah">Inactive</label></div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12" id="NotifikasiTambah"><!-- Notifikasi Tambah --></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonTambah"><i class="bi bi-save"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!--- Modal Detail --->
<div class="modal fade" id="ModalDetail" tabindex="-1" aria-labelledby="ModalDetail" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="title_detail"><i class="bi bi-info-circle"></i> Detail Referensi Poliklinik</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row"><div class="col-12" id="FormDetail"><!-- Form Detail Akan Muncul Disini --></div></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!--- Modal Edit --->
<div class="modal fade" id="ModalEdit" tabindex="-1" aria-labelledby="ModalEdit" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesEdit" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Referensi Poliklinik</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row"><div class="col-12" id="FormEdit"><!-- Form Edit Akan Muncul Disini --></div></div>
                    <div class="row"><div class="col-12" id="NotifikasiEdit"><!-- Notifikasi Edit Akan Muncul Disini --></div></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonEdit"><i class="bi bi-floppy"></i> Simpan</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!--- Modal Hapus --->
<div class="modal fade" id="ModalHapus" tabindex="-1" aria-labelledby="ModalHapus" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesHapus" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Referensi Poliklinik</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row"><div class="col-12" id="FormHapus"><!-- Form Hapus Akan Muncul Disini --></div></div>
                    <div class="row"><div class="col-12" id="NotifikasiHapus"><!-- Notifikasi Hapus Akan Muncul Disini --></div></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonHapus"><i class="bi bi-check"></i> Hapus Referensi</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!--- Modal Ekspor --->
<div class="modal fade" id="ModalDownload" tabindex="-1" aria-labelledby="ModalDownload" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesExport" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Ekspor Data Poliklinik</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-2">
                        <div class="col-12">
                            <label class="form-label" for="export_total_rows">Total Baris Data (sesuai filter)</label>
                            <input type="text" id="export_total_rows" class="form-control" value="0" readonly>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-12">
                            <div class="alert alert-warning text-center mb-0">
                                <small>
                                    <b>PENTING</b><br>
                                    Semakin Banyak Data Yang Di Eksport Maka Sistem Membutuhkan Waktu Lebih Lama.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan">
                        <i class="bi bi-download"></i> Download
                    </button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
