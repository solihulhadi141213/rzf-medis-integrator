<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow" />
    <title>Login | RZF Medis</title>

    <!-- Favicon & manifest -->
    <link rel="icon" type="image/png" href="assets/favicon/android-chrome-192x192.png" />
    <link rel="apple-touch-icon" href="assets/favicon/apple-touch-icon.png" />
    <link rel="manifest" href="assets/favicon/site.webmanifest" />

    <!-- Bootstrap 5 & Bootstrap Icons (dari node_modules) -->
    <link rel="stylesheet" href="node_modules/bootstrap/dist/css/bootstrap.min.css" />
    <link rel="stylesheet" href="node_modules/bootstrap-icons/font/bootstrap-icons.css" />

    <!-- SweetAlert2 (dari node_modules) untuk notifikasi tautan reset password -->
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css" />

    <!-- Font (Poppins) & CSS halaman login -->
    <link rel="stylesheet" href="assets/fonts/fonts.css" />
    <link rel="stylesheet" href="assets/css/login.css?v=2" />
  </head>
  <body data-page="login">
    <div class="login-page">
      <!-- Sisi kiri: gambar (disembunyikan di layar kecil) -->
      <div class="login-image d-none d-lg-block"></div>

      <!-- Sisi kanan: kartu login (Vue 3 di-mount ke elemen ini oleh login.page.js) -->
      <div class="login-panel">
        <div class="login-card">
          
          <!-- Logo -->
          <img src="assets/animate/Default-Landscape.png" alt="RZF Medis" class="login-logo" />

          <!-- Judul & deskripsi -->
          <h1 class="login-title">Digitalisasi Pelayanan Kesehatan</h1>
          <p class="login-desc">
            Tingkatkan kualitas layanan dengan sistem manajemen klinik yang terintegrasi.
          </p>

          <h2 class="login-heading">Login</h2>

          <!-- Form Login: @submit.prevent mencegah reload halaman, lalu menjalankan handleLogin -->
          <form action="javascript:void(0);" method="POST" id="loginForm">
            <div class="mb-3">
              <label for="email" class="form-label">Email <span class="text-required">*</span> </label
              >
              <!-- is-invalid muncul hanya setelah tombol Masuk ditekan dan email tidak valid -->
              <input type="email" class="form-control"
                id="email"
                name="email"
                placeholder="Masukkan email Anda"
                required
              />
              <div class="invalid-feedback" id="emailFeedback">
                Email wajib diisi dengan format yang valid.
              </div>
            </div>

            <div class="mb-3">
              <label for="password" class="form-label"
                >Password<span class="text-required">*</span></label
              >
              <div class="input-password-wrapper position-relative">
                <input
                  type="password"
                  class="form-control"
                  id="password"
                  name="password"
                  placeholder="Masukkan kata sandi Anda"
                  required
                />
                <button
                  type="button"
                  class="btn btn-toggle-password"
                  id="togglePassword"
                >
                  <i class="bi bi-eye" id="togglePasswordIcon" class="showPassword"></i>
                </button>
              </div>
              <div class="invalid-feedback" id="passwordFeedback">Password wajib diisi.</div>
            </div>

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
              <a href="javascript:void(0);" id="linkLupaPassword" class="small fw-medium text-decoration-none">
                Lupa password?
              </a>
            </div>
            <div id="NotifikasiLogin">
              <!-- Notifikasi Login Akan Muncul Disini -->
            </div>
            
            <!-- Tombol dinonaktifkan saat proses login berjalan agar tidak terkirim dua kali -->
            <button type="submit" class="btn btn-login w-100 mb-3" id="ButtonLogin">
              <i class="bi bi-door-open"></i> Masuk
            </button>

            <div class="login-divider" aria-hidden="true"><span>atau</span></div>
            <a href="_Page/GoogleApi/GoogleLoginStart.php" class="btn btn-google-login w-100 mb-3">
              <i class="bi bi-google" aria-hidden="true"></i> Masuk dengan Google
            </a>

            <div class="text-center small">
              Belum memiliki akses?
              <a href="javascript:void(0);" id="linkPengajuanAkses" class="fw-semibold text-decoration-none">
                Ajukan akses
              </a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Modal Pengajuan Akses -->
    <div class="modal fade" id="ModalPengajuanAkses" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="javascript:void(0);" method="POST" id="FormPengajuanAkses" autocomplete="off">
                    <div class="modal-header">
                        <h5 class="modal-title text-dark"><i class="bi bi-person-plus"></i> Ajukan Akses</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="pengajuan_nama" class="form-label">Nama Lengkap <span class="text-required">*</span></label>
                                <input type="text" class="form-control" id="pengajuan_nama" name="nama" placeholder="Masukkan nama lengkap Anda" required>
                                <div class="invalid-feedback" id="feedbackPengajuanNama">Nama lengkap wajib diisi.</div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="pengajuan_nik" class="form-label">NIK (Nomor KTP) <span class="text-required">*</span></label>
                                <input type="text" class="form-control" id="pengajuan_nik" name="nik" placeholder="Masukkan NIK 16 digit" required maxlength="16">
                                <div class="invalid-feedback" id="feedbackPengajuanNik">NIK wajib diisi dengan 16 digit angka.</div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="pengajuan_kontak" class="form-label">Nomor Kontak <span class="text-required">*</span></label>
                                <input type="text" class="form-control" id="pengajuan_kontak" name="kontak" placeholder="Ex: 6289601154726" required>
                                <div class="invalid-feedback" id="feedbackPengajuanKontak">Nomor kontak wajib diisi.</div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="pengajuan_email" class="form-label">Alamat Email <span class="text-required">*</span></label>
                                <input type="email" class="form-control" id="pengajuan_email" name="email" placeholder="Masukkan alamat email Anda" required>
                                <div class="invalid-feedback" id="feedbackPengajuanEmail">Format email tidak valid atau email sudah terdaftar.</div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="pengajuan_tujuan" class="form-label">Tujuan Akses <span class="text-required">*</span></label>
                                <textarea class="form-control" id="pengajuan_tujuan" name="tujuan" rows="3" placeholder="Jelaskan alasan Anda mengajukan akses ke sistem ini" required></textarea>
                                <div class="invalid-feedback" id="feedbackPengajuanTujuan">Tujuan akses wajib diisi.</div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="pengajuan_captcha" class="form-label">Captcha <span class="text-required">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light" id="captchaSoal"></span>
                                    <input type="text" class="form-control" id="pengajuan_captcha" name="captcha" placeholder="Masukkan jawaban" required maxlength="2">
                                    <input type="hidden" name="captcha_token" id="captcha_token">
                                </div>
                                <div class="invalid-feedback" id="feedbackPengajuanCaptcha">Jawaban captcha tidak sesuai.</div>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <div class="alert alert-info text-small">
                                    <i class="bi bi-info-circle me-1"></i> Informasi akun akses akan dikirim melalui email Anda setelah pengajuan disetujui oleh administrator.
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12" id="NotifikasiPengajuanAkses">
                                <!-- Notifikasi Pengajuan Akses Akan Muncul Disini -->
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonPengajuanAkses">
                            <i class="bi bi-send"></i> Ajukan
                        </button>
                        <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Tutup
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Lupa Password -->
    <div class="modal fade" id="ModalLupaPassword" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-md">
            <div class="modal-content">
                <form action="javascript:void(0);" method="POST" id="FormLupaPassword" autocomplete="off">
                    <div class="modal-header">
                        <h5 class="modal-title text-dark"><i class="bi bi-key"></i> Lupa Password</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="lupa_email" class="form-label">Email <span class="text-required">*</span></label>
                                <input type="email" class="form-control" id="lupa_email" name="email" placeholder="Masukkan email akun Anda" required maxlength="255">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="lupa_captcha" class="form-label">Captcha <span class="text-required">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light" id="captchaSoalLupa"></span>
                                    <input type="text" class="form-control" id="lupa_captcha" name="captcha" placeholder="Masukkan jawaban" required maxlength="2" inputmode="numeric">
                                    <button type="button" class="btn btn-outline-secondary" id="ReloadCaptchaLupa" title="Muat ulang captcha" aria-label="Muat ulang captcha"><i class="bi bi-arrow-clockwise"></i></button>
                                    <input type="hidden" name="captcha_token" id="lupa_captcha_token">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12" id="NotifikasiLupaPassword">
                                <!-- Notifikasi Lupa Password Akan Muncul Disini -->
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-simpan btn-rounded" id="ButtonLupaPassword">
                            <i class="bi bi-send"></i> Reset Password
                        </button>
                        <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Tutup
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="node_modules/jquery/dist/jquery.min.js"></script>
    <script src="node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="_Page/Login/Login.js?v=3"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="assets/js/reset-password.js?v=1"></script>

    <!-- Toast sukses (pola sama dengan index.php) -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 9999;">
        <div id="toastSuccess" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="toastMessage">Berhasil disimpan.</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
            </div>
        </div>
    </div>
  </body>
</html>
