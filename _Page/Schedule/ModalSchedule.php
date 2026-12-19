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
                        <div class="col-8"><select name="OrderBy" id="OrderBy" class="form-control"><option value="">Data Terbaru</option><option value="polyclinicName">Poliklinik</option><option value="doctorName">Nama Dokter</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="ShortBy">Tipe Urutan</label></div>
                        <div class="col-8"><select name="ShortBy" id="ShortBy" class="form-control"><option value="ASC">A To Z</option><option selected value="DESC">Z To A</option></select></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-4"><label for="keyword_by">Dasar Pencarian</label></div>
                        <div class="col-8"><select name="keyword_by" id="keyword_by" class="form-control"><option value="">Semua Kolom</option><option value="polyclinicName">Poliklinik</option><option value="doctorName">Nama Dokter</option></select></div>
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
                    <h5 class="modal-title text-dark"><i class="bi bi-plus"></i> Tambah Jadwal Dokter</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="poliklinik_tambah">Poliklinik <span class="text-danger">*</span></label>
                        <select name="id_poliklinik" id="poliklinik_tambah" class="form-control select2-poliklinik" required></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="dokter_tambah">Dokter <span class="text-danger">*</span></label>
                        <select name="id_dokter" id="dokter_tambah" class="form-control select2-dokter" required></select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="hari_tambah">Hari <span class="text-danger">*</span></label>
                        <select name="hari" id="hari_tambah" class="form-select" required>
                            <option value="">Pilih</option>
                            <option value="Monday">Senin</option>
                            <option value="Tuesday">Selasa</option>
                            <option value="Wednesday">Rabu</option>
                            <option value="Thursday">Kamis</option>
                            <option value="Friday">Jumat</option>
                            <option value="Saturday">Sabtu</option>
                            <option value="Sunday">Minggu</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="jam_mulai_tambah">Jam Mulai <span class="text-danger">*</span></label>
                        <input type="time" name="jam_mulai" id="jam_mulai_tambah" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="jam_selesai_tambah">Jam Selesai <span class="text-danger">*</span></label>
                        <input type="time" name="jam_selesai" id="jam_selesai_tambah" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="kuota_asuransi_tambah">Kuota Asuransi</label>
                        <input type="number" name="kuota_asuransi" id="kuota_asuransi_tambah" class="form-control" min="0" step="1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="kuota_umum_tambah">Kuota Umum</label>
                        <input type="number" name="kuota_umum" id="kuota_umum_tambah" class="form-control" min="0" step="1">
                    </div>
                    <div id="NotifikasiTambah"><!-- Notifikasi Tambah --></div>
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
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Jadwal Dokter</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="FormDetail"><!-- Form Detail Akan Muncul Disini --></div>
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
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Jadwal Dokter</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEdit"><!-- Form Edit Akan Muncul Disini --></div>
                    <div id="NotifikasiEdit"><!-- Notifikasi Edit Akan Muncul Disini --></div>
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
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Jadwal Dokter</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="FormHapus"><!-- Form Hapus Akan Muncul Disini --></div>
                    <div id="NotifikasiHapus"><!-- Notifikasi Hapus Akan Muncul Disini --></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-md btn-simpan" id="ButtonHapus"><i class="bi bi-check"></i> Hapus Jadwal</button>
                    <button type="button" class="btn btn-md btn-batal ms-2" data-bs-dismiss="modal" aria-label="Close"><i class="bi bi-x-lg"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
