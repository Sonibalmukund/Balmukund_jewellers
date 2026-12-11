@props(['label', 'value', 'icon', 'tone' => 'gold', 'meta' => null])

<article {{ $attributes->class(['stat-card', 'stat-card-'.$tone]) }}>
    <div class="stat-icon"><x-ui.icon :name="$icon" /></div>
    <div class="stat-content">
        <span class="stat-label">{{ $label }}</span>
        <strong class="stat-value">{{ $value }}</strong>
        @if ($meta)<small class="stat-meta">{{ $meta }}</small>@endif
    </div>
</article>
