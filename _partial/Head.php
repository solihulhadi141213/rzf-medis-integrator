<?php
    // Mapping parameter Page ke judul halaman (acuan: .agent\Menu.md)
    $pageTitles = [
        ''                => 'Dashboard',
        'Supplier'        => 'Supplier',
        'MedicalPersonel' => 'Tenaga Kesehatan',
        'Unit'            => 'Unit/Instalasi',
        'Polyclinic'      => 'Poliklinik',
        'Schedule'        => 'Jadwal Praktek',
        'Pasien'          => 'Pasien',
        'Kunjungan'       => 'Kunjungan',
        'Allergen'        => 'Allergen',
        'Wilayah'         => 'Wilayah',
        'BodySite'        => 'Lokasi Tubuh',
        'icd'             => 'ICD',
        'Procedure'       => 'Tindakan',
        'Observation'     => 'Pemeriksaan',
        'AllergyIntoleranceResume' => 'Allergy Intolerance',
        'EncounterResume' => 'Encounter Resume',
        'GeneralConsentResume' => 'General Consent',
        'ObservationResume' => 'Observation Resume',
        'ConditionResume' => 'Condition Resume',
        'ProcedureResume' => 'Procedure Resume',
        'Imunisasi' => 'Imunisasi',
        'EpisodeOfCareResume' => 'Episode Of Care',
        'CarePlanResume' => 'Care Plan',
        'ClinicalImpressionResume' => 'Clinical Impression',
        'MedicationStatementResume' => 'Medication Statement',
        'QuestionnaireResponseResume' => 'Questionnaire Response',
        'EpisodeOfCare'   => 'Episode Perawatan',
        'ImunisasiReference' => 'Referensi Imunisasi',
        'CarePlanReference' => 'Referensi Rencana Perawatan',
        'ClinicalImpressionReference' => 'Referensi Evaluasi Klinis',
        'QuestionnaireReference' => 'Referensi Kuesioner',
        'MedicationForm'  => 'Sediaan Obat',
        'Denominator'     => 'Denominator',
        'Numerator'       => 'Numerator',
        'Inpatient'       => 'Ruang Inap',
        'Medication'      => 'Obat & Alkes',
        'StokOpname'      => 'Stok Opname',
        'Mutasi'          => 'Mutasi',
        'Kadalruarsa'     => 'Kadalruarsa',
        'MedicationRequest'=> 'Resep',
        'MedicationDispense'=> 'Penyerahan Obat',
        'IGD'             => 'IGD',
        'Rajal'           => 'Rawat Jalan',
        'Ranap'           => 'Rawat Inap',
        'Radiologi'       => 'Radiologi',
        'Laboratorium'    => 'Laboratorium',
        'Pembelian'       => 'Pembelian',
        'Penjualan'       => 'Penjualan',
        'Retur'           => 'Retur',
        'HutangPiutang'   => 'Hutang Piutang',
        'Demografi'       => 'Demografi',
        'Pelayanan'       => 'Indikator Pelayanan',
        'Keuangan'        => 'Keuangan',
        'SettingGeneral'  => 'Pengaturan Umum',
        'SatuSehat'       => 'Pengaturan Kredensial SATUSEHAT',
        'ApiKey'          => 'Pengaturan API Key',
        'EmailGateway'    => 'Email Gateway',
        'GoogleApi'       => 'Pengaturan Google API',
        'Features'        => 'Kode Fitur',
        'AccountLevel'    => 'Level Akses',
        'Account'         => 'Akses Pengguna',
        'AccountRequest'  => 'Pengajuan Akses',
        'Logging'         => 'Log Aktivitas',
        'Backup'          => 'Pencadangan',
        'Reset'           => 'Muat Ulang',
    ];

    $page        = $_GET['Page'] ?? '';
    $pageTitle   = $pageTitles[$page] ?? ($page !== '' ? $page : 'Dashboard');
    $pageTitle   = htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8');
?>
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow" />
    <title><?= $pageTitle ?> | RZF Medis</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/favicon/favicon.ico" />
    <link rel="apple-touch-icon" href="assets/favicon/apple-touch-icon.png" />

    <!-- Bootstrap 5 + Bootstrap Icons dari node_modules -->
    <link rel="stylesheet" href="node_modules/bootstrap/dist/css/bootstrap.min.css" />
    <link rel="stylesheet" href="node_modules/bootstrap-icons/font/bootstrap-icons.css" />

    <!-- Select2 -->
    <link rel="stylesheet" href="node_modules/select2/dist/css/select2.min.css" />
    <link rel="stylesheet" href="node_modules/select2-bootstrap-5-theme/dist/select2-bootstrap-5-theme.min.css" />

    <!-- Font lokal (Roboto, dll) -->
    <link rel="stylesheet" href="assets/fonts/fonts.css?v=2" />

    <!-- Style aplikasi -->
    <link rel="stylesheet" href="assets/css/main.css?v=48" />
</head>
