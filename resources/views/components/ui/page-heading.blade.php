@props(['title', 'subtitle' => null, 'kicker' => null])

<section {{ $attributes->class(['page-heading']) }}>
    <div>
        @if ($kicker)<span class="section-kicker">{{ $kicker }}</span>@endif
        <h2>{{ $title }}</h2>
        @if ($subtitle)<p>{{ $subtitle }}</p>@endif
    </div>
    @if (isset($actions))<div class="page-actions">{{ $actions }}</div>@endif
</section>
