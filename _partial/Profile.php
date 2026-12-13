<?php
    // Menentukan Path Directory Foto Profile Pengguna
    $accountPhotoDirectory = __DIR__ . '/../Storage/Img/Account/';
    $accountPhotoFile = basename(trim((string) ($SessionPhoto ?? '')));
    if ($accountPhotoFile === '' || !is_file($accountPhotoDirectory . $accountPhotoFile)) {

        // Jika Foto Profile Tidak Ada
        $accountPhotoFile = 'No-Image.png';
    }
    $accountPhotoUrl = 'Storage/Img/Account/' . rawurlencode($accountPhotoFile);
?>
<div class="dropdown profile-dropdown">

    <!-- Foto Profile -->
    <button class="profile-btn" type="button" id="btnProfile" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu profil">
        <img src="<?php echo htmlspecialchars($accountPhotoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Foto profil" class="topbar-avatar"/>
    </button>

    <!-- Dropdown Menu Profile -->
    <ul class="dropdown-menu dropdown-menu-end profile-menu" aria-labelledby="btnProfile">
        <li class="profile-head">
            <strong>
                <?php echo htmlspecialchars((string) ($SessionNama ?? ''), ENT_QUOTES, 'UTF-8'); ?>
            </strong>
            <span>
                <?php echo htmlspecialchars((string) ($SessionAkses ?? ''), ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </li>
        <li><hr class="dropdown-divider" /></li>
        <li>
            <a href="index.php?Page=Profile" class="dropdown-item" id="menuProfile">
                <i class="bi bi-person"></i> Profile
            </a>
        </li>
        <li>
            <button type="button" class="dropdown-item text-danger" id="menuLogout">
                <i class="bi bi-box-arrow-right"></i> Logout
            </button>
        </li>
    </ul>
</div>
