<section id="viewDashboard" data-feature-view="dashboard">
  <div class="page-header">
    <div>
      <h1 class="page-title">Dashboard</h1>
      <nav class="page-breadcrumb" aria-label="Breadcrumb">
        <span class="current">Dashboard</span>
      </nav>
    </div>
  </div>

  <div id="dashboardLoadState" class="text-muted py-3" role="status">Memuat ringkasan dashboard...</div>
  <div id="dashboardContent" class="d-none">
    <div class="row g-3 mb-3">
      <div class="col-12 col-lg-4">
        <article class="dash-card welcome-card h-100">
          <div class="welcome-logo">
            <img id="welcomeLogo" src="Storage/Img/logo/Default-Landscape.png" alt="Logo fasilitas kesehatan">
            <i class="bi bi-plus-circle-fill" aria-hidden="true"></i>
          </div>
          <p class="welcome-greet">Selamat datang</p>
          <h2 class="welcome-name" id="welcomeNama">-</h2>
          <p class="welcome-address" id="welcomeAlamat"></p>
          <hr class="welcome-divider">
          <p class="welcome-contact mb-0" id="welcomeKontak"></p>
          <a class="small mt-2" id="welcomeBaseUrl" href="#" target="_blank" rel="noopener noreferrer"></a>
        </article>
      </div>
      <div class="col-12 col-lg-8">
        <section class="dash-card chart-card h-100">
          <div class="chart-card-head">
            <div>
              <h2>Jumlah Kunjungan Pasien</h2>
              <span id="chartPeriode">Tahun ini</span>
            </div>
            <button type="button" class="btn-download" id="btnDownloadKunjungan">
              <i class="bi bi-download me-1" aria-hidden="true"></i>Unduh
            </button>
          </div>
          <div id="chartKunjungan" class="chart-box dash-chart" aria-label="Grafik kunjungan pasien per bulan"></div>
        </section>
      </div>
    </div>

    <div class="row g-3 mb-3" id="dashStats">
      <div class="col-12 col-sm-6 col-xl-3">
        <article class="dash-stat dash-stat-green"><span class="dash-stat-label">Jumlah Pasien</span><strong class="dash-stat-value" id="statPatients">0</strong></article>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <article class="dash-stat dash-stat-gold"><span class="dash-stat-label">Jumlah Kunjungan</span><strong class="dash-stat-value" id="statEncounters">0</strong></article>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <article class="dash-stat dash-stat-blue"><span class="dash-stat-label">Item Obat &amp; Alkes</span><strong class="dash-stat-value" id="statMedications">0</strong></article>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <article class="dash-stat dash-stat-red"><span class="dash-stat-label">Tenaga Kesehatan</span><strong class="dash-stat-value" id="statMedicalPersonnel">0</strong></article>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-12">
        <section class="dash-card">
          <h2 class="dash-card-title">Kunjungan Terbaru</h2>
          <ul class="visit-list" id="listKunjunganTerbaru">
            <li class="text-muted small">Memuat kunjungan...</li>
          </ul>
        </section>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-12 col-xl-6">
        <section class="dash-card chart-card">
          <div class="chart-card-head">
            <div>
              <h2>Kunjungan per Poliklinik</h2>
              <span>5 poliklinik terbanyak | <span class="dashboard-year"></span></span>
            </div>
          </div>
          <div id="chartPoliklinik" class="chart-box dash-chart" aria-label="Grafik kunjungan per poliklinik"></div>
        </section>
      </div>
      <div class="col-12 col-xl-6">
        <section class="dash-card chart-card">
          <div class="chart-card-head">
            <div>
              <h2>Kunjungan per Dokter</h2>
              <span>5 dokter tersibuk | <span class="dashboard-year"></span></span>
            </div>
          </div>
          <div id="chartDokter" class="chart-box dash-chart" aria-label="Grafik kunjungan per dokter"></div>
        </section>
      </div>
    </div>
  </div>
</section>
