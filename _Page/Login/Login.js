const $ = window.jQuery;

$(function () {
  const $form = $('#loginForm');
  const $button = $('#ButtonLogin');
  const $notification = $('#NotifikasiLogin');
  const originalButtonHtml = $button.html();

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
