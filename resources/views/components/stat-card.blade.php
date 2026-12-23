@props([
    'label',
    'value',
    'icon' => 'file-earmark-text',
    'tone' => 'sky',
    'hint' => null,
    'hintIcon' => null,
    'href' => null,
])

@php
    $isi = '
        <div class="card stat-card">
            <div class="card-body">
                <div class="min-w-0">
                    <p class="stat-label">' . e($label) . '</p>
                    <p class="stat-value">' . e($value) . '</p>' .
                    ($hint
                        ? '<p class="stat-label stat-hint">' . ($hintIcon ? '<i class="bi bi-' . e($hintIcon) . ' me-1"></i>' : '') . e($hint) . '</p>'
                        : '') . '
                </div>
                <span class="stat-icon stat-icon-' . e($tone) . '"><i class="bi bi-' . e($icon) . '"></i></span>
            </div>
        </div>';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['stat-link', 'sigap-stat-link']) }}>{!! $isi !!}</a>
@else
    <div {{ $attributes->class(['sigap-stat-link']) }}>{!! $isi !!}</div>
@endif
