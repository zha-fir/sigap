@props(['title', 'icon' => null, 'iconTone' => 'primary'])

<section {{ $attributes->class(['card', 'sigap-panel']) }}>
    <div class="card-header sigap-panel-head">
        <span class="sigap-panel-title">
            @if ($icon)
                <i class="bi bi-{{ $icon }} text-{{ $iconTone }}"></i>
            @endif
            <span>{{ $title }}</span>
        </span>

        @isset($actions)
            <div class="sigap-panel-actions">{{ $actions }}</div>
        @endisset
    </div>

    {{ $slot }}
</section>
