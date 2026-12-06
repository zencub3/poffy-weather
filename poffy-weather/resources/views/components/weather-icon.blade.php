@props(['name' => 'sun'])
<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@if ($name === 'rain')
<path d="M6 15a5 5 0 1 1 1-9 6 6 0 0 1 11 3 3 3 0 0 1 0 6M8 18l-1 3m6-3-1 3m6-3-1 3"/>
@elseif ($name === 'wind')
<path d="M3 8h11a3 3 0 1 0-3-3M3 12h15a3 3 0 1 1-3 3M3 17h5a2 2 0 1 1-2 2"/>
@elseif ($name === 'paw')
<path d="M8 14c2-4 6-4 8 0 5 5 1 8-4 5-5 3-9 0-4-5Z"/><ellipse cx="5" cy="9" rx="2" ry="3"/><ellipse cx="10" cy="5" rx="2" ry="3"/><ellipse cx="16" cy="5" rx="2" ry="3"/><ellipse cx="21" cy="10" rx="2" ry="3"/>
@else
<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/>
@endif
</svg>
