<?php
    // ==============================
    // Default Setting
    // ==============================
    $setting_name    = 'Development';
    $base_url        = 'http://localhost/rzf-medis-integrator';
    $hospital_name   = 'Nama fasilitas kesehatan belum diatur';
    $hospital_address = '';
    $hospital_contact = '';
    $hospital_email  = '';
    $hospital_code   = null;
    $hospital_manager = null;
    $logo_horizontal = 'Default-Landscape.png';
    $logo_square     = 'Default.png';

    // ==============================
    // Query Setting Aktif
    // ==============================
    $sql = 'SELECT setting_name, base_url, hospital_name, hospital_address, hospital_contact, hospital_email, hospital_code, hospital_manager, logo_horizontal, logo_square
            FROM setting
            WHERE status = :status
            ORDER BY id_setting DESC
            LIMIT 1';
    $stmt = $Conn->prepare($sql);
    $stmt->bindValue(':status', 1, PDO::PARAM_INT);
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
        $logo_horizontal  = $row['logo_horizontal'] ?? $logo_horizontal;
        $logo_square      = $row['logo_square'] ?? $logo_square;
    }

    $stmt->closeCursor();
?>
