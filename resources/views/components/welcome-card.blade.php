@php
    $pengguna = auth()->user();
    $sekarang = now('Asia/Makassar');
    $jam = (int) $sekarang->format('H');

    $sapaan = match (true) {
        $jam >= 4 && $jam < 11 => 'Selamat pagi',
        $jam >= 11 && $jam < 15 => 'Selamat siang',
        $jam >= 15 && $jam < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };

    $tanggal = $sekarang->locale('id')->translatedFormat('l, j F Y');
    $mahasiswa = $pengguna->role === \App\RoleUser::Mahasiswa ? $pengguna->mahasiswa : null;
@endphp

<section class="welcome-card" aria-label="Kartu sambutan">
    <div class="welcome-accent" aria-hidden="true"></div>
    <div class="welcome-body">
        <div class="welcome-pattern" aria-hidden="true"></div>

        <span class="welcome-eyebrow">
            <i class="bi bi-mortarboard"></i> SIGAP &middot; Universitas Negeri Gorontalo
        </span>

        <p class="welcome-greeting">{{ $sapaan }},</p>
        <h2 class="welcome-name">{{ $pengguna->name }}</h2>

        <div class="welcome-meta">
            <span class="welcome-meta-item">
                <i class="bi bi-person-badge"></i>
                <strong>{{ $pengguna->role->label() }}</strong>
            </span>

            @if ($mahasiswa)
                @if ($mahasiswa->nim)
                    <span class="welcome-meta-item">
                        <i class="bi bi-person-vcard"></i>
                        NIM <strong>{{ $mahasiswa->nim }}</strong>
                    </span>
                @endif
                @if ($mahasiswa->programStudi)
                    <span class="welcome-meta-item">
                        <i class="bi bi-book"></i>
                        <strong>{{ $mahasiswa->programStudi->nama }}</strong>
                    </span>
                @endif
            @endif

            <span class="welcome-meta-item">
                <i class="bi bi-calendar3"></i>
                {{ $tanggal }}
            </span>
        </div>
    </div>
</section>
