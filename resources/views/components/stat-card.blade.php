@props(['label', 'value' => 0, 'hint' => '', 'icon' => 'folder', 'href' => null])
@if($href)
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'stat-card']) }}>
@else
<div {{ $attributes->merge(['class' => 'stat-card']) }}>
@endif
    <div class="stat-top"><span class="stat-label">{{ $label }}</span><span class="stat-icon"><x-icon :name="$icon"/></span></div>
    <div class="stat-number">{{ number_format($value) }}</div>
    @if($hint)<p class="stat-hint">{{ $hint }}</p>@endif
@if($href)</a>@else</div>@endif
