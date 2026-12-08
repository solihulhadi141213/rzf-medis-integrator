// Mengelola navigasi, formulir setup, dokumentasi, dan modal kredensial satu kali.
(function () {
    'use strict';

    // Buka dan tutup navigasi pada layar kecil.
    var menuButton = document.querySelector('.menu-toggle');
    var navigation = document.getElementById('primary-nav');
    if (menuButton && navigation) {
        menuButton.addEventListener('click', function () {
            var isOpen = navigation.classList.toggle('is-open');
            menuButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        navigation.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                navigation.classList.remove('is-open');
                menuButton.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // Menandai tautan navigasi berdasarkan section yang sedang memenuhi area tampilan.
    var sectionLinks = Array.prototype.slice.call(document.querySelectorAll('.primary-nav a[href^="#"]'));
    var pageSections = sectionLinks.map(function (link) {
        return document.querySelector(link.getAttribute('href'));
    }).filter(Boolean);
    function updateCurrentSection() {
        if (pageSections.length === 0) return;
        var header = document.querySelector('.site-header');
        var marker = (header ? header.getBoundingClientRect().height : 0) + 18;
        var currentSection = pageSections[0];

        pageSections.forEach(function (section) {
            if (section.getBoundingClientRect().top <= marker) currentSection = section;
        });

        if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) {
            currentSection = pageSections[pageSections.length - 1];
        }

        sectionLinks.forEach(function (link) {
            var isCurrent = link.getAttribute('href') === '#' + currentSection.id;
            if (isCurrent) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }
    window.addEventListener('scroll', updateCurrentSection, { passive: true });
    window.addEventListener('resize', updateCurrentSection);
    window.addEventListener('hashchange', updateCurrentSection);
    updateCurrentSection();

    // Membuat nilai acak untuk Client ID dan Client Key.
    var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    function generateRandomString(length) {
        var result = '';
        if (window.crypto && window.crypto.getRandomValues) {
            var bytes = new Uint32Array(length);
            window.crypto.getRandomValues(bytes);
            for (var i = 0; i < length; i++) {
                result += chars.charAt(bytes[i] % chars.length);
            }
            return result;
        }
        for (var j = 0; j < length; j++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return result;
    }
    document.querySelectorAll('[data-generate-target]').forEach(function (button) {
        button.addEventListener('click', function () {
            var target = document.getElementById(button.getAttribute('data-generate-target'));
            if (!target) return;
            var prefix = button.getAttribute('data-generate-prefix') || '';
            var length = parseInt(button.getAttribute('data-generate-length') || '16', 10);
            target.value = prefix + generateRandomString(length);
            if (target.type === 'password') target.type = 'text';
        });
    });

    // Menampilkan atau menyembunyikan nilai password pada form.
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var target = document.getElementById(button.getAttribute('data-toggle-password'));
            if (target) target.type = target.type === 'password' ? 'text' : 'password';
        });
    });
    document.querySelectorAll('[data-show-passwords]').forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            checkbox.getAttribute('data-show-passwords').split(',').forEach(function (id) {
                var input = document.getElementById(id.trim());
                if (input) input.type = checkbox.checked ? 'text' : 'password';
            });
        });
    });

    // Tampilkan indikator proses setelah validasi browser dan submit form.
    document.querySelectorAll('[data-loading-form]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var button = form.querySelector('button[type="submit"]');
            if (!button) return;
            button.classList.add('is-loading');
            button.disabled = true;
            var label = button.querySelector('.button-label');
            if (label) label.textContent = 'Memproses…';
        });
    });

    // Beralih antara preview README dan isi Markdown mentah.
    var readmeButtons = document.querySelectorAll('[data-readme-mode]');
    readmeButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var mode = button.getAttribute('data-readme-mode');
            document.querySelectorAll('[data-readme-panel]').forEach(function (panel) {
                panel.hidden = panel.getAttribute('data-readme-panel') !== mode;
            });
            readmeButtons.forEach(function (item) {
                var selected = item === button;
                item.classList.toggle('is-active', selected);
                item.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });
        });
    });

    // Menyalin Client ID atau Client Key dari modal satu kali.
    document.querySelectorAll('[data-copy-target]').forEach(function (button) {
        button.addEventListener('click', async function () {
            var target = document.getElementById(button.getAttribute('data-copy-target'));
            if (!target) return;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(target.value);
                } else {
                    target.focus();
                    target.select();
                    document.execCommand('copy');
                }
                button.textContent = 'Tersalin';
            } catch (error) {
                target.focus();
                target.select();
                button.textContent = 'Pilih untuk menyalin';
            }
        });
    });

    // Menghapus Client Key dari DOM ketika modal ditutup.
    var modal = document.getElementById('api-key-modal');
    if (modal) {
        document.body.classList.add('modal-open');
        var closeModal = function () {
            modal.querySelectorAll('input').forEach(function (input) { input.value = ''; });
            modal.remove();
            document.body.classList.remove('modal-open');
        };
        modal.querySelectorAll('[data-close-modal]').forEach(function (button) {
            button.addEventListener('click', closeModal);
        });
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && document.body.contains(modal)) closeModal();
        });
        var closeButton = modal.querySelector('[data-close-modal]');
        if (closeButton) closeButton.focus();
    }
})();
