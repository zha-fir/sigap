/* SIGAP — interaksi layout: sidebar, drawer mobile, tooltip, password, loading. */
(function () {
    'use strict';

    var shell = document.getElementById('appShell');
    if (!shell) return;

    var STORAGE_KEY = 'sigap-sidebar-collapsed';
    var desktopQuery = window.matchMedia('(min-width: 992px)');

    function isDesktop() {
        return desktopQuery.matches;
    }

    function applyCollapsed(collapsed) {
        if (!isDesktop()) {
            shell.classList.remove('is-collapsed');
            return;
        }
        shell.classList.toggle('is-collapsed', collapsed);
    }

    // Pulihkan status collapse dari penyimpanan lokal (hanya desktop).
    try {
        applyCollapsed(localStorage.getItem(STORAGE_KEY) === '1');
    } catch (e) {
        applyCollapsed(false);
    }

    desktopQuery.addEventListener('change', function () {
        if (isDesktop()) {
            shell.classList.remove('sidebar-open');
            try {
                applyCollapsed(localStorage.getItem(STORAGE_KEY) === '1');
            } catch (e) {
                applyCollapsed(false);
            }
        } else {
            shell.classList.remove('is-collapsed');
        }
    });

    function toggleSidebar() {
        if (isDesktop()) {
            var next = !shell.classList.contains('is-collapsed');
            applyCollapsed(next);
            try {
                localStorage.setItem(STORAGE_KEY, next ? '1' : '0');
            } catch (e) {}
        } else {
            shell.classList.toggle('sidebar-open');
        }
    }

    function closeDrawer() {
        shell.classList.remove('sidebar-open');
    }

    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
        btn.addEventListener('click', toggleSidebar);
    });

    var backdrop = document.getElementById('sidebarBackdrop');
    if (backdrop) backdrop.addEventListener('click', closeDrawer);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeDrawer();
    });

    // Tooltip untuk ikon sidebar saat collapsed.
    var tooltip = null;
    function hideTooltip() {
        if (tooltip) tooltip.classList.remove('is-visible');
    }
    document.querySelectorAll('.sigap-nav-link[data-tooltip]').forEach(function (link) {
        link.addEventListener('mouseenter', function () {
            if (!isDesktop() || !shell.classList.contains('is-collapsed')) return;
            if (!tooltip) {
                tooltip = document.createElement('div');
                tooltip.className = 'sigap-tooltip';
                document.body.appendChild(tooltip);
            }
            tooltip.textContent = link.getAttribute('data-tooltip');
            var rect = link.getBoundingClientRect();
            tooltip.style.left = (rect.right + 10) + 'px';
            tooltip.style.top = (rect.top + rect.height / 2) + 'px';
            tooltip.classList.add('is-visible');
        });
        link.addEventListener('mouseleave', hideTooltip);
        link.addEventListener('click', hideTooltip);
    });

    // Tampil/sembunyikan password (mekanisme lama dipertahankan).
    document.querySelectorAll('[data-toggle-password]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var input = document.querySelector(tombol.dataset.togglePassword);
            if (!input) return;
            var ikon = tombol.querySelector('i');
            var tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            if (ikon) ikon.className = tampil ? 'bi bi-eye-slash' : 'bi bi-eye';
            tombol.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });

    // Indikator proses pada form (tombol berstatus loading).
    document.querySelectorAll('form[data-loading]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = form.querySelector('[type="submit"]');
            if (!btn || btn.disabled) return;
            btn.classList.add('is-loading');
            btn.disabled = true;
        });
    });
})();
