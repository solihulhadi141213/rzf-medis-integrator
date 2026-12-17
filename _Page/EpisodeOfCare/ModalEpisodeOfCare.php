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
                        <div class="col-4"><label for="batas" class="form-label">Limit</label></div>
                        <div class="col-8">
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
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="OrderBy" class="form-label">Dasar Urutan</label></div>
                        <div class="col-8">
                            <select name="OrderBy" id="OrderBy" class="form-select">
                                <option value="">Pilih</option>
                                <option value="EpisodeOfCareReferenceCategory">Kategori</option>
                                <option value="EpisodeOfCareReferenceName">Nama</option>
                                <option value="EpisodeOfCareReferenceDisplay">Display</option>
                                <option value="EpisodeOfCareReferenceCode">Kode</option>
                                <option value="EpisodeOfCareReferenceId">ID</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="ShortBy" class="form-label">Tipe Urutan</label></div>
                        <div class="col-8">
                            <select name="ShortBy" id="ShortBy" class="form-select">
                                <option value="ASC">A To Z</option>
                                <option selected value="DESC">Z To A</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="keyword_by" class="form-label">Dasar Pencarian</label></div>
                        <div class="col-8">
                            <select name="keyword_by" id="keyword_by" class="form-select">
                                <option value="">Pilih</option>
                                <option value="EpisodeOfCareReferenceCategory">Kategori</option>
                                <option value="EpisodeOfCareReferenceName">Nama</option>
                                <option value="EpisodeOfCareReferenceDisplay">Display</option>
                                <option value="EpisodeOfCareReferenceCode">Kode</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="keyword_form" class="form-label">Kata Kunci</label></div>
                        <div class="col-8" id="FormFilter">
                            <input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Masukkan kata kunci...">
                        </div>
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

<!-- Export -->
<div class="modal fade" id="ModalExport" tabindex="-1" aria-labelledby="ModalExport" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-md" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="GET" id="ProsesExport" target="_blank" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-download"></i> Ekspor Data Referensi Episode Perawatan</h5>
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
                            <p id="export_total_rows_episode" class="form-control-plaintext text-center fw-bold mb-0">0</p>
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

<!-- Import -->
<div class="modal fade" id="ModalImport" tabindex="-1" aria-labelledby="ModalImport" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesImport" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title text-dark"><i class="bi bi-upload"></i> Impor Data Referensi Episode Perawatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-12">
                            <small><b>Petunjuk Penggunaan</b></small><br>
                            <ol>
                                <li>Download template file excel <a href="_Page/EpisodeOfCare/TemplateEpisodeOfCare.xlsx" target="_blank" class="text-primary text-decoration-underline">berikut ini.</a></li>
                                <li>Isi template dengan data yang akan diimport ke database</li>
                                <li>Simpan (Save) perubahan pada file tersebut, kemudian seret atau klik dropzone di bawah ini untuk memilih file</li>
                            </ol>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <input type="file" name="file_episode" id="file_episode" class="d-none" accept=".xlsx,.xls">
                            <div class="dropzone-episode-of-care" id="dropzoneEpisodeOfCare" role="button" tabindex="0">
                                <i class="bi bi-cloud-upload"></i>
                                <div class="dropzone-text" id="dropzoneTextEpisodeOfCare">Seret file Excel ke sini atau klik untuk memilih</div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12">
                            <div id="NotifikasiImport" class="episode-of-care-import-results"></div>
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
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Referensi Episode Perawatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-12" id="kategoriEpisodeSelect2">
                            <label for="kategori_episode" class="form-label">Kategori Episode Perawatan <span class="text-danger">*</span></label>
                            <select name="kategori_episode" id="kategori_episode" class="form-select" required><option></option></select>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <label for="nama_episode" class="form-label">Nama Episode Perawatan <span class="text-danger">*</span></label>
                            <input type="text" name="nama_episode" id="nama_episode" class="form-control" maxlength="255" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <label for="display_episode" class="form-label">Display Episode Perawatan <span class="text-danger">*</span></label>
                            <input type="text" name="display_episode" id="display_episode" class="form-control" maxlength="255" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <label for="kode_episode" class="form-label">Kode Episode Perawatan <span class="text-danger">*</span></label>
                            <input type="text" name="kode_episode" id="kode_episode" class="form-control" maxlength="255" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12">
                            <label for="sistem_episode" class="form-label">Sistem Referensi <span class="text-danger">*</span></label>
                            <input type="url" name="sistem_episode" id="sistem_episode" class="form-control" maxlength="255" placeholder="https://terminology.kemkes.go.id/..." required>
                            <small class="form-text text-muted">Masukkan URL sistem referensi yang valid.</small>
                        </div>
                    </div>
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

<!-- Detail -->
<div class="modal fade" id="ModalDetail" tabindex="-1" aria-labelledby="ModalDetail" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="title_detail"><i class="bi bi-info-circle"></i> Detail Referensi Episode Perawatan</h5>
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

<!-- Edit -->
<div class="modal fade" id="ModalEdit" tabindex="-1" aria-labelledby="ModalEdit" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesEdit" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Referensi Episode Perawatan</h5>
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

<!-- Hapus -->
<div class="modal fade" id="ModalHapus" tabindex="-1" aria-labelledby="ModalHapus" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesHapus" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Referensi Episode Perawatan</h5>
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
