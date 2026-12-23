@props(['icon' => 'inbox', 'title' => null])

<div {{ $attributes->class(['empty-state', 'sigap-empty']) }}>
    <i class="bi bi-{{ $icon }}"></i>
    @if ($title)
        <div class="sigap-empty-title">{{ $title }}</div>
    @endif
    @if (! $slot->isEmpty())
        <div class="sigap-empty-text">{{ $slot }}</div>
    @endif
</div>
