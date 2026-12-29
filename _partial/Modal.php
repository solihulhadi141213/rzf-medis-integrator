<?php
    // Berikut ini adalah script untuk mengelola Routing Modal
    // Routing modal yang mudah dirawat dan lebih cepat diproses.

    // Menentukan Page Yang Digunakan
    $activePage = trim((string) ($_GET['Page'] ?? ($Page ?? '')));

    // Global modals: selalu disertakan.
    $globalModals = [
        '_Page/Logout/ModalLogout.php',
    ];

    // Peta halaman -> file modal; gunakan satu sumber kebenaran agar mudah ditambah.
    $modalRoutes = [
        ''               => '_Page/Dashboard/ModalDashboard.php',
        'Profile'        => '_Page/Profile/ModalProfile.php',
        'Setting'        => '_Page/Setting/ModalSetting.php',

        // Referensi
        'Allergen'       => '_Page/Allergen/ModalAllergen.php',
        'MedicationForm' => '_Page/MedicationForm/ModalMedicationForm.php',
        'Denominator'    => '_Page/Denominator/ModalDenominator.php',
        'Numerator'      => '_Page/Numerator/ModalNumerator.php',
        'BodySite'  => '_Page/BodySite/ModalBodySite.php',
        'Unit'      => '_Page/Unit/ModalUnit.php',
        'Polyclinic' => '_Page/Polyclinic/ModalPolyclinic.php',
        'Schedule'   => '_Page/Schedule/ModalSchedule.php',
        'icd'       => '_Page/Icd/ModalIcd.php',
        'Procedure' => '_Page/Procedure/ModalProcedure.php',
        'ImunisasiReference' => '_Page/ImunisasiReference/ModalImunisasiReference.php',
        'CarePlanReference' => '_Page/CarePlanReference/ModalCarePlanReference.php',
        'ClinicalImpressionReference' => '_Page/ClinicalImpressionReference/ModalClinicalImpressionReference.php',
        'QuestionnaireReference' => '_Page/QuestionnaireReference/ModalQuestionnaireReference.php',
        'Supplier'  => '_Page/Supplier/ModalSupplier.php',
        'Inpatient' => '_Page/Inpatient/ModalInpatient.php',
        'Pasien'    => '_Page/Pasien/ModalPasien.php',
        'Kunjungan' => '_Page/Kunjungan/ModalKunjungan.php',
        'Medication' => '_Page/Medication/ModalMedication.php',
        'Observation' => '_Page/Observation/ModalObservation.php',
        'AllergyIntoleranceResume' => '_Page/AllergyIntoleranceResume/ModalAllergyIntoleranceResume.php',
        'EncounterResume' => '_Page/EncounterResume/ModalEncounterResume.php',
        'GeneralConsentResume' => '_Page/GeneralConsentResume/ModalGeneralConsentResume.php',
        'ObservationResume' => '_Page/ObservationResume/ModalObservationResume.php',
        'ConditionResume' => '_Page/ConditionResume/ModalConditionResume.php',
        'ProcedureResume' => '_Page/ProcedureResume/ModalProcedureResume.php',
        'Imunisasi' => '_Page/Imunisasi/ModalImunisasi.php',
        'EpisodeOfCareResume' => '_Page/EpisodeOfCareResume/ModalEpisodeOfCareResume.php',
        'CarePlanResume' => '_Page/CarePlanResume/ModalCarePlanResume.php',
        'ClinicalImpressionResume' => '_Page/ClinicalImpressionResume/ModalClinicalImpressionResume.php',
        'MedicationStatementResume' => '_Page/MedicationStatementResume/ModalMedicationStatementResume.php',
        'QuestionnaireResponseResume' => '_Page/QuestionnaireResponseResume/ModalQuestionnaireResponseResume.php',

        // Setting
        'SettingGeneral' => '_Page/SettingGeneral/ModalSettingGeneral.php',
        'SatuSehat'      => '_Page/SatuSehat/ModalSatuSehat.php',
        'ApiKey'         => '_Page/ApiKey/ModalApiKey.php',
        'EmailGateway'   => '_Page/EmailGateway/ModalEmailGateway.php',
        'GoogleApi'      => '_Page/GoogleApi/ModalGoogleApi.php',

        // Sistem
        'Features'     => '_Page/Features/ModalFeatures.php',
        'AccountLevel' => '_Page/AccountLevel/ModalAccountLevel.php',
        'Account'        => '_Page/Account/ModalAccount.php',
        'AccountRequest' => '_Page/AccountRequest/ModalAccountRequest.php',
        'Wilayah'      => '_Page/Wilayah/ModalWilayah.php',
    ];

    foreach ($globalModals as $modalPath) {
        if (is_file($modalPath)) {
            include $modalPath;
        }
    }

    if ($activePage !== '' && isset($modalRoutes[$activePage])) {
        $modalPath = $modalRoutes[$activePage];
        if (is_file($modalPath)) {
            include $modalPath;
        }
    }
?>
