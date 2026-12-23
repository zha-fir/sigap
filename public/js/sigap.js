/* SIGAP — interaksi layout: sidebar, drawer mobile, tooltip, password, loading. */
(function () {
    'use strict';

    var shell = document.getElementById('appShell');

    // Tampil/sembunyikan password (dipakai halaman login, daftar, dan profil).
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

    // Semua logika sidebar hanya berjalan di halaman dengan layout aplikasi.
    if (!shell) return;

    var STORAGE_KEY = 'sigap-sidebar-collapsed';
    var desktopQuery = window.matchMedia('(min-width: 992px)');

    function isDesktop() {
        return desktopQuery.matches;
    }

    function applyCollapsed(collapsed) {
        if (!isDesktop()) {
            shell.classList.remove('is-collapsed');
            syncToggleAria();
            return;
        }
        shell.classList.toggle('is-collapsed', collapsed);
        syncToggleAria();
    }

    function isSidebarExpanded() {
        return isDesktop()
            ? !shell.classList.contains('is-collapsed')
            : shell.classList.contains('sidebar-open');
    }

    function syncToggleAria() {
        var expanded = isSidebarExpanded() ? 'true' : 'false';
        document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
            btn.setAttribute('aria-expanded', expanded);
        });
    }

    function saveCollapsed(collapsed) {
        try {
            localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
        } catch (e) {}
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
        syncToggleAria();
        hideTooltip();
    });

    function toggleSidebar() {
        if (isDesktop()) {
            var next = !shell.classList.contains('is-collapsed');
            applyCollapsed(next);
            saveCollapsed(next);
        } else {
            shell.classList.toggle('sidebar-open');
            syncToggleAria();
        }
        hideTooltip();
    }

    function closeDrawer() {
        var wasOpen = shell.classList.contains('sidebar-open');
        shell.classList.remove('sidebar-open');
        syncToggleAria();
        if (wasOpen && !isDesktop()) {
            var opener = document.querySelector('.app-topbar [data-sidebar-toggle]');
            if (opener) opener.focus();
        }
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
    function showTooltip(link) {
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
    }

    document.querySelectorAll('.sigap-nav-link[data-tooltip]').forEach(function (link) {
        link.addEventListener('mouseenter', function () { showTooltip(link); });
        link.addEventListener('focus', function () { showTooltip(link); });
        link.addEventListener('mouseleave', hideTooltip);
        link.addEventListener('blur', hideTooltip);
        link.addEventListener('click', hideTooltip);
    });

    // Saat sidebar diperkecil, klik menu induk membuka sidebar dulu agar submenu terlihat.
    document.querySelectorAll('.sigap-nav-link[data-bs-toggle="collapse"]').forEach(function (link) {
        link.addEventListener('click', function () {
            if (isDesktop() && shell.classList.contains('is-collapsed')) {
                applyCollapsed(false);
                saveCollapsed(false);
            }
        });
    });

    var sidebarScroll = shell.querySelector('.sidebar-scroll');
    if (sidebarScroll) sidebarScroll.addEventListener('scroll', hideTooltip);
})();
