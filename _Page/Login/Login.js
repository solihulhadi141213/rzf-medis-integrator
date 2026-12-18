const $ = window.jQuery;

$(function () {
  const $form = $('#loginForm');
  const $button = $('#ButtonLogin');
  const $notification = $('#NotifikasiLogin');
  const originalButtonHtml = $button.html();

  // Tampilkan pesan Google berdasarkan kode tetap dari callback, tanpa merender nilai URL.
  const googleErrorMessages = {
    configuration: 'Konfigurasi URL aplikasi untuk login Google belum benar.',
    unavailable: 'Login Google belum tersedia. Hubungi administrator.',
    cancelled: 'Proses login Google dibatalkan.',
    invalid_state: 'Sesi login Google tidak valid. Silakan coba kembali.',
    invalid_response: 'Respons login Google tidak valid.',
    verification_failed: 'Identitas Google tidak dapat diverifikasi.',
    account_not_allowed: 'Akun Google tidak memiliki akses ke aplikasi ini.',
    login_failed: 'Login dengan Google gagal. Silakan coba kembali.'
  };
  const googleError = new URLSearchParams(window.location.search).get('google_error');
  if (googleError && googleErrorMessages[googleError]) {
    showError(googleErrorMessages[googleError]);
    window.history.replaceState(null, document.title, window.location.pathname);
  }

  $('#togglePassword').on('click', function () {
    const $password = $('#password');
    const isVisible = $password.attr('type') === 'text';

    $password.attr('type', isVisible ? 'password' : 'text');
    $('#togglePasswordIcon')
      .toggleClass('bi-eye', isVisible)
      .toggleClass('bi-eye-slash', !isVisible);
    $(this)
      .attr('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password')
      .attr('aria-pressed', String(!isVisible));
  });

  $form.on('submit', function (event) {
    event.preventDefault();

    if ($button.prop('disabled')) return;

    $notification.empty();
    $button.prop('disabled', true).text('Loading...');

    $.ajax({
      url: '_Page/Login/ProsesLogin.php',
      method: 'POST',
      dataType: 'json',
      data: {
        email: $('#email').val(),
        password: $('#password').val(),
        timezone_user: Intl.DateTimeFormat().resolvedOptions().timeZone
      }
    })
      .done(function (response) {
        if (response && response.status === 'success') {
          window.location.href = 'index.php';
          return;
        }

        showError(response && response.message ? response.message : 'Login gagal. Silakan coba kembali.');
      })
      .fail(function (xhr) {
        const response = xhr.responseJSON;
        showError(response && response.message ? response.message : 'Terjadi kesalahan saat memproses login.');
      })
      .always(function () {
        $button.prop('disabled', false).html(originalButtonHtml);
      });
  });

  function showError(message) {
    $('<div>', {
      class: 'alert alert-danger',
      role: 'alert',
      text: message
    }).appendTo($notification);
  }

  // ==================== PENGAJUAN AKSES ====================
  const $modalPengajuan = $('#ModalPengajuanAkses');
  const $formPengajuan = $('#FormPengajuanAkses');
  const $btnPengajuan = $('#ButtonPengajuanAkses');
  const $notifPengajuan = $('#NotifikasiPengajuanAkses');
  const $captchaSoal = $('#captchaSoal');
  const $captchaInput = $('#pengajuan_captcha');
  const originalBtnHtmlPengajuan = $btnPengajuan.html();

  $('#linkPengajuanAkses').on('click', function () {
    $notifPengajuan.empty();
    $formPengajuan[0].reset();
    $formPengajuan.find('.is-invalid').removeClass('is-invalid');
    generateCaptcha();
    new bootstrap.Modal($modalPengajuan[0]).show();
  });

  function generateCaptcha() {
    const a = Math.floor(Math.random() * 9) + 1;
    const b = Math.floor(Math.random() * 9) + 1;
    $captchaSoal.text('Berapa ' + a + ' + ' + b + ' = ?');
    $captchaInput.val('');
    $.post('_Page/Login/GenerateCaptcha.php', { a: a, b: b }, function (response) {
      if (response && response.token) {
        $('#captcha_token').val(response.token);
      }
    }, 'json');
  }

  $modalPengajuan.on('shown.bs.modal', function () {
    generateCaptcha();
  });

  $formPengajuan.on('submit', function (event) {
    event.preventDefault();

    if ($btnPengajuan.prop('disabled')) return;

    $notifPengajuan.empty();
    $formPengajuan.find('.is-invalid').removeClass('is-invalid');

    $btnPengajuan.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i> Proses...');

    $.ajax({
      url: '_Page/Login/ProsesPengajuanAkses.php',
      method: 'POST',
      dataType: 'json',
      data: {
        nama: $('#pengajuan_nama').val(),
        nik: $('#pengajuan_nik').val(),
        kontak: $('#pengajuan_kontak').val(),
        email: $('#pengajuan_email').val(),
        tujuan: $('#pengajuan_tujuan').val(),
        captcha: $('#pengajuan_captcha').val(),
        captcha_token: $('#captcha_token').val()
      }
    })
      .done(function (response) {
        if (response && response.status === 'success') {
          $notifPengajuan.empty();
          $formPengajuan[0].reset();
          $formPengajuan.find('.is-invalid').removeClass('is-invalid');
          generateCaptcha();

          var modalInstance = bootstrap.Modal.getInstance($modalPengajuan[0]);
          if (modalInstance) modalInstance.hide();

          showToast('Pengajuan Akses Berhasil Dikirim. Silahkan Menunggu Konfirmasi dari Admin Kami. Akun Akses Akan Dikirim Melalui Email');
        } else {
          showPengajuanError(response && response.message ? response.message : 'Pengajuan akses gagal. Silakan coba kembali.');
        }
      })
      .fail(function (xhr) {
        var response = xhr.responseJSON;
        showPengajuanError(response && response.message ? response.message : 'Terjadi kesalahan saat memproses pengajuan akses.');
      })
      .always(function () {
        $btnPengajuan.prop('disabled', false).html(originalBtnHtmlPengajuan);
      });
  });

  function showPengajuanError(message) {
    $('<div>', {
      class: 'alert alert-danger',
      role: 'alert',
      text: message
    }).appendTo($notifPengajuan);
  }

  function showToast(message) {
    $('#toastMessage').text(message || 'Pengajuan akses berhasil dikirim.');
    const toastElement = document.getElementById('toastSuccess');
    if (toastElement && window.bootstrap && window.bootstrap.Toast) {
      window.bootstrap.Toast.getOrCreateInstance(toastElement, { delay: 5000 }).show();
    }
  }
});
