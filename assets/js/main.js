const $ = window.jQuery;

$(function () {
  const $body = $('body');
  const $sidebarToggle = $('#btnToggleSidebar');
  const $sidebarBackdrop = $('#sidebarBackdrop');
  const mobileViewport = window.matchMedia('(max-width: 991.98px)');
  let wasMobileViewport = mobileViewport.matches;

  $sidebarToggle.attr(
    'aria-expanded',
    String(mobileViewport.matches ? $body.hasClass('sidebar-open') : !$body.hasClass('sidebar-collapsed'))
  );

  function closeSidebar() {
    $body.removeClass('sidebar-open');
    if (!mobileViewport.matches) {
      $body.addClass('sidebar-collapsed');
    }
    $sidebarToggle.attr('aria-expanded', 'false');
  }

  function toggleSidebar() {
    if (mobileViewport.matches) {
      const isOpen = $body.hasClass('sidebar-open');
      $body.toggleClass('sidebar-open', !isOpen);
      $sidebarToggle.attr('aria-expanded', String(!isOpen));
      return;
    }

    const isCollapsed = $body.hasClass('sidebar-collapsed');
    $body.toggleClass('sidebar-collapsed', !isCollapsed);
    $body.removeClass('sidebar-open');
    $sidebarToggle.attr('aria-expanded', String(isCollapsed));
  }

  $sidebarToggle.on('click', toggleSidebar);

  // Klik area backdrop di luar menu akan menutup sidebar pada layar kecil.
  $sidebarBackdrop.on('click', function (event) {
    if (mobileViewport.matches && event.target === this) {
      closeSidebar();
    }
  });

  // Tutup sidebar mobile setelah pengguna memilih halaman.
  $('#sidebar, #sidebarBackdrop').on('click', 'a[data-page]', function () {
    if (mobileViewport.matches) {
      closeSidebar();
    }
  });

  $(window).on('resize', function () {
    if (wasMobileViewport === mobileViewport.matches) return;
    wasMobileViewport = mobileViewport.matches;

    if (mobileViewport.matches) {
      $body.removeClass('sidebar-collapsed');
      $body.removeClass('sidebar-open');
    } else {
      $body.removeClass('sidebar-open');
      $body.addClass('sidebar-collapsed');
    }
    $sidebarToggle.attr('aria-expanded', 'false');
  });

  const $backToTop = $('#btnBackToTop');
  const $scrollWindow = $('html, body');

  function updateBackToTop() {
    $backToTop.toggleClass('is-visible', $(window).scrollTop() > 300);
  }

  $(window).on('scroll', updateBackToTop);
  $backToTop.on('click', function () {
    $scrollWindow.stop(true).animate({ scrollTop: 0 }, 400);
  });
  updateBackToTop();

  const $fullscreenButton = $('#btnFullscreen');

  // Modal logout dimuat melalui _partial/Modal.php dan tombol profil dapat
  // dirender kembali saat partial profil diperbarui.
  $(document).on('click', '#menuLogout', function (event) {
    event.preventDefault();

    const modalElement = document.getElementById('modalLogout');
    if (!modalElement || !window.bootstrap || !window.bootstrap.Modal) return;

    const profileButton = document.getElementById('btnProfile');
    if (profileButton && window.bootstrap.Dropdown) {
      window.bootstrap.Dropdown.getOrCreateInstance(profileButton).hide();
    }

    window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
  });

  $(document).on('click', '#btnConfirmLogout', function (event) {
    event.preventDefault();

    const $button = $(this);
    if ($button.prop('disabled')) return;

    const originalButtonHtml = $button.html();
    const $modalBody = $('#modalLogout .modal-body');
    let logoutSucceeded = false;

    $modalBody.find('.logout-error').remove();
    $button.prop('disabled', true).text('Loading...');

    $.ajax({
      url: '_Page/Logout/Logout.php',
      method: 'POST',
      dataType: 'json'
    })
      .done(function (response) {
        if (response && response.status === 'success') {
          logoutSucceeded = true;
          window.location.replace('Login.php');
          return;
        }

        showLogoutError(response && response.message ? response.message : 'Logout gagal. Silakan coba kembali.');
      })
      .fail(function (xhr) {
        const response = xhr.responseJSON;
        showLogoutError(response && response.message ? response.message : 'Terjadi kesalahan saat memproses logout.');
      })
      .always(function () {
        if (!logoutSucceeded) {
          $button.prop('disabled', false).html(originalButtonHtml);
        }
      });

    function showLogoutError(message) {
      $('<div>', {
        class: 'alert alert-danger logout-error mt-3 mb-0',
        role: 'alert',
        text: message
      }).appendTo($modalBody);
    }
  });

  function getFullscreenElement() {
    return document.fullscreenElement || document.webkitFullscreenElement ||
      document.mozFullScreenElement || document.msFullscreenElement;
  }

  function updateFullscreenButton() {
    const isFullscreen = Boolean(getFullscreenElement());
    $fullscreenButton.attr('aria-label', isFullscreen ? 'Keluar dari layar penuh' : 'Layar penuh');
    $fullscreenButton.find('i')
      .toggleClass('bi-fullscreen', !isFullscreen)
      .toggleClass('bi-fullscreen-exit', isFullscreen);
  }

  $fullscreenButton.on('click', function () {
    if (getFullscreenElement()) {
      const exitFullscreen = document.exitFullscreen || document.webkitExitFullscreen ||
        document.mozCancelFullScreen || document.msExitFullscreen;
      if (exitFullscreen) exitFullscreen.call(document);
      return;
    }

    const appElement = document.documentElement;
    const requestFullscreen = appElement.requestFullscreen || appElement.webkitRequestFullscreen ||
      appElement.mozRequestFullScreen || appElement.msRequestFullscreen;
    if (requestFullscreen) requestFullscreen.call(appElement);
  });

  $(document).on(
    'fullscreenchange webkitfullscreenchange mozfullscreenchange MSFullscreenChange',
    updateFullscreenButton
  );
  updateFullscreenButton();
});
