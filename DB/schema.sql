-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 29, 2026 at 05:48 PM
-- Server version: 8.4.7
-- PHP Version: 8.5.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rzf_medis`
--

-- --------------------------------------------------------

--
-- Table structure for table `account`
--

DROP TABLE IF EXISTS `account`;
CREATE TABLE IF NOT EXISTS `account` (
  `accountId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_account_request` int UNSIGNED DEFAULT NULL COMMENT 'ID Permintaan Akses Pengguna',
  `id_account_level` int UNSIGNED DEFAULT NULL COMMENT 'From Account Level',
  `photo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `password` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `status` enum('0','1') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT '0' COMMENT 'Active Or Inavtive',
  `createdBy` int UNSIGNED DEFAULT NULL COMMENT 'accountId creator',
  `createdDate` datetime DEFAULT NULL,
  `updatedBy` int UNSIGNED DEFAULT NULL COMMENT 'accountId updater',
  `updatedDate` datetime DEFAULT NULL,
  PRIMARY KEY (`accountId`),
  KEY `account_to_level` (`id_account_level`),
  KEY `account_to_request` (`id_account_request`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Tabel akun user';

-- --------------------------------------------------------

--
-- Table structure for table `account_level`
--

DROP TABLE IF EXISTS `account_level`;
CREATE TABLE IF NOT EXISTS `account_level` (
  `id_account_level` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `level_name` varchar(255) NOT NULL,
  `level_description` text NOT NULL,
  PRIMARY KEY (`id_account_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Menjelaskan level, entitas, akses';

-- --------------------------------------------------------

--
-- Table structure for table `account_level_reference`
--

DROP TABLE IF EXISTS `account_level_reference`;
CREATE TABLE IF NOT EXISTS `account_level_reference` (
  `id_account_level_reference` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_account_level` int UNSIGNED NOT NULL COMMENT 'ID Level Akun',
  `id_service_feature` int UNSIGNED NOT NULL,
  PRIMARY KEY (`id_account_level_reference`),
  KEY `reference_to_account` (`id_account_level`),
  KEY `reference_to_features` (`id_service_feature`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Referensi fitur standar yang dapat di akses oleh user';

-- --------------------------------------------------------

--
-- Table structure for table `account_permission`
--

DROP TABLE IF EXISTS `account_permission`;
CREATE TABLE IF NOT EXISTS `account_permission` (
  `id_account_permission` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `accountId` int UNSIGNED NOT NULL COMMENT 'Dari tabel account',
  `id_service_feature` int UNSIGNED NOT NULL COMMENT 'Dari tabel service_feature',
  PRIMARY KEY (`id_account_permission`),
  KEY `permission_to_account` (`accountId`),
  KEY `permission_to_features` (`id_service_feature`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Menghubungkan aantara account dan service feature ';

-- --------------------------------------------------------

--
-- Table structure for table `account_request`
--

DROP TABLE IF EXISTS `account_request`;
CREATE TABLE IF NOT EXISTS `account_request` (
  `id_account_request` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `nik` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nomor KTP/Identitas',
  `nama` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama lengkap',
  `kontak` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Ex: 6289601154726',
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Alamat email',
  `deskripsi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Tujuan pengajuan',
  `status` enum('Pending','Diterima','Ditolak') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Pending, Diterima, Ditolak',
  `keterangan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'keterangan penolakan',
  `create_at` datetime NOT NULL COMMENT 'Tanggal, Jam Dibuat',
  `update_at` datetime DEFAULT NULL COMMENT 'Tanggal, Jam Terakhir Diperbaharui',
  PRIMARY KEY (`id_account_request`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Permintaan akses pengguna';

-- --------------------------------------------------------

--
-- Table structure for table `account_reset_password`
--

DROP TABLE IF EXISTS `account_reset_password`;
CREATE TABLE IF NOT EXISTS `account_reset_password` (
  `resetId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `accountId` int UNSIGNED NOT NULL,
  `resetToken` varchar(255) NOT NULL,
  `expiredAt` datetime NOT NULL COMMENT 'Tanggal & Waktu expired',
  `usedAt` datetime DEFAULT NULL COMMENT 'Tanggal & waktu Digunakan',
  PRIMARY KEY (`resetId`),
  KEY `reset_to_account` (`accountId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Reset atau lupa password';

-- --------------------------------------------------------

--
-- Table structure for table `account_token`
--

DROP TABLE IF EXISTS `account_token`;
CREATE TABLE IF NOT EXISTS `account_token` (
  `id_account_token` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `accountId` int UNSIGNED NOT NULL,
  `account_token` varchar(255) NOT NULL,
  `local_timezone_user` varchar(255) DEFAULT NULL COMMENT 'Informasi zona waktu user',
  `datetime_create` datetime NOT NULL,
  `datetime_expired` datetime NOT NULL,
  PRIMARY KEY (`id_account_token`),
  KEY `account_token_to_account` (`accountId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Menyimpan token akses pengguna setelah login berhasil';

-- --------------------------------------------------------

--
-- Table structure for table `allergen`
--

DROP TABLE IF EXISTS `allergen`;
CREATE TABLE IF NOT EXISTS `allergen` (
  `AllergenId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `allergenCategory` enum('Food','Medication','Environment','Biologic') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kategori Alergen',
  `allergenName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama Alergen',
  `allergenCode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode Alergen Berdasarakn Sistem Referensi yang Digunakan',
  `allergenDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Text tampilan nama alergen berdasarkan sistem referensi',
  `allergenSystem` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'http://snomed.info/sct',
  `createAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updateAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel account',
  PRIMARY KEY (`AllergenId`),
  KEY `allergen_to_account_1` (`createBy`),
  KEY `allergen_to_account_2` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Referensi zat alergen';

-- --------------------------------------------------------

--
-- Table structure for table `allergy`
--

DROP TABLE IF EXISTS `allergy`;
CREATE TABLE IF NOT EXISTS `allergy` (
  `allergyId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `patientId` int UNSIGNED NOT NULL COMMENT 'Dari tabel patient',
  `encounterId` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel encounter',
  `medicalPersonelId` int UNSIGNED DEFAULT NULL COMMENT 'Tenaga medis yang menyatakan diagnosa ',
  `satuSehatCode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'ID Allergy Intolerance dari SATUSEHAT',
  `allergenCategory` enum('Food','Medication','Environment','Biologic') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kategori Alergen',
  `allergenName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama zat penyebab alergi',
  `allergenCode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kode Alergen dari SNOMED',
  `allergenDisplay` varchar(255) NOT NULL COMMENT 'Nama alergen berdasarkan SNOMED',
  `allergenSystem` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'System yang digunakan http://snomed.info/sct',
  `clinicalStatus` enum('active','inactive','resolved') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Status Klinis',
  `verificationStatus` enum('unconfirmed','presumed','confirmed','refuted','entered-in-error') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Status proses verifikasi',
  `allergyDescription` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Keterangan, reaksi yang dialamai pasien',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  `createAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updateAt` datetime NOT NULL COMMENT 'Timezone UTC',
  PRIMARY KEY (`allergyId`),
  KEY `id_pasien` (`patientId`),
  KEY `id_kunjungan` (`encounterId`),
  KEY `allergy_to_medical_personel` (`medicalPersonelId`),
  KEY `allergy_to_account_1` (`createBy`),
  KEY `allergy_to_account_2` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Riwayat alergi pasien';

-- --------------------------------------------------------

--
-- Table structure for table `api_key`
--

DROP TABLE IF EXISTS `api_key`;
CREATE TABLE IF NOT EXISTS `api_key` (
  `id_api_key` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `api_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama API',
  `api_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Penjelasan Singkat',
  `client_id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'ID Pengguna (Username)',
  `client_key` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Hasing / Password',
  `expired_duration` int UNSIGNED NOT NULL COMMENT 'Hour / Jam',
  `datetime_create` datetime NOT NULL COMMENT 'Kapan API Key Dibuat',
  `datetime_update` datetime NOT NULL COMMENT 'Kapan Terakhir Kali API Key Diubah',
  `status` tinyint(1) NOT NULL COMMENT 'Active Or Inactive',
  PRIMARY KEY (`id_api_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Menyimpan data API Key';

-- --------------------------------------------------------

--
-- Table structure for table `api_token`
--

DROP TABLE IF EXISTS `api_token`;
CREATE TABLE IF NOT EXISTS `api_token` (
  `id_api_token` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_api_key` int UNSIGNED NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `datetime_create` datetime NOT NULL,
  `datetime_expired` datetime NOT NULL,
  PRIMARY KEY (`id_api_token`),
  KEY `id_api_access` (`id_api_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Untuk menampung API token';

-- --------------------------------------------------------

--
-- Table structure for table `backup`
--

DROP TABLE IF EXISTS `backup`;
CREATE TABLE IF NOT EXISTS `backup` (
  `id_backup` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Backup',
  `file_name` varchar(255) NOT NULL COMMENT 'Nama file backup',
  `file_size` bigint NOT NULL COMMENT 'Ukuran file backup',
  `creat_at` datetime NOT NULL COMMENT 'Tanggal, Jam Backup',
  `creat_by` int UNSIGNED DEFAULT NULL COMMENT 'ID Account',
  PRIMARY KEY (`id_backup`),
  KEY `backup_to_account` (`creat_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Menyimpan riwayat backup';

-- --------------------------------------------------------

--
-- Table structure for table `body_site`
--

DROP TABLE IF EXISTS `body_site`;
CREATE TABLE IF NOT EXISTS `body_site` (
  `id_body_site` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `body_site_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama Body Site Dalam istilah Lokal',
  `body_site_display` varchar(255) DEFAULT NULL COMMENT 'Nama Body Site Berdasarkan standar referensi yang digunakan',
  `body_site_code` varchar(255) DEFAULT NULL COMMENT 'Kode Body Site Berdasarkan standar referensi yang digunakan',
  `body_site_system` text COMMENT 'System Sumber',
  `datetime_create` datetime NOT NULL COMMENT 'Keterangan waktu pembuatan data',
  `datetime_update` datetime NOT NULL COMMENT 'Keterangan waktu kapan diubah',
  `author_id` int UNSIGNED DEFAULT NULL COMMENT 'Account ID autohor',
  `author_name` varchar(255) DEFAULT NULL COMMENT 'Nama Author',
  PRIMARY KEY (`id_body_site`),
  KEY `body_site_to_account` (`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Daftar Referensi Lokasi Tubuh';

-- --------------------------------------------------------

--
-- Table structure for table `care_plan`
--

DROP TABLE IF EXISTS `care_plan`;
CREATE TABLE IF NOT EXISTS `care_plan` (
  `CarePlanId` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Primary Care Plan',
  `patientId` int UNSIGNED NOT NULL COMMENT 'ID pasien (dari tabel patient)',
  `encounterId` int UNSIGNED NOT NULL COMMENT 'ID Encounter (Dari tabel encounter)',
  `medicalPersonelId` int UNSIGNED NOT NULL COMMENT 'ID medical personel (Dari tabel medical_personel)',
  `CarePlanCode` varchar(255) NOT NULL COMMENT 'Kode lokal dokumen rencana perawatan',
  `SatuSehatCode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'ID Care Plan Dari SATUSEHAT',
  `CarePlanTitle` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Judul Care Plan',
  `CarePlanStatus` enum('draft','active','on-hold','revoked','completed','entered-in-error','unknown') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'active' COMMENT 'Status terkini dari CarePlan',
  `CarePlanIntent` enum('proposal','plan','order','option') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'plan' COMMENT 'Menjelaskan tujuan atau maksud CarePlan',
  `CarePlanReferenceId` int UNSIGNED DEFAULT NULL COMMENT ' 	ID Referensi Care Plan',
  `CarePlanCategoryName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama Care Plan Lokal ',
  `CarePlanCategoryCode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode Care Plan Sesuai FHIR',
  `CarePlanCategoryDisplay` varchar(266) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Display/Nama Care Plan Sesuai FHIR',
  `CarePlanCategorySystem` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'System referensi Care Plan Sesuai FHIR',
  `CarePlanDescription` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Penjelasan naratif mengenai isi CarePlan',
  `createAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updateAt` datetime DEFAULT NULL COMMENT 'Timezone UTC',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel account',
  PRIMARY KEY (`CarePlanId`),
  KEY `careplan_to_patient` (`patientId`),
  KEY `careplan_to_encounter` (`encounterId`),
  KEY `careplan_to_medicalpersonel` (`medicalPersonelId`),
  KEY `careplan_to_reference` (`CarePlanReferenceId`),
  KEY `careplan_to_account_1` (`createBy`),
  KEY `careplan_to_account_2` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Data care plan atau rencana perawatan';

-- --------------------------------------------------------

--
-- Table structure for table `care_plan_reference`
--

DROP TABLE IF EXISTS `care_plan_reference`;
CREATE TABLE IF NOT EXISTS `care_plan_reference` (
  `CarePlanReferenceId` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Referensi Care Plan',
  `CarePlanCategoryName` varchar(255) NOT NULL COMMENT 'Nama Care Plan Lokal',
  `CarePlanCategoryCode` varchar(255) NOT NULL COMMENT 'Kode Care Plan Sesuai FHIR',
  `CarePlanCategoryDisplay` varchar(255) NOT NULL COMMENT 'Display/Nama Care Plan Sesuai FHIR',
  `CarePlanCategorySystem` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'System referensi Care Plan Sesuai FHIR',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal & Jam Create',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account Creator',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal & Jam Update',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account Updater',
  PRIMARY KEY (`CarePlanReferenceId`),
  KEY `cpr_to_account_1` (`CreateBy`),
  KEY `cpr_to_account_2` (`UpdateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Referensi Jenis/Kategori Rencana Perawatan';

-- --------------------------------------------------------

--
-- Table structure for table `clinical_impression`
--

DROP TABLE IF EXISTS `clinical_impression`;
CREATE TABLE IF NOT EXISTS `clinical_impression` (
  `id_clinical_impression` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Primary Clinical Impression',
  `ClinicalImpressionCode` varchar(255) NOT NULL COMMENT 'Kode lokal clinical impression',
  `patientId` int UNSIGNED NOT NULL COMMENT 'ID Dari tabel patient',
  `encounterId` int UNSIGNED NOT NULL COMMENT 'ID Dari tabel encounter',
  `medicalPersonelId` int UNSIGNED DEFAULT NULL COMMENT 'ID dari tabel medical_personel',
  `medicalPersonelName` varchar(255) NOT NULL COMMENT 'Nama medical personel',
  `id_clinical_impression_reference` int UNSIGNED DEFAULT NULL COMMENT 'ID Referensi clinical impression',
  `clinical_impression_name` varchar(255) NOT NULL COMMENT 'Nama kategori (secara lokal) ',
  `clinical_impression_code` varchar(255) NOT NULL COMMENT 'Kode kategori clinical impression berdasarkan FHIR ',
  `clinical_impression_display` varchar(255) NOT NULL COMMENT ' 	Nama kategori clinical impression berdasarkan FHIR ',
  `clinical_impression_system` varchar(255) NOT NULL COMMENT 'Sistem referensi kategori clinical impression berdasarkan FHIR 	',
  `prognosis_code` varchar(255) NOT NULL COMMENT 'Kode Prognosis',
  `prognosis_display` varchar(255) NOT NULL COMMENT 'display Prognosis',
  `prognosis_system` varchar(255) NOT NULL COMMENT 'System Prognosis',
  `DatetimeAssesment` datetime NOT NULL COMMENT 'Tanggal & Jam assesment',
  `summary` text NOT NULL COMMENT 'Ringkasan penilaian',
  `status` enum('completed','in-progress','entered-in-error') NOT NULL COMMENT 'Status clinical impression',
  `SatuSehatCode` varchar(255) NOT NULL COMMENT 'ID Clinical Impression dari satusehat',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal & Jam Dibuat',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account Pembuat',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal & Jam Diupdate',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account yang memperbaharui',
  PRIMARY KEY (`id_clinical_impression`),
  KEY `clinical_impression_to_patient` (`patientId`),
  KEY `clinical_impression_to_encounter` (`encounterId`),
  KEY `clinical_impression_to_medical_personel` (`medicalPersonelId`),
  KEY `clinical_impression_to_reference` (`id_clinical_impression_reference`),
  KEY `clinical_impression_to_account_1` (`CreateBy`),
  KEY `clinical_impression_to_account_2` (`UpdateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clinical_impression_investigation`
--

DROP TABLE IF EXISTS `clinical_impression_investigation`;
CREATE TABLE IF NOT EXISTS `clinical_impression_investigation` (
  `id_clinical_impression_investigation` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_clinical_impression` int UNSIGNED NOT NULL COMMENT 'Relasi asesmen clinical impression id_clinical_impression',
  `keterangan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kelompok pemeriksaan (Contoh : Pemeriksaan tekanan darah)',
  `resource_type` enum('Observation','Condition','Procedure','AllergyIntolerance','DiagnosticReport') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Observation, DiagnosticReport, dll.',
  `resource_id` varchar(255) NOT NULL COMMENT 'ID resource SATUSEHAT',
  PRIMARY KEY (`id_clinical_impression_investigation`),
  KEY `investigation_to_clinical_impression` (`id_clinical_impression`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clinical_impression_reference`
--

DROP TABLE IF EXISTS `clinical_impression_reference`;
CREATE TABLE IF NOT EXISTS `clinical_impression_reference` (
  `id_clinical_impression_reference` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Primary Referensi',
  `clinical_impression_name` varchar(255) NOT NULL COMMENT 'Nama kategori (secara lokal)',
  `clinical_impression_code` varchar(255) NOT NULL COMMENT 'Kode kategori clinical impression berdasarkan FHIR',
  `clinical_impression_display` varchar(255) NOT NULL COMMENT 'Nama kategori clinical impression berdasarkan FHIR',
  `clinical_impression_system` text NOT NULL COMMENT 'Sistem referensi kategori clinical impression berdasarkan FHIR',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal & Waktu Dibuat',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account Pembuat',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal & Waktu Diupdate',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account yang mengubah',
  PRIMARY KEY (`id_clinical_impression_reference`),
  KEY `clinical_impression_to_access_1` (`CreateBy`),
  KEY `clinical_impression_to_access_2` (`UpdateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Referensi kategori clinical implession ';

-- --------------------------------------------------------

--
-- Table structure for table `diagnosis`
--

DROP TABLE IF EXISTS `diagnosis`;
CREATE TABLE IF NOT EXISTS `diagnosis` (
  `diagnosisId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `encounterId` int UNSIGNED NOT NULL COMMENT 'dari tabel encounter',
  `patientId` int UNSIGNED NOT NULL COMMENT 'dari tabel patient',
  `idCondition` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Resource Condition Satusehat',
  `medicalPersonelId` int UNSIGNED DEFAULT NULL COMMENT 'ID Dokter Yang Menyatakan',
  `category` enum('Admission','Provisional','Primary','Secondary','Working','Differential','Final') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Masuk, Awal, Utama, ',
  `icdVersion` enum('ICD9','ICD10','ICD11') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Versi yang digunakan',
  `icdCode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kode ICD',
  `icdDescription` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Deskripsi Diagnosis',
  `diagnosisText` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'text bebas dari pernyataan dokter',
  `caseStatus` enum('Baru','Lama','Kambuh','Kronis') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Status kasus',
  `certaintyStatus` enum('Provisional','Final') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Status kepastian : Sementara, Tetap (selesai)',
  `createAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updateAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  PRIMARY KEY (`diagnosisId`),
  KEY `id_kunjungan` (`encounterId`),
  KEY `id_pasien` (`patientId`),
  KEY `dokter_id` (`medicalPersonelId`),
  KEY `id_condition` (`idCondition`),
  KEY `diagnosis_akses` (`createBy`),
  KEY `diagnosis_to_account_2` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Data diagnosis pasien';

-- --------------------------------------------------------

--
-- Table structure for table `encounter`
--

DROP TABLE IF EXISTS `encounter`;
CREATE TABLE IF NOT EXISTS `encounter` (
  `encounterId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `EncounterCode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kode Lokal Kunjungan',
  `satuSehatCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'ID Encounter Dari SATUSEHAT',
  `episodeOfCareId` int UNSIGNED DEFAULT NULL COMMENT 'Jika berkaitan dengan Episode of Care',
  `registrationDatetime` datetime DEFAULT NULL COMMENT 'Tanggal & Jam Pendaftaran (timezone UTC)',
  `patientId` int UNSIGNED NOT NULL COMMENT 'Dari tabel patient',
  `reasonForVisit` varchar(100) NOT NULL DEFAULT 'Berobat' COMMENT 'Latar belakang kunjungan : Berobat, Kontrol, MCU, Imunisasi, Konsultasi',
  `chiefComplaint` text COMMENT 'Keluhan Utama misalnya : Batuk Pilek, Demam 2 hari, Sakit kepala, dll',
  `priority` enum('R','UR','EM','EL') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Prioritas pelayanan (http://terminology.hl7.org/CodeSystem/v3-ActPriority)',
  `destination` enum('AMB','IMP','EMER','OBSENC','VR','HH') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Tujuan kunjungan (http://terminology.hl7.org/CodeSystem/v3-ActCode)',
  `polyclinicId` int UNSIGNED DEFAULT NULL COMMENT 'ID Poliklinik dari tabel polyclinic',
  `inpatientClassId` int UNSIGNED DEFAULT NULL COMMENT 'Kelas Rawat Inap dari tabel inpatient_class',
  `inpatientRoomId` int UNSIGNED DEFAULT NULL COMMENT 'Ruang Rawat Inap Dari Tabel inpatient_room',
  `inpatientBedId` int UNSIGNED DEFAULT NULL COMMENT 'Kode Tempat Tidur Dari tabel inpatient_bed',
  `assurance` tinyint(1) DEFAULT NULL COMMENT '0: Umum | 1: Asuransi',
  `assuranceName` varchar(100) DEFAULT NULL COMMENT 'Nama paket asuransi (Contoh : BPJS PBI, Alianz, Prudential)',
  `assuranceNumber` varchar(50) DEFAULT NULL COMMENT 'Nomor Asuransi',
  `emergencyContactName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama kerabat untuk kontak darurat',
  `emergencyContactPhone` varchar(20) DEFAULT NULL COMMENT 'Nomor kontak kerabat untuk kontak darurat',
  `status` enum('planned','arrived','triaged','in-progress','onleave','finished','cancelled','entered-in-error','unknown') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'planned' COMMENT 'Status kunjungan pasien',
  `createAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updateAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel account',
  PRIMARY KEY (`encounterId`),
  UNIQUE KEY `EncounterCode` (`EncounterCode`),
  KEY `encounter_to_patient` (`patientId`),
  KEY `encounter_to_polyclinic` (`polyclinicId`),
  KEY `encounter_to_inpatient_class` (`inpatientClassId`),
  KEY `encounter_to_inpatient_room` (`inpatientRoomId`),
  KEY `encounter_to_inpatient_bed` (`inpatientBedId`),
  KEY `encounter_to_account_1` (`createBy`),
  KEY `encounter_to_account_2` (`updateBy`),
  KEY `encounter_to_eoc` (`episodeOfCareId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Kunjungan pasien';

-- --------------------------------------------------------

--
-- Table structure for table `encounter_performer`
--

DROP TABLE IF EXISTS `encounter_performer`;
CREATE TABLE IF NOT EXISTS `encounter_performer` (
  `encounterPerformerId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `encounterId` int UNSIGNED NOT NULL COMMENT 'ID Kunjungan dari tabel encounter',
  `performerType` enum('ATND','CON','REF','ADM','DIS') NOT NULL COMMENT 'Tipe performer, tipe peran serta tenaga kesehatan',
  `medicalPersonelId` int UNSIGNED NOT NULL COMMENT 'Tenaga kesehatan dari tabel medical_personel ',
  `updateAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  PRIMARY KEY (`encounterPerformerId`),
  KEY `performer_to_encounter` (`encounterId`),
  KEY `performer_to_medical_personel` (`medicalPersonelId`),
  KEY `performer_to_account` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Tenaga kesehatan yang terlibat dalam pelayanan kunjungan pasien';

-- --------------------------------------------------------

--
-- Table structure for table `encounter_status`
--

DROP TABLE IF EXISTS `encounter_status`;
CREATE TABLE IF NOT EXISTS `encounter_status` (
  `encounterStatusId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `encounterId` int UNSIGNED NOT NULL COMMENT 'Dari tabel encounter',
  `encounterStatus` enum('planned','arrived','triaged','in-progress','onleave','finished','cancelled','entered-in-error','unknown') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Status kunjungan pasien',
  `updateAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  PRIMARY KEY (`encounterStatusId`),
  KEY `status_to_encounter` (`encounterId`),
  KEY `encounter_status_to_account` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Riwayat perubahan status pelayanan kunjungan';

-- --------------------------------------------------------

--
-- Table structure for table `episode_of_care`
--

DROP TABLE IF EXISTS `episode_of_care`;
CREATE TABLE IF NOT EXISTS `episode_of_care` (
  `episodeOfCareId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `episodeOfCareCode` varchar(50) NOT NULL COMMENT 'Kode Lokal Episode Of Care',
  `satuSehatCode` varchar(255) DEFAULT NULL COMMENT 'Kode dari satusehat',
  `patientId` int UNSIGNED NOT NULL COMMENT 'Dari tabel patient',
  `encounterId` int UNSIGNED NOT NULL COMMENT 'dari tabel encounter',
  `diagnosisId` int UNSIGNED NOT NULL COMMENT 'Dari tabel Diagnosis',
  `medicalPersonelId` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel medical_personel',
  `medicalPersonelName` varchar(255) NOT NULL,
  `EpisodeOfCareReferenceId` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel episode_of_care_reference',
  `episodeOfCareTypeSystem` varchar(255) NOT NULL COMMENT 'Sistem referensi tipe perawatan',
  `episodeOfCareTypeCode` varchar(50) NOT NULL COMMENT 'Kode tipe perawatan',
  `episodeOfCareTypeDisplay` varchar(255) NOT NULL COMMENT 'Nama tipe perawatan',
  `episodeOfCareTypeName` varchar(255) NOT NULL,
  `episodeOfCareStatus` enum('planned','waitlist','active','onhold','finished','cancelled','entered-in-error') NOT NULL COMMENT 'Status Perawatan',
  `episodeOfCareStart` date NOT NULL COMMENT 'Mulai perawatan',
  `episodeOfCareEnd` date DEFAULT NULL COMMENT 'Selesai perawatan',
  `createAt` datetime NOT NULL COMMENT 'Tanggal dibuat (UTC)',
  `updateAt` datetime NOT NULL COMMENT 'Tanggal diubah (UTC)',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel account',
  PRIMARY KEY (`episodeOfCareId`),
  KEY `eoc_to_patient` (`patientId`),
  KEY `eoc_to_encounter` (`encounterId`),
  KEY `eoc_to_diagnosis` (`diagnosisId`),
  KEY `eoc_to_medical_personel` (`medicalPersonelId`),
  KEY `eoc_to_account_1` (`createBy`),
  KEY `eoc_to_account_2` (`updateBy`),
  KEY `eoc_to_reference` (`EpisodeOfCareReferenceId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Seri Kunjungan Perawatan pasien';

-- --------------------------------------------------------

--
-- Table structure for table `episode_of_care_reference`
--

DROP TABLE IF EXISTS `episode_of_care_reference`;
CREATE TABLE IF NOT EXISTS `episode_of_care_reference` (
  `EpisodeOfCareReferenceId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `EpisodeOfCareReferenceCategory` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kategori Episode Perawatan',
  `EpisodeOfCareReferenceName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama lokal episode perawatan',
  `EpisodeOfCareReferenceDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Display Episode Perawatan Berdasarkan Referensi',
  `EpisodeOfCareReferenceCode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kode Episode Perawatan',
  `EpisodeOfCareReferenceSystem` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Sistem Referensi Episode Perawatan',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'accountId Pembuat',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal dan Waktu Dibuat',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'accountId Updater',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal dan Waktu Update Terakhir',
  PRIMARY KEY (`EpisodeOfCareReferenceId`),
  KEY `episode_to_creator` (`CreateBy`),
  KEY `episode_to_updater` (`UpdateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Referenci Episode Of Care';

-- --------------------------------------------------------

--
-- Table structure for table `general_consent`
--

DROP TABLE IF EXISTS `general_consent`;
CREATE TABLE IF NOT EXISTS `general_consent` (
  `id_general_consent` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_consent` varchar(255) NOT NULL COMMENT 'SATUSEHAT',
  `encounterId` int UNSIGNED NOT NULL COMMENT 'ID Kunjungan',
  `patientId` int UNSIGNED NOT NULL COMMENT 'ID Pasien',
  `metode_consent` enum('Manual','Digital') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Manual (Cetak), Digital (Signature)',
  `petugas_edukasi_id` int UNSIGNED DEFAULT NULL COMMENT 'ID Akses Petugas',
  `petugas_edukasi_nama` varchar(255) NOT NULL COMMENT 'Nama Petugas (text)',
  `petugas_edukasi_nik` varchar(255) DEFAULT NULL COMMENT 'Dari tabel akses',
  `petugas_edukasi_ttd` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'bas64-tanda tangan petugas',
  `penandatangan_tipe` enum('Pasien','Keluarga','Penanggung Jawab') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Pihak yang menandatangani',
  `penandatangan_nama` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama orang yang menandatangani',
  `penandatangan_nik` varchar(255) DEFAULT NULL COMMENT 'Jika pasien maka dari tabel ''Pasien''',
  `penandatangan_ttd` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Baseg4 tanda tangan pihak pasien',
  `policy_rule` enum('opt-in','opt-out') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'opt-out:Pasien dianggap MENYETUJUI secara default, kecuali pasien menolak.| opt-in:Pasien dianggap BELUM menyetujui sampai pasien memberikan persetujuan secara eksplisit.',
  `pernyataan_pasien` json NOT NULL COMMENT '[\r\n    "Saya menyetujui untuk mendapatkan pelayanan kesehatan di rumah sakit.",\r\n    "Saya bersedia memberikan informasi kesehatan yang benar dan lengkap.",\r\n    "Saya memahami hak dan kewajiban sebagai pasien selama mendapatkan pelayanan kesehatan.",\r\n    "Saya memberikan persetujuan penggunaan data medis untuk kepentingan pelayanan kesehatan sesuai ketentuan yang berlaku.",\r\n    "Saya memahami bahwa persetujuan tindakan medis tertentu akan dimintakan secara terpisah."\r\n]',
  `status` tinyint(1) NOT NULL COMMENT '1:Active|0:Inactive',
  `datetime_create` datetime NOT NULL COMMENT 'Tanggal dan waktu dibuat',
  PRIMARY KEY (`id_general_consent`),
  KEY `id_kunjungan` (`encounterId`),
  KEY `id_pasien` (`patientId`),
  KEY `petugas_edukasi_id` (`petugas_edukasi_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Pernyataan Pasien';

-- --------------------------------------------------------

--
-- Table structure for table `icd`
--

DROP TABLE IF EXISTS `icd`;
CREATE TABLE IF NOT EXISTS `icd` (
  `id_icd` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `long_des` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `short_des` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `icd` enum('ICD9','ICD10','ICD11') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  PRIMARY KEY (`id_icd`),
  UNIQUE KEY `kode_2` (`kode`),
  KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Referensi ICD';

-- --------------------------------------------------------

--
-- Table structure for table `imunisasi`
--

DROP TABLE IF EXISTS `imunisasi`;
CREATE TABLE IF NOT EXISTS `imunisasi` (
  `id_imunisasi` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_immunization` varchar(255) DEFAULT NULL COMMENT 'ID Immunization dari SATUSEHAT',
  `patientId` int UNSIGNED NOT NULL COMMENT 'Dari tabel patient',
  `encounterId` int UNSIGNED NOT NULL COMMENT 'Dari tabel kunjungan (Encounter)',
  `id_imunisasi_referensi` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel imunisasi_referensi',
  `nama_vaksin` varchar(255) NOT NULL COMMENT 'Nama Vaksin sesuai referensi imunisasi',
  `tanggal_pemberian` datetime NOT NULL COMMENT 'Waktu imunisasi diberikan',
  `status_imunisasi` enum('completed','entered-in-error','not-done') NOT NULL DEFAULT 'completed',
  `dosis_ke` int UNSIGNED DEFAULT NULL COMMENT 'Urutan dosis, misal: 1, 2, booster',
  `nomor_batch` varchar(255) DEFAULT NULL COMMENT 'Nomor batch vaksin',
  `tanggal_kedaluwarsa` date DEFAULT NULL,
  `produsen_vaksin` varchar(255) DEFAULT NULL COMMENT 'Nama pabrik/produsen vaksin',
  `body_site_nama` varchar(255) DEFAULT NULL COMMENT 'Nama lokal lokasi tubuh',
  `body_site_display` varchar(255) DEFAULT NULL COMMENT 'Nama lokasi tubuh berdasarkan referensi',
  `body_site_code` varchar(255) DEFAULT NULL COMMENT 'Kode lokasi tubuh sesuai referensi',
  `body_site_system` varchar(255) DEFAULT NULL COMMENT 'System referensi yang digunakan',
  `medicalPersonelId` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel medical_personel (pemberi vaksin)',
  `MedicalPersonelName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama praktisi',
  `catatan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Catatan reaksi atau keterangan tambahan',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal-waktu Dibuat',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account pembuat',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal-waktu Diupdate',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account pengubah',
  PRIMARY KEY (`id_imunisasi`),
  KEY `id_pasien` (`patientId`),
  KEY `id_kunjungan` (`encounterId`),
  KEY `id_imunisasi_referensi` (`id_imunisasi_referensi`),
  KEY `id_praktisi` (`medicalPersonelId`),
  KEY `nama_vaksin` (`nama_vaksin`),
  KEY `imunisasi_to_account_1` (`CreateBy`),
  KEY `imunisasi_to_account_2` (`UpdateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Menyimpan data transaksi imunisasi pasien';

-- --------------------------------------------------------

--
-- Table structure for table `imunisasi_referensi`
--

DROP TABLE IF EXISTS `imunisasi_referensi`;
CREATE TABLE IF NOT EXISTS `imunisasi_referensi` (
  `id_imunisasi_referensi` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_vaksin` varchar(255) NOT NULL COMMENT 'Nama lokal vaksin, misal: BCG, Polio, Hepatitis B',
  `kode_cvx` varchar(50) DEFAULT NULL COMMENT 'Kode CVX standar vaksin CDC/SatuSehat',
  `kode_kemenkes` varchar(50) DEFAULT NULL COMMENT 'Kode referensi Kemenkes jika ada',
  `display_vaksin` varchar(255) DEFAULT NULL COMMENT 'Deskripsi display standar SatuSehat',
  `system_vaksin` text COMMENT 'System URI, misal: http://hl7.org/fhir/sid/cvx',
  `target_penyakit` varchar(255) DEFAULT NULL COMMENT 'Penyakit sasaran, misal: Tuberculosis',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1: Active, 0: Deleted',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal-waktu dibuat',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account pembuat',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal-waktu diubah',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account pengubah',
  PRIMARY KEY (`id_imunisasi_referensi`),
  UNIQUE KEY `nama_vaksin_2` (`nama_vaksin`),
  KEY `imunisasi_referensi_to_account_1` (`CreateBy`),
  KEY `imunisasi_referensi_to_account_2` (`UpdateBy`),
  KEY `nama_vaksin` (`nama_vaksin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Master referensi jenis vaksin imunisasi';

-- --------------------------------------------------------

--
-- Table structure for table `inpatient_bed`
--

DROP TABLE IF EXISTS `inpatient_bed`;
CREATE TABLE IF NOT EXISTS `inpatient_bed` (
  `inpatientBedId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `inpatientClassId` int UNSIGNED NOT NULL COMMENT 'Dari tabel inpatient_class',
  `inpatientRoomId` int UNSIGNED NOT NULL COMMENT 'Dari tabel inpatient_room',
  `inpatientBedCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kode lokal tempat tidur',
  `satuSehatCode` varchar(50) NOT NULL COMMENT 'ID Location dari satusehat',
  `genderPolicy` enum('Male','Female','Unisex') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'Unisex' COMMENT 'kebijakan penggunaan tempat tidur berdasarkan jenis kelamin pasien',
  `status` tinyint(1) DEFAULT NULL COMMENT '0 : Inactive | 1 : Active',
  `createAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updateAt` datetime DEFAULT NULL COMMENT 'Timezone UTC',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  PRIMARY KEY (`inpatientBedId`),
  KEY `tt_to_kelas` (`inpatientClassId`),
  KEY `tt_to_ruang_rawat` (`inpatientRoomId`),
  KEY `bed_to_account_1` (`createBy`),
  KEY `bed_to_account_2` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Tempat Tidur';

-- --------------------------------------------------------

--
-- Table structure for table `inpatient_class`
--

DROP TABLE IF EXISTS `inpatient_class`;
CREATE TABLE IF NOT EXISTS `inpatient_class` (
  `inpatientClassId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `inpatientClassCode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kode Kelas Secara lokal',
  `satuSehatCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'ID Location dari satusehat platform',
  `inpatientClassName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama kelas',
  `status` tinyint(1) NOT NULL COMMENT '0 : Inactive | 1 : Active',
  `createAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updatedAt` datetime DEFAULT NULL COMMENT 'Timezone UTC',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  PRIMARY KEY (`inpatientClassId`),
  KEY `inpatient_class_to_account_1` (`createBy`),
  KEY `inpatient_class_to_account_2` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Kelas Inap';

-- --------------------------------------------------------

--
-- Table structure for table `inpatient_room`
--

DROP TABLE IF EXISTS `inpatient_room`;
CREATE TABLE IF NOT EXISTS `inpatient_room` (
  `inpatientRoomId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `inpatientClassId` int UNSIGNED NOT NULL COMMENT 'dari tabel inpatient_class',
  `inpatientRoomCode` varchar(20) NOT NULL COMMENT 'Kode ruangan secara lokal',
  `satuSehatCode` varchar(50) DEFAULT NULL COMMENT 'ID Location dari satusehat',
  `inpatientRoomName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama ruangan',
  `status` tinyint(1) NOT NULL COMMENT '0 : Inactive | 1 : Active',
  `createAt` datetime NOT NULL COMMENT 'Timezone UTC ',
  `updateAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  PRIMARY KEY (`inpatientRoomId`),
  KEY `ruang_to_kelas` (`inpatientClassId`),
  KEY `inpatient_room_to_account_1` (`createBy`),
  KEY `inpatient_room_to_account_2` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Ruang Inap';

-- --------------------------------------------------------

--
-- Table structure for table `log`
--

DROP TABLE IF EXISTS `log`;
CREATE TABLE IF NOT EXISTS `log` (
  `id_log` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Log',
  `accountId` int UNSIGNED NOT NULL COMMENT 'ID Account dari tabel account',
  `logCategory` varchar(255) NOT NULL COMMENT 'Kategori aktivitas',
  `logDescription` text NOT NULL COMMENT 'Gambaran aktivitas',
  `logDatetime` datetime NOT NULL COMMENT 'Tanggal & waktu aktivitas',
  PRIMARY KEY (`id_log`),
  KEY `log_to_account` (`accountId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Berfungsi menyimpan log aktivitas pengguna';

-- --------------------------------------------------------

--
-- Table structure for table `medical_personel`
--

DROP TABLE IF EXISTS `medical_personel`;
CREATE TABLE IF NOT EXISTS `medical_personel` (
  `medicalPersonelId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicalPersonelCode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Local code frome company',
  `id_practitioner` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'id_practitioner from satusehat patform',
  `medicalPersonelCategory` enum('Dokter Umum','Dokter Spesialis','Perawat','Bidan','Rekam Medis','Administrasi','Apoteker','Analis Laboratorium','Radiografer','Terapis','Gizi','Penata Anestesi','Elektromedis','Sanitarian','Epidemiolog') NOT NULL COMMENT 'Kategori tenaga medis',
  `nik` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nomor KTP',
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama lengkap & gelar',
  `gender` enum('Male','Female') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Jenis kelamin (male OR Female)',
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Alamat email',
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kontak/telepon',
  `citizenshipStatus` enum('WNI','WNA') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'WNI' COMMENT 'Status warga negara',
  `provinceId` int UNSIGNED DEFAULT NULL COMMENT 'ID Provinsi dari region_province',
  `cityId` int UNSIGNED DEFAULT NULL COMMENT 'ID Kabupaten/Kota dari region_city',
  `districtId` int UNSIGNED DEFAULT NULL COMMENT 'ID Kecamatan dari region_district',
  `villageId` bigint UNSIGNED DEFAULT NULL COMMENT 'ID Desa/Kecamatan dari region_village',
  `postalCode` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode Pos',
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Alamat selengkapnya, seperti nama jalan, gang, nomor rumah dll',
  `photo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Photo, Filename + Ext',
  `status` tinyint(1) DEFAULT NULL COMMENT '0: Dihapus | 1: Terdaftar',
  `createdBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account yang melakukan insert',
  `createdDate` datetime DEFAULT NULL COMMENT 'Timezone UTC',
  `updatedBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account yang melakukan Update',
  `updatedDate` datetime DEFAULT NULL COMMENT 'Timezone UTC',
  `accountId` int UNSIGNED DEFAULT NULL COMMENT 'Akun Akses Tenaga Medis',
  PRIMARY KEY (`medicalPersonelId`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `photo` (`photo`),
  KEY `personel_to_province` (`provinceId`),
  KEY `personel_to_city` (`cityId`),
  KEY `personel_to_district` (`districtId`),
  KEY `personel_to_vilage` (`villageId`),
  KEY `personel_to_createdBy` (`createdBy`),
  KEY `personel_to_updateBy` (`updatedBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Data Master Tenaga Kesehatan';

-- --------------------------------------------------------

--
-- Table structure for table `medication`
--

DROP TABLE IF EXISTS `medication`;
CREATE TABLE IF NOT EXISTS `medication` (
  `medicationId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `satuSehatCode` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'ID Medication (Satusehat)',
  `medicationLocalCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'ID/Kode dalam format Lokal',
  `medicationName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama/Brand Obat|Alkes',
  `medicationGroup` enum('Medication','Device') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Medication: Obat | Device : Alat Kesehatan',
  `medicationCategory` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kategori Obat|Alkes (Ex: Antibiotik, Laboratorium)',
  `kfaCode` varchar(50) DEFAULT NULL COMMENT 'Kode KFA Satusehat',
  `kfaDisplay` varchar(255) DEFAULT NULL COMMENT 'Nama sesuai KFA Satusehat',
  `kfaSystem` varchar(255) DEFAULT NULL COMMENT 'System KFA Satusehat',
  `medicationFormName` varchar(100) NOT NULL COMMENT 'Nama sediaan lokal',
  `medicationFormCode` varchar(50) DEFAULT NULL COMMENT 'Kode Sediaan',
  `medicationFormDisplay` varchar(255) DEFAULT NULL COMMENT 'Nama Sediaan',
  `medicationFormSystem` varchar(255) DEFAULT NULL COMMENT 'Sistem Sediaan (http://terminology.kemkes.go.id/CodeSystem/medication-form)',
  `medicationTypeCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode tipe Racikan/Bukan (NC, SD, EP)',
  `medicationTypeDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Display tipe Racikan/Bukan ',
  `medicationTypeSystem` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Sistem tipe Racikan/Bukan https://terminology.kemkes.go.id/CodeSystem/medication-type',
  `manufacturerId` varchar(50) DEFAULT NULL COMMENT 'ID manufactur',
  `manufacturerName` varchar(255) DEFAULT NULL COMMENT 'Nama manufactur',
  `medicationIngredient` json DEFAULT NULL COMMENT 'Kandungan zat aktif',
  `CostPrice` decimal(15,2) UNSIGNED DEFAULT NULL COMMENT 'Harga Pokok',
  `ActualStock` decimal(15,2) UNSIGNED DEFAULT NULL COMMENT 'Stok Aktual',
  `MinimumStock` decimal(15,2) UNSIGNED DEFAULT NULL COMMENT 'Stok Minimum',
  `medicationStatus` enum('Available','Registered','Deleted') NOT NULL DEFAULT 'Available' COMMENT 'Status ketersediaan',
  `createAt` datetime NOT NULL COMMENT 'Tanggal dan waktu dibuat',
  `updateAt` datetime DEFAULT NULL COMMENT 'Tanggal dan waktu diupdate',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account pembuat',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account yang mengupdate',
  PRIMARY KEY (`medicationId`),
  UNIQUE KEY `medicationLocalCode` (`medicationLocalCode`),
  UNIQUE KEY `medicationLocalUid` (`satuSehatCode`),
  KEY `medication_to_creator` (`createBy`),
  KEY `medication_to_updater` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Master Obat';

-- --------------------------------------------------------

--
-- Table structure for table `medication_denominator`
--

DROP TABLE IF EXISTS `medication_denominator`;
CREATE TABLE IF NOT EXISTS `medication_denominator` (
  `medicationDenominatorId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicationDenominatorName` varchar(255) NOT NULL COMMENT 'Nama denominator lokal',
  `medicationDenominatorCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Kode satuan denominator',
  `medicationDenominatorDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama satuan denominator',
  `medicationDenominatorSystem` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'System referensi yang digunakan',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal dan waktu pembuatan',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account yang membuat',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal dan waktu terakhir diperbaharui',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account yang melakukan update',
  PRIMARY KEY (`medicationDenominatorId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='satuan atau jumlah yang menjadi dasar pembanding dari jumlah bahan obat pada numerator';

-- --------------------------------------------------------

--
-- Table structure for table `medication_form_reference`
--

DROP TABLE IF EXISTS `medication_form_reference`;
CREATE TABLE IF NOT EXISTS `medication_form_reference` (
  `medicationFormId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicationFormName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama Medication Form Lokal',
  `medicationFormCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Kode Satuan Sediaan',
  `medicationFormDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Tampilan Satuan Sediaan',
  `medicationFormSystem` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Sistem Referensi Satuan Sediaan',
  `medicationFormCategory` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kategori satuan sediaan obat/alkes',
  `medicationFormGroup` enum('Alkes','Obat') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Alkes, Obat',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal dan Jam Dibuat',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account yang membuat data',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal dan jam terakhir diupdate',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account yang melakukan update',
  PRIMARY KEY (`medicationFormId`),
  KEY `medication_form_reference_creator_to_account` (`CreateBy`),
  KEY `medication_form_reference_updater_to_account` (`UpdateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Referensi satuan obat dan alkes';

-- --------------------------------------------------------

--
-- Table structure for table `medication_multi_form`
--

DROP TABLE IF EXISTS `medication_multi_form`;
CREATE TABLE IF NOT EXISTS `medication_multi_form` (
  `medicationMultiFormId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicationId` int UNSIGNED NOT NULL COMMENT 'Dari tabel medication',
  `medicationFormName` varchar(100) NOT NULL COMMENT 'Nama satuan/unit lokal',
  `medicationFormCode` varchar(50) DEFAULT NULL COMMENT 'Kode satuan/unit Satusehat',
  `medicationFormDisplay` varchar(255) DEFAULT NULL COMMENT 'Nama satuan/unit Satusehat',
  `medicationFormSystem` varchar(255) DEFAULT NULL COMMENT 'System satuan/unit Satusehat',
  `conversionFactor` decimal(15,2) NOT NULL DEFAULT '1.00' COMMENT 'Faktor Konversi',
  PRIMARY KEY (`medicationMultiFormId`),
  KEY `multi_form_to_medication` (`medicationId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Satuan multi obat';

-- --------------------------------------------------------

--
-- Table structure for table `medication_numerator`
--

DROP TABLE IF EXISTS `medication_numerator`;
CREATE TABLE IF NOT EXISTS `medication_numerator` (
  `medicationNumeratorId` int NOT NULL AUTO_INCREMENT,
  `medicationNumeratorName` varchar(255) NOT NULL COMMENT 'Nama Numerator secara lokal',
  `medicationNumeratorUnit` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Unit numerator',
  `medicationNumeratorCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Kode numerator',
  `medicationNumeratorSystem` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'System numerator',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal dan waktu dibuat',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account Pembuat',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal dan waktu terakhir diperbaharui',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account yang ',
  PRIMARY KEY (`medicationNumeratorId`),
  KEY `numerator_creator_to_account` (`CreateBy`),
  KEY `numerator_updater_to_account` (`UpdateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='jumlah atau kekuatan bahan obat yang sedang dijelaskan';

-- --------------------------------------------------------

--
-- Table structure for table `medication_selling_price`
--

DROP TABLE IF EXISTS `medication_selling_price`;
CREATE TABLE IF NOT EXISTS `medication_selling_price` (
  `medicationSellingPriceId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicationId` int UNSIGNED NOT NULL COMMENT 'Dari tabel medication',
  `medicationSellingPriceName` varchar(100) NOT NULL COMMENT 'Nama Harga Jual',
  `medicationSellingPriceDescription` varchar(255) DEFAULT NULL COMMENT 'Deskripsi Harga jual',
  `medicationSellingPrice` decimal(15,2) UNSIGNED DEFAULT NULL COMMENT 'Harga Jual',
  PRIMARY KEY (`medicationSellingPriceId`),
  KEY `selling_price_to_medication` (`medicationId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Harga jual multiple';

-- --------------------------------------------------------

--
-- Table structure for table `medication_statement`
--

DROP TABLE IF EXISTS `medication_statement`;
CREATE TABLE IF NOT EXISTS `medication_statement` (
  `id_medication_statement` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Primary MS',
  `MedicationStatementCode` varchar(255) NOT NULL COMMENT 'Kode Lokal MS',
  `SatuSehatCode` varchar(255) NOT NULL COMMENT 'ID medication statement Satusehat',
  `patientId` int UNSIGNED NOT NULL COMMENT 'ID patient dari tabel patient',
  `encounterId` int UNSIGNED NOT NULL COMMENT 'ID Kunjungan dari tabel encounter',
  `medicalPersonelId` int UNSIGNED DEFAULT NULL COMMENT 'ID Nakes dari tabel medical_personel',
  `medicalPersonelName` varchar(255) NOT NULL COMMENT 'Nama nakes dari medical personel',
  `MedicationStatementCategoryName` varchar(255) NOT NULL COMMENT 'Kategori dengan nama lokal',
  `MedicationStatementCategoryDisplay` varchar(255) NOT NULL COMMENT 'Kategori dengan display FHIR',
  `MedicationStatementCategoryCode` varchar(255) NOT NULL COMMENT 'Kategori dengan kode FHIR',
  `MedicationStatementCategorySystem` varchar(255) NOT NULL COMMENT 'Kategori dengan system FHIR',
  `KfaObatDisplay` varchar(255) DEFAULT NULL COMMENT 'Display obat KFA',
  `KfaObatCode` varchar(255) DEFAULT NULL COMMENT 'Kode obat KFA',
  `KfaObatSystem` varchar(255) DEFAULT NULL COMMENT 'System obat KFA (http://sys-ids.kemkes.go.id/kfa)',
  `effectivePeriodStart` date DEFAULT NULL COMMENT 'Tanggal awal konsumsi',
  `effectivePeriodEnd` date DEFAULT NULL COMMENT 'Tanggal akhir konsumsi',
  `dateAsserted` datetime NOT NULL COMMENT 'Tanggal dan jam pernyataan',
  `dosis` text NOT NULL COMMENT 'Dosis penggunaan',
  `Keterangan` text COMMENT 'Keterangan penggunaan obat',
  `status` enum('active','completed','entered-in-error','intended','stopped','on-hold','unknown','not-taken') NOT NULL,
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal & Jam Create',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account Creator',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal & Jam Update',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account Updater',
  PRIMARY KEY (`id_medication_statement`),
  KEY `ms_to_patient` (`patientId`),
  KEY `ms_to_encounter` (`encounterId`),
  KEY `ms_to_mp` (`medicalPersonelId`),
  KEY `ms_to_account1` (`CreateBy`),
  KEY `ms_to_account2` (`UpdateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Mencatat informasi mengenai penggunaan obat oleh pasien.';

-- --------------------------------------------------------

--
-- Table structure for table `observation_reference`
--

DROP TABLE IF EXISTS `observation_reference`;
CREATE TABLE IF NOT EXISTS `observation_reference` (
  `observationReferenceId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `categoryName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kategori observasi (istilah lokal)',
  `categoryCode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode Kategori FHIR',
  `categoryDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kategori observasi sesuai FHIR',
  `categorySystem` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Sistem yang digunakan',
  `observationName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama observasi (istilah lokal)',
  `observationCode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode observasi sesuai FHIR',
  `observationDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama observasi sesuai FHIR',
  `observationSystem` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Sistem referensi yang digunakan',
  `unitName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama satuan (Istilah secara lokal)',
  `unitCode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode Unit Berdasarkan FHIR',
  `unitDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama unit berdasarkan FHIR',
  `unitSystem` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'System referensi yang digunakan',
  `resultType` enum('Numeric','Decimal','Coded','Boolean','Text') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Tipe hasil',
  `InterpretationType` enum('Range','Coded','None') NOT NULL COMMENT 'Metode/Cara interpertasi hasil pemeriksaan',
  `allowSex` tinyint(1) NOT NULL COMMENT 'Jika hasil berkaitan dengan jenis kelamin',
  `allowAge` tinyint(1) NOT NULL COMMENT 'Jika hasil berkaitan dengan kelas usia',
  `status` tinyint(1) NOT NULL COMMENT '0: Deleted | 1 : Active',
  `createAt` datetime NOT NULL COMMENT 'Tanggal waktu Dibuat (UTC)',
  `updateAt` datetime NOT NULL COMMENT 'Tanggal waktu Update Terakhir (UTC)',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'Account yang membuat',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account yang update terakhir',
  PRIMARY KEY (`observationReferenceId`),
  KEY `observation_reference_to_account_1` (`createBy`),
  KEY `observation_reference_to_account_2` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Referensi observation atau pemeriksaan';

-- --------------------------------------------------------

--
-- Table structure for table `observation_reference_age`
--

DROP TABLE IF EXISTS `observation_reference_age`;
CREATE TABLE IF NOT EXISTS `observation_reference_age` (
  `observationReferenceAgeId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `observationReferenceId` int UNSIGNED NOT NULL COMMENT 'dari tabel observation_reference',
  `ageCategory` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kategori Usia',
  `ageMin` int DEFAULT NULL COMMENT 'Usia minimum',
  `ageMax` int DEFAULT NULL COMMENT 'Usia maksimum',
  `ageUnit` enum('Year','Month','Day') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Unit satuan usia',
  PRIMARY KEY (`observationReferenceAgeId`),
  KEY `usia_to_pemeriksaan` (`observationReferenceId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Referensi Observasi Kelas Usia';

-- --------------------------------------------------------

--
-- Table structure for table `observation_reference_coded`
--

DROP TABLE IF EXISTS `observation_reference_coded`;
CREATE TABLE IF NOT EXISTS `observation_reference_coded` (
  `observationReferenceCodedId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `observationReferenceId` int UNSIGNED NOT NULL COMMENT 'Dari tabel observation_reference',
  `observationReferenceAgeId` int UNSIGNED DEFAULT NULL COMMENT 'Jika Kategori Dikelompokan berdasarkan usia',
  `groupGender` enum('Male','Female','All') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Jika berkaitan dengan jenis kelamin',
  `valueResult` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nilai coded (value coded)',
  `labelResult` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Interpertasi dalam bahasa indonesia',
  `displayResult` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama Interpertasi berdasarkan FHIR',
  `codeResult` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode Interpertasi berdasarkan FHIR',
  `systemResult` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'http://snomed.info/sct',
  `normalResult` tinyint(1) NOT NULL COMMENT 'Menetapkan nilai ini sebagai nilai normal',
  PRIMARY KEY (`observationReferenceCodedId`),
  KEY `category_to_ref_pemeriksaan` (`observationReferenceId`),
  KEY `category_to_usia` (`observationReferenceAgeId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Mapping hasil observation berdasarkan coded';

-- --------------------------------------------------------

--
-- Table structure for table `observation_reference_range`
--

DROP TABLE IF EXISTS `observation_reference_range`;
CREATE TABLE IF NOT EXISTS `observation_reference_range` (
  `observationResultRangeId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `observationReferenceId` int UNSIGNED NOT NULL COMMENT 'Dari tabel observation_reference',
  `observationReferenceAgeId` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel observation_reference_age',
  `groupGender` enum('Male','Female','All') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kelompok/Group Jenis Kelamin',
  `minValue` decimal(15,2) DEFAULT NULL COMMENT 'Nilai minimum',
  `maxValue` decimal(15,2) DEFAULT NULL COMMENT 'Nilai maksimum',
  `rangeOperator` enum('Less','More','Between') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Lebih kecil dari, Lebih besar dari dan nilai diantara',
  `InterpertationLabel` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Normal, Tinggi, Rendah, Sedang, Abnormal',
  `InterpertationDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Low, High, Normal, DLL',
  `InterpertationCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode FHIR',
  `InterpertationSystem` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'http://terminology.hl7.org/CodeSystem/v3-ObservationInterpretation',
  `InterpertationConclusion` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Contoh : Normal, Abnormal',
  `normalResult` tinyint(1) NOT NULL COMMENT 'Jika Opsi ini adalah nilai normal',
  PRIMARY KEY (`observationResultRangeId`),
  KEY `id_referensi_pemeriksaan` (`observationReferenceId`),
  KEY `range_to_usia` (`observationReferenceAgeId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Interpertasi observasi range';

-- --------------------------------------------------------

--
-- Table structure for table `observation_result`
--

DROP TABLE IF EXISTS `observation_result`;
CREATE TABLE IF NOT EXISTS `observation_result` (
  `observationResumeId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `observationReferenceId` int UNSIGNED NOT NULL COMMENT 'Dari tabel observation_reference',
  `satuSehatCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'ID Observation Dari SATUSEHAT',
  `patientId` int UNSIGNED NOT NULL COMMENT 'Dari tabel patient',
  `encounterId` int UNSIGNED NOT NULL COMMENT 'Dari tabel Encounter',
  `medicalPersonelId` int UNSIGNED DEFAULT NULL COMMENT 'Tenaga kesehatan yang mengisi observasi (Dari tabel medical_personel)',
  `medicalPersonelName` varchar(255) NOT NULL COMMENT 'Nama Tenaga Medis Yang Memeriksa',
  `observationAt` datetime NOT NULL COMMENT 'Waktu Pelaksanaan observasi (UTC)',
  `resultNumeric` int DEFAULT NULL COMMENT 'Hasil dalam bentuk Numeric',
  `resultDecimal` decimal(15,2) DEFAULT NULL COMMENT 'Hasil dalam bentuk Desimal',
  `resultCoded` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Hasil dalam bentuk Coded',
  `resultText` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Hasil dalam bentuk TEXT',
  `InterpertationByAge` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel observation_reference_age',
  `InterpertationByCoded` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel observation_reference_coded',
  `InterpertationByRange` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel observation_reference_range',
  `OtherDetail` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Keterangan lain yang perlu diisi',
  `createAt` datetime NOT NULL COMMENT 'Waktu Data Dibuat (UTC)',
  `updateAt` datetime NOT NULL COMMENT 'Waktu Data Diperbaharui (UTC)',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'Account pembuat (tabel account)',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account memperbaharui(tabel account)',
  PRIMARY KEY (`observationResumeId`),
  KEY `observation_reference` (`observationReferenceId`),
  KEY `observation_pasien` (`patientId`),
  KEY `observation_result_to_encounter` (`encounterId`),
  KEY `observation_result_to_account_1` (`createBy`),
  KEY `observation_result_to_account_2` (`updateBy`),
  KEY `observation_result_to_age` (`InterpertationByAge`),
  KEY `observation_result_to_coded` (`InterpertationByCoded`),
  KEY `observation_result_to_range` (`InterpertationByRange`),
  KEY `observation_result_to_medical_personel` (`medicalPersonelId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Hasil observasi';

-- --------------------------------------------------------

--
-- Table structure for table `patient`
--

DROP TABLE IF EXISTS `patient`;
CREATE TABLE IF NOT EXISTS `patient` (
  `patientId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `noMedicalRecord` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nomor RM lokal sesuai faskes',
  `satuSehatCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'IHS Pasien Dari SATUSEHAT',
  `isInfant` tinyint(1) DEFAULT '0' COMMENT '1 : Bayi | 0: Bukan',
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama lengkap pasien sesuai KTP, Jika bayi bisa diisi dengan nama ibu',
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Alamat email',
  `phone` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nomor Kontak Pasien',
  `gender` enum('Male','Female') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Male Or Female',
  `birthPlace` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Tempat lahir',
  `birthDate` date DEFAULT NULL COMMENT 'Tanggal Lahir',
  `nik` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nomor KTP',
  `religion` enum('Islam','Kristen Protestan','Kristen Katolik','Hindu','Buddha','Konghucu','Lainnya') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Agama yang dianut',
  `martialStatus` enum('Single','Married','Widowed','Divorced') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Status pernikahan',
  `lastEducation` enum('Tidak Sekolah','SD','SMP','SMA','D1','D2','D3','D4','S1','S2','S3') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Pendidikan Terakhir',
  `occupation` enum('Tidak Bekerja','Wirausaha','Karyawan Swasta','ASN','TNI','POLRI') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Pekerjaan /Profesi',
  `language` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Bahasa yang digunakan sehari-hari',
  `ethnic` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Etnis, Suku bangas',
  `citizenshipStatus` enum('WNI','WNA') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'WNI' COMMENT 'Status warga negara',
  `provinceId` int UNSIGNED DEFAULT NULL COMMENT 'ID Provinsi From region_province',
  `cityId` int UNSIGNED DEFAULT NULL COMMENT 'ID City form region_city',
  `districtId` int UNSIGNED DEFAULT NULL COMMENT 'ID District form region_district',
  `villageId` bigint UNSIGNED DEFAULT NULL COMMENT 'Vilage ID Form region_village',
  `rt` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'RT',
  `rw` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'RW',
  `postalCode` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode Pos',
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Alamat lengkap, Jalan, Nomor dll',
  `medicalRecordStatus` enum('Terdaftar','Meninggal','Retensi') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'Terdaftar' COMMENT 'Status data RM pasien',
  `oldMedicalRecord` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'No RM lama',
  `motherMedicalRecord` varchar(20) DEFAULT NULL COMMENT 'No RM Ibu (jika bayi)',
  `kkNumber` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nomor Kartu keluarga',
  `kkName` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama kepala keluarga',
  `photo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Foto-Filename+Ext',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  `createAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updateAt` datetime NOT NULL COMMENT 'Timezone UTC',
  PRIMARY KEY (`patientId`),
  UNIQUE KEY `noMedicalRecord` (`noMedicalRecord`),
  KEY `patient_to_region_province` (`provinceId`),
  KEY `patient_to_region_city` (`cityId`),
  KEY `patient_to_region_district` (`districtId`),
  KEY `patient_to_region_vilage` (`villageId`),
  KEY `patient_to_account_1` (`createBy`),
  KEY `patient_to_account_2` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Data master pasien';

-- --------------------------------------------------------

--
-- Table structure for table `polyclinic`
--

DROP TABLE IF EXISTS `polyclinic`;
CREATE TABLE IF NOT EXISTS `polyclinic` (
  `polyclinicId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `satuSehatCode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'ID location from satusehat',
  `polyclinicCode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kode poliklinik (lokal)',
  `polyclinicName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama poliklinik',
  `polyclinicStatus` tinyint(1) DEFAULT NULL COMMENT '0: Inactive | 1: Active',
  `createdBy` int UNSIGNED DEFAULT NULL COMMENT 'Account ID From Account table',
  `createdDate` datetime DEFAULT CURRENT_TIMESTAMP COMMENT 'Timezone UTC',
  `updatedBy` int UNSIGNED DEFAULT NULL COMMENT 'Account ID From Account table',
  `updatedDate` datetime DEFAULT NULL COMMENT 'Timezone UTC',
  PRIMARY KEY (`polyclinicId`),
  KEY `updateby_to_account` (`updatedBy`),
  KEY `createdby_to_account` (`createdBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Master Poliklinik';

-- --------------------------------------------------------

--
-- Table structure for table `procedure_encounter`
--

DROP TABLE IF EXISTS `procedure_encounter`;
CREATE TABLE IF NOT EXISTS `procedure_encounter` (
  `procedureId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `patientId` int UNSIGNED NOT NULL COMMENT 'Dari tabel patient',
  `encounterId` int UNSIGNED NOT NULL COMMENT 'Dari tabel encounter',
  `satusehatCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Procedure ID from SATUSEHAT',
  `procedureStart` datetime NOT NULL COMMENT 'Start Procedure (UTC)',
  `procedureEnd` datetime DEFAULT NULL COMMENT 'End Procedure (UTC)',
  `procedureReferenceId` int UNSIGNED NOT NULL COMMENT 'Dari tabel procedure_referance',
  `resonReference` enum('ICD9','ICD10','ICD11') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Versi ICD yang digunakan untuk resonCode',
  `resonCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode ICD10 - Alasan tindakan',
  `resonDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Description ICD10 - Alasan tindakan',
  `postProcedure` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Keterangan/Catatan kondisi setelah tindakan',
  `createAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  `updateAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  PRIMARY KEY (`procedureId`),
  KEY `id_pasien` (`patientId`),
  KEY `id_kunjungan` (`encounterId`),
  KEY `procedure_to_account_1` (`createBy`),
  KEY `procedure_to_account_2` (`updateBy`),
  KEY `procedure_to_reference` (`procedureReferenceId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Data tindakan yang diberikan kepada pasien';

-- --------------------------------------------------------

--
-- Table structure for table `procedure_performer`
--

DROP TABLE IF EXISTS `procedure_performer`;
CREATE TABLE IF NOT EXISTS `procedure_performer` (
  `procedurePerformerId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `procedureId` int UNSIGNED NOT NULL COMMENT 'Dari tabel procedure_encounter',
  `medicalPersonelId` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel medical_personel',
  `performerType` enum('Primary','Assistant') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Tipe praktisi yang terlibat',
  `id_practitioner` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'ID Practitioner Pelaksana (SATUSEHAT)',
  `performerNik` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'NIK Pelaksana',
  `performerName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama lengkap pelaksana',
  `performerNote` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Catatan dari performer',
  PRIMARY KEY (`procedurePerformerId`),
  KEY `id_tindakan` (`procedureId`),
  KEY `id_praktisi` (`medicalPersonelId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Untuk mencatat siapa saja yang terlibat dalam tindakan';

-- --------------------------------------------------------

--
-- Table structure for table `procedure_reference`
--

DROP TABLE IF EXISTS `procedure_reference`;
CREATE TABLE IF NOT EXISTS `procedure_reference` (
  `procedureReferenceId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `procedureCategoryName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kelompok tindakan, Jenis tindakan dalam istilah lokal',
  `procedureCategoryCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'kode kategori SNOMED',
  `procedureCategoryDipsplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Desktipsi kategori SNOMED',
  `procedureCategorySystem` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT 'http://snomed.info/sct ' COMMENT 'http://snomed.info/sct',
  `procedureName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama tindakan dalam istilah lokal',
  `procedureCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode Tindakan (berdasarkan SNOMED)',
  `procedureDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'NamaTindakan (berdasarkan SNOMED)',
  `procedureSystem` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT 'http://snomed.info/sct' COMMENT 'Sistem Yang Digunakan (http://snomed.info/sct)',
  `bodySiteName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama Lokasi tubuh (Secara Lokal)',
  `bodySiteCode` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode lokasi tubuh (berdasarkan SNOMED)(SNOMED)',
  `bodySiteDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'nama lokasi tubuh (berdasarkan SNOMED)',
  `bodySiteSystem` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT 'http://snomed.info/sct' COMMENT 'Sistem yang digunakan',
  `icd9Code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'kode ICD9',
  `icd9Description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Deskripsi ICD9',
  `status` tinyint(1) NOT NULL COMMENT '0 : Deleted | 1 : Active',
  `createAt` datetime DEFAULT NULL COMMENT 'Timezone UTC',
  `updateAt` datetime DEFAULT NULL COMMENT 'Timezone UTC',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'dari tabel account',
  PRIMARY KEY (`procedureReferenceId`),
  KEY `procedure_reference_to_account_1` (`createBy`),
  KEY `procedure_reference_to_account_2` (`updateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Mencatat referensi tindakan';

-- --------------------------------------------------------

--
-- Table structure for table `questionnaire`
--

DROP TABLE IF EXISTS `questionnaire`;
CREATE TABLE IF NOT EXISTS `questionnaire` (
  `id_questionnaire` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Primary Questionnaire',
  `questionnaireSource` enum('Kemenkes','Internal') NOT NULL COMMENT 'Sumber kuesioner',
  `questionnaireCode` varchar(50) NOT NULL COMMENT 'Kode Kemenkes (mis. Q0013) atau kode internal otomatis',
  `questionnaireUrl` varchar(255) DEFAULT NULL COMMENT 'URL kanonik Kemenkes (NULL untuk internal)',
  `questionnaireTitle` varchar(255) NOT NULL COMMENT 'Judul kuesioner',
  `questionnaireVersion` varchar(50) DEFAULT NULL COMMENT 'Versi panduan',
  `description` text COMMENT 'Keterangan penggunaan',
  `status` enum('draft','active','retired') NOT NULL DEFAULT 'active' COMMENT 'Status kuesioner',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal & Jam Create',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account Creator',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal & Jam Update',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account Updater',
  PRIMARY KEY (`id_questionnaire`),
  UNIQUE KEY `questionnaire_code_unique` (`questionnaireCode`),
  UNIQUE KEY `questionnaire_url_unique` (`questionnaireUrl`),
  KEY `questionnaire_source_status` (`questionnaireSource`,`status`),
  KEY `q_to_account1` (`CreateBy`),
  KEY `q_to_account2` (`UpdateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Master kuesioner Kemenkes dan internal';

-- --------------------------------------------------------

--
-- Table structure for table `questionnaire_item`
--

DROP TABLE IF EXISTS `questionnaire_item`;
CREATE TABLE IF NOT EXISTS `questionnaire_item` (
  `id_questionnaire_item` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Primary Item',
  `id_questionnaire` int UNSIGNED NOT NULL COMMENT 'ID dari tabel questionnaire',
  `parent_item_id` int UNSIGNED DEFAULT NULL COMMENT 'ID item induk (NULL = tingkat atas)',
  `linkId` varchar(100) NOT NULL COMMENT 'linkId item (1, 1.1, ...)',
  `itemText` varchar(1000) NOT NULL COMMENT 'Teks pertanyaan / nama grup',
  `itemType` enum('group','display','boolean','decimal','integer','date','dateTime','time','string','text','url','choice','open-choice','reference','quantity') NOT NULL COMMENT 'Tipe item FHIR',
  `isRequired` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Wajib dijawab',
  `isRepeats` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Boleh lebih dari satu jawaban',
  `maxLength` int UNSIGNED DEFAULT NULL COMMENT 'Panjang maksimal (string/text)',
  `referenceResource` varchar(50) DEFAULT NULL COMMENT 'Resource tujuan tipe reference (mis. Observation)',
  `quantityUnit` varchar(100) DEFAULT NULL COMMENT 'Satuan default tipe quantity',
  `quantityUnitCode` varchar(50) DEFAULT NULL COMMENT 'Kode satuan default',
  `quantityUnitSystem` varchar(255) DEFAULT NULL COMMENT 'System satuan default (mis. UCUM)',
  `sortOrder` int UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Urutan tampil',
  PRIMARY KEY (`id_questionnaire_item`),
  UNIQUE KEY `questionnaire_item_linkid_unique` (`id_questionnaire`,`linkId`),
  KEY `qi_to_parent` (`parent_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Pertanyaan kuesioner (bertingkat)';

-- --------------------------------------------------------

--
-- Table structure for table `questionnaire_item_option`
--

DROP TABLE IF EXISTS `questionnaire_item_option`;
CREATE TABLE IF NOT EXISTS `questionnaire_item_option` (
  `id_questionnaire_item_option` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Primary Option',
  `id_questionnaire_item` int UNSIGNED NOT NULL COMMENT 'ID dari tabel questionnaire_item',
  `optionSystem` varchar(255) DEFAULT NULL COMMENT 'System coding',
  `optionCode` varchar(100) NOT NULL COMMENT 'Kode pilihan',
  `optionDisplay` varchar(255) NOT NULL COMMENT 'Display pilihan (dikirim)',
  `optionLabel` varchar(255) DEFAULT NULL COMMENT 'Label lokal untuk form',
  `sortOrder` int UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Urutan tampil',
  PRIMARY KEY (`id_questionnaire_item_option`),
  UNIQUE KEY `questionnaire_item_option_unique` (`id_questionnaire_item`,`optionSystem`,`optionCode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Pilihan jawaban item kuesioner (answerOption)';

-- --------------------------------------------------------

--
-- Table structure for table `questionnaire_response`
--

DROP TABLE IF EXISTS `questionnaire_response`;
CREATE TABLE IF NOT EXISTS `questionnaire_response` (
  `id_questionnaire_response` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Primary Response',
  `QuestionnaireResponseCode` varchar(255) NOT NULL COMMENT 'Kode lokal (UUID)',
  `SatuSehatCode` varchar(255) NOT NULL DEFAULT '' COMMENT 'ID QuestionnaireResponse Satusehat',
  `id_questionnaire` int UNSIGNED NOT NULL COMMENT 'ID dari tabel questionnaire',
  `questionnaireUrl` varchar(255) DEFAULT NULL COMMENT 'Salinan URL kanonik saat pengisian (NULL untuk internal)',
  `patientId` int UNSIGNED NOT NULL COMMENT 'ID patient dari tabel patient',
  `encounterId` int UNSIGNED NOT NULL COMMENT 'ID Kunjungan dari tabel encounter',
  `medicalPersonelId` int UNSIGNED DEFAULT NULL COMMENT 'ID Nakes dari tabel medical_personel (author)',
  `medicalPersonelName` varchar(255) NOT NULL COMMENT 'Nama nakes dari medical personel',
  `sourceType` enum('Patient','Practitioner','RelatedPerson') NOT NULL DEFAULT 'Patient' COMMENT 'Sumber jawaban',
  `authored` datetime NOT NULL COMMENT 'Waktu pengisian (UTC)',
  `status` enum('in-progress','completed','amended','entered-in-error','stopped') NOT NULL COMMENT 'Status FHIR questionnaire-answers-status',
  `note` text COMMENT 'Catatan lokal (tidak dikirim)',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal & Jam Create',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account Creator',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal & Jam Update',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'Account Updater',
  PRIMARY KEY (`id_questionnaire_response`),
  UNIQUE KEY `qr_code_unique` (`QuestionnaireResponseCode`),
  UNIQUE KEY `qr_once_per_encounter` (`id_questionnaire`,`patientId`,`encounterId`),
  KEY `qr_to_patient` (`patientId`),
  KEY `qr_to_encounter` (`encounterId`),
  KEY `qr_to_mp` (`medicalPersonelId`),
  KEY `qr_to_account1` (`CreateBy`),
  KEY `qr_to_account2` (`UpdateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Pengisian kuesioner per pasien dan kunjungan';

-- --------------------------------------------------------

--
-- Table structure for table `questionnaire_response_answer`
--

DROP TABLE IF EXISTS `questionnaire_response_answer`;
CREATE TABLE IF NOT EXISTS `questionnaire_response_answer` (
  `id_questionnaire_response_answer` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Primary Answer',
  `id_questionnaire_response` int UNSIGNED NOT NULL COMMENT 'ID dari tabel questionnaire_response',
  `id_questionnaire_item` int UNSIGNED NOT NULL COMMENT 'ID dari tabel questionnaire_item',
  `linkId` varchar(100) NOT NULL COMMENT 'Salinan linkId',
  `itemText` varchar(1000) NOT NULL COMMENT 'Salinan teks pertanyaan saat dijawab',
  `answerIndex` smallint UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Urutan jawaban (pertanyaan berulang)',
  `valueType` enum('boolean','decimal','integer','date','dateTime','time','string','uri','coding','quantity','reference') NOT NULL COMMENT 'Tipe value[x]',
  `valueBoolean` tinyint(1) DEFAULT NULL COMMENT 'valueBoolean',
  `valueInteger` bigint DEFAULT NULL COMMENT 'valueInteger',
  `valueDecimal` decimal(18,6) DEFAULT NULL COMMENT 'valueDecimal',
  `valueDate` date DEFAULT NULL COMMENT 'valueDate',
  `valueDateTime` datetime DEFAULT NULL COMMENT 'valueDateTime (UTC)',
  `valueTime` time DEFAULT NULL COMMENT 'valueTime',
  `valueString` text COMMENT 'valueString / valueUri',
  `valueCodingSystem` varchar(255) DEFAULT NULL COMMENT 'valueCoding.system',
  `valueCodingCode` varchar(100) DEFAULT NULL COMMENT 'valueCoding.code',
  `valueCodingDisplay` varchar(255) DEFAULT NULL COMMENT 'valueCoding.display',
  `valueQuantity` decimal(18,6) DEFAULT NULL COMMENT 'valueQuantity.value',
  `valueQuantityUnit` varchar(100) DEFAULT NULL COMMENT 'valueQuantity.unit',
  `valueQuantityCode` varchar(50) DEFAULT NULL COMMENT 'valueQuantity.code',
  `valueQuantitySystem` varchar(255) DEFAULT NULL COMMENT 'valueQuantity.system',
  `valueReference` varchar(255) DEFAULT NULL COMMENT 'valueReference (mis. Observation/{id})',
  PRIMARY KEY (`id_questionnaire_response_answer`),
  UNIQUE KEY `qra_answer_unique` (`id_questionnaire_response`,`id_questionnaire_item`,`answerIndex`),
  KEY `qra_to_item` (`id_questionnaire_item`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Jawaban per pertanyaan kuesioner';

-- --------------------------------------------------------

--
-- Table structure for table `rate_limit`
--

DROP TABLE IF EXISTS `rate_limit`;
CREATE TABLE IF NOT EXISTS `rate_limit` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `endpoint` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `request_time` int UNSIGNED NOT NULL,
  `hit_count` smallint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_rate_limit` (`ip_address`,`endpoint`,`request_time`),
  KEY `idx_cleanup` (`request_time`),
  KEY `idx_endpoint` (`endpoint`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Catatan Rate Limit';

-- --------------------------------------------------------

--
-- Table structure for table `region_city`
--

DROP TABLE IF EXISTS `region_city`;
CREATE TABLE IF NOT EXISTS `region_city` (
  `cityId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(35) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `oldCode` varchar(9) DEFAULT NULL,
  `bps` varchar(8) DEFAULT NULL,
  `provinceId` int UNSIGNED NOT NULL,
  PRIMARY KEY (`cityId`),
  KEY `city_to_province` (`provinceId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Wilayah Kabupaten Kota';

-- --------------------------------------------------------

--
-- Table structure for table `region_district`
--

DROP TABLE IF EXISTS `region_district`;
CREATE TABLE IF NOT EXISTS `region_district` (
  `districtId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(31) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `oldCode` int DEFAULT NULL,
  `bps` varchar(7) DEFAULT NULL,
  `cityId` int UNSIGNED NOT NULL,
  PRIMARY KEY (`districtId`),
  KEY `distruct_to_city` (`cityId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Wilayah tingkat kecamatan';

-- --------------------------------------------------------

--
-- Table structure for table `region_province`
--

DROP TABLE IF EXISTS `region_province`;
CREATE TABLE IF NOT EXISTS `region_province` (
  `provinceId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `bps` varchar(11) NOT NULL,
  PRIMARY KEY (`provinceId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Wilayah Tingkat Provinsi';

-- --------------------------------------------------------

--
-- Table structure for table `region_village`
--

DROP TABLE IF EXISTS `region_village`;
CREATE TABLE IF NOT EXISTS `region_village` (
  `villageId` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(225) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `oldCode` varchar(20) DEFAULT NULL,
  `bps` varchar(20) DEFAULT NULL,
  `districtId` int UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`villageId`),
  KEY `vilage_to_district` (`districtId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Wilayah tingkat desa/kelurahan';

-- --------------------------------------------------------

--
-- Table structure for table `satusehat`
--

DROP TABLE IF EXISTS `satusehat`;
CREATE TABLE IF NOT EXISTS `satusehat` (
  `credentialId` int NOT NULL AUTO_INCREMENT,
  `credentialName` varchar(255) NOT NULL,
  `baseUrl` varchar(255) NOT NULL,
  `organizationId` varchar(255) NOT NULL,
  `clientKey` varchar(255) NOT NULL,
  `secretKey` varchar(255) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Active Or Inactive',
  `token` varchar(255) DEFAULT NULL,
  `tokenExpired` timestamp NULL DEFAULT NULL COMMENT 'Batas waktu token (UTC)',
  `createdDate` datetime DEFAULT NULL,
  `updatedDate` datetime DEFAULT NULL,
  PRIMARY KEY (`credentialId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Menyimpan credential satusehat';

-- --------------------------------------------------------

--
-- Table structure for table `schedule`
--

DROP TABLE IF EXISTS `schedule`;
CREATE TABLE IF NOT EXISTS `schedule` (
  `scheduleId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicalPersonelId` int UNSIGNED NOT NULL COMMENT 'Dari tabel medical_personel',
  `polyclinicId` int UNSIGNED NOT NULL COMMENT 'dari tabel polyclinic',
  `dayName` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama hari',
  `timeStart` time NOT NULL COMMENT 'Jam mulai',
  `timeFinish` time NOT NULL COMMENT 'Jam selesai',
  `quotaAssurance` int UNSIGNED DEFAULT NULL COMMENT 'Kuota asuransi/BPJS',
  `quotaGeneral` int UNSIGNED DEFAULT NULL COMMENT 'Kuota asuransi/Umum',
  `createAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `updateAt` datetime NOT NULL COMMENT 'Timezone UTC',
  `createBy` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel account',
  `updateBy` int UNSIGNED DEFAULT NULL COMMENT 'Dari tabel account',
  PRIMARY KEY (`scheduleId`),
  KEY `schedule_to_medical_personel` (`medicalPersonelId`),
  KEY `schedule_to_polyclinic` (`polyclinicId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Jadwal Dokter';

-- --------------------------------------------------------

--
-- Table structure for table `service_feature`
--

DROP TABLE IF EXISTS `service_feature`;
CREATE TABLE IF NOT EXISTS `service_feature` (
  `id_service_feature` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `feature_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `feature_category` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `feature_description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci,
  PRIMARY KEY (`id_service_feature`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Fitur Service Aplikasi';

-- --------------------------------------------------------

--
-- Table structure for table `setting`
--

DROP TABLE IF EXISTS `setting`;
CREATE TABLE IF NOT EXISTS `setting` (
  `id_setting` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_name` enum('Development','Staging','Production') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Lingkungan pengaturan',
  `base_url` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Base URL Aplikasi',
  `hospital_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama Faskes',
  `hospital_address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Alamat Faskes',
  `hospital_contact` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Kontak RS',
  `hospital_email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Email Resmi RS Untuk Kop',
  `hospital_code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Kode Faskes Kemenkes',
  `hospital_manager` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama direktur/manajer RS',
  `logo_horizontal` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama File Logo RS/Faskes dalam mode horizontal (Secondary)',
  `logo_square` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama File Logo Dalam Mode square (primary)',
  `status` tinyint(1) NOT NULL COMMENT '0: Inactive|1:Active',
  PRIMARY KEY (`id_setting`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Pengaturan umum aplikasi';

-- --------------------------------------------------------

--
-- Table structure for table `setting_email_gateway`
--

DROP TABLE IF EXISTS `setting_email_gateway`;
CREATE TABLE IF NOT EXISTS `setting_email_gateway` (
  `id_setting_email_gateway` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `email_gateway` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `password_gateway` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `url_provider` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `port_gateway` int NOT NULL,
  `nama_pengirim` varchar(2555) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `url_service` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `status` tinyint(1) NOT NULL COMMENT '1/0',
  PRIMARY KEY (`id_setting_email_gateway`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `setting_google`
--

DROP TABLE IF EXISTS `setting_google`;
CREATE TABLE IF NOT EXISTS `setting_google` (
  `id_setting_google` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `credential_env` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `client_id` text NOT NULL,
  `client_secret` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `status` tinyint(1) NOT NULL,
  PRIMARY KEY (`id_setting_google`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

DROP TABLE IF EXISTS `supplier`;
CREATE TABLE IF NOT EXISTS `supplier` (
  `id_supplier` int UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'ID Supplier',
  `company_name` varchar(255) NOT NULL COMMENT 'Nama Perusahaan',
  `company_contact` varchar(20) NOT NULL COMMENT 'Nomor Kontak Perusahaan',
  `company_email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Email perusahaan',
  `company_address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Alamat perusahaan',
  `pic_name` varchar(255) NOT NULL COMMENT 'Nama Person in Charge',
  `pic_contact` varchar(20) NOT NULL COMMENT 'Contact Person in Charge',
  `bank_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nama Bank Rekening',
  `account_number` varchar(34) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nomor Rekening',
  `create_at` datetime NOT NULL COMMENT 'Tanggal, waktu dibuat',
  `create_by` int UNSIGNED DEFAULT NULL COMMENT 'user yang membuat',
  `update_at` datetime DEFAULT NULL COMMENT 'Tanggal Waktu diubah',
  `update_by` int UNSIGNED DEFAULT NULL COMMENT 'User yang mengubah',
  PRIMARY KEY (`id_supplier`),
  KEY `create_to_account` (`create_by`),
  KEY `update_to_account` (`update_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='master Data Supplier';

-- --------------------------------------------------------

--
-- Table structure for table `unit_reference`
--

DROP TABLE IF EXISTS `unit_reference`;
CREATE TABLE IF NOT EXISTS `unit_reference` (
  `unitReferenceId` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `unitName` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Nama unit (lokal)',
  `unitDisplay` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Penulisan Unit dalam matematis',
  `unitCode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'kode unit FHIR',
  `unitSystem` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL COMMENT 'Sistem referensi yang digunakan',
  `CreateAt` datetime NOT NULL COMMENT 'Tanggal dan Jam Dibuat',
  `CreateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Accountyang membuat ',
  `UpdateAt` datetime DEFAULT NULL COMMENT 'Tanggal dan Jam Diperbaharui',
  `UpdateBy` int UNSIGNED DEFAULT NULL COMMENT 'ID Account yang memperbaharui',
  PRIMARY KEY (`unitReferenceId`),
  KEY `unit_create_to_account` (`CreateBy`),
  KEY `unit_update_to_account` (`UpdateBy`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci COMMENT='Referensi Satuan';

--
-- Constraints for dumped tables
--

--
-- Constraints for table `account`
--
ALTER TABLE `account`
  ADD CONSTRAINT `account_to_level` FOREIGN KEY (`id_account_level`) REFERENCES `account_level` (`id_account_level`) ON DELETE SET NULL,
  ADD CONSTRAINT `account_to_request` FOREIGN KEY (`id_account_request`) REFERENCES `account_request` (`id_account_request`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `account_level_reference`
--
ALTER TABLE `account_level_reference`
  ADD CONSTRAINT `reference_to_features` FOREIGN KEY (`id_service_feature`) REFERENCES `service_feature` (`id_service_feature`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `reference_to_level` FOREIGN KEY (`id_account_level`) REFERENCES `account_level` (`id_account_level`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `account_permission`
--
ALTER TABLE `account_permission`
  ADD CONSTRAINT `permission_to_account` FOREIGN KEY (`accountId`) REFERENCES `account` (`accountId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `permission_to_features` FOREIGN KEY (`id_service_feature`) REFERENCES `service_feature` (`id_service_feature`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `account_reset_password`
--
ALTER TABLE `account_reset_password`
  ADD CONSTRAINT `reset_to_account` FOREIGN KEY (`accountId`) REFERENCES `account` (`accountId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `account_token`
--
ALTER TABLE `account_token`
  ADD CONSTRAINT `account_token_to_account` FOREIGN KEY (`accountId`) REFERENCES `account` (`accountId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `allergen`
--
ALTER TABLE `allergen`
  ADD CONSTRAINT `allergen_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `allergen_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `allergy`
--
ALTER TABLE `allergy`
  ADD CONSTRAINT `allergy_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `allergy_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `allergy_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `allergy_to_medical_personel` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `allergy_to_patient` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `api_token`
--
ALTER TABLE `api_token`
  ADD CONSTRAINT `token_to_api` FOREIGN KEY (`id_api_key`) REFERENCES `api_key` (`id_api_key`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `backup`
--
ALTER TABLE `backup`
  ADD CONSTRAINT `backup_to_account` FOREIGN KEY (`creat_by`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `body_site`
--
ALTER TABLE `body_site`
  ADD CONSTRAINT `body_site_to_account` FOREIGN KEY (`author_id`) REFERENCES `account` (`accountId`) ON DELETE SET NULL;

--
-- Constraints for table `care_plan`
--
ALTER TABLE `care_plan`
  ADD CONSTRAINT `careplan_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `careplan_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `careplan_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `careplan_to_medicalpersonel` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `careplan_to_patient` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `careplan_to_reference` FOREIGN KEY (`CarePlanReferenceId`) REFERENCES `care_plan_reference` (`CarePlanReferenceId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `care_plan_reference`
--
ALTER TABLE `care_plan_reference`
  ADD CONSTRAINT `cpr_to_account_1` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `cpr_to_account_2` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `clinical_impression`
--
ALTER TABLE `clinical_impression`
  ADD CONSTRAINT `clinical_impression_to_account_1` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `clinical_impression_to_account_2` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `clinical_impression_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `clinical_impression_to_medical_personel` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `clinical_impression_to_patient` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `clinical_impression_to_reference` FOREIGN KEY (`id_clinical_impression_reference`) REFERENCES `clinical_impression_reference` (`id_clinical_impression_reference`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `clinical_impression_investigation`
--
ALTER TABLE `clinical_impression_investigation`
  ADD CONSTRAINT `investigation_to_clinical_impression` FOREIGN KEY (`id_clinical_impression`) REFERENCES `clinical_impression` (`id_clinical_impression`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `clinical_impression_reference`
--
ALTER TABLE `clinical_impression_reference`
  ADD CONSTRAINT `clinical_impression_to_access_1` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `clinical_impression_to_access_2` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `diagnosis`
--
ALTER TABLE `diagnosis`
  ADD CONSTRAINT `diagnosis_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `diagnosis_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `diagnosis_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `diagnosis_to_medicalPersonel` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `diagnosis_to_patient` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `encounter`
--
ALTER TABLE `encounter`
  ADD CONSTRAINT `encounter_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `encounter_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `encounter_to_eoc` FOREIGN KEY (`episodeOfCareId`) REFERENCES `episode_of_care` (`episodeOfCareId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `encounter_to_inpatient_bed` FOREIGN KEY (`inpatientBedId`) REFERENCES `inpatient_bed` (`inpatientBedId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `encounter_to_inpatient_class` FOREIGN KEY (`inpatientClassId`) REFERENCES `inpatient_class` (`inpatientClassId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `encounter_to_inpatient_room` FOREIGN KEY (`inpatientRoomId`) REFERENCES `inpatient_room` (`inpatientRoomId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `encounter_to_patient` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `encounter_to_polyclinic` FOREIGN KEY (`polyclinicId`) REFERENCES `polyclinic` (`polyclinicId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `encounter_performer`
--
ALTER TABLE `encounter_performer`
  ADD CONSTRAINT `performer_to_account` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `performer_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `performer_to_medical_personel` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `encounter_status`
--
ALTER TABLE `encounter_status`
  ADD CONSTRAINT `encounter_status_to_account` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `status_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `episode_of_care`
--
ALTER TABLE `episode_of_care`
  ADD CONSTRAINT `eoc_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `eoc_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `eoc_to_diagnosis` FOREIGN KEY (`diagnosisId`) REFERENCES `diagnosis` (`diagnosisId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `eoc_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `eoc_to_medical_personel` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `eoc_to_patient` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `eoc_to_reference` FOREIGN KEY (`EpisodeOfCareReferenceId`) REFERENCES `episode_of_care_reference` (`EpisodeOfCareReferenceId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `episode_of_care_reference`
--
ALTER TABLE `episode_of_care_reference`
  ADD CONSTRAINT `episode_to_creator` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `episode_to_updater` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `general_consent`
--
ALTER TABLE `general_consent`
  ADD CONSTRAINT `gc_to_access` FOREIGN KEY (`petugas_edukasi_id`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `gc_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `gc_to_patient` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `imunisasi`
--
ALTER TABLE `imunisasi`
  ADD CONSTRAINT `imunisasi_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `imunisasi_to_account_1` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `imunisasi_to_account_2` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `imunisasi_to_medical_personel` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `imunisasi_to_patinet` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `imunisasi_to_referensi` FOREIGN KEY (`id_imunisasi_referensi`) REFERENCES `imunisasi_referensi` (`id_imunisasi_referensi`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `nama_vaksin_imunisasi` FOREIGN KEY (`nama_vaksin`) REFERENCES `imunisasi_referensi` (`nama_vaksin`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `imunisasi_referensi`
--
ALTER TABLE `imunisasi_referensi`
  ADD CONSTRAINT `imunisasi_referensi_to_account_1` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `imunisasi_referensi_to_account_2` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `inpatient_bed`
--
ALTER TABLE `inpatient_bed`
  ADD CONSTRAINT `bed_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `bed_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `bed_to_class` FOREIGN KEY (`inpatientClassId`) REFERENCES `inpatient_class` (`inpatientClassId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `bed_to_room` FOREIGN KEY (`inpatientRoomId`) REFERENCES `inpatient_room` (`inpatientRoomId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `inpatient_class`
--
ALTER TABLE `inpatient_class`
  ADD CONSTRAINT `inpatient_class_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `inpatient_class_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `inpatient_room`
--
ALTER TABLE `inpatient_room`
  ADD CONSTRAINT `inpatient_room_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `inpatient_room_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `room_to_class` FOREIGN KEY (`inpatientClassId`) REFERENCES `inpatient_class` (`inpatientClassId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `log`
--
ALTER TABLE `log`
  ADD CONSTRAINT `log_to_account` FOREIGN KEY (`accountId`) REFERENCES `account` (`accountId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `medical_personel`
--
ALTER TABLE `medical_personel`
  ADD CONSTRAINT `personel_to_city` FOREIGN KEY (`cityId`) REFERENCES `region_city` (`cityId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `personel_to_createdBy` FOREIGN KEY (`createdBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `personel_to_district` FOREIGN KEY (`districtId`) REFERENCES `region_district` (`districtId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `personel_to_province` FOREIGN KEY (`provinceId`) REFERENCES `region_province` (`provinceId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `personel_to_updateBy` FOREIGN KEY (`updatedBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `personel_to_village` FOREIGN KEY (`villageId`) REFERENCES `region_village` (`villageId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `medication`
--
ALTER TABLE `medication`
  ADD CONSTRAINT `medication_to_creator` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `medication_to_updater` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `medication_form_reference`
--
ALTER TABLE `medication_form_reference`
  ADD CONSTRAINT `medication_form_reference_creator_to_account` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `medication_form_reference_updater_to_account` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `medication_multi_form`
--
ALTER TABLE `medication_multi_form`
  ADD CONSTRAINT `multi_form_to_medication` FOREIGN KEY (`medicationId`) REFERENCES `medication` (`medicationId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `medication_numerator`
--
ALTER TABLE `medication_numerator`
  ADD CONSTRAINT `numerator_creator_to_account` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `numerator_updater_to_account` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `medication_selling_price`
--
ALTER TABLE `medication_selling_price`
  ADD CONSTRAINT `selling_price_to_medication` FOREIGN KEY (`medicationId`) REFERENCES `medication` (`medicationId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `medication_statement`
--
ALTER TABLE `medication_statement`
  ADD CONSTRAINT `ms_to_account1` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `ms_to_account2` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `ms_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `ms_to_mp` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `ms_to_patient` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `observation_reference`
--
ALTER TABLE `observation_reference`
  ADD CONSTRAINT `observation_reference_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `observation_reference_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `observation_reference_age`
--
ALTER TABLE `observation_reference_age`
  ADD CONSTRAINT `age_to_observation_reference` FOREIGN KEY (`observationReferenceId`) REFERENCES `observation_reference` (`observationReferenceId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `observation_reference_coded`
--
ALTER TABLE `observation_reference_coded`
  ADD CONSTRAINT `observation_category_to_age` FOREIGN KEY (`observationReferenceAgeId`) REFERENCES `observation_reference_age` (`observationReferenceAgeId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `observation_category_to_reference` FOREIGN KEY (`observationReferenceId`) REFERENCES `observation_reference` (`observationReferenceId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `observation_reference_range`
--
ALTER TABLE `observation_reference_range`
  ADD CONSTRAINT `result_range_to_age` FOREIGN KEY (`observationReferenceAgeId`) REFERENCES `observation_reference_age` (`observationReferenceAgeId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `result_range_to_reference` FOREIGN KEY (`observationReferenceId`) REFERENCES `observation_reference` (`observationReferenceId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `observation_result`
--
ALTER TABLE `observation_result`
  ADD CONSTRAINT `observation_result_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `observation_result_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `observation_result_to_age` FOREIGN KEY (`InterpertationByAge`) REFERENCES `observation_reference_age` (`observationReferenceAgeId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `observation_result_to_coded` FOREIGN KEY (`InterpertationByCoded`) REFERENCES `observation_reference_coded` (`observationReferenceCodedId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `observation_result_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `observation_result_to_medical_personel` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `observation_result_to_observation_reference` FOREIGN KEY (`observationReferenceId`) REFERENCES `observation_reference` (`observationReferenceId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `observation_result_to_patient` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `observation_result_to_range` FOREIGN KEY (`InterpertationByRange`) REFERENCES `observation_reference_range` (`observationResultRangeId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `patient`
--
ALTER TABLE `patient`
  ADD CONSTRAINT `patient_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `patient_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `patient_to_region_city` FOREIGN KEY (`cityId`) REFERENCES `region_city` (`cityId`) ON DELETE SET NULL,
  ADD CONSTRAINT `patient_to_region_district` FOREIGN KEY (`districtId`) REFERENCES `region_district` (`districtId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `patient_to_region_province` FOREIGN KEY (`provinceId`) REFERENCES `region_province` (`provinceId`) ON DELETE SET NULL,
  ADD CONSTRAINT `patient_to_region_village` FOREIGN KEY (`villageId`) REFERENCES `region_village` (`villageId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `polyclinic`
--
ALTER TABLE `polyclinic`
  ADD CONSTRAINT `createdby_to_account` FOREIGN KEY (`createdBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `updateby_to_account` FOREIGN KEY (`updatedBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `procedure_encounter`
--
ALTER TABLE `procedure_encounter`
  ADD CONSTRAINT `procedure_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `procedure_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `procedure_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `procedure_to_patient` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `procedure_to_reference` FOREIGN KEY (`procedureReferenceId`) REFERENCES `procedure_reference` (`procedureReferenceId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `procedure_performer`
--
ALTER TABLE `procedure_performer`
  ADD CONSTRAINT `performer_to_medicalPerformer` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `performer_to_procedure` FOREIGN KEY (`procedureId`) REFERENCES `procedure_encounter` (`procedureId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `procedure_reference`
--
ALTER TABLE `procedure_reference`
  ADD CONSTRAINT `procedure_reference_to_account_1` FOREIGN KEY (`createBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `procedure_reference_to_account_2` FOREIGN KEY (`updateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `questionnaire`
--
ALTER TABLE `questionnaire`
  ADD CONSTRAINT `q_to_account1` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `q_to_account2` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `questionnaire_item`
--
ALTER TABLE `questionnaire_item`
  ADD CONSTRAINT `qi_to_parent` FOREIGN KEY (`parent_item_id`) REFERENCES `questionnaire_item` (`id_questionnaire_item`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `qi_to_questionnaire` FOREIGN KEY (`id_questionnaire`) REFERENCES `questionnaire` (`id_questionnaire`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `questionnaire_item_option`
--
ALTER TABLE `questionnaire_item_option`
  ADD CONSTRAINT `qio_to_item` FOREIGN KEY (`id_questionnaire_item`) REFERENCES `questionnaire_item` (`id_questionnaire_item`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `questionnaire_response`
--
ALTER TABLE `questionnaire_response`
  ADD CONSTRAINT `qr_to_account1` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `qr_to_account2` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `qr_to_encounter` FOREIGN KEY (`encounterId`) REFERENCES `encounter` (`encounterId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `qr_to_mp` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `qr_to_patient` FOREIGN KEY (`patientId`) REFERENCES `patient` (`patientId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `qr_to_questionnaire` FOREIGN KEY (`id_questionnaire`) REFERENCES `questionnaire` (`id_questionnaire`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `questionnaire_response_answer`
--
ALTER TABLE `questionnaire_response_answer`
  ADD CONSTRAINT `qra_to_item` FOREIGN KEY (`id_questionnaire_item`) REFERENCES `questionnaire_item` (`id_questionnaire_item`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `qra_to_response` FOREIGN KEY (`id_questionnaire_response`) REFERENCES `questionnaire_response` (`id_questionnaire_response`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `region_city`
--
ALTER TABLE `region_city`
  ADD CONSTRAINT `city_to_province` FOREIGN KEY (`provinceId`) REFERENCES `region_province` (`provinceId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `region_district`
--
ALTER TABLE `region_district`
  ADD CONSTRAINT `distruct_to_city` FOREIGN KEY (`cityId`) REFERENCES `region_city` (`cityId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `region_village`
--
ALTER TABLE `region_village`
  ADD CONSTRAINT `vilage_to_district` FOREIGN KEY (`districtId`) REFERENCES `region_district` (`districtId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `schedule`
--
ALTER TABLE `schedule`
  ADD CONSTRAINT `schedule_to_medical_personel` FOREIGN KEY (`medicalPersonelId`) REFERENCES `medical_personel` (`medicalPersonelId`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `schedule_to_polyclinic` FOREIGN KEY (`polyclinicId`) REFERENCES `polyclinic` (`polyclinicId`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `supplier`
--
ALTER TABLE `supplier`
  ADD CONSTRAINT `create_to_account` FOREIGN KEY (`create_by`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `update_to_account` FOREIGN KEY (`update_by`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;

--
-- Constraints for table `unit_reference`
--
ALTER TABLE `unit_reference`
  ADD CONSTRAINT `unit_create_to_account` FOREIGN KEY (`CreateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT,
  ADD CONSTRAINT `unit_update_to_account` FOREIGN KEY (`UpdateBy`) REFERENCES `account` (`accountId`) ON DELETE SET NULL ON UPDATE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
