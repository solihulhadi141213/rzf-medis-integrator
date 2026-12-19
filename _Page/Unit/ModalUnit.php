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
                        <div class="col-8"><select name="OrderBy" id="OrderBy" class="form-control"><option value="">Pilih</option><option value="unitName">Unit/Satuan</option><option value="unitDisplay">Display</option><option value="unitCode">Kode</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="ShortBy">Tipe Urutan</label></div>
                        <div class="col-8"><select name="ShortBy" id="ShortBy" class="form-control"><option value="ASC">A To Z</option><option selected value="DESC">Z To A</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="keyword_by">Dasar Pencarian</label></div>
                        <div class="col-8"><select name="keyword_by" id="keyword_by" class="form-control"><option value="">Semua Kolom</option><option value="unitName">Unit/Satuan</option><option value="unitDisplay">Display</option><option value="unitCode">Kode</option></select></div>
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
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Referensi Unit/Satuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-12"><label for="nama_unit">Unit/Satuan <span class="text-danger">*</span></label><input type="text" name="nama_unit" id="nama_unit" class="form-control" required maxlength="255"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12"><label for="display_unit">Display <span class="text-danger">*</span></label><input type="text" name="display_unit" id="display_unit" class="form-control" required maxlength="255"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12"><label for="kode_unit">Kode <span class="text-danger">*</span></label><input type="text" name="kode_unit" id="kode_unit" class="form-control" required maxlength="255"></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-12"><label for="sistem_unit">System (URL) <span class="text-danger">*</span></label><input type="url" name="sistem_unit" id="sistem_unit" class="form-control" required placeholder="http://unitsofmeasure.org"></div>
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
                <h5 class="modal-title" id="title_detail"><i class="bi bi-info-circle"></i> Detail Referensi Unit/Satuan</h5>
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
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Referensi Unit/Satuan</h5>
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
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesHapus" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Referensi Unit/Satuan</h5>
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
                    <h5 class="modal-title"><i class="bi bi-download"></i> Ekspor Data Unit/Satuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-2">
                        <div class="col-12">
                            <div class="alert alert-warning text-center">
                                <small>
                                    <b>PENTING</b><br>
                                    Semakin Banyak Data Yang Di Eksport Maka Sistem Membutuhkan Waktu Lebih Lama.
                                </small>
                            </div>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-12">
                            <label class="form-label" for="export_total_rows">Total Baris Data (sesuai filter)</label>
                            <input type="text" id="export_total_rows" class="form-control" value="0" readonly>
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

<!--- Modal Impor --->
<div class="modal fade" id="ModalUpload" tabindex="-1" aria-labelledby="ModalUpload" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="javascript:void(0);" method="POST" id="ProsesUpload" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-upload"></i> Impor Data Unit/Satuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-2">
                        <div class="col-12">
                            <small><b>Petunjuk Penggunaan</b></small><br>
                            <ol>
                                <li>Download template file excel <a href="_Page/Unit/UnitSatuan.xlsx" target="_blank" class="text-primary text-decoration-underline">berikut ini.</a></li>
                                <li>Isi template dengan data yang akan diimport ke database. Kolom <b>Display</b> tidak boleh duplikat dan <b>System</b> harus berupa URL.</li>
                                <li>Simpan (Save) perubahan pada file tersebut, kemudian pilih file pada dropzone di bawah ini.</li>
                                <li>Ukuran file maksimal <b>2 MB</b>. Jika data terlalu besar, bagi data menjadi beberapa file agar proses lebih cepat.</li>
                            </ol>
                        </div>
                    </div>
                    <div class="row mb-2">
                        <div class="col-12">
                            <input type="file" name="file_unit" id="file_unit" class="d-none" accept=".xlsx,.xls">
                            <div class="dropzone-unit" id="dropzoneUnit">
                                <i class="bi bi-cloud-upload"></i>
                                <div class="dropzone-text" id="dropzoneTextUnit">Seret file Excel ke sini atau klik untuk memilih</div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12" id="NotifikasiUpload" style="max-height: 300px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 0.375rem; padding: 0.75rem; background: #f8f9fa;">
                            <!-- Notifikasi Import akan muncul di sini -->
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonUpload">
                        <i class="bi bi-upload"></i> Upload / Import
                    </button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i> Tutup
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
