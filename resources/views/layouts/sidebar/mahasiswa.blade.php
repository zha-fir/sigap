@php
    $notif = \App\Http\Controllers\Mahasiswa\NotifikasiController::ringkasan();
    $statusDibuka = request()->routeIs('mahasiswa.notifikasi.*');
    $warnaTerang = [];
@endphp

<ul class="nav nav-pills flex-column gap-1">
    <li class="nav-item">
        <a class="nav-link text-white" href="{{ route('mahasiswa.dashboard') }}">
            <i class="bi bi-speedometer2 me-2"></i>Dashboard
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link text-white" href="{{ route('mahasiswa.pengajuan.index') }}">
            <i class="bi bi-envelope-paper me-2"></i>Daftar Pengajuan
        </a>
    </li>

    <li class="nav-item">
        <a href="#statusMahasiswa"
           class="nav-link text-white d-flex align-items-center justify-content-between gap-1"
           data-bs-toggle="collapse" role="button"
           aria-expanded="{{ $statusDibuka ? 'true' : 'false' }}" aria-controls="statusMahasiswa">
            <span class="d-inline-flex align-items-center text-nowrap" style="font-size:0.85rem;min-width:0;">
                <i class="bi bi-bell me-2 flex-shrink-0"></i>Notifikasi
            </span>
            <span class="d-inline-flex align-items-center gap-2 flex-shrink-0">
                @if ($notif['total'] > 0)
                    <span class="badge rounded-pill text-bg-danger" style="font-size:0.7rem;">{{ $notif['total'] }}</span>
                @endif
                <i class="bi bi-chevron-down small"></i>
            </span>
        </a>

        <div class="collapse {{ $statusDibuka ? 'show' : '' }}" id="statusMahasiswa">
            <div class="px-2 py-2">
                <a href="{{ route('mahasiswa.notifikasi.index') }}"
                   class="nav-link text-white px-2 py-2" style="font-size:0.78rem;">
                    Semua notifikasi
                </a>

                @foreach ($notif['per_status'] as $item)
                    @php $warna = $warnaTerang[$item['status']->badge()] ?? $item['status']->badge(); @endphp
                    <a href="{{ route('mahasiswa.notifikasi.index', ['status' => $item['status']->value]) }}"
                       class="nav-link text-white d-flex justify-content-between align-items-center gap-2 px-2 py-2"
                       style="font-size:0.78rem;">
                        <span class="d-inline-flex align-items-center gap-2 text-truncate">
                            <span class="rounded-circle bg-{{ $warna }} flex-shrink-0"
                                  style="width:7px;height:7px;{{ $warna === 'dark' ? 'background-color:#000 !important;' : '' }}"></span>
                            <span class="text-truncate">{{ $item['status']->label() }}</span>
                        </span>
                        @if ($item['jumlah'] > 0)
                            <span class="badge rounded-pill text-bg-{{ $warna }}"
                                  style="{{ $warna === 'dark' ? 'background-color:#000 !important;' : '' }}">{{ $item['jumlah'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </li>

    <li class="nav-item">
        <a class="nav-link text-white" href="{{ route('mahasiswa.profil.edit') }}">
            <i class="bi bi-person-circle me-2"></i>Profil
        </a>
    </li>
</ul>