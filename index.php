<?php
    // Zona Waktu
    date_default_timezone_set('Asia/Jakarta');

    // Koneksi
    include "_Config/Connection.php";

    // Include Setting
    include "_Config/SettingGeneral.php";

    // Simrs Function
    include "_Config/Helper.php";

    // Session
    include "_Config/Session.php";

    // Jika Sesi Akses Belum Ada Maka Redirect
    if(empty($SessionIdAkses)||empty($SessionNama)){
        include "Login.php";
        exit;
    }

?>

<!doctype html>
<html lang="id">
    <?php
        include "_Partial/Head.php";
    ?>
  
  <body data-page="index">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar" aria-label="Menu utama">
        <?php
            include "_Partial/Menu.php";
        ?>
    </aside>

    <!-- BACKDROP MOBILE -->
    <div class="sidebar-backdrop" id="sidebarBackdrop" aria-hidden="true"></div>

    <!-- ===================== KONTEN ===================== -->
    <div class="main-wrapper">
      <!-- Topbar -->
      <header class="topbar">
        <button class="btn-icon-plain" id="btnToggleSidebar" type="button" aria-label="Buka atau tutup menu">
          <i class="bi bi-text-left"></i>
        </button>

        <div class="topbar-right">
          <?php
            // Profile
            include "_Partial/Profile.php";

            // Notifikasi Bell
            include "_Partial/Notifikasi.php";
          ?>
         
          <button class="btn-icon-plain" id="btnFullscreen" type="button" aria-label="Layar penuh">
            <i class="bi bi-fullscreen"></i>
          </button>
        </div>
      </header>

      <!-- ROUTING PAGE -->
      <main class="content" id="appContent" aria-live="polite">
        <?php
            // Routing Modal
            include "_Partial/RoutingPage.php";
        ?>
      </main>

      <!-- FOOTER & COPYRIGHT -->
      <footer class="app-footer text-center py-3 text-muted small border-top bg-white" id="appFooter">
        &copy; 2026 RZF-Medis. Seluruh hak cipta dilindungi.
      </footer>
    </div>

    <?php
        // Routing Modal
        include "_Partial/Modal.php";
    ?>
    
    <!-- Toast -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
      <div id="toastSuccess" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
          <div class="toast-body" id="toastMessage">Berhasil disimpan.</div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
        </div>
      </div>
    </div>

    <!-- Back To Top -->
    <button type="button" class="back-to-top" id="btnBackToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
      <i class="bi bi-arrow-up" aria-hidden="true"></i>
    </button>

    <!-- Javascript Dependensi Global -->
    <script src="node_modules/jquery/dist/jquery.min.js"></script>
    <script src="node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="node_modules/apexcharts/dist/apexcharts.min.js"></script>

    <!-- Javascript Global -->
    <script src="assets/js/main.js"></script>

    <!-- Routing Javascript -->
    <?php
        include "_Partial/RoutingJs.php";
    ?>
  </body>
</html>
