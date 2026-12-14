<section id="viewSupplier" data-feature-view="supplier">
  <div class="page-header">
    <div>
      <h1 class="page-title">Master</h1>
      <nav class="page-breadcrumb" aria-label="breadcrumb">
        <span>Master</span>
        <i class="bi bi-chevron-right"></i>
        <span class="current">Supplier</span>
      </nav>
    </div>

    <div class="page-actions">
        <button type="button" class="btn btn-brand" id="btnFilter">
            Filter
        </button>
        <button type="button" class="btn btn-brand" id="btnTambah">
            Tambah Supplier <i class="bi bi-plus-lg"></i>
        </button>
    </div>
  </div>

  <section class="card-data">
    <div class="card-data-head">
      <h2>Data Supplier</h2>
      <div class="show-entries">
        <label for="selectShow">Show</label>
        <select id="selectShow" class="form-select">
          <option value="15" selected>15</option>
          <option value="30">30</option>
          <option value="50">50</option>
          <option value="100">100</option>
        </select>
      </div>
    </div>

    <div class="table-responsive">
      <table class="table table-data mb-0">
        <thead>
          <tr>
            <th class="col-no">No</th>
            <th class="col-kode">Kode</th>
            <th class="col-nama">Nama Supplier</th>
            <th class="col-alamat">Alamat</th>
            <th class="col-telp">No Telepon</th>
            <th class="col-rek">No Rekening</th>
            <th class="col-aksi text-end">Aksi</th>
          </tr>
        </thead>
        <tbody id="tbodySupplier"></tbody>
      </table>
    </div>

    <div class="empty-state d-none" id="emptyState">
      <img
        src="src/assets/img/animate/no-data.png"
        alt="Data tidak ditemukan"
        onerror="this.style.display = 'none'"
      />
      <p id="emptyText">Data supplier tidak ditemukan.</p>
      <button type="button" class="btn btn-brand" id="btnEmptyTambah">
        Tambah Supplier <i class="bi bi-plus-lg"></i>
      </button>
    </div>

    <div class="card-data-foot" id="tableFooter">
      <span id="tableInfo"></span>
      <nav aria-label="Pagination supplier">
        <ul class="pagination pagination-sm mb-0" id="pagination"></ul>
      </nav>
    </div>
  </section>
</section>
