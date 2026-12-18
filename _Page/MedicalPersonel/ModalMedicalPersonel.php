<?php
$csrfToken = medicalPersonelCsrfToken();
?>
<!-- Filter Data -->
<div class="modal fade" id="ModalFilter" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesFilter" autocomplete="off">
                <input type="hidden" name="page_filter" id="page_filter" value="1">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-funnel"></i> Filter Master Tenaga Medis</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="batas" class="form-label">Batas Data</label>
                        <select name="batas" id="batas" class="form-select">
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
                            <option value="medicalPersonelCategory">Kategori Praktisi</option>
                            <option value="name">Nama Praktisi</option>
                            <option value="nik">NIK</option>
                            <option value="gender">Jenis Kelamin</option>
                            <option value="id_practitioner">ID Practitioner</option>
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
                        <label for="keyword_by" class="form-label">Dasar Pencarian</label>
                        <select name="keyword_by" id="keyword_by" class="form-select">
                            <option value="">Semua Kolom</option>
                            <option value="medicalPersonelCategory">Kategori Praktisi</option>
                            <option value="name">Nama Praktisi</option>
                            <option value="nik">NIK</option>
                            <option value="gender">Jenis Kelamin</option>
                            <option value="id_practitioner">ID Practitioner</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label for="keyword_form" class="form-label">Kata Kunci</label>
                        <input type="text" name="keyword" id="keyword_form" class="form-control" placeholder="Cari tenaga medis...">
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

<!-- Tambah Tenaga Medis -->
<?php if ($canCreate): ?>
<div class="modal fade medical-personel-scroll-form" id="ModalTambah" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesTambah" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus"></i> Tambah Master Tenaga Medis</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= medicalPersonelEscape($csrfToken) ?>">
                    <div class="mb-3">
                        <label for="medicalPersonelCode" class="form-label">Kode Tenaga Medis <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" name="medicalPersonelCode" id="medicalPersonelCode" class="form-control" maxlength="20" required>
                            <button type="button" class="btn btn-outline-primary" id="generate_medical_personel_code" title="Buat kode acak 16 karakter">
                                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Generate
                            </button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="medicalPersonelCategory" class="form-label">Kategori Praktisi <span class="text-danger">*</span></label>
                        <select name="medicalPersonelCategory" id="medicalPersonelCategory" class="form-select" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach (medicalPersonelCategories() as $category): ?>
                                <option value="<?= medicalPersonelEscape($category) ?>"><?= medicalPersonelEscape($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="name" class="form-label">Nama Praktisi <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label for="nik" class="form-label">NIK</label>
                        <input type="text" name="nik" id="nik" class="form-control" maxlength="16" inputmode="numeric" pattern="[0-9]{16}">
                        <small class="form-text text-muted">Isi 16 digit untuk mencari ID Practitioner di SATUSEHAT.</small>
                    </div>
                    <div class="mb-3">
                        <label for="id_practitioner" class="form-label">ID Practitioner</label>
                        <div class="input-group">
                            <input type="text" name="id_practitioner" id="id_practitioner" class="form-control" maxlength="50">
                            <?php if ($canSearchPractitioner): ?>
                                <button type="button" class="btn btn-outline-primary medical-personel-search-practitioner" data-form="ProsesTambah">
                                    <i class="bi bi-search" aria-hidden="true"></i> Cari dari SATUSEHAT
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="form-text" id="search_practitioner_result"></div>
                    </div>
                    <div class="mb-3">
                        <label for="gender" class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select name="gender" id="gender" class="form-select" required>
                            <option value="">Pilih jenis kelamin</option>
                            <option value="Male">Laki-laki</option>
                            <option value="Female">Perempuan</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Alamat Email</label>
                        <input type="email" name="email" id="email" class="form-control" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">No. Kontak</label>
                        <input type="text" name="phone" id="phone" class="form-control" maxlength="20" inputmode="numeric" pattern="[0-9]*">
                    </div>
                    <fieldset class="mb-3">
                        <legend class="form-label fs-6">Status Warga Negara <span class="text-danger">*</span></legend>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="citizenshipStatus" id="citizenship_wni" value="WNI" checked required>
                            <label class="form-check-label" for="citizenship_wni">WNI</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="citizenshipStatus" id="citizenship_wna" value="WNA" required>
                            <label class="form-check-label" for="citizenship_wna">WNA</label>
                        </div>
                    </fieldset>
                    <h6 class="fw-bold mt-4">Alamat / Domisili</h6>
                    <div class="medical-personel-region-fields mb-3">
                        <div class="mb-3">
                            <label for="provinceId" class="form-label">Provinsi</label>
                            <select name="provinceId" id="provinceId" class="form-select">
                                <option value="">Pilih provinsi</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="cityId" class="form-label">Kabupaten/Kota</label>
                            <select name="cityId" id="cityId" class="form-select" disabled>
                                <option value="">Pilih kabupaten/kota</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="districtId" class="form-label">Kecamatan</label>
                            <select name="districtId" id="districtId" class="form-select" disabled>
                                <option value="">Pilih kecamatan</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="villageId" class="form-label">Desa/Kelurahan</label>
                            <select name="villageId" id="villageId" class="form-select" disabled>
                                <option value="">Pilih desa/kelurahan</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="postalCode" class="form-label">Kode Pos</label>
                            <input type="text" name="postalCode" id="postalCode" class="form-control" maxlength="5" inputmode="numeric" pattern="[0-9]*">
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Alamat Selengkapnya</label>
                            <textarea name="address" id="address" class="form-control" rows="3" maxlength="65535"></textarea>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="photo" class="form-label">Foto Praktisi</label>
                        <input type="file" name="photo" id="photo" class="d-none" accept=".jpg,.jpeg,.png,.gif,.svg,.webp">
                        <div class="dropzone-medical-personel" id="medicalPersonelPhotoDropzone" role="button" tabindex="0">
                            <i class="bi bi-cloud-upload" aria-hidden="true"></i>
                            <div id="medicalPersonelPhotoText">Seret foto ke sini atau klik untuk memilih (maksimal 5 MB)</div>
                        </div>
                        <small class="form-text text-muted">Format JPG, PNG, GIF, SVG, atau WEBP; maksimal 5 MB.</small>
                    </div>
                    <div class="small text-muted mb-3">Status pendaftaran akan otomatis diatur menjadi aktif.</div>
                    <div id="NotifikasiTambah"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonTambah"><i class="bi bi-save"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Detail Tenaga Medis -->
<div class="modal fade" id="ModalDetail" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle"></i> Detail Tenaga Medis</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="FormDetail"><div class="text-muted">Pilih data untuk melihat detail.</div></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Tenaga Medis -->
<?php if ($canUpdate): ?>
<div class="modal fade medical-personel-scroll-form" id="ModalEdit" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesEdit" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Tenaga Medis</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="FormEdit"><div class="text-muted">Memuat formulir edit...</div></div>
                    <div id="NotifikasiEdit"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonEdit"><i class="bi bi-floppy"></i> Simpan</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Hapus Tenaga Medis -->
<?php if ($canDelete): ?>
<div class="modal fade" id="ModalHapus" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form action="javascript:void(0);" id="ProsesHapus" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash"></i> Hapus Tenaga Medis</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <?php endif; ?>
                <div class="modal-body">
                    <div id="FormHapus"><div class="text-muted">Memuat data tenaga medis...</div></div>
                    <div id="NotifikasiHapus"></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonHapus"><i class="bi bi-trash"></i> Hapus</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Ekspor Tenaga Medis -->
<div class="modal fade" id="ModalExport" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <form action="_Page/MedicalPersonel/ProsesExport.php" method="GET" target="_blank" autocomplete="off">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-download"></i> Ekspor Data Tenaga Medis</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body text-center">
                    <strong>Jumlah Data</strong><br>
                    <h3 id="medicalPersonelExportCount"><?= (int)$totalMedicalPersonel ?></h3>
                    <div id="medicalPersonelExportNotice"></div>
                    <div class="alert alert-warning mt-3 mb-0">Semakin besar jumlah data, maka sistem akan membutuhkan waktu lebih lama.</div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-simpan btn-rounded"><i class="bi bi-download"></i> Unduh Excel</button>
                    <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal"><i class="bi bi-x-circle"></i> Tutup</button>
                </div>
            </form>
        </div>
    </div>
</div>
