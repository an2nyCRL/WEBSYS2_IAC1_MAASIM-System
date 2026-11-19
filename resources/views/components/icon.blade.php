@props(['name' => 'grid'])
@php
$paths = [
 'grid'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
 'folder'=>'M3 7V5a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7z',
 'image'=>'M4 3h16a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z M3 16l6-6 5 5 3-3 4 4 M16 7h.01',
 'upload'=>'M12 16V3 M7 8l5-5 5 5 M4 15v5a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-5',
 'download'=>'M12 3v13 M7 11l5 5 5-5 M4 15v5a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-5',
 'check'=>'M5 12l4 4L19 6',
 'review'=>'M9 3h6v4H9z M9 5H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3 M8 13l3 3 5-6',
 'users'=>'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M22 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75',
 'building'=>'M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16 M16 9h3a1 1 0 0 1 1 1v11 M2 21h20 M8 7h4 M8 11h4 M8 15h4 M8 21v-3h4v3',
 'brand'=>'M12 3l9 5v8l-9 5-9-5V8z M3 8l9 5 9-5 M12 13v8 M7.5 5.5l9 5',
 'tag'=>'M3 3h7l11 11-7 7L3 10V3z M7 7h.01',
 'chart'=>'M3 3v18h18 M7 16v-4 M12 16V7 M17 16v-7',
 'key'=>'M15 3a6 6 0 1 0 0 12 6 6 0 0 0 0-12z M10.7 13.3L3 21 M3 17l4 4 M6 14l4 4 M16 7h.01',
 'logout'=>'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4 M16 17l5-5-5-5 M21 12H9',
 'search'=>'M10.5 3a7.5 7.5 0 1 0 0 15 7.5 7.5 0 0 0 0-15z M16 16l5 5',
 'lock'=>'M6 10h12a2 2 0 0 1 2 2v8a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-8a2 2 0 0 1 2-2z M8 10V6a4 4 0 0 1 8 0v4 M12 14v3',
 'plus'=>'M12 5v14 M5 12h14',
 'arrow'=>'M4 12h16 M14 6l6 6-6 6',
 'back'=>'M20 12H4 M10 6l-6 6 6 6',
 'chevron'=>'M9 5l7 7-7 7',
 'clock'=>'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z M12 7v5l3 2',
 'file'=>'M14 2H5a1 1 0 0 0-1 1v18a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V8l-6-6z M14 2v6h6 M8 13h8 M8 17h5',
 'video'=>'M3 5h13a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z M17 9l5-3v12l-5-3',
 'eye'=>'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z',
 'edit'=>'M16 3l5 5 M3 21l5-1L21 7a2 2 0 0 0-4-4L4 16l-1 5z',
 'archive'=>'M3 3h18v5H3z M5 8v13h14V8 M10 12h4',
 'restore'=>'M3 10a9 9 0 1 1 1 8 M3 4v6h6',
 'info'=>'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z M12 11v6 M12 7h.01',
 'close'=>'M6 6l12 12 M6 18L18 6',
 'menu'=>'M3 6h18 M3 12h18 M3 18h18',
 'shield'=>'M12 2l8 4v6c0 5-8 10-8 10S4 17 4 12V6l8-4z M8 12l3 3 5-6',
 'spark'=>'M12 2l2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5L12 2z',
];
@endphp
<svg {{ $attributes->merge(['class' => 'icon', 'aria-hidden' => 'true']) }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $paths[$name] ?? $paths['grid'] }}" /></svg>

