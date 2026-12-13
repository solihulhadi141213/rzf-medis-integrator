<?php
    // ==============================
    // Default Setting
    // ==============================
    $setting_name           = "Default";
    $aplication_name        = "SIMRS-CORE";
    $aplication_description = "SIMRS Core V3 is an improvement over the previous version, SIMRS V2. This version features significant changes and a different way of working.";
    $aplication_keyword     = ['SIMRS', 'Core', 'Hospital', 'Management', 'System'];
    $aplication_keyword_show= "SIMRS, Core, Hospital, Management, System";
    $aplication_author      = "Solihul Hadi";
    $base_url               = "http://localhost/SIMRS-Core";
    $hospital_name          = "My Hospital";
    $hospital_address       = "Hospital Address Here";
    $hospital_contact       = "08123456789";
    $hospital_email         = "hospital@example.com";
    $hospital_code          = "HOSP-001";
    $hospital_manager       = "Dr. John Doe";
    $favicon                = "No-Image.png";
    $logo                   = "No-Image.png";

    // ==============================
    // Query Setting Aktif
    // ==============================
    $sql  = "SELECT setting_name, base_url, hospital_name, hospital_address, hospital_contact, hospital_email, hospital_code, hospital_manager, logo FROM setting WHERE status = ? ORDER BY id_setting DESC LIMIT 1";
    $stmt = $Conn->prepare($sql);

    $id = 1;
    $stmt->bindValue(1, $id, PDO::PARAM_INT);
    $stmt->execute();

    // Jika data ditemukan, timpa default
    if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $setting_name     = $row['setting_name'] ?? $setting_name;
        $base_url         = $row['base_url'] ?? $base_url;
        $hospital_name    = $row['hospital_name'] ?? $hospital_name;
        $hospital_address = $row['hospital_address'] ?? $hospital_address;
        $hospital_contact = $row['hospital_contact'] ?? $hospital_contact;
        $hospital_email   = $row['hospital_email'] ?? $hospital_email;
        $hospital_code    = $row['hospital_code'] ?? $hospital_code;
        $hospital_manager = $row['hospital_manager'] ?? $hospital_manager;
        $logo             = $row['logo'] ?? $logo;
    }

    $stmt->closeCursor();
?>