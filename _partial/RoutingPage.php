<?php
    // ROUTING PAGE
    // Script Ini Berfungsi Menentukan Fitur Yang Ditampilkan pada `<main class="content" id="appContent" aria-live="polite"></main>`
    $routes = [
        // Fitur Global
        'Dashboard'                   => '_Page/Dashboard/Dashboard.php',
        'Profile'                     => '_Page/Profile/Profile.php',
        'Setting'                     => '_Page/Setting/Setting.php',
        'Allergen'                    => '_Page/Allergen/Allergen.php',
        'MedicationForm'              => '_Page/MedicationForm/MedicationForm.php',
        'Denominator'                 => '_Page/Denominator/Denominator.php',
        'Numerator'                   => '_Page/Numerator/Numerator.php',
        'BodySite'                    => '_Page/BodySite/BodySite.php',
        'Unit'                        => '_Page/Unit/Unit.php',
        'Polyclinic'                  => '_Page/Polyclinic/Polyclinic.php',
        'Schedule'                    => '_Page/Schedule/Schedule.php',
        'Procedure'                   => '_Page/Procedure/Procedure.php',
        'EpisodeOfCare'               => '_Page/EpisodeOfCare/EpisodeOfCare.php',
        'ImunisasiReference'          => '_Page/ImunisasiReference/ImunisasiReference.php',
        'CarePlanReference'           => '_Page/CarePlanReference/CarePlanReference.php',
        'ClinicalImpressionReference' => '_Page/ClinicalImpressionReference/ClinicalImpressionReference.php',
        'QuestionnaireReference'      => '_Page/QuestionnaireReference/QuestionnaireReference.php',
        'icd'                         => '_Page/Icd/Icd.php',
        'Supplier'                    => '_Page/Supplier/Supplier.php',
        'MedicalPersonel'             => '_Page/MedicalPersonel/MedicalPersonel.php',
        'Pasien'                      => '_Page/Pasien/Pasien.php',
        'Kunjungan'                   => '_Page/Kunjungan/Kunjungan.php',
        'Inpatient'                   => '_Page/Inpatient/Inpatient.php',
        'Medication'                  => '_Page/Medication/Medication.php',
        'Observation'                 => '_Page/Observation/Observation.php',
        'AllergyIntoleranceResume'    => '_Page/AllergyIntoleranceResume/AllergyIntoleranceResume.php',
        'EncounterResume'             => '_Page/EncounterResume/EncounterResume.php',
        'GeneralConsentResume'        => '_Page/GeneralConsentResume/GeneralConsentResume.php',
        'ObservationResume'           => '_Page/ObservationResume/ObservationResume.php',
        'ConditionResume'             => '_Page/ConditionResume/ConditionResume.php',
        'ProcedureResume'             => '_Page/ProcedureResume/ProcedureResume.php',
        'Imunisasi'                   => '_Page/Imunisasi/Imunisasi.php',
        'EpisodeOfCareResume'         => '_Page/EpisodeOfCareResume/EpisodeOfCareResume.php',
        'CarePlanResume'              => '_Page/CarePlanResume/CarePlanResume.php',
        'ClinicalImpressionResume'    => '_Page/ClinicalImpressionResume/ClinicalImpressionResume.php',
        'MedicationStatementResume'   => '_Page/MedicationStatementResume/MedicationStatementResume.php',
        'QuestionnaireResponseResume' => '_Page/QuestionnaireResponseResume/QuestionnaireResponseResume.php',

        // Setting
        'SettingGeneral' => '_Page/SettingGeneral/SettingGeneral.php',
        'SatuSehat'      => '_Page/SatuSehat/SatuSehat.php',
        'ApiKey'         => '_Page/ApiKey/ApiKey.php',
        'EmailGateway'   => '_Page/EmailGateway/EmailGateway.php',
        'GoogleApi'      => '_Page/GoogleApi/GoogleApi.php',

        // Sistem
        'Features'       => '_Page/Features/Features.php',
        'AccountLevel'   => '_Page/AccountLevel/AccountLevel.php',
        'Account'        => '_Page/Account/Account.php',
        'AccountRequest' => '_Page/AccountRequest/AccountRequest.php',
        'Wilayah'        => '_Page/Wilayah/Wilayah.php',
    ];


    $page = trim($_GET['Page'] ?? '');

    if ($page === '') {
        include $routes['Dashboard'];
    } elseif (isset($routes[$page])) {
        if (in_array($page, ['Dashboard', 'Profile'], true)) {
            include $routes[$page];
        } else {
           include $routes[$page];
        }
    } else {
       include '_Page/Error/PageNotFound.php';
    }
?>
