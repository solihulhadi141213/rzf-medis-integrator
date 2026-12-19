/* =========================================================
   reset-password.js
   1. Halaman Login  : modal "Lupa password" (email + captcha) -> kirim tautan reset.
   2. ResetPassword  : form password baru -> simpan password, lalu kembali ke login.
   Setiap bagian hanya aktif jika elemennya ada pada halaman.
   ========================================================= */
$(function () {
  // ====================================================================
  // FUNCTION BLOCK
  // ====================================================================

  var SPINNER_HTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Memproses...';

  // Menampilkan pesan pada wadah notifikasi (alert-warning / alert-danger / alert-success)
  function tampilkanAlert($target, kelas, pesan) {
    $target.empty().append($('<div>', { class: 'alert ' + kelas, role: 'alert', text: pesan }));
  }

  // Mengubah tombol submit menjadi spinner loading, lalu mengembalikannya
  function setLoading($button, loading) {
    if (loading) {
      $button.data('originalHtml', $button.html());
      $button.prop('disabled', true).html(SPINNER_HTML);
    } else {
      $button.prop('disabled', false).html($button.data('originalHtml'));
    }
  }

  // Mengambil pesan error dari respons AJAX yang gagal
  function pesanGagal(xhr, pesanDefault) {
    var response = xhr && xhr.responseJSON;
    return response && response.message ? response.message : pesanDefault;
  }

  // ====================================================================
  // 1. MODAL LUPA PASSWORD (Login.php)
  // ====================================================================
  var $modalLupa = $('#ModalLupaPassword');
  if ($modalLupa.length) {
    var $formLupa   = $('#FormLupaPassword');
    var $buttonLupa = $('#ButtonLupaPassword');
    var $notifLupa  = $('#NotifikasiLupaPassword');

    // Membuat soal captcha penjumlahan dan mendaftarkan jawabannya ke sesi server
    function generateCaptchaLupa() {
      var a = Math.floor(Math.random() * 9) + 1;
      var b = Math.floor(Math.random() * 9) + 1;
      $('#captchaSoalLupa').text('Berapa ' + a + ' + ' + b + ' = ?');
      $('#lupa_captcha').val('');
      $('#lupa_captcha_token').val('');
      $.post('_Page/Login/GenerateCaptcha.php', { a: a, b: b }, function (response) {
        if (response && response.token) {
          $('#lupa_captcha_token').val(response.token);
        }
      }, 'json');
    }

    // Notifikasi sukses: SweetAlert jika tersedia, selain itu alert Bootstrap pada halaman login
    function tampilkanSukses(pesan) {
      if (window.Swal && typeof window.Swal.fire === 'function') {
        window.Swal.fire({ icon: 'success', title: 'Tautan Terkirim', text: pesan });
        return;
      }
      tampilkanAlert($('#NotifikasiLogin'), 'alert-success', pesan);
    }

    $('#linkLupaPassword').on('click', function (event) {
      event.preventDefault();
      $formLupa[0].reset();
      $notifLupa.empty();
      bootstrap.Modal.getOrCreateInstance($modalLupa[0]).show();
    });

    $modalLupa.on('shown.bs.modal', function () {
      generateCaptchaLupa();
      $('#lupa_email').trigger('focus');
    });

    $('#ReloadCaptchaLupa').on('click', function () {
      generateCaptchaLupa();
    });

    $formLupa.on('submit', function (event) {
      event.preventDefault();
      if ($buttonLupa.prop('disabled')) return;

      $notifLupa.empty();
      setLoading($buttonLupa, true);

      $.ajax({
        url: '_Page/ResetPassword/ProsesKirimTautan.php',
        method: 'POST',
        dataType: 'json',
        data: {
          email: $('#lupa_email').val(),
          captcha: $('#lupa_captcha').val(),
          captcha_token: $('#lupa_captcha_token').val()
        }
      })
        .done(function (response) {
          if (response && response.status === 'success') {
            bootstrap.Modal.getOrCreateInstance($modalLupa[0]).hide();
            tampilkanSukses(response.message);
            return;
          }
          tampilkanAlert($notifLupa, 'alert-warning', response && response.message ? response.message : 'Permintaan reset password gagal.');
          generateCaptchaLupa();
        })
        .fail(function (xhr) {
          tampilkanAlert($notifLupa, 'alert-danger', pesanGagal(xhr, 'Terjadi kesalahan saat mengirim tautan reset password.'));
          generateCaptchaLupa();
        })
        .always(function () {
          setLoading($buttonLupa, false);
        });
    });
  }

  // ====================================================================
  // 2. FORM PASSWORD BARU (ResetPassword.php)
  // ====================================================================
  var $formReset = $('#FormResetPassword');
  if ($formReset.length) {
    var $buttonReset = $('#ButtonResetPassword');
    var $notifReset  = $('#NotifikasiResetPassword');

    // Checkbox "Tampilkan password" untuk kedua field password
    $('#tampilkan_password').on('change', function () {
      $('#password_baru, #password_ulang').attr('type', this.checked ? 'text' : 'password');
    });

    $formReset.on('submit', function (event) {
      event.preventDefault();
      if ($buttonReset.prop('disabled')) return;

      var password = $('#password_baru').val();
      var ulang    = $('#password_ulang').val();

      // Validasi awal di browser (validasi utama tetap dilakukan di server)
      if (password.length < 6 || password.length > 20) {
        tampilkanAlert($notifReset, 'alert-warning', 'Password harus terdiri dari 6 sampai 20 karakter.');
        return;
      }
      if (password !== ulang) {
        tampilkanAlert($notifReset, 'alert-warning', 'Konfirmasi password tidak sama.');
        return;
      }

      $notifReset.empty();
      setLoading($buttonReset, true);

      $.ajax({
        url: '_Page/ResetPassword/ProsesResetPassword.php',
        method: 'POST',
        dataType: 'json',
        data: $formReset.serialize()
      })
        .done(function (response) {
          if (response && response.status === 'success') {
            tampilkanAlert($notifReset, 'alert-success', response.message + ' Mengalihkan ke halaman login...');
            $buttonReset.prop('disabled', true);
            setTimeout(function () {
              window.location.href = response.redirect || 'Login.php';
            }, 2000);
            return;
          }
          tampilkanAlert($notifReset, 'alert-warning', response && response.message ? response.message : 'Reset password gagal.');
          setLoading($buttonReset, false);
        })
        .fail(function (xhr) {
          tampilkanAlert($notifReset, 'alert-danger', pesanGagal(xhr, 'Terjadi kesalahan saat mengubah password.'));
          setLoading($buttonReset, false);
        });
    });
  }
});
