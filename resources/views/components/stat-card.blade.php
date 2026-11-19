@props(['label', 'value' => 0, 'hint' => '', 'icon' => 'folder'])
<div class="stat-card"><div class="stat-top"><span class="stat-label">{{ $label }}</span><span class="stat-icon"><x-icon :name="$icon" /></span></div><div class="stat-number">{{ number_format($value) }}</div><p class="stat-hint">{{ $hint }}</p></div>
