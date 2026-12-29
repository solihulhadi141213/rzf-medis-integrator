<?php
    // Muat .env melalui loader proyek, sama seperti konfigurasi koneksi.
    require_once __DIR__ . '/../_Config/Environment.php';

    // Cache-busting hanya aktif di development.
    $appEnv = strtolower(trim((string) getProjectEnvironmentValue('APP_ENV', 'production')));
    $version = $appEnv === 'development' ? date('YmdHis') : '';
    $activePage = trim((string) ($_GET['Page'] ?? ($Page ?? '')));

    $scriptTag = static function (string $path) use ($version): string {
        $src = $path . ($version !== '' ? '?v=' . rawurlencode($version) : '');
        return '<script src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '"></script>' . PHP_EOL;
    };

    // JavaScript untuk halaman Dashboard.
    if ($activePage === '' || $activePage === 'Dashboard') {
        echo $scriptTag('_Page/Dashboard/Dashboard.js');
    }

    // Select2 (diperlukan oleh halaman Procedure, EpisodeOfCare, MedicationForm, Supplier, Schedule, Pasien, Kunjungan, Medication, Observation, AllergyIntoleranceResume, EncounterResume, ObservationResume, ConditionResume, ProcedureResume, Imunisasi, EpisodeOfCareResume, CarePlanResume, ClinicalImpressionResume, MedicationStatementResume, QuestionnaireResponseResume, dan Features).
    if (in_array($activePage, ['Procedure', 'EpisodeOfCare', 'MedicationForm', 'Supplier', 'Schedule', 'Pasien', 'Kunjungan', 'Medication', 'Observation', 'AllergyIntoleranceResume', 'EncounterResume', 'ObservationResume', 'ConditionResume', 'ProcedureResume', 'Imunisasi', 'EpisodeOfCareResume', 'CarePlanResume', 'ClinicalImpressionResume', 'MedicationStatementResume', 'QuestionnaireResponseResume', 'Features'], true)) {
        echo $scriptTag('node_modules/select2/dist/js/select2.min.js');
    }

    // Daftar halaman dan lokasi file JavaScript-nya.
    $pages = [
        'Profile'  => '_Page/Profile/Profile.js',
        'Setting'  => '_Page/Setting/Setting.js',
        'Allergen'       => '_Page/Allergen/Allergen.js',
        'MedicationForm' => '_Page/MedicationForm/MedicationForm.js',
        'Denominator'    => '_Page/Denominator/Denominator.js',
        'Numerator'      => '_Page/Numerator/Numerator.js',
        'BodySite' => '_Page/BodySite/BodySite.js',
        'Unit'     => '_Page/Unit/Unit.js',
        'Polyclinic' => '_Page/Polyclinic/Polyclinic.js',
        'Schedule'   => '_Page/Schedule/Schedule.js',
        'Procedure' => '_Page/Procedure/Procedure.js',
        'EpisodeOfCare' => '_Page/EpisodeOfCare/EpisodeOfCare.js',
        'ImunisasiReference' => '_Page/ImunisasiReference/ImunisasiReference.js',
        'CarePlanReference' => '_Page/CarePlanReference/CarePlanReference.js',
        'ClinicalImpressionReference' => '_Page/ClinicalImpressionReference/ClinicalImpressionReference.js',
        'QuestionnaireReference' => '_Page/QuestionnaireReference/QuestionnaireReference.js',
        'icd'      => '_Page/Icd/Icd.js',
        'Supplier' => '_Page/Supplier/Supplier.js',
        'MedicalPersonel' => '_Page/MedicalPersonel/MedicalPersonel.js',
        'Pasien'          => '_Page/Pasien/Pasien.js',
        'Kunjungan'       => '_Page/Kunjungan/Kunjungan.js',
        'Inpatient'      => '_Page/Inpatient/Inpatient.js',
        'Medication'     => '_Page/Medication/Medication.js',
        'Observation'    => '_Page/Observation/Observation.js',
        'AllergyIntoleranceResume' => '_Page/AllergyIntoleranceResume/AllergyIntoleranceResume.js',
        'EncounterResume' => '_Page/EncounterResume/EncounterResume.js',
        'GeneralConsentResume' => '_Page/GeneralConsentResume/GeneralConsentResume.js',
        'ObservationResume' => '_Page/ObservationResume/ObservationResume.js',
        'ConditionResume' => '_Page/ConditionResume/ConditionResume.js',
        'ProcedureResume' => '_Page/ProcedureResume/ProcedureResume.js',
        'Imunisasi' => '_Page/Imunisasi/Imunisasi.js',
        'EpisodeOfCareResume' => '_Page/EpisodeOfCareResume/EpisodeOfCareResume.js',
        'CarePlanResume' => '_Page/CarePlanResume/CarePlanResume.js',
        'ClinicalImpressionResume' => '_Page/ClinicalImpressionResume/ClinicalImpressionResume.js',
        'MedicationStatementResume' => '_Page/MedicationStatementResume/MedicationStatementResume.js',
        'QuestionnaireResponseResume' => '_Page/QuestionnaireResponseResume/QuestionnaireResponseResume.js',

        // Setting
        'SettingGeneral' => '_Page/SettingGeneral/SettingGeneral.js',
        'SatuSehat'      => '_Page/SatuSehat/SatuSehat.js',
        'ApiKey'         => '_Page/ApiKey/ApiKey.js',
        'EmailGateway'   => '_Page/EmailGateway/EmailGateway.js',
        'GoogleApi'      => '_Page/GoogleApi/GoogleApi.js',

        // Sistem
        'Features'     => '_Page/Features/Features.js',
        'AccountLevel' => '_Page/AccountLevel/AccountLevel.js',
        'Account'        => '_Page/Account/Account.js',
        'AccountRequest' => '_Page/AccountRequest/AccountRequest.js',
        'Wilayah'      => '_Page/Wilayah/Wilayah.js',
    ];

    if (isset($pages[$activePage]) && is_file(__DIR__ . '/../' . $pages[$activePage])) {
        echo $scriptTag($pages[$activePage]);
    }
?>
