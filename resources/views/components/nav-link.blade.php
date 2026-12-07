@props(['active' => false])

<a {{ $attributes->class([
    'rounded-lg px-3 py-2 transition',
    'bg-indigo-50 text-indigo-700' => $active,
    'text-slate-600 hover:bg-slate-100 hover:text-slate-900' => ! $active,
]) }} @if ($active) aria-current="page" @endif wire:navigate>{{ $slot }}</a>
