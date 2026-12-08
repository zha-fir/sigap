<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        .sidebar-aside {
            width: 265px;
            min-height: 100vh;
            background: #0f172a;
        }
        .sidebar-nav .nav-link {
            color: #cbd5e1;
            border-radius: 10px;
            padding: 0.6rem 0.85rem;
            font-size: 0.925rem;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .sidebar-nav .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }
        .sidebar-nav .nav-link.active {
            background-color: #0d9488;
            color: #ffffff;
            font-weight: 600;
        }
        .sidebar-nav .nav-link .chevron-icon {
            transition: transform 0.2s ease;
        }
        .sidebar-nav .nav-link[aria-expanded="true"] .chevron-icon {
            transform: rotate(180deg);
        }
        .sidebar-submenu {
            margin-left: 0.85rem;
            padding-left: 0.65rem;
            border-left: 1px solid rgba(148, 163, 184, 0.25);
        }
        .sidebar-submenu .nav-link {
            padding: 0.45rem 0.7rem;
            font-size: 0.84rem;
            line-height: 1.35;
            color: #94a3b8;
            border-radius: 8px;
        }
        .sidebar-submenu .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.06);
            color: #f8fafc;
        }
        .sidebar-submenu .nav-link.submenu-active {
            background-color: rgba(13, 148, 136, 0.2);
            color: #5eead4;
            font-weight: 600;
        }
        .tabel-anggota {
            border-collapse: collapse;
            width: 100%;
            margin: 12px 0;
        }
        .tabel-anggota th,
        .tabel-anggota td {
            border: 1px solid #cbd5e1;
            padding: 6px 10px;
        }
        .tabel-anggota th {
            background-color: #f8fafc;
        }
        html, body { height: 100%; }
        body { overflow: hidden; }   /* halaman tidak ikut scroll */

        .app-wrapper { display: flex; height: 100vh; }

        .app-sidebar { width: 240px; flex-shrink: 0; height: 100vh; overflow-y: auto; }

        .app-content { flex: 1; display: flex; flex-direction: column; min-width: 0; height: 100vh; }
        .app-topbar  { flex-shrink: 0; }
        .app-main    { flex: 1; overflow-y: auto; min-height: 0; }
        .sidebar {
            width: 230px;
        }
    </style>
</head>
<body class="bg-light">
    <div class="app-wrapper">

        {{-- SIDEBAR (menu di kiri) --}}
        <aside class="app-sidebar bg-dark text-white p-3"
               style="width: 240px; min-width: 240px; min-height: 100vh;">
            <div class="fs-5 fw-bold mb-4 pb-2 border-bottom">
                <i class="bi bi-envelope-paper me-3"></i>SIGAP
            </div>
            @include('layouts.sidebar.' . auth()->user()->role->value)
        </aside>

        {{-- KONTEN (kanan) --}}
        <div class="app-content">

            {{-- Bagian atas: nama pengguna + tombol keluar --}}
            <nav class="app-topbar navbar bg-white border-bottom px-3">
                <span class="ms-auto me-3">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small class="text-muted">({{ auth()->user()->role->label() }})</small>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-danger">Keluar</button>
                </form>
            </nav>

            {{-- Isi halaman --}}
            <main class="app-main p-4">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                var input = document.querySelector(tombol.dataset.togglePassword);
                var ikon  = tombol.querySelector('i');
                var tampil = input.type === 'password';

                input.type = tampil ? 'text' : 'password';
                ikon.className = tampil ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        });
    </script>
</body>
</html>
