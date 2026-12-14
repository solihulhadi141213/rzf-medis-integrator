/**
 * install.js
 * Interaksi halaman instalasi RZF Medis Integrator.
 * Tangani modal database, loading form, toggle password, salin clipboard,
 * dan tab readme sesuai elemen yang tersedia pada install.php.
 */

(function () {
  'use strict';

  // ========================================================================
  // BLOK FUNGSI
  // ========================================================================

  /**
   * Tampilkan atau sembunyikan modal database konfigurasi.
   * @param {boolean} show true untuk menampilkan, false untuk menyembunyikan
   */
  function toggleDatabaseModal(show) {
    var backdrop = document.getElementById('database-modal');
    if (!backdrop) return;

    if (show) {
      backdrop.removeAttribute('hidden');
      backdrop.setAttribute('aria-hidden', 'false');
    } else {
      backdrop.setAttribute('hidden', '');
      backdrop.setAttribute('aria-hidden', 'true');
    }
  }

  /**
   * Tambahkan status loading pada tombol submit form.
   * @param {HTMLButtonElement} button Tombol yang akan ditandai loading
   */
  function setButtonLoading(button) {
    if (!button) return;
    button.disabled = true;
    button.closest('form').classList.add('is-loading');
  }

  /**
   * Hapus status loading pada tombol submit form.
   * @param {HTMLButtonElement} button Tombol yang akan dihapus tanda loading
   */
  function setButtonIdle(button) {
    if (!button) return;
    button.disabled = false;
    button.closest('form').classList.remove('is-loading');
  }

  /**
   * Salin teks dari elemen input ke clipboard menggunakan Clipboard API.
   * @param {string} targetId ID elemen input yang nilainya akan disalin
   */
  function copyToClipboard(targetId) {
    var input = document.getElementById(targetId);
    if (!input) return;

    input.select();
    input.setSelectionRange(0, input.value.length);

    try {
      navigator.clipboard.writeText(input.value);
    } catch (error) {
      document.execCommand('copy');
    }
  }

  /**
   * Ganti tipe input password antara 'password' dan 'text'.
   * @param {string} fieldIds Daftar ID input yang dipisahkan koma
   * @param {boolean} show true untuk menampilkan teks, false untuk menyembunyikan
   */
  function togglePasswordVisibility(fieldIds, show) {
    fieldIds.split(',').forEach(function (fieldId) {
      var input = document.getElementById(fieldId.trim());
      if (input && input.type === 'password') {
        input.type = show ? 'text' : 'password';
      }
    });
  }

  /**
   * Beralih tampilan readme antara mode preview dan markdown.
   * @param {string} mode 'preview' atau 'markdown'
   */
  function switchReadmeMode(mode) {
    var previewPanel = document.querySelector('[data-readme-panel="preview"]');
    var markdownPanel = document.querySelector('[data-readme-panel="markdown"]');
    var previewButton = document.querySelector('[data-readme-mode="preview"]');
    var markdownButton = document.querySelector('[data-readme-mode="markdown"]');

    if (!previewPanel || !markdownPanel || !previewButton || !markdownButton) return;

    if (mode === 'markdown') {
      previewPanel.setAttribute('hidden', '');
      markdownPanel.removeAttribute('hidden');
      previewButton.setAttribute('aria-pressed', 'false');
      previewButton.classList.remove('is-active');
      markdownButton.setAttribute('aria-pressed', 'true');
      markdownButton.classList.add('is-active');
    } else {
      previewPanel.removeAttribute('hidden');
      markdownPanel.setAttribute('hidden', '');
      previewButton.setAttribute('aria-pressed', 'true');
      previewButton.classList.add('is-active');
      markdownButton.setAttribute('aria-pressed', 'false');
      markdownButton.classList.remove('is-active');
    }
  }


  // ========================================================================
  // BLOK EVENT
  // ========================================================================

  document.addEventListener('DOMContentLoaded', function () {
    var openDatabaseModalBtn = document.querySelector('[data-open-database-modal]');
    var closeDatabaseModalBtn = document.querySelector('[data-close-database-modal]');
    var databaseBackdrop = document.getElementById('database-modal');

    // Buka modal konfigurasi database.
    if (openDatabaseModalBtn) {
      openDatabaseModalBtn.addEventListener('click', function () {
        toggleDatabaseModal(true);
      });
    }

    // Tutup modal database melalui tombol close.
    if (closeDatabaseModalBtn) {
      closeDatabaseModalBtn.addEventListener('click', function () {
        toggleDatabaseModal(false);
      });
    }

    // Tutup modal database saat klik di luar area modal (backdrop).
    if (databaseBackdrop) {
      databaseBackdrop.addEventListener('click', function (event) {
        if (event.target === databaseBackdrop) {
          toggleDatabaseModal(false);
        }
      });
    }

    // Tampilkan spinner pada tombol saat formulir dengan data-loading-form disubmit.
    var loadingForms = document.querySelectorAll('form[data-loading-form]');
    loadingForms.forEach(function (form) {
      form.addEventListener('submit', function () {
        var submitButton = form.querySelector('button[type="submit"]');
        setButtonLoading(submitButton);
      });
    });

    // Toggle visibility password melalui checkbox data-show-passwords.
    var passwordToggles = document.querySelectorAll('input[data-show-passwords]');
    passwordToggles.forEach(function (checkbox) {
      checkbox.addEventListener('change', function () {
        var fieldIds = this.getAttribute('data-show-passwords') || '';
        togglePasswordVisibility(fieldIds, this.checked);
      });
    });

    // Salin teks ke clipboard melalui tombol data-copy-target.
    var copyButtons = document.querySelectorAll('button[data-copy-target]');
    copyButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        var targetId = this.getAttribute('data-copy-target');
        copyToClipboard(targetId);
      });
    });

    // Tutup modal API Key melalui tombol data-close-modal.
    var closeModalButtons = document.querySelectorAll('button[data-close-modal]');
    closeModalButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        var backdrop = this.closest('.modal-backdrop');
        if (backdrop) {
          backdrop.setAttribute('hidden', '');
          backdrop.setAttribute('aria-hidden', 'true');
        }
      });
    });

    // Beralih mode readme antara preview dan markdown.
    var readmeButtons = document.querySelectorAll('[data-readme-mode]');
    readmeButtons.forEach(function (button) {
      button.addEventListener('click', function () {
        var mode = this.getAttribute('data-readme-mode');
        switchReadmeMode(mode);
      });
    });
  });
})();