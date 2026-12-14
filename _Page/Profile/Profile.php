<?php
$userTimezone = $SessionUserTimezone ?? 'UTC';
?>
<section id="viewProfile" data-feature-view="profile">
  <div class="page-header">
    <div>
      <h1 class="page-title">Profil Saya</h1>
      <nav class="page-breadcrumb" aria-label="Breadcrumb">
        <span>Account</span>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <span class="current">Profil</span>
      </nav>
    </div>
  </div>

  <div id="profileLoadState" class="text-muted py-3" role="status">Memuat profil...</div>
  <div id="profileContent" class="row g-3 d-none">
    <div class="col-12 col-lg-4">
      <section class="dash-card text-center mb-3">
        <img id="profilePhoto" src="Storage/Img/Account/No-Image.png" alt="Foto profil" class="profile-avatar-lg rounded-circle border object-fit-cover mb-3">
        <h2 class="h5 fw-bold mb-1" id="profileNameSummary">-</h2>
        <p class="text-muted mb-3" id="profileEmailSummary">-</p>
        <span class="badge text-bg-primary me-1" id="profileLevel">-</span>
        <span class="badge text-bg-secondary" id="profileStatus">Memuat...</span>
        <div class="list-group text-start mt-3">
          <button type="button" class="list-group-item list-group-item-action" data-bs-toggle="modal" data-bs-target="#ModalEditProfile">
            <i class="bi bi-person-gear me-2" aria-hidden="true"></i>Ubah Profile
          </button>
          <button type="button" class="list-group-item list-group-item-action" data-bs-toggle="modal" data-bs-target="#ModalEditFoto">
            <i class="bi bi-camera me-2" aria-hidden="true"></i>Ubah Foto Profile
          </button>
          <button type="button" class="list-group-item list-group-item-action" data-bs-toggle="modal" data-bs-target="#ModalGantiPassword">
            <i class="bi bi-key me-2" aria-hidden="true"></i>Ubah Password
          </button>
        </div>
      </section>
    </div>

    <div class="col-12 col-lg-8">
      <section class="dash-card h-100">
        <h2 class="dash-card-title mb-3">Informasi Akun</h2>
        <div class="row g-3">
          <div class="col-12 col-md-6">
            <div class="profile-info-item p-3 rounded-3 border bg-light-subtle">
              <span class="text-muted small d-block mb-1">Nama lengkap</span>
              <strong id="profileName">-</strong>
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="profile-info-item p-3 rounded-3 border bg-light-subtle">
              <span class="text-muted small d-block mb-1">Email</span>
              <strong id="profileEmail">-</strong>
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="profile-info-item p-3 rounded-3 border bg-light-subtle">
              <span class="text-muted small d-block mb-1">Nomor telepon</span>
              <strong id="profilePhone">-</strong>
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="profile-info-item p-3 rounded-3 border bg-light-subtle">
              <span class="text-muted small d-block mb-1">Level akses</span>
              <strong id="profileLevelDetail">-</strong>
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="profile-info-item p-3 rounded-3 border bg-light-subtle">
              <span class="text-muted small d-block mb-1">Tanggal dibuat</span>
              <strong id="profileCreatedDate">-</strong>
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="profile-info-item p-3 rounded-3 border bg-light-subtle">
              <span class="text-muted small d-block mb-1">Terakhir diperbarui</span>
              <strong id="profileUpdatedDate">-</strong>
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="profile-info-item p-3 rounded-3 border bg-light-subtle">
              <span class="text-muted small d-block mb-1">Zona waktu</span>
              <strong><?= htmlspecialchars($userTimezone, ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
          </div>
        </div>
      </section>
    </div>

    <div class="col-12">
      <section class="dash-card">
        <h2 class="dash-card-title mb-3">Hak Akses Fitur</h2>
        <div id="profilePermissionsList" class="profile-permissions-scroll">
          <p class="text-muted small mb-0">Memuat hak akses...</p>
        </div>
      </section>
    </div>
  </div>
</section>
