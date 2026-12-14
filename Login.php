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
              <a href="lupa_password.html" id="linkLupaPassword" class="small fw-medium text-decoration-none">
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

    <script src="node_modules/jquery/dist/jquery.min.js"></script>
    <script src="node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="_Page/Login/Login.js?v=3"></script>
  </body>
</html>
