@props(['active' => false])

<a {{ $attributes->class([
    'whitespace-nowrap rounded-lg px-3 py-2 transition',
    'bg-slate-800 text-white' => $active,
    'hover:bg-slate-800/60 hover:text-white' => ! $active,
]) }} @if ($active) aria-current="page" @endif wire:navigate>{{ $slot }}</a>
