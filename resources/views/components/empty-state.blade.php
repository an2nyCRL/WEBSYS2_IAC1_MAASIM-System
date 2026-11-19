@props(['title' => 'Nothing here yet', 'description' => 'New items will appear here.', 'icon' => 'folder'])
<div {{ $attributes->merge(['class'=>'empty-state']) }}><div class="empty-state-icon"><x-icon :name="$icon" /></div><h3>{{ $title }}</h3><p>{{ $description }}</p>@if(!$slot->isEmpty())<div class="mt-5">{{ $slot }}</div>@endif</div>
