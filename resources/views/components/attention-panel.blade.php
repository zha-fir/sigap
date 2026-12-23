@props(['tone' => 'warning', 'icon' => 'exclamation-triangle-fill', 'title' => null])

@php
    $iconTone = match ($tone) {
        'success' => 'green',
        'danger' => 'red',
        default => 'amber',
    };
@endphp

<div {{ $attributes->class(['sigap-attention', 'sigap-attention-' . $tone]) }} role="{{ $tone === 'success' ? 'status' : 'alert' }}">
    <span class="stat-icon stat-icon-{{ $iconTone }}"><i class="bi bi-{{ $icon }}"></i></span>

    <div class="sigap-attention-body">
        @if ($title)
            <div class="sigap-attention-title">{{ $title }}</div>
        @endif
        {{ $slot }}
    </div>

    @isset($actions)
        <div class="sigap-attention-actions">{{ $actions }}</div>
    @endisset
</div>
