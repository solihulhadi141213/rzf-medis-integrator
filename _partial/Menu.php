<?php
    $activeMenuPage = trim((string) ($_GET['Page'] ?? 'Dashboard'));
    if ($activeMenuPage === '') {
        $activeMenuPage = 'Dashboard';
    }

    $escapeMenu = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

    // Memakai logo horizontal dari pengaturan jika file tersedia, selain itu gunakan logo bawaan.
    $logoHorizontalName = trim((string) ($logo_horizontal ?? ''));
    $logoHorizontalName = basename(str_replace('\\', '/', $logoHorizontalName));
    $logoHorizontalPath = __DIR__ . '/../Storage/Img/logo/' . $logoHorizontalName;
    if ($logoHorizontalName === '' || !is_file($logoHorizontalPath)) {
        $logoHorizontalName = 'Default-Landscape.png';
    }
    $logoHorizontalSrc = 'Storage/Img/logo/' . rawurlencode($logoHorizontalName);

    $menuGroups = [
        [
            'id' => 'menuReferensi',
            'title' => 'Referensi',
            'icon' => 'bi-journal-bookmark-fill',
            'items' => [
                ['title' => 'Allergen', 'page' => 'Allergen'],
                ['title' => 'Wilayah', 'page' => 'Wilayah'],
                ['title' => 'Lokasi Tubuh', 'page' => 'BodySite'],
                ['title' => 'ICD', 'page' => 'icd'],
                ['title' => 'Tindakan', 'page' => 'Procedure'],
                ['title' => 'Pemeriksaan', 'page' => 'Observation'],
                ['title' => 'Episode Perawatan', 'page' => 'EpisodeOfCare'],
                ['title' => 'Imunisasi', 'page' => 'ImunisasiReference'],
                ['title' => 'Rencana Perawatan', 'page' => 'CarePlanReference'],
                ['title' => 'Evaluasi Klinis', 'page' => 'ClinicalImpressionReference'],
                ['title' => 'Kuesioner', 'page' => 'QuestionnaireReference'],
                ['title' => 'Sediaan Obat', 'page' => 'MedicationForm'],
                ['title' => 'Denominator', 'page' => 'Denominator'],
                ['title' => 'Numerator', 'page' => 'Numerator'],
                ['title' => 'Unit/Satuan', 'page' => 'Unit'],
            ],
        ],
        [
            'id' => 'menuMaster',
            'title' => 'Master',
            'icon' => 'bi-database-fill',
            'items' => [
                ['title' => 'Supplier', 'page' => 'Supplier'],
                ['title' => 'Tenaga Kesehatan', 'page' => 'MedicalPersonel'],
                ['title' => 'Ruang Inap', 'page' => 'Inpatient'],
                ['title' => 'Poliklinik', 'page' => 'Polyclinic'],
                ['title' => 'Jadwal Praktek', 'page' => 'Schedule'],
                ['title' => 'Pasien', 'page' => 'Pasien'],
                ['title' => 'Kunjungan', 'page' => 'Kunjungan'],
            ],
        ],
        [
            'id' => 'menuRekamMedis',
            'title' => 'Rekam Medis',
            'icon' => 'bi-file-earmark-medical-fill',
            'items' => [
                ['title' => 'Encounter', 'page' => 'EncounterResume'],
                ['title' => 'General Consent', 'page' => 'GeneralConsentResume'],
                ['title' => 'Observation', 'page' => 'ObservationResume'],
                ['title' => 'Condition', 'page' => 'ConditionResume'],
                ['title' => 'Procedure', 'page' => 'ProcedureResume'],
                ['title' => 'Allergy Intolerance', 'page' => 'AllergyIntoleranceResume'],
                ['title' => 'Immunization', 'page' => 'Imunisasi'],
                ['title' => 'Episode Of Care', 'page' => 'EpisodeOfCareResume'],
                ['title' => 'Care Plan', 'page' => 'CarePlanResume'],
                ['title' => 'Clinical Impression', 'page' => 'ClinicalImpressionResume'],
                ['title' => 'Service Request', 'page' => 'ServiceRequestResume'],
                ['title' => 'Specimen', 'page' => 'SpecimenResume'],
                ['title' => 'Imaging Study', 'page' => 'ImagingStudyResume'],
                ['title' => 'Medication Statement', 'page' => 'MedicationStatementResume'],
                ['title' => 'Medication Request', 'page' => 'MedicationRequestResume'],
                ['title' => 'Medication Dispense', 'page' => 'MedicationDispenseResume'],
                ['title' => 'Questionnaire Response', 'page' => 'QuestionnaireResponseResume'],
                ['title' => 'Composition', 'page' => 'CompositionResume'],
            ],
        ],
        [
            'id' => 'menuApotek',
            'title' => 'Apotek',
            'icon' => 'bi-capsule',
            'items' => [
                ['title' => 'Obat & Alkes', 'page' => 'Medication'],
                ['title' => 'Stok Opname', 'page' => 'StokOpname'],
                ['title' => 'Kadaluarsa', 'page' => 'Kadalruarsa'],
                ['title' => 'Mutasi', 'page' => 'Mutasi'],
                ['title' => 'Resep', 'page' => 'MedicationRequest'],
                ['title' => 'Penyerahan Obat', 'page' => 'MedicationDispense'],
            ],
        ],
        [
            'id' => 'menuPemeriksaan',
            'title' => 'Pemeriksaan',
            'icon' => 'bi-clipboard2-pulse-fill',
            'items' => [
                ['title' => 'IGD', 'page' => 'IGD'],
                ['title' => 'Rawat Jalan', 'page' => 'Rajal'],
                ['title' => 'Rawat Inap', 'page' => 'Ranap'],
                ['title' => 'Radiologi', 'page' => 'Radiologi'],
                ['title' => 'Laboratorium', 'page' => 'Laboratorium'],
            ],
        ],
        [
            'id' => 'menuKeuangan',
            'title' => 'Keuangan',
            'icon' => 'bi-wallet-fill',
            'items' => [
                ['title' => 'Kas', 'page' => 'CashReference'],
                ['title' => 'Operasional', 'page' => 'OperationalReferense'],
                ['title' => 'Tarif Tindakan', 'page' => 'ServicePriceReference'],
            ],
        ],
        [
            'id' => 'menuTransaksi',
            'title' => 'Transaksi',
            'icon' => 'bi-receipt-cutoff',
            'items' => [
                ['title' => 'Operasional', 'page' => 'Operasional'],
                ['title' => 'Pembelian', 'page' => 'Pembelian'],
                ['title' => 'Penjualan', 'page' => 'Penjualan'],
                ['title' => 'Retur', 'page' => 'Retur'],
                ['title' => 'Hutang Piutang', 'page' => 'HutangPiutang'],
            ],
        ],
        [
            'id' => 'menuLaporan',
            'title' => 'Laporan',
            'icon' => 'bi-bar-chart-line-fill',
            'items' => [
                ['title' => 'Demografi', 'page' => 'Demografi'],
                ['title' => 'Indikator Pelayanan', 'page' => 'Pelayanan'],
                ['title' => 'Keuangan', 'page' => 'Keuangan'],
            ],
        ],
        [
            'id' => 'menuSetting',
            'title' => 'Setting',
            'icon' => 'bi-gear-fill',
            'items' => [
                ['title' => 'Pengaturan Umum', 'page' => 'SettingGeneral'],
                ['title' => 'SATUSEHAT', 'page' => 'SatuSehat'],
                ['title' => 'API Key', 'page' => 'ApiKey'],
                ['title' => 'Email Gateway', 'page' => 'EmailGateway'],
                ['title' => 'Google API', 'page' => 'GoogleApi'],
            ],
        ],
        [
            'id' => 'menuSistem',
            'title' => 'Sistem',
            'icon' => 'bi-hdd-stack-fill',
            'items' => [
                ['title' => 'Kode Fitur', 'page' => 'Features'],
                ['title' => 'Level Akses', 'page' => 'AccountLevel'],
                ['title' => 'Akses Pengguna', 'page' => 'Account'],
                ['title' => 'Pengajuan Akses', 'page' => 'AccountRequest'],
                ['title' => 'Log Aktivitas', 'page' => 'Logging'],
                ['title' => 'Log API', 'page' => 'ApiLog'],
                ['title' => 'Pencadangan', 'page' => 'Backup'],
                ['title' => 'Muat Ulang', 'page' => 'Reset'],
            ],
        ],
    ];
?>
<div class="sidebar-brand">
  <img src="<?= $escapeMenu($logoHorizontalSrc) ?>" alt="RZF Medis">
  <span class="brand-fallback">RZF<span>Medis</span></span>
</div>

<nav class="sidebar-nav" id="sidebarNav" aria-label="Menu utama">
  <a
    href="index.php"
    class="menu-item<?php echo $activeMenuPage === 'Dashboard' ? ' active' : ''; ?>"
    data-page="Dashboard"
    data-parent="Dashboard"
    data-title="Dashboard"
    <?php echo $activeMenuPage === 'Dashboard' ? 'aria-current="page"' : ''; ?>
  >
    <i class="bi bi-grid-fill" aria-hidden="true"></i><span>Dashboard</span>
  </a>

  <?php foreach ($menuGroups as $group): ?>
    <?php
      $groupIsActive = false;
      foreach ($group['items'] as $item) {
          if ($activeMenuPage === $item['page']) {
              $groupIsActive = true;
              break;
          }
      }
    ?>
    <a
      href="#<?php echo $escapeMenu($group['id']); ?>"
      class="menu-item<?php echo $groupIsActive ? ' active' : ''; ?>"
      data-bs-toggle="collapse"
      role="button"
      aria-expanded="<?php echo $groupIsActive ? 'true' : 'false'; ?>"
      aria-controls="<?php echo $escapeMenu($group['id']); ?>"
    >
      <i class="bi <?php echo $escapeMenu($group['icon']); ?>" aria-hidden="true"></i>
      <span><?php echo $escapeMenu($group['title']); ?></span>
      <i class="bi bi-chevron-down menu-arrow" aria-hidden="true"></i>
    </a>
    <div class="collapse<?php echo $groupIsActive ? ' show' : ''; ?>" id="<?php echo $escapeMenu($group['id']); ?>" data-bs-parent="#sidebarNav">
      <ul class="submenu">
        <?php foreach ($group['items'] as $item): ?>
          <?php $itemIsActive = $activeMenuPage === $item['page']; ?>
          <li>
            <a
              href="index.php?Page=<?php echo rawurlencode($item['page']); ?>"
              class="<?php echo $itemIsActive ? 'active' : ''; ?>"
              data-page="<?php echo $escapeMenu($item['page']); ?>"
              data-parent="<?php echo $escapeMenu($group['title']); ?>"
              data-title="<?php echo $escapeMenu($item['title']); ?>"
              <?php echo $itemIsActive ? 'aria-current="page"' : ''; ?>
            ><?php echo $escapeMenu($item['title']); ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endforeach; ?>
</nav>
