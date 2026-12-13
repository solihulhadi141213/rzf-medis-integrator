<div class="sidebar-brand">
    <img src="Storage\Img\logo\Default-Landscape.png" alt="RZF Medis" />
    <span class="brand-fallback">RZF<span>Medis</span></span>
</div>

<nav class="sidebar-nav" id="sidebarNav" aria-label="Menu utama">
  <!-- Dashboard: tanpa submenu -->
  <a href="index.php" class="menu-item active" data-page="dashboard" data-parent="Dashboard" data-title="Dashboard">
    <i class="bi bi-grid-fill"></i><span>Dashboard</span>
  </a>

  <!-- Master -->
  <a
    href="#menuMaster"
    class="menu-item"
    data-bs-toggle="collapse"
    role="button"
    aria-expanded="false"
    aria-controls="menuMaster"
  >
    <i class="bi bi-pencil-square"></i><span>Master</span>
    <i class="bi bi-chevron-down menu-arrow"></i>
  </a>
  <div class="collapse" id="menuMaster" data-bs-parent="#sidebarNav">
    <ul class="submenu">
      <li>
        <a href="index.php?Page=Supplier" data-page="supplier" data-parent="Master" data-title="Supplier">Supplier</a>
      </li>
      <li>
        <a href="#" data-page="asuransi" data-parent="Master" data-title="Asuransi &amp; Jaminan"
          >Asuransi &amp; Jaminan</a
        >
      </li>
      <li><a href="#" data-page="jasa" data-parent="Master" data-title="Jasa">Jasa</a></li>
      <li>
        <a href="#" data-page="poli" data-parent="Master" data-title="Poli Klinik">Poli Klinik</a>
      </li>
      <li><a href="#" data-page="pegawai" data-parent="Master" data-title="Pegawai">Pegawai</a></li>
      <li><a href="#" data-page="pasien" data-parent="Master" data-title="Pasien">Pasien</a></li>
      <li>
        <a href="#" data-page="laboratorium" data-parent="Master" data-title="Laboratorium"
          >Laboratorium</a
        >
      </li>
      <li>
        <a href="#" data-page="kamar" data-parent="Master" data-title="Kamar &amp; BED"
          >Kamar &amp; BED</a
        >
      </li>
    </ul>
  </div>

  <!-- Inventory -->
  <a
    href="#menuInventory"
    class="menu-item"
    data-bs-toggle="collapse"
    role="button"
    aria-expanded="false"
    aria-controls="menuInventory"
  >
    <i class="bi bi-briefcase-fill"></i><span>Inventory</span>
    <i class="bi bi-chevron-down menu-arrow"></i>
  </a>
  <div class="collapse" id="menuInventory" data-bs-parent="#sidebarNav">
    <ul class="submenu">
      <li>
        <a href="#" data-page="inventory-barang" data-parent="Inventory" data-title="Data Barang"
          >Data Barang</a
        >
      </li>
      <li>
        <a href="#" data-page="inventory-stok" data-parent="Inventory" data-title="Stok Opname"
          >Stok Opname</a
        >
      </li>
      <li>
        <a href="#" data-page="inventory-mutasi" data-parent="Inventory" data-title="Mutasi Stok"
          >Mutasi Stok</a
        >
      </li>
      <li>
        <a href="#" data-page="inventory-kadaluarsa" data-parent="Inventory" data-title="Kadaluarsa"
          >Kadaluarsa</a
        >
      </li>
    </ul>
  </div>

  <!-- Transaksi -->
  <a
    href="#menuTransaksi"
    class="menu-item"
    data-bs-toggle="collapse"
    role="button"
    aria-expanded="false"
    aria-controls="menuTransaksi"
  >
    <i class="bi bi-file-earmark-text-fill"></i><span>Transaksi</span>
    <i class="bi bi-chevron-down menu-arrow"></i>
  </a>
  <div class="collapse" id="menuTransaksi" data-bs-parent="#sidebarNav">
    <ul class="submenu">
      <li>
        <a href="#" data-page="transaksi-pembelian" data-parent="Transaksi" data-title="Pembelian"
          >Pembelian</a
        >
      </li>
      <li>
        <a href="#" data-page="transaksi-penjualan" data-parent="Transaksi" data-title="Penjualan"
          >Penjualan</a
        >
      </li>
      <li>
        <a href="#" data-page="transaksi-retur" data-parent="Transaksi" data-title="Retur">Retur</a>
      </li>
      <li>
        <a href="#" data-page="transaksi-hutang" data-parent="Transaksi" data-title="Hutang Piutang"
          >Hutang Piutang</a
        >
      </li>
    </ul>
  </div>

  <!-- Pemeriksaan -->
  <a
    href="#menuPemeriksaan"
    class="menu-item"
    data-bs-toggle="collapse"
    role="button"
    aria-expanded="false"
    aria-controls="menuPemeriksaan"
  >
    <i class="bi bi-plus-circle-fill"></i><span>Pemeriksaan</span>
    <i class="bi bi-chevron-down menu-arrow"></i>
  </a>
  <div class="collapse" id="menuPemeriksaan" data-bs-parent="#sidebarNav">
    <ul class="submenu">
      <li>
        <a href="#" data-page="periksa-jalan" data-parent="Pemeriksaan" data-title="Rawat Jalan"
          >Rawat Jalan</a
        >
      </li>
      <li>
        <a href="#" data-page="periksa-inap" data-parent="Pemeriksaan" data-title="Rawat Inap"
          >Rawat Inap</a
        >
      </li>
      <li>
        <a href="#" data-page="periksa-lab" data-parent="Pemeriksaan" data-title="Laboratorium"
          >Laboratorium</a
        >
      </li>
      <li>
        <a href="#" data-page="periksa-radio" data-parent="Pemeriksaan" data-title="Radiologi"
          >Radiologi</a
        >
      </li>
    </ul>
  </div>

  <!-- Apotek -->
  <a
    href="#menuApotek"
    class="menu-item"
    data-bs-toggle="collapse"
    role="button"
    aria-expanded="false"
    aria-controls="menuApotek"
  >
    <i class="bi bi-capsule"></i><span>Apotek</span>
    <i class="bi bi-chevron-down menu-arrow"></i>
  </a>
  <div class="collapse" id="menuApotek" data-bs-parent="#sidebarNav">
    <ul class="submenu">
      <li>
        <a href="#" data-page="apotek-jual" data-parent="Apotek" data-title="Penjualan Obat"
          >Penjualan Obat</a
        >
      </li>
      <li>
        <a href="#" data-page="apotek-resep" data-parent="Apotek" data-title="Resep">Resep</a>
      </li>
      <li>
        <a href="#" data-page="apotek-stok" data-parent="Apotek" data-title="Stok Apotek"
          >Stok Apotek</a
        >
      </li>
    </ul>
  </div>

  <!-- Kas -->
  <a
    href="#menuKas"
    class="menu-item"
    data-bs-toggle="collapse"
    role="button"
    aria-expanded="false"
    aria-controls="menuKas"
  >
    <i class="bi bi-credit-card-2-front-fill"></i><span>Kas</span>
    <i class="bi bi-chevron-down menu-arrow"></i>
  </a>
  <div class="collapse" id="menuKas" data-bs-parent="#sidebarNav">
    <ul class="submenu">
      <li>
        <a href="#" data-page="kas-masuk" data-parent="Kas" data-title="Kas Masuk">Kas Masuk</a>
      </li>
      <li>
        <a href="#" data-page="kas-keluar" data-parent="Kas" data-title="Kas Keluar">Kas Keluar</a>
      </li>
      <li>
        <a href="#" data-page="kas-rekap" data-parent="Kas" data-title="Rekap Kas">Rekap Kas</a>
      </li>
    </ul>
  </div>

  <!-- Laporan -->
  <a
    href="#menuLaporan"
    class="menu-item"
    data-bs-toggle="collapse"
    role="button"
    aria-expanded="false"
    aria-controls="menuLaporan"
  >
    <i class="bi bi-journal-text"></i><span>Laporan</span>
    <i class="bi bi-chevron-down menu-arrow"></i>
  </a>
  <div class="collapse" id="menuLaporan" data-bs-parent="#sidebarNav">
    <ul class="submenu">
      <li>
        <a href="#" data-page="laporan-harian" data-parent="Laporan" data-title="Laporan Harian"
          >Laporan Harian</a
        >
      </li>
      <li>
        <a href="#" data-page="laporan-bulanan" data-parent="Laporan" data-title="Laporan Bulanan"
          >Laporan Bulanan</a
        >
      </li>
      <li>
        <a href="#" data-page="laporan-stok" data-parent="Laporan" data-title="Laporan Stok"
          >Laporan Stok</a
        >
      </li>
    </ul>
  </div>

  <!-- Backoffice -->
  <a
    href="#menuBackoffice"
    class="menu-item"
    data-bs-toggle="collapse"
    role="button"
    aria-expanded="false"
    aria-controls="menuBackoffice"
  >
    <i class="bi bi-diagram-3-fill"></i><span>Backoffice</span>
    <i class="bi bi-chevron-down menu-arrow"></i>
  </a>
  <div class="collapse" id="menuBackoffice" data-bs-parent="#sidebarNav">
    <ul class="submenu">
      <li>
        <a href="#" data-page="backoffice-user" data-parent="Backoffice" data-title="Manajemen User"
          >Manajemen User</a
        >
      </li>
      <li>
        <a href="#" data-page="backoffice-akses" data-parent="Backoffice" data-title="Hak Akses"
          >Hak Akses</a
        >
      </li>
      <li>
        <a href="#" data-page="backoffice-log" data-parent="Backoffice" data-title="Log Aktivitas"
          >Log Aktivitas</a
        >
      </li>
    </ul>
  </div>

  <!-- Setting: tanpa submenu -->
  <a href="#" class="menu-item" data-page="setting" data-parent="Setting" data-title="Setting">
    <i class="bi bi-gear-fill"></i><span>Setting</span>
  </a>
</nav>
