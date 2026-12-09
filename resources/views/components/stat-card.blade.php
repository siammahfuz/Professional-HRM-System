@props([
    'label',
    'value',
    'icon' => 'fa-solid fa-chart-simple',
    'color' => '#2563eb',
    'hint' => null,
    'trend' => null,
    'trendUp' => true,
    'href' => null,
])

<div class="stat-card" style="--stat-color: {{ $color }}">
    <div class="stat-top">
        <div>
            <div class="stat-label">{{ $label }}</div>
            <div class="stat-value">{{ $value }}</div>
        </div>
        <span class="stat-icon"><i class="{{ $icon }}"></i></span>
    </div>
    @if ($hint || $trend)
        <div class="stat-trend">
            @if ($trend)
                <span class="{{ $trendUp ? 'up' : 'down' }}">
                    <i class="fa-solid fa-arrow-{{ $trendUp ? 'up' : 'down' }}-long"></i> {{ $trend }}
                </span>
            @endif
            @if ($hint)
                <span>{{ $hint }}</span>
            @endif
        </div>
    @endif
    @if ($href)
        <a href="{{ $href }}" class="stretched-link" aria-label="{{ $label }}"></a>
    @endif
</div>
