<!-- Modal Ubah Profil -->
<div class="modal fade" id="ModalEditProfile" tabindex="-1" aria-labelledby="ModalEditProfileLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered modal-md">
    <div class="modal-content">
      <form action="javascript:void(0);" method="POST" id="ProsesEditProfile" autocomplete="off">
        <div class="modal-header">
          <h5 class="modal-title" id="ModalEditProfileLabel"><i class="bi bi-pencil me-2" aria-hidden="true"></i>Ubah Profile</h5>
          <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Tutup">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </div>
        <div class="modal-body">
          <div id="FormEditProfile"></div>
          <div id="NotifikasiEditProfile"></div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-simpan">
            <i class="bi bi-check2 me-1" aria-hidden="true"></i>Simpan
          </button>
          <button type="button" class="btn btn-batal" data-bs-dismiss="modal">
            <i class="bi bi-x me-1" aria-hidden="true"></i>Batal
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Ubah Password -->
<div class="modal fade" id="ModalGantiPassword" tabindex="-1" aria-labelledby="ModalGantiPasswordLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered modal-md">
    <div class="modal-content">
      <form action="javascript:void(0);" method="POST" id="ProsesGantiPassword" autocomplete="off">
        <div class="modal-header">
          <h5 class="modal-title" id="ModalGantiPasswordLabel"><i class="bi bi-lock me-2" aria-hidden="true"></i>Ubah Password</h5>
          <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Tutup">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </div>
        <div class="modal-body">
          <div id="FormGantiPassword"></div>
          <div id="NotifikasiGantiPassword"></div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-simpan" id="button_ganti_password">
            <i class="bi bi-check2 me-1" aria-hidden="true"></i>Simpan
          </button>
          <button type="button" class="btn btn-batal" data-bs-dismiss="modal">
            <i class="bi bi-x me-1" aria-hidden="true"></i>Batal
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Ubah Foto Profil -->
<div class="modal fade" id="ModalEditFoto" tabindex="-1" aria-labelledby="ModalEditFotoLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-centered modal-md">
    <div class="modal-content">
      <form action="javascript:void(0);" method="POST" id="ProsesGantiFoto" autocomplete="off">
        <div class="modal-header">
          <h5 class="modal-title" id="ModalEditFotoLabel"><i class="bi bi-image me-2" aria-hidden="true"></i>Ubah Foto Profil</h5>
          <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Tutup">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </div>
        <div class="modal-body">
          <div id="FormGantiFoto"></div>
          <div id="NotifikasiGantiFoto"></div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-simpan">
            <i class="bi bi-check2 me-1" aria-hidden="true"></i>Simpan
          </button>
          <button type="button" class="btn btn-batal" data-bs-dismiss="modal">
            <i class="bi bi-x me-1" aria-hidden="true"></i>Batal
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
