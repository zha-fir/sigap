<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --brand: #0b4f7c; }
        .text-brand { color: var(--brand); }
        .btn-brand { background: var(--brand); border-color: var(--brand); color: #fff; }
        .btn-brand:hover { background: #083a5c; border-color: #083a5c; color: #fff; }
    </style>
    @stack('styles')
</head>
<body class="bg-light d-flex flex-column min-vh-100">

    <header class="bg-white border-bottom position-sticky top-0 z-3">
        <div class="container py-2 d-flex justify-content-between align-items-center">
            <a href="{{ route('login') }}" class="d-flex align-items-center gap-2 text-decoration-none fw-bold text-brand">
                <img src="/images/logo-ung.png" alt="Logo UNG" width="36" height="36">
                <span>{{ config('app.name') }}</span>
            </a>

            @if (request()->routeIs('login'))
                <a href="{{ route('register') }}" class="btn btn-outline-secondary btn-sm">Daftar</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm">Masuk</a>
            @endif
        </div>
    </header>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <footer class="bg-white border-top small text-muted text-center py-3">
        Jurusan Teknik Informatika, Fakultas Teknik, Universitas Negeri Gorontalo<br>
        Telp. (0435) 821152 &middot; www.ft.ung.ac.id
    </footer>

    <script>
        // Tombol mata pada kolom password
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