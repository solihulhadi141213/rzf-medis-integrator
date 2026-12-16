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
                        <div class="col-8"><select name="OrderBy" id="OrderBy" class="form-control"><option value="">Pilih</option><option value="procedureCategoryName">Kategori</option><option value="procedureName">Nama Tindakan</option><option value="bodySiteName">Body Site</option><option value="icd9Description">ICD9</option><option value="procedureReferenceId">ID</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="ShortBy">Tipe Urutan</label></div>
                        <div class="col-8"><select name="ShortBy" id="ShortBy" class="form-control"><option value="ASC">A To Z</option><option selected value="DESC">Z To A</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="keyword_by">Dasar Pencarian</label></div>
                        <div class="col-8"><select name="keyword_by" id="keyword_by" class="form-control"><option value="">Pilih</option><option value="procedureCategoryName">Kategori</option><option value="procedureName">Nama Tindakan</option><option value="bodySiteName">Body Site</option><option value="icd9Description">ICD9</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="keyword_form">Kata Kunci</label></div>
                        <div class="col-8" id="FormFilter"><input type="text" name="keyword" id="keyword_form" class="form-control"></div>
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

<!--- Modal Ekspor --->
<div class="modal fade" id="ModalExport" tabindex="-1" aria-labelledby="ModalExport" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog modal-md" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="GET" id="ProsesExport" target="_blank" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-download"></i> Ekspor Data Referensi Tindakan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-2">
                        <div class="col-12">
                            <div class="alert alert-warning text-center">
                                <small>
                                    <b>PENTING</b><br>
                                    Semakin Besar Data Yang Akan Di Export Maka Sistem Akan Membutuhkan Waktu Lebih Lama.
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-12">
                            <label class="form-label">Total Baris Data</label>
                            <p id="export_total_rows_procedure" class="form-control-plaintext text-center fw-bold mb-0">0</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonExportConfirm"><i class="bi bi-download"></i> Konfirmasi Export</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!--- Modal Impor --->
<div class="modal fade" id="ModalImport" tabindex="-1" aria-labelledby="ModalImport" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesImport" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-upload"></i> Impor Data Referensi Tindakan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-12">
                            <small><b>Petunjuk Penggunaan</b></small><br>
                            <ol>
                                <li>Download template file excel <a href="_Page/Procedure/TemplateProcedure.xlsx" target="_blank" class="text-primary text-decoration-underline">berikut ini.</a></li>
                                <li>Isi template dengan data yang akan diimport ke database</li>
                                <li>Simpan (Save) perubahan pada file tersebut, kemudian seret atau klik dropzone di bawah ini untuk memilih file</li>
                            </ol>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <input type="file" name="file_procedure" id="file_procedure" class="d-none" accept=".xlsx,.xls">
                            <div class="dropzone-procedure" id="dropzoneProcedure" role="button" tabindex="0">
                                <i class="bi bi-cloud-upload"></i>
                                <div class="dropzone-text" id="dropzoneTextProcedure">Seret file Excel ke sini atau klik untuk memilih</div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div id="NotifikasiImport" class="procedure-import-results"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonImportConfirm"><i class="bi bi-upload"></i> Upload / Import</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i> Tutup</button>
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
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Referensi Tindakan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <fieldset class="border rounded-3 p-3 mb-3">
                        <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">Kategori Tindakan</legend>
                        <div class="row g-3">
                            <div class="col-12">
                                <div id="procedureCategorySelect2">
                                    <label for="procedureCategoryName" class="form-label">Kategori Tindakan <span class="text-danger">*</span></label>
                                    <select name="procedureCategoryName" id="procedureCategoryName" class="form-select select2-category" required><option></option></select>
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="procedureCategoryCode" class="form-label">Kode Kategori</label>
                                <input type="text" name="procedureCategoryCode" id="procedureCategoryCode" class="form-control" readonly>
                            </div>
                            <div class="col-12">
                                <label for="procedureCategoryDipsplay" class="form-label">Display Kategori</label>
                                <input type="text" name="procedureCategoryDipsplay" id="procedureCategoryDipsplay" class="form-control" readonly>
                            </div>
                            <div class="col-12">
                                <label for="procedureCategorySystem" class="form-label">Sistem Referensi Kategori</label>
                                <input type="text" name="procedureCategorySystem" id="procedureCategorySystem" class="form-control" readonly>
                            </div>
                        </div>
                    </fieldset>
                    <fieldset class="border rounded-3 p-3 mb-3">
                        <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">Nama Tindakan</legend>
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="procedureName" class="form-label">Nama Tindakan <span class="text-danger">*</span></label>
                                <input type="text" name="procedureName" id="procedureName" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label for="procedureCode" class="form-label">Kode Tindakan</label>
                                <input type="text" name="procedureCode" id="procedureCode" class="form-control">
                            </div>
                            <div class="col-12">
                                <label for="procedureDisplay" class="form-label">Display Tindakan</label>
                                <input type="text" name="procedureDisplay" id="procedureDisplay" class="form-control">
                            </div>
                            <div class="col-12">
                                <label for="procedureSystem" class="form-label">Sistem Referensi Tindakan</label>
                                <input type="text" name="procedureSystem" id="procedureSystem" class="form-control">
                            </div>
                            <div class="col-12">
                                <label for="status" class="form-label">Status</label>
                                <select name="status" id="status" class="form-select"><option value="1">Active</option><option value="0">Inactive</option></select>
                            </div>
                        </div>
                    </fieldset>
                    <fieldset class="border rounded-3 p-3 mb-3">
                        <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">Lokasi Tubuh (Body Site)</legend>
                        <div class="row g-3">
                            <div class="col-12">
                                <div id="bodySiteSelect2">
                                    <label for="bodySiteName" class="form-label">Nama Body Site <span class="text-danger">*</span></label>
                                    <select name="bodySiteName" id="bodySiteName" class="form-select select2-body-site" required><option></option></select>
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="bodySiteCode" class="form-label">Kode Body Site</label>
                                <input type="text" name="bodySiteCode" id="bodySiteCode" class="form-control" readonly>
                            </div>
                            <div class="col-12">
                                <label for="bodySiteDisplay" class="form-label">Display Body Site</label>
                                <input type="text" name="bodySiteDisplay" id="bodySiteDisplay" class="form-control" readonly>
                            </div>
                            <div class="col-12">
                                <label for="bodySiteSystem" class="form-label">Sistem Referensi Body Site</label>
                                <input type="text" name="bodySiteSystem" id="bodySiteSystem" class="form-control" readonly>
                            </div>
                        </div>
                    </fieldset>
                    <fieldset class="border rounded-3 p-3 mb-3">
                        <legend class="float-none w-auto px-2 fs-6 fw-semibold mb-0">ICD9</legend>
                        <div class="row g-3">
                            <div class="col-12">
                                <div id="icd9Select2">
                                    <label for="icd9Description" class="form-label">Deskripsi ICD9 <span class="text-danger">*</span></label>
                                    <select id="icd9Description" class="form-select select2-icd9" required><option></option></select>
                                    <input type="hidden" name="icd9Description" id="icd9DescriptionValue">
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="icd9Code" class="form-label">Kode ICD9</label>
                                <input type="text" name="icd9Code" id="icd9Code" class="form-control" readonly>
                            </div>
                        </div>
                    </fieldset>
                    <div class="row">
                        <div class="col-12" id="NotifikasiTambah"></div>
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
                <h5 class="modal-title" id="title_detail"><i class="bi bi-info-circle"></i> Detail Referensi Tindakan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row"><div class="col-12" id="FormDetail"></div></div>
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
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Referensi Tindakan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row"><div class="col-12" id="FormEdit"></div></div>
                    <div class="row"><div class="col-12" id="NotifikasiEdit"></div></div>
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
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesHapus" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Referensi Tindakan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row"><div class="col-12" id="FormHapus"></div></div>
                    <div class="row"><div class="col-12" id="NotifikasiHapus"></div></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonHapus"><i class="bi bi-check"></i> Hapus Referensi</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>