$(function () {
  // Endpoint untuk mengambil identitas dan hak akses pada halaman profil.
  const profileUrl = '_Page/Profile/GetProfile.php';

  // Pemetaan modal, wadah form, endpoint form, dan notifikasi prosesnya.
  const profileForms = [
    {
      modal: '#ModalEditProfile',
      formContainer: '#FormEditProfile',
      notice: '#NotifikasiEditProfile',
      loadUrl: '_Page/Profile/FormEditProfile.php',
      form: '#ProsesEditProfile',
      submitUrl: '_Page/Profile/ProsesEditProfile.php'
    },
    {
      modal: '#ModalEditFoto',
      formContainer: '#FormGantiFoto',
      notice: '#NotifikasiGantiFoto',
      loadUrl: '_Page/Profile/FormGantiFoto.php',
      form: '#ProsesGantiFoto',
      submitUrl: '_Page/Profile/ProsesGantiFoto.php',
      upload: true
    },
    {
      modal: '#ModalGantiPassword',
      formContainer: '#FormGantiPassword',
      notice: '#NotifikasiGantiPassword',
      loadUrl: '_Page/Profile/FormGantiPassword.php',
      form: '#ProsesGantiPassword',
      submitUrl: '_Page/Profile/ProsesGantiPassword.php'
    }
  ];

  // Menampilkan pesan dari server sebagai teks agar tidak menafsirkan HTML.
  function showNotice($target, message, type = 'danger') {
    $target.empty().append($('<div>', {
      class: `alert alert-${type} mb-0`,
      role: 'alert',
      text: message
    }));
  }

  // Mengambil pesan JSON dari request gagal atau memakai pesan cadangan.
  function getErrorMessage(xhr, fallback) {
    return xhr.responseJSON && xhr.responseJSON.message
      ? xhr.responseJSON.message
      : fallback;
  }

  // Memformat nilai kosong dari database sebagai tanda strip.
  function displayValue(value) {
    return value === null || value === undefined || value === '' ? '-' : value;
  }

  // Menggambar ulang daftar hak akses dalam list group kategori dan fitur.
  function renderPermissions(permissionGroups) {
    const $list = $('#profilePermissionsList').empty();
    const categories = Object.keys(permissionGroups || {});

    if (categories.length === 0) {
      $list.append($('<p>', {
        class: 'text-muted small mb-0',
        text: 'Belum ada hak akses fitur yang terdaftar.'
      }));
      return;
    }

    const $outerList = $('<ul>', { class: 'list-group' });
    categories.forEach(function (category) {
      const features = permissionGroups[category] || [];
      const $categoryItem = $('<li>', { class: 'list-group-item p-0' });
      const $heading = $('<div>', {
        class: 'd-flex justify-content-between align-items-center gap-2 px-3 py-2 bg-light'
      });
      $heading.append($('<strong>').text(category));
      $heading.append($('<span>', {
        class: 'badge text-bg-secondary rounded-pill',
        text: features.length
      }));

      const $featureList = $('<ul>', { class: 'list-group list-group-flush' });
      features.forEach(function (feature) {
        const $feature = $('<li>', { class: 'list-group-item ps-4 py-2' });
        $feature.append($('<i>', {
          class: 'bi bi-check2 text-success me-2',
          'aria-hidden': 'true'
        }));
        $feature.append(document.createTextNode(feature));
        $featureList.append($feature);
      });

      $categoryItem.append($heading, $featureList);
      $outerList.append($categoryItem);
    });

    $list.append($outerList);
  }

  // Mengisi informasi profil setelah endpoint GetProfile mengembalikan data.
  function renderProfile(data) {
    const profile = data.profile || {};
    const active = String(profile.status) === '1';
    const photoUrl = profile.photoUrl || 'Storage/Img/Account/No-Image.png';

    $('#profilePhoto')
      .off('error.profile')
      .attr('src', photoUrl)
      .attr('alt', `Foto profil ${displayValue(profile.name)}`)
      .on('error.profile', function () {
        $(this).off('error.profile').attr('src', 'Storage/Img/Account/No-Image.png');
      });
    $('.topbar-avatar').attr('src', photoUrl);

    $('#profileNameSummary, #profileName').text(displayValue(profile.name));
    $('.profile-head strong').text(displayValue(profile.name));
    $('#profileEmailSummary, #profileEmail').text(displayValue(profile.email));
    $('#profilePhone').text(displayValue(profile.phone));
    $('#profileLevel').text(displayValue(profile.level_name));
    $('#profileLevelDetail').text(displayValue(profile.level_name));
    $('#profileCreatedDate').text(displayValue(profile.createdDateLabel));
    $('#profileUpdatedDate').text(displayValue(profile.updatedDateLabel));
    $('#profileStatus')
      .text(active ? 'Aktif' : 'Nonaktif')
      .toggleClass('text-bg-success', active)
      .toggleClass('text-bg-secondary', !active);

    renderPermissions(data.permissions || {});
    $('#profileLoadState').empty().addClass('d-none');
    $('#profileContent').removeClass('d-none');
  }

  // Memuat atau memperbarui data pada halaman profil tanpa reload browser.
  function loadProfile(showLoading = false) {
    if (showLoading) {
      $('#profileContent').addClass('d-none');
      $('#profileLoadState').removeClass('d-none').text('Memuat profil...');
    }

    return $.ajax({
      url: profileUrl,
      method: 'GET',
      dataType: 'json',
      cache: false
    })
      .done(function (response) {
        if (response && response.status === 'success' && response.data) {
          renderProfile(response.data);
          return;
        }
        showNotice($('#profileLoadState').removeClass('d-none'), response.message || 'Data profil gagal dimuat.');
      })
      .fail(function (xhr) {
        showNotice($('#profileLoadState').removeClass('d-none'), getErrorMessage(xhr, 'Data profil gagal dimuat.'));
      });
  }

  // Menampilkan Toast global yang sudah tersedia pada layout utama.
  function showSuccessToast(message) {
    $('#toastMessage').text(message || 'Perubahan berhasil disimpan.');
    const toastElement = document.getElementById('toastSuccess');
    if (toastElement && window.bootstrap && window.bootstrap.Toast) {
      window.bootstrap.Toast.getOrCreateInstance(toastElement).show();
    }
  }

  // Memuat isi form saat modal dibuka agar nilainya selalu yang terbaru.
  profileForms.forEach(function (item) {
    $(document).on('show.bs.modal', item.modal, function () {
      const $container = $(item.formContainer);
      const $notice = $(item.notice);
      $container.text('Memuat formulir...');
      $notice.empty();

      $.ajax({ url: item.loadUrl, method: 'POST', dataType: 'html' })
        .done(function (html) {
          $container.html(html);
        })
        .fail(function (xhr) {
          $container.empty();
          showNotice($notice, getErrorMessage(xhr, 'Formulir gagal dimuat. Silakan coba lagi.'));
        });
    });
  });

  // Mengirim perubahan profil, foto, atau password dengan tombol loading.
  profileForms.forEach(function (item) {
    $(document).on('submit', item.form, function (event) {
      event.preventDefault();

      const $form = $(this);
      const $submit = $form.find('button[type="submit"]');
      const $notice = $(item.notice);
      const originalButtonHtml = $submit.html();
      const requestData = item.upload ? new FormData(this) : $form.serialize();

      $notice.empty();
      $submit.prop('disabled', true).text('Loading...');

      $.ajax({
        url: item.submitUrl,
        method: 'POST',
        data: requestData,
        dataType: 'json',
        processData: !item.upload,
        contentType: item.upload ? false : 'application/x-www-form-urlencoded; charset=UTF-8'
      })
        .done(function (response) {
          if (!response || response.status !== 'success') {
            showNotice($notice, response && response.message ? response.message : 'Perubahan gagal disimpan.');
            return;
          }

          showSuccessToast(response.message);
          const modalElement = document.querySelector(item.modal);
          if (modalElement && window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(modalElement).hide();
          }
          loadProfile(false);
        })
        .fail(function (xhr) {
          showNotice($notice, getErrorMessage(xhr, 'Terjadi kesalahan saat menghubungi server.'));
        })
        .always(function () {
          $submit.prop('disabled', false).html(originalButtonHtml);
        });
    });
  });

  // Mengubah visibilitas kolom password saat checkbox dicentang.
  $(document).on('change', '#TampilkanPasswordProfile', function () {
    const type = this.checked ? 'text' : 'password';
    $('#currentPasswordProfile, #password1, #password2').attr('type', type);
  });

  // Memvalidasi file dan menampilkan pratinjau sebelum foto dikirim.
  $(document).on('change', '#file_foto', function () {
    const file = this.files && this.files[0];
    if (!file) return;

    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    const $notice = $('#NotifikasiGantiFoto');
    if (!allowedTypes.includes(file.type) || file.size > 5 * 1024 * 1024) {
      this.value = '';
      $('#dropzoneTextFoto').text('Seret foto ke sini atau klik untuk memilih');
      showNotice($notice, 'Pilih foto JPG, PNG, GIF, atau WebP dengan ukuran maksimal 5 MB.');
      return;
    }

    $notice.empty();
    $('#dropzoneTextFoto').text(file.name);
    const reader = new FileReader();
    reader.onload = function (event) {
      const $image = $('<img>', {
        class: 'rounded-circle border object-fit-cover',
        alt: 'Pratinjau foto profil'
      }).css({ width: '120px', height: '120px' }).attr('src', event.target.result);
      $('#preview_foto').empty().append($image);
    };
    reader.readAsDataURL(file);
  });

  // Drag-and-drop untuk dropzone foto profil.
  (function () {
    const dropzone = document.getElementById('dropzoneFoto');
    const fileInput = document.getElementById('file_foto');
    const dropzoneText = document.getElementById('dropzoneTextFoto');

    if (!dropzone || !fileInput || !dropzoneText) return;

    dropzone.addEventListener('dragover', function (e) {
      e.preventDefault();
      dropzone.classList.add('drag-over');
    });

    dropzone.addEventListener('dragleave', function () {
      dropzone.classList.remove('drag-over');
    });

    dropzone.addEventListener('drop', function (e) {
      e.preventDefault();
      dropzone.classList.remove('drag-over');
      const files = e.dataTransfer.files;
      if (files.length) {
        const dt = new DataTransfer();
        dt.items.add(files[0]);
        fileInput.files = dt.files;
        dropzoneText.textContent = files[0].name;
        $(fileInput).trigger('change');
      }
    });
  })();

  // Mengambil data profil dan hak akses saat halaman pertama kali dibuka.
  loadProfile(true);
});
