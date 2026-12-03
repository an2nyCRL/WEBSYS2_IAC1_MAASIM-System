@props(['title', 'description' => null, 'eyebrow' => 'Workspace'])
<header class="page-heading">
    <div>
        <div class="eyebrow">{{ $eyebrow }}</div>
        <h1>{{ $title }}</h1>
        @if($description)<p>{{ $description }}</p>@endif
    </div>
    @if(!$slot->isEmpty())<div class="page-heading-actions">{{ $slot }}</div>@endif
</header>
