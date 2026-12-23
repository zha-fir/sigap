@props([
    'total' => 0,
    'label' => 'Pusat notifikasi',
    'badge' => null,
    'menu' => '',
])

@php
    $jumlah = max(0, (int) $total);
@endphp

<div class="dropdown topbar-bell">
    <button type="button" class="topbar-icon-btn" data-bs-toggle="dropdown"
            data-bs-popper-config='{"strategy":"fixed"}'
            aria-expanded="false" aria-label="{{ $label }}" title="{{ $label }}">
        <i class="bi bi-bell"></i>
        <span @if ($badge) id="{{ $badge }}" @endif
              class="topbar-bell-badge {{ $jumlah > 0 ? '' : 'd-none' }}"
              aria-hidden="true">{{ $jumlah > 99 ? '99+' : $jumlah }}</span>
    </button>
    <div class="dropdown-menu dropdown-menu-end sigap-dropdown-notif {{ $menu }}">
        {{ $slot }}
    </div>
</div>
