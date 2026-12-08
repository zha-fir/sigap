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

@php
    $notif = \App\Http\Controllers\Mahasiswa\NotifikasiController::ringkasan();
@endphp
<li class="nav-item">
    <a class="nav-link text-white d-flex justify-content-between align-items-center"
       href="{{ route('mahasiswa.notifikasi.index') }}">
        <span><i class="bi bi-bell me-2"></i>Notifikasi</span>
        @if ($notif['jumlah'] > 0)
            <span class="badge rounded-pill text-bg-{{ $notif['warna'] }}">{{ $notif['jumlah'] }}</span>
        @endif
    </a>
</li>
</ul>