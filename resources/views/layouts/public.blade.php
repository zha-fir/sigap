<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | SIGAP UNG</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/sigap.css') }}" rel="stylesheet">
    @stack('styles')
</head>

<body class="public-body">

    <header class="public-header">
        <div class="container py-2 d-flex justify-content-between align-items-center gap-3">
            <a href="{{ route('login') }}" class="public-brand">
                <img src="/images/logo-ung.png" alt="Logo Universitas Negeri Gorontalo">
                <span class="public-brand-name">
                    <span class="public-brand-title">SIGAP</span>
                    <span class="public-brand-sub">Universitas Negeri Gorontalo</span>
                </span>
            </a>

            <div class="d-flex align-items-center gap-2">
                @if (request()->routeIs('login'))
                    <a href="{{ route('register') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-person-plus"></i>Daftar
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-box-arrow-in-right"></i>Masuk
                    </a>
                @endif
            </div>
        </div>
    </header>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <footer class="public-footer">
        <div
            class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-1 text-center text-md-start">
            <span><strong>SIGAP</strong> &middot; Sistem Informasi Gerbang Akademik Persuratan</span>
            <span>
                &copy; {{ now()->year }}
                <a href="https://zha-fir.github.io/Kontributor-SIGAP/" target="_blank" rel="noopener noreferrer">Tim
                    SIGAP</a>
                &middot; Sistem Informasi, Fakultas Teknik, Universitas Negeri Gorontalo
            </span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/sigap.js') }}"></script>
    @stack('scripts')
</body>

</html>
