$(function () {
  // Chart instances disimpan agar tidak dibuat berulang saat data dimuat ulang.
  let visitChart = null;
  let clinicChart = null;
  let doctorChart = null;

  // Membentuk tanggal dan teks dari data server sebagai elemen DOM yang aman.
  function renderHospital(hospital) {
    const data = hospital || {};
    $('#welcomeNama').text(data.hospital_name || 'Nama fasilitas kesehatan belum diatur');
    $('#welcomeAlamat').text(data.hospital_address || 'Alamat belum diatur');

    const contactParts = [data.hospital_contact, data.hospital_email].filter(Boolean);
    $('#welcomeKontak').text(contactParts.join(', ') || 'Kontak belum diatur');

    const $logo = $('#welcomeLogo');
    $logo.off('error.dashboard').attr('src', data.logoUrl || 'Storage/Img/logo/Default-Landscape.png');
    $logo.on('error.dashboard', function () {
      $(this).off('error.dashboard').attr('src', 'Storage/Img/logo/Default-Landscape.png');
    });

    const $baseUrl = $('#welcomeBaseUrl');
    if (data.base_url) {
      $baseUrl.attr('href', data.base_url).text(data.base_url).removeClass('d-none');
    } else {
      $baseUrl.removeAttr('href').empty().addClass('d-none');
    }
  }

  // Memperbarui empat kartu statistik dengan pemisah ribuan lokal.
  function renderStats(stats) {
    const formatNumber = new Intl.NumberFormat('id-ID');
    $('#statPatients').text(formatNumber.format(stats.patients || 0));
    $('#statEncounters').text(formatNumber.format(stats.encounters || 0));
    $('#statMedications').text(formatNumber.format(stats.medications || 0));
    $('#statMedicalPersonnel').text(formatNumber.format(stats.medicalPersonnel || 0));
  }

  // Membuat grafik area kunjungan bulanan untuk tahun berjalan.
  function renderVisitChart(monthlyVisits, year) {
    if (visitChart) visitChart.destroy();

    visitChart = new ApexCharts(document.querySelector('#chartKunjungan'), {
      chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
      series: [{ name: 'Kunjungan', data: monthlyVisits.values || [] }],
      xaxis: { categories: monthlyVisits.labels || [] },
      yaxis: { min: 0, forceNiceScale: true, labels: { formatter: (value) => Math.round(value).toLocaleString('id-ID') } },
      dataLabels: { enabled: false },
      stroke: { curve: 'smooth', width: 3 },
      colors: ['#1a72ad'],
      fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
      tooltip: { y: { formatter: (value) => `${Number(value).toLocaleString('id-ID')} kunjungan` } },
      noData: { text: 'Data kunjungan belum tersedia' }
    });
    visitChart.render();
    $('#chartPeriode').text(`Periode tahun ${year}`);
  }

  // Membuat grafik garis bulanan yang membandingkan lima kategori teratas.
  function renderLineChart(elementId, series, year, label) {
    const chart = elementId === 'chartPoliklinik' ? clinicChart : doctorChart;
    if (chart) chart.destroy();

    const options = {
      chart: { type: 'line', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
      series: (series || []).map((item) => ({ name: item.name, data: item.data || [] })),
      xaxis: { categories: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] },
      yaxis: { min: 0, forceNiceScale: true, labels: { formatter: (value) => Math.round(value).toLocaleString('id-ID') } },
      dataLabels: { enabled: false },
      stroke: { curve: 'smooth', width: 3 },
      markers: { size: 3, hover: { size: 5 } },
      legend: { position: 'bottom' },
      tooltip: { y: { formatter: (value) => `${Number(value).toLocaleString('id-ID')} kunjungan` } },
      noData: { text: `Data ${label} belum tersedia` }
    };
    const instance = new ApexCharts(document.querySelector(`#${elementId}`), options);
    instance.render();

    if (elementId === 'chartPoliklinik') clinicChart = instance;
    else doctorChart = instance;

    $('.dashboard-year').text(year);
  }

  // Menampilkan maksimal lima kunjungan terbaru tanpa menyisipkan HTML mentah.
  function renderRecentVisits(visits) {
    const $list = $('#listKunjunganTerbaru').empty();
    if (!visits || visits.length === 0) {
      $list.append($('<li>', { class: 'text-muted small py-2', text: 'Belum ada data kunjungan.' }));
      return;
    }

    visits.forEach(function (visit) {
      const $item = $('<li>', { class: 'visit-item' });
      const $details = $('<div>', { class: 'min-w-0' });
      $details.append($('<div>', { class: 'visit-name', text: visit.patientName || 'Pasien' }));
      $details.append($('<span>', { class: 'visit-poli', text: visit.polyclinicName || 'Poliklinik belum ditentukan' }));
      $details.append($('<span>', { class: 'visit-doctor', text: visit.doctorName || 'Dokter belum ditentukan' }));

      const $date = $('<div>', { class: 'text-end flex-shrink-0' });
      $date.append($('<span>', { class: 'visit-date d-block', text: visit.registrationDateLabel || '-' }));
      $date.append($('<span>', { class: 'badge text-bg-light border mt-1', text: visit.status || '-' }));
      $item.append($details, $date);
      $list.append($item);
    });
  }

  // Memuat data dashboard melalui endpoint JSON lalu menampilkan seluruh komponen.
  function loadDashboard() {
    $('#dashboardLoadState').removeClass('d-none').text('Memuat ringkasan dashboard...');
    $('#dashboardContent').addClass('d-none');

    $.ajax({ url: '_Page/Dashboard/GetDashboard.php', method: 'GET', dataType: 'json', cache: false })
      .done(function (response) {
        if (!response || response.status !== 'success' || !response.data) {
          $('#dashboardLoadState').text(response && response.message ? response.message : 'Data dashboard gagal dimuat.');
          return;
        }

        const data = response.data;
        renderHospital(data.hospital);
        renderStats(data.stats || {});
        renderRecentVisits(data.recentVisits || []);
        // Tampilkan wadah dahulu agar ApexCharts dapat menghitung ukuran grafik.
        $('#dashboardContent').removeClass('d-none');
        renderVisitChart(data.monthlyVisits || {}, data.year);
        renderLineChart('chartPoliklinik', data.clinicSeries || [], data.year, 'poliklinik');
        renderLineChart('chartDokter', data.doctorSeries || [], data.year, 'dokter');
        $('#dashboardLoadState').addClass('d-none').empty();
      })
      .fail(function (xhr) {
        const message = xhr.responseJSON && xhr.responseJSON.message
          ? xhr.responseJSON.message
          : 'Data dashboard gagal dimuat. Periksa koneksi server lalu coba lagi.';
        $('#dashboardLoadState').removeClass('d-none').text(message);
      });
  }

  // Mengunduh grafik utama sebagai gambar PNG.
  $('#btnDownloadKunjungan').on('click', function () {
    if (!visitChart) return;

    visitChart.dataURI().then(function (image) {
      const $download = $('<a>', {
        href: image.imgURI,
        download: `kunjungan-${new Date().getFullYear()}.png`
      });
      document.body.appendChild($download[0]);
      $download[0].click();
      $download.remove();
    });
  });

  // Mulai memuat dashboard setelah markup halaman siap.
  if (window.ApexCharts) {
    loadDashboard();
  } else {
    $('#dashboardLoadState').text('Library grafik ApexCharts tidak dapat dimuat.');
  }
});
