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
});
