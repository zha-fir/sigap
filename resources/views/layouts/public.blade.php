<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --brand: #0b4f7c; --brand-dark: #083a5c; --accent: #1aa5e0; }

        html { scroll-behavior: smooth; }
        body {
            min-height: 100vh; display: flex; flex-direction: column;
            background: linear-gradient(160deg, #e8f4fd 0%, #cfe8fa 55%, #e9eef3 100%);
        }
        main { flex: 1; }
        section[id] { scroll-margin-top: 80px; }   /* agar judul tidak tertutup navbar saat digulir */

        .navbar-public { background: rgba(255, 255, 255, .92); backdrop-filter: blur(6px);
                         box-shadow: 0 1px 8px rgba(11, 79, 124, .08); }
        .navbar-public .nav-link { color: #31495c; font-weight: 500; }
        .navbar-public .nav-link:hover { color: var(--brand); }

        .text-brand  { color: var(--brand); }
        .text-accent { color: var(--accent); }

        .btn-brand { background: var(--brand); border-color: var(--brand); color: #fff; }
        .btn-brand:hover, .btn-brand:focus { background: var(--brand-dark); border-color: var(--brand-dark); color: #fff; }
        .btn-outline-brand { color: var(--brand); border-color: var(--brand); background: #fff; }
        .btn-outline-brand:hover { background: var(--brand); color: #fff; }

        .hero-title { font-weight: 800; line-height: 1.15; font-size: clamp(1.8rem, 4.5vw, 3rem); }
        .hero-title-sm { font-size: clamp(1.5rem, 3.5vw, 2.2rem); }
        .hero-underline { width: min(100%, 360px); height: 14px; }

        .auth-card { border: 0; border-radius: 1rem; box-shadow: 0 10px 30px rgba(11, 79, 124, .15); }
        .info-card { border: 0; border-radius: .9rem; box-shadow: 0 4px 16px rgba(11, 79, 124, .08); }

        .divider { display: flex; align-items: center; gap: .75rem; color: #8a9aa8; font-size: .85rem; }
        .divider::before, .divider::after { content: ""; flex: 1; border-top: 1px solid #d5dee6; }

        .step-number { width: 40px; height: 40px; border-radius: 50%; background: var(--brand); color: #fff;
                       display: inline-flex; align-items: center; justify-content: center; font-weight: 700; }
    </style>
    @stack('styles')
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-public sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-brand" href="{{ route('login') }}">
                <img src="/images/logo-ung.png" alt="Logo UNG" width="40" height="40">
                <span>{{ config('app.name') }}</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPublik"
                    aria-controls="menuPublik" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menuPublik">
                <ul class="navbar-nav mx-lg-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}#alur">Alur Pengajuan</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}#jenis-surat">Jenis Surat</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}#layanan">Layanan</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}#bantuan">Bantuan</a></li>
                </ul>
                <div class="d-flex gap-2">
                    <a href="{{ route('login') }}" class="btn btn-outline-brand btn-sm px-3">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-brand btn-sm px-3">Daftar</a>
                </div>
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

    <footer class="bg-dark text-white-50 small py-4 mt-5">
        <div class="container">
            <div class="row g-3">
                <div class="col-md-7">
                    <div class="text-white fw-semibold">Jurusan Teknik Informatika</div>
                    Fakultas Teknik, Universitas Negeri Gorontalo<br>
                    Jalan B.J. Habibie Desa Moutong, Kec. Tilongkabila, Kab. Bone Bolango
                </div>
                <div class="col-md-5 text-md-end">
                    Telp. (0435) 821152 &middot; Fax. (0435) 821752<br>
                    <a href="https://www.ft.ung.ac.id" target="_blank" rel="noopener" class="text-white-50">www.ft.ung.ac.id</a>
                </div>
            </div>
            <hr class="border-secondary">
            <div class="text-center">&copy; {{ date('Y') }} {{ config('app.name') }}</div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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
    @stack('scripts')
</body>
</html>