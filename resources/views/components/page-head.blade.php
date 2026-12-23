@props(['title', 'subtitle' => null])

<div {{ $attributes->class(['page-head', 'sigap-page-head']) }}>
    <div class="sigap-page-head-text">
        <h1 class="page-head-title">{{ $title }}</h1>
        @if ($subtitle)
            <p class="page-head-sub">{{ $subtitle }}</p>
        @endif
    </div>

    @if (! $slot->isEmpty())
        <div class="sigap-page-head-actions">{{ $slot }}</div>
    @endif
</div>
