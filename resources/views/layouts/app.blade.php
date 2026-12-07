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
    </style>
</head>
<body class="bg-light">
    <div class="d-flex">

        {{-- SIDEBAR (menu di kiri) --}}
        <aside class="sidebar-aside text-white p-3 flex-shrink-0">
            <div class="d-flex align-items-center gap-2 fs-5 fw-bold mb-4 pb-3 border-bottom border-secondary border-opacity-50 px-1">
                <i class="bi bi-envelope-paper" style="color: #5eead4;"></i>
                <span>CAMPUSIGN</span>
            </div>
            @include('layouts.sidebar.' . auth()->user()->role->value)
        </aside>

        {{-- KONTEN (kanan) --}}
        <div class="flex-grow-1 min-w-0">

            {{-- Bagian atas: nama pengguna + tombol keluar --}}
            <nav class="navbar bg-white border-bottom px-3">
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
            <main class="p-4">
                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>