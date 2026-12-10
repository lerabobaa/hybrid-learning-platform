@props(['name'])

<svg {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('test') <rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 8h6m-6 4h6m-6 4h3"/> @break
        @case('chevron-left') <path d="m14 6-6 6 6 6"/> @break
        @case('close') <path d="m6 6 12 12M18 6 6 18"/> @break
        @case('flag') <path d="M6 21V4h13l-3 5 3 5H6"/> @break
        @case('timer') <circle cx="12" cy="14" r="7"/><path d="M12 11v3l2 1m-4-12h4m-2 0v4m5 1 2-2"/> @break
        @case('book') <rect x="5" y="3.5" width="14" height="17" rx="2"/><path d="M9 3.5v17M12 8h4m-4 4h4"/> @break
        @case('practice') <path d="M12 20h8M5 19l1-4L16 5l3 3L9 18l-4 1ZM14.5 6.5l3 3"/> @break
        @case('plan') <path d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/> @break
        @case('chart') <path d="M4 19h16M7 15v-4m5 4V5m5 10V8"/> @break
        @case('person') <circle cx="12" cy="8" r="3.3"/><path d="M5 20v-1.5a7 7 0 0 1 14 0V20"/> @break
        @case('logout') <path d="M10 4H5v16h5m4-12 4 4-4 4m-6-4h10"/> @break
        @case('back') <path d="m10 6-6 6 6 6m-6-6h16"/> @break
        @case('arrow') <path d="m14 6 6 6-6 6m6-6H4"/> @break
        @case('up') <path d="m6 15 6-6 6 6"/> @break
        @case('down') <path d="m6 9 6 6 6-6"/> @break
        @case('grip') <path stroke-width="3" d="M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01"/> @break
        @case('check') <path d="m5 12 4 4L19 6"/> @break
        @case('star') <path d="m12 3 2.8 5.7 6.3.9-4.6 4.5 1.1 6.3L12 17.4l-5.6 3 1.1-6.3L3 9.6l6.2-.9L12 3Z"/> @break
        @case('retry') <path d="M4 11a8 8 0 1 1 2 6m-2-6V5m0 6h6"/> @break
        @case('settings') <path d="M4 7h16M4 17h16"/><circle cx="8" cy="7" r="2" fill="white"/><circle cx="16" cy="17" r="2" fill="white"/> @break
    @endswitch
</svg>
